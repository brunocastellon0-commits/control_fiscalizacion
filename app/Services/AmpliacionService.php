<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\Asignacion;
use App\Models\CatalogoActuado;
use App\Models\Expediente;
use App\Models\ParametroPlazo;
use App\Models\Plazo;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AmpliacionService
{
    public const CODIGO_ACT_SOLICITAR_AMPLIACION = 'ACT_SOLICITAR_AMPLIACION';

    public const CODIGO_ACT_APROBAR_AMPLIACION = 'ACT_APROBAR_AMPLIACION';

    public const REGLAMENTO_AC022 = 'AC_022_2018';

    public const ESTADO_EJECUCION = 'EN_EJECUCION';

    public const ESTADO_PENDIENTE_APROBACION_AMPLIACION = 'PENDIENTE_APROBACION_AMPLIACION';

    public const TIPO_PLAZO_EJECUCION = 'EJECUCION';

    public const TIPO_PLAZO_EJECUCION_AMPLIADA = 'EJECUCION_AMPLIADA';

    public function __construct(
        protected ActuadoService $actuadoService,
        protected PlazoCalculatorService $calculadoraPlazo,
    ) {}

    /**
     * US-2.6: el TÃ©cnico (solo AC022) solicita la Ãºnica ampliaciÃ³n del plazo
     * de ejecuciÃ³n. Transaccional:
     *
     * 1. Valida el reglamento (AC022), el estado EN_EJECUCION, que exista un
     *    plazo EJECUCION vigente y que no exista una ampliaciÃ³n previa.
     * 2. Emite ACT_SOLICITAR_AMPLIACION con la justificaciÃ³n; el expediente
     *    pasa a PENDIENTE_APROBACION_AMPLIACION y la bandeja a la Encargada.
     *    El reloj EJECUCION sigue corriendo mientras se espera la aprobaciÃ³n.
     */
    public function solicitarAmpliacion(
        Expediente $expediente,
        Usuario $tecnico,
        string $justificacion,
        ?string $ipOrigen = null,
        ?UploadedFile $adjunto = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $tecnico, $justificacion, $ipOrigen, $adjunto) {
            $this->validarReglamentoAmpliacion($expediente, $tecnico);
            $this->validarEstado($expediente, static::ESTADO_EJECUCION);
            $this->validarSinAmpliacionPrevia($expediente);
            $this->validarRelojEjecucionVigente($expediente);

            $encargada = $this->resolverEncargada();

            return $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(static::CODIGO_ACT_SOLICITAR_AMPLIACION),
                emisor: $tecnico,
                descripcion: $justificacion,
                usuarioDestinoId: $encargada->id,
                metadatos: ['tipo' => 'AMPLIACION'],
                ipOrigen: $ipOrigen,
                adjunto: $adjunto,
            );
        }, 3);
    }

    /**
     * US-2.6: la Encargada aprueba la ampliaciÃ³n. Transaccional:
     *
     * 1. Valida el estado PENDIENTE_APROBACION_AMPLIACION y la existencia del
     *    plazo EJECUCION vigente que se va a ampliar.
     * 2. Cierra el plazo EJECUCION original (queda CERRADO como evidencia del
     *    plazo base de 10 dÃ­as) y emite ACT_APROBAR_AMPLIACION, que retorna el
     *    expediente a EN_EJECUCION y la bandeja al TÃ©cnico original.
     * 3. Abre EJECUCION_AMPLIADA por 5 dÃ­as hÃ¡biles, con fecha lÃ­mite calculada
     *    sobre el vencimiento original (PlazoCalculatorService), preservando la
     *    ventana total de 10+5 dÃ­as hÃ¡biles desde el inicio.
     */
    public function aprobarAmpliacion(
        Expediente $expediente,
        Usuario $encargada,
        ?string $ipOrigen = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $encargada, $ipOrigen) {
            $this->validarEstado($expediente, static::ESTADO_PENDIENTE_APROBACION_AMPLIACION);

            $plazoOriginal = $this->plazoEjecucionVigente($expediente);

            if ($plazoOriginal === null) {
                throw ValidationException::withMessages([
                    'expediente' => 'No hay un plazo de EJECUCION vigente que ampliar.',
                ]);
            }

            $operadorOriginal = $this->operadorOriginalDelExpediente($expediente);

            $parametroAmpliacion = $this->parametroAmpliacion($expediente);
            $diasAmpliacion = $parametroAmpliacion->dias_habiles;

            $fechaLimiteAmpliada = $this->calculadoraPlazo->calculateDueDate(
                $plazoOriginal->fecha_limite,
                $diasAmpliacion,
            );

            $plazoOriginal->update(['estado' => 'CERRADO']);

            $actuadoAprobacion = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(static::CODIGO_ACT_APROBAR_AMPLIACION),
                emisor: $encargada,
                descripcion: 'AmpliaciÃ³n de plazo aprobada.',
                usuarioDestinoId: $operadorOriginal->id,
                metadatos: [
                    'tipo' => 'AMPLIACION',
                    'dias_habiles_otorgados' => $diasAmpliacion,
                    'fecha_limite_anterior' => $plazoOriginal->fecha_limite->format('Y-m-d'),
                    'fecha_limite_ampliada' => $fechaLimiteAmpliada->format('Y-m-d'),
                ],
                ipOrigen: $ipOrigen,
            );

            Plazo::create([
                'expediente_id' => $expediente->id,
                'tipo_plazo' => static::TIPO_PLAZO_EJECUCION_AMPLIADA,
                'parametro_plazo_id' => $parametroAmpliacion->id,
                'reglamento_version_id' => $expediente->reglamento_id,
                'dias_habiles_otorgados' => $diasAmpliacion,
                'fecha_inicio' => now(),
                'fecha_limite' => $fechaLimiteAmpliada,
                'fecha_limite_origen' => 'CALCULADO',
                'estado' => 'VIGENTE',
                'config_snapshot' => [
                    'reglamento_id' => $expediente->reglamento_id,
                    'reglamento_codigo' => $expediente->reglamento?->codigo,
                    'reglamento_version' => $expediente->reglamento?->version,
                    'tipo_plazo' => static::TIPO_PLAZO_EJECUCION_AMPLIADA,
                    'subtipo' => $parametroAmpliacion->subtipo,
                    'modo_calculo' => $parametroAmpliacion->modo_calculo ?? ParametroPlazo::MODO_DIAS_HABILES,
                    'dias_habiles' => $parametroAmpliacion->dias_habiles,
                    'base_legal' => $parametroAmpliacion->base_legal,
                ],
                'actuado_disparador_id' => $actuadoAprobacion->id,
            ]);

            return $actuadoAprobacion;
        }, 3);
    }

    /**
     * Valida que el reglamento habilite la solicitud y tenga un plazo ampliado configurado.
     */
    protected function validarReglamentoAmpliacion(Expediente $expediente, Usuario $tecnico): void
    {
        $catalogo = $this->catalogoSolicitudAmpliacion($expediente);

        if ($catalogo === null || ! $catalogo->perteneceAlRolConReglamento(
            rolId: $tecnico->rol_id,
            reglamentoId: $expediente->reglamento_id,
        )) {
            throw ValidationException::withMessages([
                'expediente' => 'El reglamento no habilita la solicitud de ampliaciÃ³n para el rol del operador.',
            ]);
        }

        $this->parametroAmpliacion($expediente);
    }

    /**
     * Configuración disponible para los indicadores y acciones del workstation.
     *
     * @return array{ampliacion_configurada: bool, ampliacion_dias_habiles: ?int}
     */
    public function configuracionWorkstation(Expediente $expediente): array
    {
        $catalogo = $this->catalogoSolicitudAmpliacion($expediente);
        $parametro = null;

        try {
            $parametro = $this->parametroAmpliacion($expediente);
        } catch (ValidationException) {
        }

        $configurada = $catalogo !== null && $parametro !== null;

        return [
            'ampliacion_configurada' => $configurada,
            'ampliacion_dias_habiles' => $configurada ? $parametro->dias_habiles : null,
        ];
    }

    protected function catalogoSolicitudAmpliacion(Expediente $expediente): ?CatalogoActuado
    {
        $catalogo = CatalogoActuado::query()
            ->where('codigo', static::CODIGO_ACT_SOLICITAR_AMPLIACION)
            ->where('activo', true)
            ->first();

        if ($catalogo === null) {
            return null;
        }

        if ($catalogo->roles()->exists()) {
            return $catalogo->roles()
                ->where(function ($query) use ($expediente) {
                    $query->whereNull('catalogo_actuado_roles.reglamento_id')
                        ->orWhere('catalogo_actuado_roles.reglamento_id', $expediente->reglamento_id);
                })
                ->exists()
                ? $catalogo
                : null;
        }

        return $catalogo->rol_id !== null
            && ($catalogo->reglamento_id === null || (int) $catalogo->reglamento_id === $expediente->reglamento_id)
            ? $catalogo
            : null;
    }

    /**
     * Valida que el estado actual del expediente sea el esperado.
     */
    protected function validarEstado(Expediente $expediente, string $codigoEsperado): void
    {
        $estado = $expediente->estadoActual()->first();

        if ($estado?->codigo !== $codigoEsperado) {
            throw ValidationException::withMessages([
                'expediente' => "El expediente debe estar en {$codigoEsperado}.",
            ]);
        }
    }

    /**
     * La ampliaciÃ³n es Ãºnica por expediente: si ya existe un plazo
     * EJECUCION_AMPLIADA (sin importar su estado) se rechaza la solicitud.
     */
    protected function validarSinAmpliacionPrevia(Expediente $expediente): void
    {
        $existe = Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_EJECUCION_AMPLIADA)
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'expediente' => 'El expediente ya dispone de una ampliaciÃ³n de plazo (Ãºnica por causa).',
            ]);
        }
    }

    /**
     * La solicitud exige que el reloj base de EJECUCION estÃ© corriendo.
     */
    protected function validarRelojEjecucionVigente(Expediente $expediente): void
    {
        if ($this->plazoEjecucionVigente($expediente) === null) {
            throw ValidationException::withMessages([
                'expediente' => 'No hay un plazo de EJECUCION vigente que ampliar.',
            ]);
        }
    }

    /**
     * Plazo base de ejecuciÃ³n vigente del expediente, o null.
     */
    protected function plazoEjecucionVigente(Expediente $expediente): ?Plazo
    {
        return Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_EJECUCION)
            ->where('estado', 'VIGENTE')
            ->first();
    }

    /**
     * ParÃ¡metro normativo de la ampliaciÃ³n (5 dÃ­as hÃ¡biles) del reglamento.
     */
    protected function parametroAmpliacion(Expediente $expediente): ParametroPlazo
    {
        $parametro = ParametroPlazo::where('reglamento_id', $expediente->reglamento_id)
            ->where('tipo_plazo', static::TIPO_PLAZO_EJECUCION_AMPLIADA)
            ->whereNull('subtipo')
            ->where('activo', true)
            ->first();

        if ($parametro === null) {
            throw ValidationException::withMessages([
                'plazo' => 'No hay un parámetro activo de EJECUCION_AMPLIADA para el reglamento del expediente.',
            ]);
        }

        if (($parametro->modo_calculo ?? ParametroPlazo::MODO_DIAS_HABILES) !== ParametroPlazo::MODO_DIAS_HABILES) {
            throw ValidationException::withMessages([
                'modo_calculo' => 'La ampliación requiere un parámetro configurado por días hábiles.',
            ]);
        }

        if ($parametro->dias_habiles === null || $parametro->dias_habiles < 1) {
            throw ValidationException::withMessages([
                'dias_habiles' => 'El parámetro activo de ampliación requiere una cantidad válida de días hábiles.',
            ]);
        }

        return $parametro;
    }

    /**
     * Encargada activa de la unidad (sistema no depende de IDs hardcodeados).
     */
    protected function resolverEncargada(): Usuario
    {
        return Usuario::query()
            ->where('activo', true)
            ->whereHas('rol', fn ($query) => $query->where('codigo', Rol::CODIGO_ENCARGADA))
            ->orderBy('id')
            ->firstOrFail();
    }

    /**
     * Operador con la asignaciÃ³n del expediente previa al paso por la bandeja
     * de la Encargada (bÃºsqueda sobre asignaciones inactivas, la mÃ¡s reciente).
     */
    protected function operadorOriginalDelExpediente(Expediente $expediente): Usuario
    {
        $asignacionOperador = Asignacion::where('expediente_id', $expediente->id)
            ->where('activa', false)
            ->orderByDesc('fecha_asignacion')
            ->first();

        if ($asignacionOperador === null) {
            throw ValidationException::withMessages([
                'expediente' => 'No se encontrÃ³ la asignaciÃ³n original del operador.',
            ]);
        }

        return Usuario::findOrFail($asignacionOperador->usuario_id);
    }

    /**
     * CatÃ¡logo de actuado por cÃ³digo.
     */
    protected function catalogoPorCodigo(string $codigo): CatalogoActuado
    {
        return CatalogoActuado::where('codigo', $codigo)->firstOrFail();
    }
}
