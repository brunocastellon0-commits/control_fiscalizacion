<?php

namespace App\Http\Controllers;

use App\Http\Requests\AceptarSubsanacionRequest;
use App\Http\Requests\PresentarSubsanacionRequest;
use App\Http\Requests\RechazarSubsanacionRequest;
use App\Http\Requests\StoreEvaluacionAdmisibilidadRequest;
use App\Http\Resources\CatalogoRequisitoResource;
use App\Http\Resources\EvaluacionAdmisibilidadResource;
use App\Models\CatalogoRequisito;
use App\Models\EvaluacionAdmisibilidad;
use App\Models\Expediente;
use App\Services\EvaluacionAdmisibilidadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EvaluacionAdmisibilidadController extends Controller
{
    public function __construct(
        protected EvaluacionAdmisibilidadService $evaluacionService,
    ) {}

    /**
     * Catálogo dinámico de requisitos activos del reglamento del expediente
     * para armar el checklist de evaluación (RF-04). Autorizado por RF-03.
     */
    public function requisitos(Expediente $expediente): AnonymousResourceCollection
    {
        $this->authorize('view', $expediente);

        $evaluaciones = EvaluacionAdmisibilidad::where('expediente_id', $expediente->id)
            ->orderBy('id')
            ->get()
            ->keyBy('requisito_id');

        $requisitos = CatalogoRequisito::where('reglamento_id', $expediente->reglamento_id)
            ->where('activo', true)
            ->with('reglamento')
            ->orderBy('orden')
            ->get()
            ->map(function (CatalogoRequisito $requisito) use ($evaluaciones): CatalogoRequisito {
                $evaluacion = $evaluaciones->get($requisito->id);

                $requisito->setAttribute(
                    'cumple',
                    $evaluacion !== null ? (bool) $evaluacion->cumple : null,
                );

                return $requisito;
            });

        return CatalogoRequisitoResource::collection($requisitos);
    }

    /**
     * Evalúa la admisibilidad del expediente: persiste el checklist inmutable,
     * ejecuta el motor de reglas (admisión/observación/rechazo) y transiciona
     * el estado. Autorizado por RF-03.
     */
    public function store(StoreEvaluacionAdmisibilidadRequest $request, Expediente $expediente): JsonResponse
    {
        $resultado = $this->evaluacionService->evaluar(
            expediente: $expediente,
            operador: $request->user(),
            requisitos: $request->validated('requisitos'),
            ipOrigen: $request->ip(),
            detalleObservacion: $request->validated('detalle_observacion'),
            documentoActuado: $request->file('documento_actuado'),
            forzarRechazo: (bool) $request->boolean('forzar_rechazo'),
        );

        return response()->json([
            'actuado_id' => $resultado['actuado']->id,
            'resumen' => $resultado['resumen'],
            'evaluaciones' => EvaluacionAdmisibilidadResource::collection(
                $resultado['evaluaciones'],
            ),
        ], 201);
    }

    /**
     * Subsanación en tres tiempos (RN-03): el técnico asignado registra la
     * presentación del interesado; el expediente permanece en EN_SUBSANACION.
     * Autorizado por RF-03.
     */
    public function presentarSubsanacion(PresentarSubsanacionRequest $request, Expediente $expediente): JsonResponse
    {
        $documentos = collect($request->validated('documentos'))
            ->map(fn ($item) => [
                'requisito_id' => (int) $item['requisito_id'],
                'archivo' => $item['archivo'],
            ])->all();

        $actuado = $this->evaluacionService->presentarSubsanacion(
            expediente: $expediente,
            operador: $request->user(),
            documentos: $documentos,
            descripcion: $request->validated('descripcion'),
            ipOrigen: $request->ip(),
        );

        return response()->json([
            'actuado_id' => $actuado->id,
            'mensaje' => 'Subsanación presentada registrada.',
        ], 201);
    }

    /**
     * El técnico asignado registra la subsanación presentada por el ciudadano
     * y la acepta: el PDF queda ligado al requisito observado y el expediente
     * pasa a planificación. Autorizado por RF-03.
     */
    public function aceptarSubsanacion(AceptarSubsanacionRequest $request, Expediente $expediente): JsonResponse
    {
        $documentos = collect($request->validated('documentos'))
            ->map(fn ($item) => [
                'requisito_id' => (int) $item['requisito_id'],
                'archivo' => $item['archivo'],
            ])->all();

        $actuado = $this->evaluacionService->aceptarSubsanacion(
            expediente: $expediente,
            operador: $request->user(),
            documentos: $documentos,
            descripcion: $request->validated('descripcion'),
            ipOrigen: $request->ip(),
        );

        return response()->json([
            'actuado_id' => $actuado->id,
            'mensaje' => 'Subsanación registrada y aceptada.',
        ], 201);
    }

    /**
     * Subsanación en tres tiempos (RN-03/RN-08): el técnico asignado rechaza
     * la subsanación; el expediente se remite automáticamente a la Encargada
     * (EN_IMPUGNACION) reutilizando el PDF aportado. Autorizado por RF-03.
     */
    public function rechazarSubsanacion(RechazarSubsanacionRequest $request, Expediente $expediente): JsonResponse
    {
        $documentos = collect($request->validated('documentos'))
            ->map(fn ($item) => [
                'requisito_id' => (int) $item['requisito_id'],
                'archivo' => $item['archivo'],
            ])->all();

        $actuado = $this->evaluacionService->rechazarSubsanacion(
            expediente: $expediente,
            operador: $request->user(),
            documentos: $documentos,
            motivo: $request->validated('motivo'),
            ipOrigen: $request->ip(),
        );

        return response()->json([
            'actuado_id' => $actuado->id,
            'mensaje' => 'Subsanación rechazada y enviada a la Encargada de la unidad.',
        ], 201);
    }
}
