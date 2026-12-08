<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\Adjunto;
use App\Models\Asignacion;
use App\Models\CatalogoActuado;
use App\Models\Expediente;
use App\Models\Impugnacion;
use App\Models\Plazo;
use App\Models\Rol;
use App\Models\Usuario;
use App\Notifications\AvisoParaRevision;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImpugnacionService
{
    public const CODIGO_ACT_REMITIR = 'ACT_REMITIR_IMPUGNACION';

    public const CODIGO_ACT_RATIFICA = 'ACT_RESOLUCION_RATIFICA_RECHAZO';

    public const CODIGO_ACT_REVOCA = 'ACT_RESOLUCION_REVOCA_RECHAZO';

    public const CODIGO_ACT_RECHAZO = 'ACT_RECHAZO';

    public const ESTADO_RECHAZADO = 'RECHAZADO';

    public const ESTADO_EN_IMPUGNACION = 'EN_IMPUGNACION';

    public const TIPO_PLAZO_IMPUGNACION_REMITIR = 'IMPUGNACION_REMITIR';

    public const TIPO_PLAZO_IMPUGNACION_RESOLVER = 'IMPUGNACION_RESOLVER';

    public const RESULTADO_PENDIENTE = 'PENDIENTE';

    public const RESULTADO_RATIFICADO = 'RATIFICADO';

    public const RESULTADO_REVOCADO = 'REVOCADO';

    public function __construct(
        protected ActuadoService $actuadoService,
        protected AdjuntoService $adjuntoService,
    ) {}

    /**
     * RN-08 (Remisión): el operador que rechazó el expediente lo remite a la
     * Encargada de la misma unidad dentro del plazo de 1 día hábil, con el PDF
     * de la impugnación presentada por el ciudadano. Transaccional:
     *
     * 1. Valida que el expediente esté en RECHAZADO.
     * 2. Emite ACT_REMITIR_IMPUGNACION vía ActuadoService (transiciona a
     *    EN_IMPUGNACION, reasigna la bandeja a la Encargada y abre el plazo
     *    IMPUGNACION_RESOLVER de 3 días hábiles) con el adjunto obligatorio.
     * 3. Crea el registro de impugnación con resultado PENDIENTE y avisa a la
     *    Encargada que debe resolverla.
     */
    public function remitirImpugnacion(
        Expediente $expediente,
        Usuario $emisor,
        string $descripcion,
        UploadedFile $archivo,
    ): Impugnacion {
        return $this->remitirCore($expediente, $emisor, $descripcion, $archivo);
    }

    /**
     * Remisión automática tras el rechazo: el mismo PDF del rechazo se
     * reutiliza como adjunto del actuado de remisión (cadena de custodia) en
     * lugar de exigir un segundo PDF al operador. Se ejecuta dentro de la
     * transacción del rechazo; el estado ya es RECHAZADO.
     */
    public function remitirAutomaticamente(
        Expediente $expediente,
        Usuario $emisor,
        ?string $descripcion,
        ?UploadedFile $archivo,
    ): Impugnacion {
        $descripcion = trim((string) $descripcion);

        return $this->remitirCore(
            $expediente,
            $emisor,
            $descripcion !== ''
                ? $descripcion
                : 'Remisión automática de la impugnación a la Encargada tras el rechazo.',
            $archivo,
        );
    }

    protected function remitirCore(
        Expediente $expediente,
        Usuario $emisor,
        string $descripcion,
        ?UploadedFile $archivo,
    ): Impugnacion {
        return DB::transaction(function () use ($expediente, $emisor, $descripcion, $archivo) {
            // El caller puede traer una instancia desactualizada (p. ej. el
            // rechazo se emitió en la misma transacción con otra instancia).
            $expediente->refresh();

            $this->validarEstado($expediente, static::ESTADO_RECHAZADO);

            $encargada = $this->resolverEncargada($expediente);
            if ($encargada === null) {
                throw ValidationException::withMessages([
                    'expediente' => 'No hay una Encargada activa en la unidad para recibir la impugnación.',
                ]);
            }

            $this->cerrarPlazoImpugnacionRemitir($expediente);

            $catalogoRemitir = $this->catalogoPorCodigo(static::CODIGO_ACT_REMITIR);

            $actuadoRemision = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $catalogoRemitir,
                emisor: $emisor,
                descripcion: $descripcion,
                usuarioDestinoId: $encargada->id,
                metadatos: [
                    'tipo' => 'IMPUGNACION',
                    'fase' => 'REMITIR',
                ],
                adjunto: $archivo,
            );

            $adjuntoRemision = $actuadoRemision->adjuntos()->latest('id')->first();
            if ($adjuntoRemision !== null) {
                $adjuntoRemision->update([
                    'finalidad' => AdjuntoService::FINALIDAD_IMPUGNACION,
                ]);
            }

            $actuadoRechazo = $this->actuadoRechazoDelExpediente($expediente);

            $plazoResolucion = Plazo::where('expediente_id', $expediente->id)
                ->where('actuado_disparador_id', $actuadoRemision->id)
                ->first();

            $impugnacion = Impugnacion::create([
                'expediente_id' => $expediente->id,
                'actuado_rechazo_id' => $actuadoRechazo->id,
                'fecha_presentacion' => now(),
                'fecha_limite_resolucion' => $plazoResolucion?->fecha_limite ?? now(),
                'resultado' => static::RESULTADO_PENDIENTE,
            ]);

            $this->notificarImpugnacionPendiente(
                expediente: $expediente,
                actuado: $actuadoRemision,
                adjunto: $adjuntoRemision,
                encargada: $encargada,
            );

            return $impugnacion;
        }, 3);
    }

    /**
     * RN-08 (Resolución): la Encargada de la unidad resuelve la impugnación
     * pendiente.
     *
     * - RATIFICA (true): emite ACT_RESOLUCION_RATIFICA_RECHAZO, cierra todos
     *   los plazos vigentes y desactiva la bandeja. El expediente queda en
     *   ARCHIVO_DEFINITIVO.
     * - REVOCA (false): emite ACT_RESOLUCION_REVOCA_RECHAZO y devuelve la
     *   bandeja al operador original. El expediente vuelve a ADMITIDO y abre
     *   el plazo de PLANIFICACION (2 días).
     *
     * El PDF de la resolución (si se cargó) queda adjunto al actuado con
     * finalidad IMPUGNACION. No se notifica a la Encargada porque es quien
     * resuelve.
     */
    public function resolverImpugnacion(
        Expediente $expediente,
        bool $ratifica,
        string $justificacion,
        Usuario $resolutor,
        ?UploadedFile $archivo = null,
        ?int $requisitoId = null,
    ): void {
        DB::transaction(function () use ($expediente, $ratifica, $justificacion, $resolutor, $archivo, $requisitoId) {
            $this->validarEstado($expediente, static::ESTADO_EN_IMPUGNACION);

            $impugnacion = $this->impugnacionPendiente($expediente);

            if ($ratifica) {
                $actuadoResolucion = $this->actuadoService->registerActuado(
                    expediente: $expediente,
                    catalogoActuado: $this->catalogoPorCodigo(static::CODIGO_ACT_RATIFICA),
                    emisor: $resolutor,
                    descripcion: $justificacion,
                    metadatos: [
                        'tipo' => 'IMPUGNACION',
                        'fase' => 'RATIFICA',
                        'impugnacion_id' => $impugnacion->id,
                    ],
                );

                $this->cerrarPlazosActivos($expediente);
                $this->cerrarBandejaActiva($expediente);

                $impugnacion->update([
                    'resultado' => static::RESULTADO_RATIFICADO,
                    'actuado_resolucion_id' => $actuadoResolucion->id,
                ]);

                $this->guardarAdjuntoResolucion($actuadoResolucion, $archivo, $resolutor, $requisitoId);

                return;
            }

            $operadorOriginal = $this->operadorOriginalDelExpediente($expediente);

            $this->cerrarPlazoImpugnacionResolver($expediente);

            $actuadoResolucion = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(static::CODIGO_ACT_REVOCA),
                emisor: $resolutor,
                descripcion: $justificacion,
                usuarioDestinoId: $operadorOriginal->id,
                metadatos: [
                    'tipo' => 'IMPUGNACION',
                    'fase' => 'REVOCA',
                    'impugnacion_id' => $impugnacion->id,
                ],
            );

            $impugnacion->update([
                'resultado' => static::RESULTADO_REVOCADO,
                'actuado_resolucion_id' => $actuadoResolucion->id,
            ]);

            $this->guardarAdjuntoResolucion($actuadoResolucion, $archivo, $resolutor, $requisitoId);
        }, 3);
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
     * Impugnación pendiente más reciente del expediente.
     */
    protected function impugnacionPendiente(Expediente $expediente): Impugnacion
    {
        return Impugnacion::where('expediente_id', $expediente->id)
            ->where('resultado', static::RESULTADO_PENDIENTE)
            ->latest('id')
            ->firstOrFail();
    }

    /**
     * Encargada activa de la misma unidad operativa del expediente (sin IDs
     * hardcodeados). Devuelve null si no se puede determinar la unidad o no
     * hay Encargada activa.
     */
    protected function resolverEncargada(Expediente $expediente): ?Usuario
    {
        $unidadId = $expediente->unidadOperativaId();

        if ($unidadId === null) {
            return null;
        }

        return Usuario::query()
            ->where('activo', true)
            ->where('unidad_id', $unidadId)
            ->whereHas('rol', fn ($query) => $query->where('codigo', Rol::CODIGO_ENCARGADA))
            ->orderBy('id')
            ->first();
    }

    /**
     * Avisa a la Encargada que tiene una impugnación pendiente de resolución.
     */
    private function notificarImpugnacionPendiente(
        Expediente $expediente,
        Actuado $actuado,
        ?Adjunto $adjunto,
        Usuario $encargada,
    ): void {
        $encargada->notify(new AvisoParaRevision(
            expediente: $expediente,
            actuado: $actuado,
            titulo: 'Impugnación pendiente de resolución',
            detalle: sprintf(
                'El expediente %s fue remitido por impugnación. Debe resolverla (ratificar o revocar el rechazo) dentro del plazo.',
                $expediente->nurej_code,
            ),
            categoria: 'impugnacion',
            adjunto: $adjunto,
            requiereAccion: true,
        ));
    }

    /**
     * Adjunta el PDF de la resolución al actuado con la finalidad de
     * impugnación, conservando el requisito asociado si se indicó.
     */
    private function guardarAdjuntoResolucion(
        Actuado $actuado,
        ?UploadedFile $archivo,
        Usuario $resolutor,
        ?int $requisitoId,
    ): void {
        if ($archivo === null) {
            return;
        }

        $adjunto = $this->adjuntoService->guardarParaActuado($actuado, $archivo, $resolutor);
        $adjunto->update([
            'requisito_id' => $requisitoId,
            'finalidad' => AdjuntoService::FINALIDAD_IMPUGNACION,
        ]);
    }

    /**
     * Operador con la asignación del expediente previa a la impugnación
     * (la remisión desactiva la del operador y activa la de la Encargada).
     */
    protected function operadorOriginalDelExpediente(Expediente $expediente): Usuario
    {
        $asignacionOperador = Asignacion::where('expediente_id', $expediente->id)
            ->where('activa', false)
            ->orderByDesc('fecha_asignacion')
            ->first();

        if ($asignacionOperador === null) {
            throw ValidationException::withMessages([
                'expediente' => 'No se encontró la asignación original del operador.',
            ]);
        }

        return Usuario::findOrFail($asignacionOperador->usuario_id);
    }

    /**
     * Actuado de rechazo más reciente del expediente (origen de la impugnación):
     * rechazo de evaluación (ACT_RECHAZO) o de subsanación (ACT_SUBSANACION_RECHAZADA).
     */
    protected function actuadoRechazoDelExpediente(Expediente $expediente): Actuado
    {
        return Actuado::where('expediente_id', $expediente->id)
            ->whereHas('tipoActuado', fn ($query) => $query->whereIn('codigo', [
                static::CODIGO_ACT_RECHAZO,
                'ACT_SUBSANACION_RECHAZADA',
            ]))
            ->latest('id')
            ->firstOrFail();
    }

    /**
     * Catálogo de actuado por código.
     */
    protected function catalogoPorCodigo(string $codigo): CatalogoActuado
    {
        return CatalogoActuado::where('codigo', $codigo)->firstOrFail();
    }

    /**
     * Cierra todos los plazos vigentes del expediente (ratificación: nada que
     * correr, el expediente queda cerrado de forma definitiva).
     */
    protected function cerrarPlazosActivos(Expediente $expediente): void
    {
        Plazo::where('expediente_id', $expediente->id)
            ->where('estado', 'VIGENTE')
            ->update(['estado' => 'CERRADO']);
    }

    /**
     * Cierra el plazo de remisión del operador (ya entregó la impugnación).
     */
    protected function cerrarPlazoImpugnacionRemitir(Expediente $expediente): void
    {
        Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_IMPUGNACION_REMITIR)
            ->where('estado', 'VIGENTE')
            ->update(['estado' => 'CERRADO']);
    }

    /**
     * Cierra únicamente el plazo de resolución de la Encargada, dejando
     * intacto el nuevo plazo de PLANIFICACION del operador.
     */
    protected function cerrarPlazoImpugnacionResolver(Expediente $expediente): void
    {
        Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_IMPUGNACION_RESOLVER)
            ->where('estado', 'VIGENTE')
            ->update(['estado' => 'CERRADO']);
    }

    /**
     * Desactiva la bandeja activa del expediente (el caso quedó cerrado).
     */
    protected function cerrarBandejaActiva(Expediente $expediente): void
    {
        Asignacion::where('expediente_id', $expediente->id)
            ->where('activa', true)
            ->update(['activa' => false]);
    }
}
