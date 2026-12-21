<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\Adjunto;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\CatalogoRequisito;
use App\Models\EvaluacionAdmisibilidad;
use App\Models\Expediente;
use App\Models\Plazo;
use App\Models\Rol;
use App\Models\Usuario;
use App\Notifications\AvisoParaRevision;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EvaluacionAdmisibilidadService
{
    public const CODIGO_ACT_ADMISION = 'ACT_ADMISION';

    public const CODIGO_ACT_OBSERVACION = 'ACT_OBSERVACION';

    public const CODIGO_ACT_RECHAZO = 'ACT_RECHAZO';

    public const CODIGO_ACT_ACEPTACION_SUBSANACION = 'ACT_SUBSANACION_ACEPTADA';

    public const CODIGO_ACT_PRESENTACION_SUBSANACION = 'ACT_SUBSANACION_PRESENTADA';

    public const CODIGO_ACT_RECHAZO_SUBSANACION = 'ACT_SUBSANACION_RECHAZADA';

    private const ESTADO_EN_EVALUACION = 'EN_EVALUACION';

    private const ESTADO_EN_SUBSANACION = 'EN_SUBSANACION';

    private const DESCRIPCION_RECHAZO_FORZADO = 'Rechazo forzado registrado por el operador.';

    public function __construct(
        protected ActuadoService $actuadoService,
        protected AdjuntoService $adjuntoService,
        protected DocumentoPdfService $documentoPdfService,
        protected FormatoObservacionService $formatoObservacion,
        protected FormatoRechazoService $formatoRechazo,
        protected ImpugnacionService $impugnacionService,
    ) {}

    /**
     * Evalúa el checklist de admisibilidad, persiste los resultados
     * inmutables, emite el actuado correspondiente, adjunta el PDF que lo
     * documenta (observación/rechazo) y genera el aviso al ciudadano.
     *
     * @param  array<int, array{requisito_id: int, cumple: bool}>  $requisitos
     * @param  string|null  $detalleObservacion  Texto libre que detalla la observación; obligatorio cuando el
     *                                           resultado es ACT_OBSERVACION y se guarda en `contenido` del actuado.
     * @param  UploadedFile|null  $documentoActuado  Único PDF que documenta el actuado de observación o
     *                                               rechazo; obligatorio cuando el resultado no es
     *                                               ACT_ADMISION y se guarda como adjunto general del actuado.
     * @param  bool  $forzarRechazo  Cuando true, el operador fuerza ACT_RECHAZO aunque el motor sugiera
     *                               admisión u observación (opción "Forzar rechazo").
     * @return array{actuado: Actuado, evaluaciones: Collection, resumen: array}
     */
    public function evaluar(Expediente $expediente, Usuario $operador, array $requisitos, ?string $ipOrigen = null, ?string $detalleObservacion = null, ?UploadedFile $documentoActuado = null, bool $forzarRechazo = false): array
    {
        return DB::transaction(function () use ($expediente, $operador, $requisitos, $ipOrigen, $detalleObservacion, $documentoActuado, $forzarRechazo) {
            // D-6g (AUD-0033): bloqueo pesimista del expediente antes de
            // validar EN_EVALUACION, para que dos evaluaciones concurrentes
            // no puedan pasar ambas la validación sobre el mismo estado.
            $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);

            $this->verificarEstadoEnEvaluacion($expediente);
            $this->verificarSinEvaluacionPrevia($expediente);

            $enviados = $this->indexarRequisitosEnviados($requisitos);

            $requisitosActivos = CatalogoRequisito::where('reglamento_id', $expediente->reglamento_id)
                ->where('activo', true)
                ->orderBy('orden')
                ->get();

            $this->validarCompletitud($enviados, $requisitosActivos);

            $faltantes = $requisitosActivos->filter(fn ($req) => ! ($enviados[$req->id] ?? false));

            $catalogoCodigo = $this->resolverCatalogo($faltantes);

            if ($forzarRechazo) {
                $catalogoCodigo = static::CODIGO_ACT_RECHAZO;
            }

            $catalogoActuado = CatalogoActuado::where('codigo', $catalogoCodigo)->firstOrFail();

            // Procedimiento de observación: la descripción detallada es
            // obligatoria solo cuando el resultado es observación (RN-03).
            if ($catalogoCodigo === static::CODIGO_ACT_OBSERVACION && blank($detalleObservacion)) {
                throw ValidationException::withMessages([
                    'detalle_observacion' => 'Debe indicar el detalle de la observación.',
                ]);
            }

            // El actuado de observación o rechazo se documenta con un único
            // PDF adjunto al actuado (nunca un PDF por requisito faltante);
            // la admisión no lo requiere.
            if ($catalogoCodigo !== static::CODIGO_ACT_ADMISION && $documentoActuado === null) {
                throw ValidationException::withMessages([
                    'documento_actuado' => 'Debe adjuntar el PDF del actuado de observación o rechazo.',
                ]);
            }

            if ($catalogoCodigo === static::CODIGO_ACT_ADMISION && $documentoActuado !== null) {
                throw ValidationException::withMessages([
                    'documento_actuado' => 'La admisión no requiere documento de actuado.',
                ]);
            }

            // Cerrar primero los relojes heredados: hacerlo después del actuado
            // cerraría también el plazo de 1 día que ACT_RECHAZO acaba de abrir.
            $this->desactivarRelojesSiRechazo($catalogoCodigo, $expediente);

            $actuado = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $catalogoActuado,
                emisor: $operador,
                descripcion: $forzarRechazo
                    ? self::DESCRIPCION_RECHAZO_FORZADO
                    : $this->resolverDescripcion($catalogoCodigo, $faltantes),
                metadatos: array_merge(
                    ['tipo' => 'EVALUACION_ADMISIBILIDAD'],
                    $catalogoCodigo === static::CODIGO_ACT_OBSERVACION
                        ? ['detalle_observacion' => $detalleObservacion]
                        : [],
                    $forzarRechazo
                        ? ['motivo_rechazo' => self::DESCRIPCION_RECHAZO_FORZADO, 'rechazo_forzado' => true]
                        : [],
                ),
                ipOrigen: $ipOrigen,
            );

            if ($documentoActuado !== null) {
                // Adjunto general del actuado: requisito_id y finalidad quedan
                // en null; el PDF es recuperable desde el actuado (no solo en disco).
                $this->adjuntoService->guardarParaActuado($actuado, $documentoActuado, $operador);
            }

            $this->generarAvisoAlCiudadano($expediente, $actuado, $operador, $catalogoCodigo, $faltantes);

            $evaluaciones = $this->persistirChecklist(
                expediente: $expediente,
                operador: $operador,
                actuado: $actuado,
                requisitosActivos: $requisitosActivos,
                enviados: $enviados,
            );

            $this->persistirFormatoEmision($expediente, $actuado, $catalogoCodigo);

            // Un solo paso: el rechazo se envía directamente a la Encargada con
            // el mismo PDF del rechazo, sin exigir una segunda subida.
            if ($catalogoCodigo === static::CODIGO_ACT_RECHAZO) {
                $this->impugnacionService->remitirAutomaticamente(
                    expediente: $expediente,
                    emisor: $operador,
                    descripcion: $actuado->contenido['descripcion'] ?? null,
                    archivo: $documentoActuado,
                );
            }

            return [
                'actuado' => $actuado,
                'evaluaciones' => $evaluaciones,
                'resumen' => [
                    'resultado' => $catalogoCodigo,
                    'requisitos_cumplidos' => $evaluaciones->where('cumple', true)->count(),
                    'requisitos_faltantes' => $faltantes->count(),
                    'faltantes_criticos' => $faltantes->where('es_critico', true)->pluck('id')->values(),
                ],
            ];
        }, 3);
    }

    /**
     * Subsanación en tres tiempos (RN-03): el operador asignado registra la
     * presentación del interesado con el PDF de lo aportado. No-op de estado
     * (permanece en EN_SUBSANACION); el reloj de subsanación sigue vigente.
     *
     * @param  array<int, array{requisito_id: int, archivo: UploadedFile}>  $documentos
     */
    public function presentarSubsanacion(
        Expediente $expediente,
        Usuario $operador,
        array $documentos,
        ?string $descripcion = null,
        ?string $ipOrigen = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $operador, $documentos, $descripcion, $ipOrigen) {
            $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);
            $documentos = array_values($documentos);

            $this->verificarEnSubsanacion($expediente);

            $catalogoActuado = CatalogoActuado::where('codigo', static::CODIGO_ACT_PRESENTACION_SUBSANACION)->firstOrFail();

            $primero = $documentos[0];

            $actuado = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $catalogoActuado,
                emisor: $operador,
                descripcion: $descripcion ?: 'Subsanación presentada por el interesado y registrada por el operador asignado.',
                metadatos: [
                    'tipo' => 'SUBSANACION_PRESENTADA',
                    'requisitos' => collect($documentos)->pluck('requisito_id')->map(fn ($id) => (int) $id)->values()->all(),
                ],
                ipOrigen: $ipOrigen,
                adjunto: $primero['archivo'],
            );

            // El primer PDF ya quedó como adjunto general del actuado: se le
            // añade la vinculación a su requisito y el resto se persiste con
            // su propia vinculación (evita duplicar el archivo inicial).
            $actuado->adjuntos()->latest('id')->first()?->update([
                'requisito_id' => (int) $primero['requisito_id'],
                'finalidad' => AdjuntoService::FINALIDAD_SUBSANACION,
            ]);

            $this->guardarDocumentosEvaluacion(
                actuado: $actuado,
                operador: $operador,
                documentos: collect(array_slice($documentos, 1))
                    ->map(fn ($item) => [
                        'requisito_id' => (int) $item['requisito_id'],
                        'archivo' => $item['archivo'],
                        'finalidad' => AdjuntoService::FINALIDAD_SUBSANACION,
                    ])->all(),
            );

            return $actuado;
        }, 3);
    }

    /**
     * Subsanación en tres tiempos (RN-03/RN-08): el operador rechaza la
     * subsanación presentada. Cierra el reloj de subsanación, pasa a
     * RECHAZADO y abre IMPUGNACION_REMITIR (1 día hábil) para que el mismo
     * operador pueda remitir la impugnación.
     *
     * @param  array<int, array{requisito_id: int, archivo: UploadedFile}>  $documentos
     */
    public function rechazarSubsanacion(
        Expediente $expediente,
        Usuario $operador,
        array $documentos,
        ?string $motivo = null,
        ?string $ipOrigen = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $operador, $documentos, $motivo, $ipOrigen) {
            $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);
            $documentos = array_values($documentos);

            $this->verificarEnSubsanacion($expediente);
            $this->verificarPlazoSubsanacionResoluble($expediente);

            $motivo = trim((string) $motivo);
            if ($motivo === '') {
                $motivo = 'Rechazo de la subsanación registrado por el operador.';
            }

            $catalogoActuado = CatalogoActuado::where('codigo', static::CODIGO_ACT_RECHAZO_SUBSANACION)->firstOrFail();

            $primero = $documentos[0];

            $actuado = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $catalogoActuado,
                emisor: $operador,
                descripcion: $motivo,
                metadatos: [
                    'tipo' => 'SUBSANACION_RECHAZADA',
                    'motivo' => $motivo,
                    'requisitos' => collect($documentos)->pluck('requisito_id')->map(fn ($id) => (int) $id)->values()->all(),
                ],
                ipOrigen: $ipOrigen,
                adjunto: $primero['archivo'],
            );

            // El primer PDF ya quedó como adjunto general del actuado: se le
            // añade la vinculación a su requisito y el resto se persiste con
            // su propia vinculación (evita duplicar el archivo inicial).
            $actuado->adjuntos()->latest('id')->first()?->update([
                'requisito_id' => (int) $primero['requisito_id'],
                'finalidad' => AdjuntoService::FINALIDAD_SUBSANACION,
            ]);

            $this->guardarDocumentosEvaluacion(
                actuado: $actuado,
                operador: $operador,
                documentos: collect(array_slice($documentos, 1))
                    ->map(fn ($item) => [
                        'requisito_id' => (int) $item['requisito_id'],
                        'archivo' => $item['archivo'],
                        'finalidad' => AdjuntoService::FINALIDAD_SUBSANACION,
                    ])->all(),
            );

            $this->formatoRechazo->persistir($expediente, $actuado);

            // Un solo paso: el rechazo de la subsanación se envía directamente
            // a la Encargada reutilizando el PDF aportado, sin un segundo PDF.
            $this->impugnacionService->remitirAutomaticamente(
                expediente: $expediente,
                emisor: $operador,
                descripcion: $motivo,
                archivo: $primero['archivo'],
            );

            return $actuado;
        }, 3);
    }

    /**
     * El operador asignado acepta la(s) subsanación(es) presentadas por el
     * ciudadano. Cada PDF queda ligado a su requisito y el expediente pasa a
     * EN_PLANIFICACION con el reloj de 2 días.
     *
     * @param  array<int, array{requisito_id: int, archivo: UploadedFile}>  $documentos
     */
    public function aceptarSubsanacion(
        Expediente $expediente,
        Usuario $operador,
        array $documentos,
        ?string $descripcion = null,
        ?string $ipOrigen = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $operador, $documentos, $descripcion, $ipOrigen) {
            $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);
            $documentos = array_values($documentos);

            $this->verificarEnSubsanacion($expediente);

            $catalogoActuado = CatalogoActuado::where('codigo', static::CODIGO_ACT_ACEPTACION_SUBSANACION)->firstOrFail();

            $primero = $documentos[0];

            $actuado = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $catalogoActuado,
                emisor: $operador,
                descripcion: $descripcion ?: 'Subsanación presentada por el ciudadano, aceptada por el operador asignado.',
                metadatos: [
                    'tipo' => 'SUBSANACION_ACEPTADA',
                    'requisitos' => collect($documentos)->pluck('requisito_id')->map(fn ($id) => (int) $id)->values()->all(),
                ],
                ipOrigen: $ipOrigen,
                adjunto: $primero['archivo'],
            );

            // El primer PDF ya quedó como adjunto general del actuado: se le
            // añade la vinculación a su requisito y el resto se persiste con
            // su propia vinculación (evita duplicar el archivo inicial).
            $actuado->adjuntos()->latest('id')->first()?->update([
                'requisito_id' => (int) $primero['requisito_id'],
                'finalidad' => AdjuntoService::FINALIDAD_SUBSANACION,
            ]);

            $this->guardarDocumentosEvaluacion(
                actuado: $actuado,
                operador: $operador,
                documentos: collect(array_slice($documentos, 1))
                    ->map(fn ($item) => [
                        'requisito_id' => (int) $item['requisito_id'],
                        'archivo' => $item['archivo'],
                        'finalidad' => AdjuntoService::FINALIDAD_SUBSANACION,
                    ])->all(),
            );

            /** @var Adjunto|null $adjunto */
            $adjunto = $actuado->adjuntos()->latest('id')->first();

            $this->notificarEncargada(
                expediente: $expediente,
                actuado: $actuado,
                titulo: 'Subsanación aceptada',
                detalle: sprintf(
                    'El expediente %s subsanó los requisitos observados y pasó a planificación. Los PDF quedan disponibles para su revisión; no requiere su aprobación.',
                    $expediente->nured_code,
                ),
                categoria: 'subsanacion',
                adjunto: $adjunto,
            );

            return $actuado;
        }, 3);
    }

    private function verificarEstadoEnEvaluacion(Expediente $expediente): void
    {
        $estadoEvaluacion = CatalogoEstado::where('codigo', static::ESTADO_EN_EVALUACION)->firstOrFail();

        if ($expediente->estado_actual_id !== $estadoEvaluacion->id) {
            throw ValidationException::withMessages([
                'expediente' => 'El expediente no está en fase de evaluación de admisibilidad.',
            ]);
        }
    }

    private function verificarEnSubsanacion(Expediente $expediente): void
    {
        $estado = CatalogoEstado::where('codigo', static::ESTADO_EN_SUBSANACION)->firstOrFail();

        if ($expediente->estado_actual_id !== $estado->id) {
            throw ValidationException::withMessages([
                'expediente' => 'El expediente no está en fase de subsanación.',
            ]);
        }
    }

    /**
     * Condición de vencimiento para aceptar o rechazar la subsanación: si el
     * plazo ya venció (marca CRON o fecha límite superada), solo queda el
     * archivo por abandono; no se puede resolver. Sin plazo parametrizado
     * no hay vencimiento que validar.
     *
     * @throws ValidationException Cuando el plazo de subsanación ya venció.
     */
    private function verificarPlazoSubsanacionResoluble(Expediente $expediente): void
    {
        $plazo = Plazo::query()
            ->where('expediente_id', $expediente->id)
            ->where('tipo_plazo', 'SUBSANACION')
            ->whereIn('estado', ['VIGENTE', 'VENCIDO'])
            ->orderByDesc('id')
            ->first();

        if ($plazo === null) {
            return;
        }

        if ($plazo->estado === 'VENCIDO' || $plazo->fecha_limite->lt(today())) {
            throw ValidationException::withMessages([
                'plazo' => 'El plazo de subsanación ya venció; no se puede resolver la subsanación.',
            ]);
        }
    }

    /**
     * La evaluación de admisibilidad es única e inmutable: si el expediente
     * ya tiene un actuado de evaluación (admisión, observación o rechazo),
     * no se admite una segunda evaluación aunque el estado siga en
     * EN_EVALUACION (p. ej. con cambiar_fase=false). Solo se cuentan los
     * actuados de evaluación real (tipo EVALUACION_ADMISIBILIDAD): los
     * actuados de asignación que reutilizan el mismo catálogo no cuentan.
     */
    private function verificarSinEvaluacionPrevia(Expediente $expediente): void
    {
        $yaEvaluado = Actuado::query()
            ->where('expediente_id', $expediente->id)
            ->where('contenido->tipo', 'EVALUACION_ADMISIBILIDAD')
            ->whereHas('tipoActuado', fn ($query) => $query->whereIn('codigo', [
                static::CODIGO_ACT_ADMISION,
                static::CODIGO_ACT_OBSERVACION,
                static::CODIGO_ACT_RECHAZO,
            ]))
            ->exists();

        if ($yaEvaluado) {
            throw ValidationException::withMessages([
                'expediente' => 'La evaluación de admisibilidad ya fue registrada y no puede modificarse.',
            ]);
        }
    }

    private function indexarRequisitosEnviados(array $requisitos): array
    {
        $index = [];

        foreach ($requisitos as $item) {
            $index[(int) $item['requisito_id']] = (bool) $item['cumple'];
        }

        return $index;
    }

    private function validarCompletitud(array $enviados, $requisitosActivos): void
    {
        $activosIds = $requisitosActivos->pluck('id')->map(fn ($id) => (int) $id)->sort()->values();
        $enviadosIds = collect(array_keys($enviados))->sort()->values();

        if ($activosIds->diff($enviadosIds)->isNotEmpty() || $enviadosIds->diff($activosIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'requisitos' => 'Debe evaluar exactamente los requisitos activos del reglamento del expediente.',
            ]);
        }
    }

    private function resolverCatalogo($faltantes): string
    {
        if ($faltantes->isEmpty()) {
            return static::CODIGO_ACT_ADMISION;
        }

        $tieneCriticoFaltante = $faltantes->contains(fn ($req) => (bool) $req->es_critico);

        return $tieneCriticoFaltante
            ? static::CODIGO_ACT_RECHAZO
            : static::CODIGO_ACT_OBSERVACION;
    }

    private function resolverDescripcion(string $catalogoCodigo, $faltantes): string
    {
        $countFaltantes = $faltantes->count();

        return match ($catalogoCodigo) {
            static::CODIGO_ACT_ADMISION => 'Admisión: todos los requisitos de admisibilidad cumplidos.',
            static::CODIGO_ACT_OBSERVACION => "Observación: {$countFaltantes} requisito(s) no crítico(s) sin cumplir.",
            static::CODIGO_ACT_RECHAZO => "Rechazo: {$countFaltantes} requisito(s) crítico(s) ausente(s).",
            default => 'Evaluación de admisibilidad.',
        };
    }

    private function desactivarRelojesSiRechazo(string $catalogoCodigo, Expediente $expediente): void
    {
        if ($catalogoCodigo !== static::CODIGO_ACT_RECHAZO) {
            return;
        }

        Plazo::where('expediente_id', $expediente->id)
            ->whereIn('estado', ['VIGENTE', 'SUSPENDIDO'])
            ->update(['estado' => 'CERRADO']);
    }

    /**
     * Instantánea del formato entregado al interesado (observación o rechazo),
     * persistida en `formatos/{expediente_id}/` al momento de emitir el actuado.
     */
    private function persistirFormatoEmision(Expediente $expediente, Actuado $actuado, string $catalogoCodigo): void
    {
        match ($catalogoCodigo) {
            static::CODIGO_ACT_OBSERVACION => $this->formatoObservacion->persistir($expediente, $actuado),
            static::CODIGO_ACT_RECHAZO => $this->formatoRechazo->persistir($expediente, $actuado),
            default => null,
        };
    }

    private function persistirChecklist(
        Expediente $expediente,
        Usuario $operador,
        $actuado,
        $requisitosActivos,
        array $enviados,
    ): Collection {
        foreach ($requisitosActivos as $requisito) {
            EvaluacionAdmisibilidad::create([
                'expediente_id' => $expediente->id,
                'requisito_id' => $requisito->id,
                'cumple' => $enviados[$requisito->id] ?? false,
                'operador_id' => $operador->id,
                'actuado_id' => $actuado->id,
            ]);
        }

        return EvaluacionAdmisibilidad::query()
            ->with(['requisito', 'operador'])
            ->where('actuado_id', $actuado->id)
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<int, array{requisito_id: int, finalidad: string, archivo: UploadedFile}>  $documentos
     */
    private function guardarDocumentosEvaluacion(Actuado $actuado, Usuario $operador, array $documentos): void
    {
        foreach ($documentos as $documento) {
            $adjunto = $this->adjuntoService->guardarParaActuado($actuado, $documento['archivo'], $operador);

            $adjunto->update([
                'requisito_id' => (int) $documento['requisito_id'],
                'finalidad' => $documento['finalidad'],
            ]);
        }
    }

    /**
     * Genera el aviso PDF al ciudadano y lo deja como adjunto del actuado
     * de observación o rechazo. La Encargada recibe el mismo aviso para su
     * visto de revisado, sin bloquear al técnico.
     *
     * @param  Collection<int, CatalogoRequisito>  $faltantes
     */
    private function generarAvisoAlCiudadano(
        Expediente $expediente,
        Actuado $actuado,
        Usuario $operador,
        string $catalogoCodigo,
        $faltantes,
    ): void {
        if (! in_array($catalogoCodigo, [static::CODIGO_ACT_OBSERVACION, static::CODIGO_ACT_RECHAZO], true)) {
            return;
        }

        $esRechazo = $catalogoCodigo === static::CODIGO_ACT_RECHAZO;
        $titulo = $esRechazo ? 'Aviso de rechazo de admisibilidad' : 'Aviso de observación de admisibilidad';
        $plazo = Plazo::where('expediente_id', $expediente->id)
            ->where('actuado_disparador_id', $actuado->id)
            ->first();
        $accionPlazo = $plazo?->dias_habiles_otorgados > 0
            ? ($esRechazo
                ? "podrá interponer impugnación dentro de {$plazo->dias_habiles_otorgados} días hábiles desde la notificación."
                : "dispone de {$plazo->dias_habiles_otorgados} días hábiles para presentar la subsanación.")
            : ($plazo?->fecha_limite !== null
                ? ($esRechazo
                    ? 'podrá interponer impugnación hasta el '.$plazo->fecha_limite->format('d/m/Y').'.'
                    : 'deberá presentar la subsanación hasta el '.$plazo->fecha_limite->format('d/m/Y').'.')
                : ($esRechazo
                    ? 'la impugnación se regirá por la normativa aplicable.'
                    : 'la subsanación se regirá por la normativa aplicable.'));
        $detalle = $esRechazo
            ? "La documentación presentada no cumple requisitos de carácter crítico. Se emite el presente aviso y {$accionPlazo}"
            : "La documentación presentada requiere subsanación de requisitos no críticos. Se emite el presente aviso y {$accionPlazo}";

        $contenidoPdf = $this->documentoPdfService->renderizar('expedientes.aviso-admisibilidad-pdf', array_merge($this->documentoPdfService->datosInstitucionales(), [
            'expediente' => $expediente,
            'actuado' => $actuado,
            'titulo' => $titulo,
            'detalle' => $detalle,
            'requisitos' => $faltantes->pluck('descripcion')->filter()->values()->all(),
            'estado' => $esRechazo ? 'RECHAZADO' : 'OBSERVADO',
            'fechaLimite' => $plazo?->fecha_limite?->format('d/m/Y H:i'),
            'fechaEmision' => $actuado->fecha_hora?->format('d/m/Y H:i'),
            'logo' => $this->documentoPdfService->logoLoginBase64(),
            'qr' => null,
            'urlVerificacion' => '',
            'etiquetaTipoDocumento' => $titulo,
            'fechaDocumento' => $actuado->fecha_hora ?? now(),
        ]));

        $adjunto = $this->adjuntoService->guardarContenidoParaActuado(
            actuado: $actuado,
            contenido: $contenidoPdf,
            nombreOriginal: $esRechazo ? 'aviso-rechazo.pdf' : 'aviso-observacion.pdf',
            subidoPor: $operador,
        );

        $this->notificarEncargada(
            expediente: $expediente,
            actuado: $actuado,
            titulo: $titulo,
            detalle: sprintf(
                'El expediente %s tiene un aviso generado para el ciudadano. Solo se notifica a la Encargada para su visto de revisado; no requiere su aprobación.',
                $expediente->nured_code,
            ),
            categoria: $esRechazo ? 'rechazo' : 'observacion',
            adjunto: $adjunto,
        );
    }

    private function notificarEncargada(
        Expediente $expediente,
        Actuado $actuado,
        string $titulo,
        string $detalle,
        string $categoria,
        ?Adjunto $adjunto = null,
    ): void {
        $encargada = Usuario::query()
            ->where('activo', true)
            ->whereHas('rol', fn ($query) => $query->where('codigo', Rol::CODIGO_ENCARGADA))
            ->orderBy('id')
            ->first();

        if ($encargada === null) {
            return;
        }

        $encargada->notify(new AvisoParaRevision(
            expediente: $expediente,
            actuado: $actuado,
            titulo: $titulo,
            detalle: $detalle,
            categoria: $categoria,
            adjunto: $adjunto,
        ));
    }
}
