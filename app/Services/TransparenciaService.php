<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\Adjunto;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Unidad;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransparenciaService
{
    public const CODIGO_ACT_SOLICITUD = 'ACT_SOLICITUD_INCOMPETENCIA';

    public const CODIGO_ACT_VB = 'ACT_VB_INCOMPETENCIA';

    /**
     * Estado de espera de visto bueno del flujo CTR-10 (respuesta literal del
     * contrato al solicitar; la causa vuelve a su estado original al rechazo
     * o con la recepción CTR-05).
     */
    public const ESTADO_ESPERA_VB = 'EN_EVALUACION';

    public function __construct(
        protected ActuadoService $actuadoService,
        protected TransferenciaUnidadService $transferenciaUnidadService,
    ) {}

    /**
     * CTR-10 / B2.2 (RN-09 Fase 5): el operador solicita incompetencia y el
     * caso pasa a espera de visto bueno de la Encargada. Transaccional:
     *
     * 1. Bloquea el expediente (lockForUpdate, patrón D-6g) y valida en
     *    profundidad que pueda solicitar (no final, no remitido) y que no
     *    haya una solicitud abierta (una sola solicitud a la vez).
     * 2. Emite ACT_SOLICITUD_INCOMPETENCIA con estadoNuevoIdExplicito =
     *    EN_EVALUACION; el estado_anterior_id del actuado conserva el estado
     *    original de la causa para restaurarlo en el rechazo o la recepción.
     * 3. Congela los relojes VIGENTES al solicitar y guarda sus IDs en
     *    `plazos_suspendidos` del actuado de la solicitud: el rechazo del VB
     *    los reanuda exactos y el VB aprobado los propaga a la remisión
     *    (divergencia 1 aprobada). No crea transferencia ni toca la
     *    asignación: la causa sigue en la bandeja del operador hasta el
     *    visto bueno.
     */
    public function solicitarIncompetencia(
        Expediente $expediente,
        Usuario $operador,
        int $unidadDestinoId,
        string $motivo,
        ?string $ipOrigen = null,
        ?UploadedFile $adjunto = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $operador, $unidadDestinoId, $motivo, $ipOrigen, $adjunto) {
            $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);

            $this->validarSolicitudHabilitada($expediente);

            if ($this->solicitudAbierta($expediente) !== null) {
                throw ValidationException::withMessages([
                    'expediente' => 'Ya existe una solicitud de incompetencia pendiente de visto bueno.',
                ]);
            }

            $unidad = Unidad::query()
                ->where('id', $unidadDestinoId)
                ->where('activa', true)
                ->first();

            if ($unidad === null) {
                throw ValidationException::withMessages([
                    'unidad_destino_id' => 'La unidad indicada no existe o no está activa.',
                ]);
            }

            $estadoEspera = CatalogoEstado::where('codigo', self::ESTADO_ESPERA_VB)->firstOrFail();

            $plazos = $this->transferenciaUnidadService->congelarPlazos($expediente);

            return $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(self::CODIGO_ACT_SOLICITUD),
                emisor: $operador,
                descripcion: $motivo,
                metadatos: [
                    'tipo' => 'SOLICITUD_INCOMPETENCIA',
                    'unidad_destino_id' => $unidad->id,
                    'plazos_suspendidos' => $plazos,
                ],
                ipOrigen: $ipOrigen,
                adjunto: $adjunto,
                estadoNuevoIdExplicito: (int) $estadoEspera->id,
            );
        }, 3);
    }

    /**
     * CTR-10 / B2.2: la Encargada resuelve la solicitud de incompetencia.
     * Transaccional:
     *
     * 1. Bloquea el expediente, exige estado EN_EVALUACION (defensa frente a
     *    la política) y una solicitud abierta (último ACT_SOLICITUD sin VB
     *    posterior).
     * 2. Aprobado: remite a la unidad destino de la solicitud vía
     *    TransferenciaUnidadService propagando los relojes ya congelados al
     *    solicitar (`plazosSuspendidosPrevios`, sin re-congelar); la
     *    recepción CTR-05 restaura el estado original pre-solicitud y reanuda
     *    esos relojes exactos.
     * 3. Rechazado: emite ACT_VB_INCOMPETENCIA con estadoNuevoIdExplicito =
     *    estado original pre-solicitud, sin transferencia, y reanuda
     *    exactamente los relojes congelados en la solicitud.
     * 4. En ningún caso se toca la asignación: la causa vuelve sola a la
     *    bandeja del operador asignado.
     */
    public function vistoBuenoIncompetencia(
        Expediente $expediente,
        Usuario $encargada,
        bool $aprobado,
        ?string $observaciones,
        ?string $ipOrigen = null,
        ?UploadedFile $adjunto = null,
    ): void {
        DB::transaction(function () use ($expediente, $encargada, $aprobado, $observaciones, $ipOrigen, $adjunto) {
            $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);

            $this->validarEstado($expediente, self::ESTADO_ESPERA_VB);

            $solicitud = $this->solicitudAbierta($expediente);

            if ($solicitud === null) {
                throw ValidationException::withMessages([
                    'aprobado' => 'No hay una solicitud de incompetencia pendiente de visto bueno.',
                ]);
            }

            $estadoOriginalId = $solicitud->estado_anterior_id;

            if ($estadoOriginalId === null) {
                throw ValidationException::withMessages([
                    'aprobado' => 'La solicitud de incompetencia no registra el estado original a restaurar.',
                ]);
            }

            $estadoOriginalId = (int) $estadoOriginalId;

            $plazos = array_map('intval', (array) ($solicitud->contenido['plazos_suspendidos'] ?? []));

            if ($aprobado) {
                $unidadDestinoId = (int) ($solicitud->contenido['unidad_destino_id'] ?? 0);

                if ($unidadDestinoId <= 0) {
                    throw ValidationException::withMessages([
                        'unidad_destino_id' => 'La solicitud de incompetencia no registra una unidad destino válida.',
                    ]);
                }

                $this->transferenciaUnidadService->remitirPorIncompetencia(
                    expediente: $expediente,
                    encargada: $encargada,
                    catalogoActuado: $this->catalogoPorCodigo(self::CODIGO_ACT_VB),
                    unidadId: $unidadDestinoId,
                    estadoPrevioId: $estadoOriginalId,
                    motivo: (string) ($solicitud->contenido['descripcion'] ?? 'Remisión por incompetencia procesal.'),
                    metadatos: [
                        'tipo' => 'REMISION_UNIDAD_INCOMPETENCIA',
                        'via' => 'INCOMPETENCIA',
                        'solicitud_actuado_id' => $solicitud->id,
                        'aprobado' => true,
                        'observaciones' => $observaciones,
                    ],
                    ipOrigen: $ipOrigen,
                    adjunto: $adjunto,
                    plazosSuspendidosPrevios: $plazos,
                );

                return;
            }

            $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(self::CODIGO_ACT_VB),
                emisor: $encargada,
                descripcion: $observaciones ?? 'Rechazo de la solicitud de incompetencia procesal.',
                metadatos: [
                    'tipo' => 'INCOMPETENCIA',
                    'solicitud_actuado_id' => $solicitud->id,
                    'aprobado' => false,
                    'observaciones' => $observaciones,
                ],
                ipOrigen: $ipOrigen,
                adjunto: $adjunto,
                estadoNuevoIdExplicito: $estadoOriginalId,
            );

            $this->transferenciaUnidadService->reanudarPlazos($expediente, $plazos);
        }, 3);
    }

    /**
     * Última solicitud de incompetencia sin visto bueno posterior (solicitud
     * abierta), o null si no hay ninguna en curso.
     */
    protected function solicitudAbierta(Expediente $expediente): ?Actuado
    {
        $ultimaSolicitud = Actuado::query()
            ->where('expediente_id', $expediente->id)
            ->whereHas('tipoActuado', fn ($query) => $query->where('codigo', self::CODIGO_ACT_SOLICITUD))
            ->orderByDesc('id')
            ->first();

        if ($ultimaSolicitud === null) {
            return null;
        }

        $vistoBuenoPosterior = Actuado::query()
            ->where('expediente_id', $expediente->id)
            ->where('id', '>', $ultimaSolicitud->id)
            ->whereHas('tipoActuado', fn ($query) => $query->where('codigo', self::CODIGO_ACT_VB))
            ->exists();

        return $vistoBuenoPosterior ? null : $ultimaSolicitud;
    }

    /**
     * Indica si el expediente tiene una solicitud de incompetencia abierta
     * (espera de VB). Usado por TransferenciaUnidadService::remitir para
     * bloquear CTR-04 mientras la solicitud siga pendiente (divergencia 1).
     */
    public function haySolicitudAbierta(Expediente $expediente): bool
    {
        return $this->solicitudAbierta($expediente) !== null;
    }

    /**
     * Resumen de presentación de la última solicitud de incompetencia para
     * el panel naranja del workstation. Se deriva solo de los actuados ya
     * cargados en el expediente (una única query adicional para el nombre
     * de la unidad destino). `null` si el expediente no tiene solicitud
     * registrada.
     *
     * @return array<string, mixed>|null
     */
    public function resumenSolicitud(Expediente $expediente): ?array
    {
        if (! $expediente->relationLoaded('actuados')) {
            return null;
        }

        $solicitud = null;

        foreach ($expediente->actuados as $actuado) {
            if ($actuado->tipoActuado?->codigo === self::CODIGO_ACT_SOLICITUD
                && ($solicitud === null || $actuado->id > $solicitud->id)) {
                $solicitud = $actuado;
            }
        }

        if ($solicitud === null) {
            return null;
        }

        $vistoBueno = null;

        foreach ($expediente->actuados as $actuado) {
            if ($actuado->tipoActuado?->codigo === self::CODIGO_ACT_VB
                && $actuado->id > $solicitud->id
                && ($vistoBueno === null || $actuado->id < $vistoBueno->id)) {
                $vistoBueno = $actuado;
            }
        }

        $contenidoSolicitud = $solicitud->contenido ?? [];
        $contenidoVb = $vistoBueno?->contenido ?? [];
        $unidadDestinoId = (int) ($contenidoSolicitud['unidad_destino_id'] ?? 0);
        $unidadDestino = $unidadDestinoId > 0 ? Unidad::query()->find($unidadDestinoId) : null;

        return [
            'estado' => $vistoBueno === null
                ? 'pendiente'
                : (($contenidoVb['aprobado'] ?? false) ? 'aprobada' : 'rechazada'),
            'fecha_solicitud' => $solicitud->fecha_hora?->format('Y-m-d H:i:s'),
            'motivo' => $contenidoSolicitud['descripcion'] ?? null,
            'unidad_destino' => $unidadDestino === null ? null : [
                'id' => $unidadDestino->id,
                'nombre' => $unidadDestino->nombre,
            ],
            'adjuntos' => $this->adjuntosResumen($solicitud),
            'fecha_resolucion' => $vistoBueno?->fecha_hora?->format('Y-m-d H:i:s'),
            'observaciones' => $vistoBueno === null ? null : ($contenidoVb['observaciones'] ?? null),
        ];
    }

    /**
     * Adjuntos del documento de respaldo de la solicitud para el panel.
     *
     * @return array<int, array{id: int, nombre_original: string, mime_type: string|null}>
     */
    private function adjuntosResumen(Actuado $solicitud): array
    {
        if (! $solicitud->relationLoaded('adjuntos')) {
            return [];
        }

        return $solicitud->adjuntos
            ->map(fn (Adjunto $adjunto): array => [
                'id' => $adjunto->id,
                'nombre_original' => $adjunto->nombre_original,
                'mime_type' => $adjunto->mime_type,
            ])
            ->values()
            ->all();
    }

    /**
     * Defensa en profundidad de la política solicitarIncompetencia: nunca un
     * estado final ni una causa ya remitida a unidad externa.
     */
    protected function validarSolicitudHabilitada(Expediente $expediente): void
    {
        $estado = CatalogoEstado::find($expediente->estado_actual_id);

        if ($estado === null
            || $estado->es_final
            || $estado->codigo === TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA) {
            throw ValidationException::withMessages([
                'expediente' => 'El expediente no puede iniciar una solicitud de incompetencia desde su estado actual.',
            ]);
        }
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
     * Catálogo de actuado por código.
     */
    protected function catalogoPorCodigo(string $codigo): CatalogoActuado
    {
        return CatalogoActuado::where('codigo', $codigo)->firstOrFail();
    }
}
