<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Parte;
use App\Models\Reglamento;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NuredHijoService
{
    public const CODIGO_ACT_CREACION = 'ACT_CREACION_NUREJ_HIJO';

    /**
     * MATRIZ_DERIVACIONES §2 (filas M1-M4): actuados habilitantes de los
     * expedientes tramitados bajo el reglamento AC-022/2018. D-P1: sin uno
     * de estos informes previos en el padre no se permite ninguna derivación.
     *
     * @var array<int, string>
     */
    protected const ACTUADOS_HABILITANTES = [
        'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD_RECOMENDACION',
        'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD_RECOMENDACION',
    ];

    /**
     * MATRIZ_DERIVACIONES §2 (M1-M4 + M5): whitelist estricta de
     * combinaciones permitidas — solo las que la matriz lista
     * explícitamente (D-P2). TECNICO no figura porque M5 lo prohíbe;
     * no existe regla genérica "destino distinto del padre" (D-P3).
     *
     * @var array<int, string>
     */
    protected const DESTINOS_PERMITIDOS = [
        'JURIDICO',
        'FINANCIERO',
    ];

    /**
     * Mapeo fijo especialidad destino (parámetro histórico `via_destino`)
     * → reglamento destino, resuelto solo en el servidor (R2 de la matriz;
     * reglamentos verificados en ReglamentoSeeder). La entrada TECNICO
     * existe para completar el mapeo normativo pero jamás se alcanza:
     * TECNICO está fuera de la whitelist.
     *
     * @var array<string, string>
     */
    protected const MAPA_VIA_DESTINO_REGLAMENTO = [
        'TECNICO' => Reglamento::CODIGO_AC_022,
        'JURIDICO' => Reglamento::CODIGO_AC_054,
        'FINANCIERO' => Reglamento::CODIGO_AC_055,
    ];

    public function __construct(
        protected NuredGeneratorService $nuredGenerator,
        protected ActuadoService $actuadoService,
    ) {}

    /**
     * E9-S1 (RN-10): crea un NURED Hijo derivado de un expediente padre.
     *
     * Transaccional e indivisible:
     * 1. Guard RN-10 (AUD-0038): bloquea sub-derivar antes de cualquier
     *    otra validación, conservando su 422 con mensaje propio.
     * 2. Valida la combinación contra la MATRIZ_DERIVACIONES (D-P1:
     *    informe técnico habilitante previo; D-P2: whitelist estricta).
     * 3. Genera el NURED Hijo (formato YYYY-NNNNN-X).
     * 4. Crea el expediente hijo con el reglamento de destino elegido y el
     *    mismo origen de ingreso que el padre (`via`). No hereda línea de
     *    tiempo: copia solo metadatos informativos (resumen_hechos, partes),
     *    sin actuados, plazos ni asignaciones previas.
     * 5. Registra ACT_CREACION_NUREJ_HIJO sobre el padre con la
     *    trazabilidad via_destino/reglamento_destino_id (C8). El padre
     *    conserva su estado actual.
     *
     * El hijo nace en PENDIENTE_SORTEO para ser sorteado por la Encargada
     * hacia la bandeja de la especialidad destino (MAPA_REGLAMENTO_ROL).
     */
    public function crearHijo(
        Expediente $padre,
        Usuario $actor,
        string $motivo,
        string $viaDestino,
        int $informeActuadoId,
        ?string $ipOrigen = null,
    ): Expediente {
        return DB::transaction(function () use ($padre, $actor, $motivo, $viaDestino, $informeActuadoId, $ipOrigen) {
            $nuredHijo = $this->nuredGenerator->generarHijo($padre->id);
            [$reglamentoDestino, $informeOrigen] = $this->verificarDerivable($padre, $viaDestino, $informeActuadoId);

            $estadoPendienteSorteo = CatalogoEstado::where('codigo', 'PENDIENTE_SORTEO')->firstOrFail();

            $hijo = Expediente::create([
                'nured_code' => $nuredHijo,
                'expediente_padre_id' => $padre->id,
                'via' => $padre->via,
                'numero_hoja_ruta' => $padre->numero_hoja_ruta,
                'reglamento_id' => $reglamentoDestino->id,
                'estado_actual_id' => $estadoPendienteSorteo->id,
                'resumen_hechos' => $padre->resumen_hechos,
                'fecha_ingreso' => now(),
                'creado_por' => $actor->id,
            ]);

            $this->copiarPartesVigentes($padre, $hijo);

            $catalogoActuado = CatalogoActuado::where('codigo', self::CODIGO_ACT_CREACION)->firstOrFail();

            $this->actuadoService->registerActuado(
                expediente: $padre,
                catalogoActuado: $catalogoActuado,
                emisor: $actor,
                descripcion: $motivo,
                metadatos: [
                    'expediente_hijo_id' => $hijo->id,
                    'nured_hijo_code' => $nuredHijo,
                    'via_destino' => $viaDestino,
                    'reglamento_destino_id' => $reglamentoDestino->id,
                    'informe_origen' => [
                        'actuado_id' => $informeOrigen->id,
                    ],
                    'expediente_hijo' => [
                        'expediente_id' => $hijo->id,
                    ],
                ],
                ipOrigen: $ipOrigen,
                estadoNuevoIdExplicito: $padre->estado_actual_id,
            );

            return $hijo->refresh();
        }, 3);
    }

    /**
     * D-P1/D-P2 (MATRIZ_DERIVACIONES §2): única fuente de verdad de qué
     * combinaciones están permitidas. Lanza 422 cuando (a) no existe un
     * informe técnico habilitante previo en el padre o su reglamento no es
     * AC-022/2018, el de las filas M1-M4 (M6/M7/M8), o (b) la especialidad
     * destino no está en la whitelist de la matriz (M5 u otra no listada).
     *
     * @return array{0: Reglamento, 1: Actuado} Reglamento destino e informe habilitante.
     */
    protected function verificarDerivable(Expediente $padre, string $viaDestino, int $informeActuadoId): array
    {
        $informeOrigen = $padre->actuados()
            ->whereKey($informeActuadoId)
            ->whereHas('tipoActuado', function ($query) {
                $query->whereIn('codigo', self::ACTUADOS_HABILITANTES);
            })
            ->first();

        if ($informeOrigen === null) {
            throw ValidationException::withMessages([
                'informe_actuado_id' => 'El informe seleccionado debe pertenecer al expediente padre y ser un informe técnico con recomendación.',
            ]);
        }

        if ($padre->reglamento?->codigo !== Reglamento::CODIGO_AC_022) {
            throw ValidationException::withMessages([
                'informe_actuado_id' => 'La derivación requiere un informe técnico con recomendación en un expediente del reglamento AC-022/2018 (RN-10, matriz de derivaciones M1-M4).',
            ]);
        }

        if (! in_array($viaDestino, self::DESTINOS_PERMITIDOS, true)) {
            throw ValidationException::withMessages([
                'via_destino' => 'La combinación de especialidad origen/destino no está permitida por la matriz de derivaciones.',
            ]);
        }

        return [
            Reglamento::where('codigo', self::MAPA_VIA_DESTINO_REGLAMENTO[$viaDestino])->firstOrFail(),
            $informeOrigen,
        ];
    }

    /**
     * Copia las partes vigentes del padre al hijo como nuevas versiones.
     * Cada parte del hijo es una entidad independiente que puede evolucionar
     * sin afectar al padre.
     */
    protected function copiarPartesVigentes(Expediente $padre, Expediente $hijo): void
    {
        $partesVigentes = $padre->partesVigentes()->get();

        foreach ($partesVigentes as $parte) {
            Parte::create([
                'expediente_id' => $hijo->id,
                'tipo' => $parte->tipo,
                'nombre_completo' => $parte->nombre_completo,
                'documento_identidad' => $parte->documento_identidad,
                'cargo_institucion' => $parte->cargo_institucion,
                'actuado_origen_id' => null,
                'vigente_desde' => now(),
                'vigente_hasta' => null,
                'es_version_actual' => true,
            ]);
        }
    }
}
