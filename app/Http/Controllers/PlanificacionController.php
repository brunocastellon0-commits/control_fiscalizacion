<?php

namespace App\Http\Controllers;

use App\Http\Requests\DevolverPlanificacionRequest;
use App\Http\Requests\StorePlanificacionRequest;
use App\Http\Requests\VistoBuenoPlanificacionRequest;
use App\Http\Resources\ActuadoResource;
use App\Models\Actuado;
use App\Models\Expediente;
use App\Services\PlanificacionService;
use Illuminate\Http\JsonResponse;

class PlanificacionController extends Controller
{
    public function __construct(
        protected PlanificacionService $planificacionService,
    ) {}

    /**
     * US-2.4: carga el Cronograma (AC022) o el MPA (AC054/055), deja el
     * expediente en EJECUCION con la bandeja del operador y solo notifica a
     * la Encargada para su revisión de control.
     */
    public function store(StorePlanificacionRequest $request, Expediente $expediente): JsonResponse
    {
        $actuado = $this->planificacionService->cargarPlanificacion(
            expediente: $expediente,
            emisor: $request->user(),
            descripcion: $request->input('descripcion') ?? '',
            fechaLimitePropuesta: $request->input('fecha_limite_propuesta'),
            adjunto: $request->file('adjunto'),
            diasHabilesPropuestos: $request->integer('dias_habiles_propuestos') ?: null,
        );

        return (new ActuadoResource($this->cargarRelaciones($actuado)))->response()->setStatusCode(201);
    }

    /**
     * US-2.4: la Encargada registra el Visto Bueno del MPA sin cambiar el
     * estado procesal, la bandeja ni el reloj de ejecución.
     */
    public function vistoBueno(VistoBuenoPlanificacionRequest $request, Expediente $expediente): JsonResponse
    {
        $actuado = $this->planificacionService->aprobarVistoBueno(
            expediente: $expediente,
            encargada: $request->user(),
            descripcion: $request->input('descripcion') ?? '',
            adjunto: $request->file('adjunto'),
        );

        return (new ActuadoResource($this->cargarRelaciones($actuado)))->response()->setStatusCode(201);
    }

    /**
     * US-2.5: la Encargada devuelve la planificación con observaciones; el
     * expediente retrocede a EN_PLANIFICACION y se reabre su plazo para el
     * operador original.
     */
    public function devolver(DevolverPlanificacionRequest $request, Expediente $expediente): JsonResponse
    {
        $actuado = $this->planificacionService->devolverPlanificacion(
            expediente: $expediente,
            encargada: $request->user(),
            justificacion: $request->input('justificacion') ?? '',
            adjunto: $request->file('adjunto'),
        );

        return (new ActuadoResource($this->cargarRelaciones($actuado)))->response()->setStatusCode(201);
    }

    /**
     * Relaciones eager-loaded para la representación del actuado emitido.
     */
    protected function cargarRelaciones(Actuado $actuado): Actuado
    {
        return $actuado->load([
            'tipoActuado',
            'estadoAnterior',
            'estadoNuevo',
            'usuario',
            'adjuntos',
        ]);
    }
}
