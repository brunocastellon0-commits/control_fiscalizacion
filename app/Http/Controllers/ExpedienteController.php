<?php

namespace App\Http\Controllers;

use App\Http\Requests\DerivarNuredHijoRequest;
use App\Http\Requests\SortearExpedienteRequest;
use App\Http\Requests\SortearTodosRequest;
use App\Http\Requests\StoreExpedienteRequest;
use App\Http\Resources\AperturaVentanillaResource;
use App\Http\Resources\ExpedienteResource;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Services\ExpedienteService;
use App\Services\NuredHijoService;
use App\Services\RecepcionBandejaService;
use App\Services\TransferenciaUnidadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpedienteController extends Controller
{
    public function __construct(
        protected ExpedienteService $expedienteService,
        protected NuredHijoService $nuredHijoService,
        protected RecepcionBandejaService $recepcionBandejaService,
    ) {}

    public function index(): View
    {
        $this->authorize('operadorBandeja', Expediente::class);

        return view('expedientes.bandeja-operador');
    }

    /**
     * Apertura de causa (rol VENTANILLA). Crea el expediente, el NUREJ, las
     * partes y el actuado ACT_REGISTRO_DIGITALIZACION (con su adjunto).
     */
    public function store(StoreExpedienteRequest $request): JsonResponse
    {
        $expediente = $this->expedienteService->aperturaCausa(
            datos: $request->validated(),
            ventanilla: $request->user(),
            ipOrigen: $request->ip(),
            adjunto: $request->file('adjunto'),
        );

        return (new ExpedienteResource($expediente->load([
            'reglamento',
            'estadoActual',
            'creador',
            'asignacionActiva.usuario',
            'asignacionActiva.rol',
            'partesVigentes',
            'plazos',
        ])))->response()->setStatusCode(201);
    }

    /**
     * Bandeja de sorteo de la Encargada: expedientes pendientes de sorteo.
     */
    public function bandejaSorteo(Request $request): AnonymousResourceCollection
    {
        $this->authorize('bandejaSorteo', Expediente::class);

        $request->validate([
            'expediente' => ['nullable', 'integer', 'min:1'],
        ]);

        $estadoPendiente = CatalogoEstado::where('codigo', 'PENDIENTE_SORTEO')->firstOrFail();

        return ExpedienteResource::collection(
            Expediente::where('estado_actual_id', $estadoPendiente->id)
                ->when($request->filled('expediente'), fn ($query) => $query->whereKey($request->integer('expediente')))
                ->with($this->relacionesDetalle())
                ->orderBy('fecha_ingreso', 'desc')
                ->paginate(15),
        );
    }

    /**
     * Bandeja del operador: expedientes con asignación activa para el
     * usuario. Las causas en REMITIDO_UNIDAD_EXTERNA quedan fuera hasta su
     * recepción (RF-05 / CTR-05, B2.1); la asignación no se toca.
     */
    public function bandejaOperador(Request $request): AnonymousResourceCollection
    {
        $this->authorize('operadorBandeja', Expediente::class);

        return ExpedienteResource::collection(
            Expediente::whereHas('asignacionActiva', fn ($q) => $q->where('usuario_id', $request->user()->id))
                ->whereDoesntHave('estadoActual', fn ($q) => $q->where('codigo', TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA))
                ->with($this->relacionesDetalle())
                ->orderBy('fecha_ingreso', 'desc')
                ->paginate(15),
        );
    }

    /**
     * Historial de solo lectura de las causas aperturadas por la Ventanilla.
     */
    public function historialAperturas(Request $request): AnonymousResourceCollection
    {
        $this->authorize('historialAperturas', Expediente::class);

        return AperturaVentanillaResource::collection(
            Expediente::where('creado_por', $request->user()->id)
                ->with($this->relacionesHistorialVentanilla())
                ->orderBy('fecha_ingreso', 'desc')
                ->paginate(15),
        );
    }

    /**
     * Detalle de solo lectura de una causa aperturada por la Ventanilla.
     */
    public function detalleApertura(Expediente $expediente): AperturaVentanillaResource
    {
        $this->authorize('verDetalleApertura', $expediente);

        return new AperturaVentanillaResource(
            $expediente->load($this->relacionesHistorialVentanilla(detalle: true)),
        );
    }

    /**
     * Detalle de un expediente (RF-03: solo si hay asignación activa o es Encargada).
     *
     * La primera apertura por el funcionario asignado registra
     * ACT_RECEPCION_BANDEJA (idempotente; no-op de estado/plazos).
     */
    public function show(Request $request, Expediente $expediente): JsonResource
    {
        $this->authorize('view', $expediente);
        $recienRecepcionado = $this->recepcionBandejaService->registrarSiCorresponde($expediente, $request->user()) !== null;

        return (new ExpedienteResource($expediente->load($this->relacionesDetalle())))
            ->additional(['meta' => [
                'recepcion_registrada' => $recienRecepcionado,
                'paso_activo_inicial' => 'recepcion',
                ...ExpedienteResource::metadataWorkstation($request->user(), $expediente),
            ]]);
    }

    /**
     * Sorteo/enrutamiento ciego (rol ENCARGADA). Ejecuta el algoritmo
     * probabilístico y asigna al ganador emitiendo ACT_SORTEO_INICIAL.
     * La respuesta incluye `asignacion_activa.usuario` = funcionario ganador.
     */
    public function sortear(SortearExpedienteRequest $request, Expediente $expediente): JsonResponse
    {
        // B2.3: defensa en profundidad — el FormRequest solo chequea el rol;
        // la policy exige además usuario activo (estándar del sistema).
        $this->authorize('bandejaSorteo', Expediente::class);

        $this->expedienteService->ejecutarSorteo(
            expediente: $expediente,
            encargada: $request->user(),
            ipOrigen: $request->ip(),
        );

        return (new ExpedienteResource($expediente->fresh($this->relacionesDetalle())))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Sorteo en lote de todas las causas pendientes (rol ENCARGADA). Ejecuta
     * el sorteo probabilístico de forma transaccional e indivisible: o se
     * sortean todas o ninguna. Devuelve un resumen ligero con el ganador por
     * causa, sin cargar los recursos completos.
     */
    public function sortearTodos(SortearTodosRequest $request): JsonResponse
    {
        // B2.3: defensa en profundidad — el FormRequest solo chequea el rol;
        // la policy exige además usuario activo (estándar del sistema).
        $this->authorize('bandejaSorteo', Expediente::class);

        $resultados = $this->expedienteService->sortearTodas(
            encargada: $request->user(),
            ipOrigen: $request->ip(),
        );

        $resumen = array_map(function (array $resultado) {
            return [
                'expediente_id' => $resultado['expediente']->id,
                'nurej_code' => $resultado['expediente']->nured_code,
                'reglamento' => $resultado['expediente']->reglamento?->codigo,
                'ganador' => [
                    'id' => $resultado['ganador']->id,
                    'nombres' => $resultado['ganador']->nombres,
                    'apellidos' => $resultado['ganador']->apellidos,
                ],
            ];
        }, $resultados);

        return response()->json([
            'message' => count($resultados).' causa(s) sorteada(s) correctamente.',
            'total' => count($resultados),
            'resultados' => $resumen,
        ]);
    }

    /**
     * E9-S1 (RN-10): la Encargada deriva un NUREJ Hijo a partir de un
     * expediente padre. El hijo nace con la especialidad de destino
     * indicada (`via_destino`, validada contra la matriz de derivaciones)
     * y su reglamento correspondiente — no hereda la vía ni el
     * reglamento del padre — en PENDIENTE_SORTEO con su línea de tiempo
     * en cero: sin actuados, plazos ni asignaciones del padre. El padre
     * conserva su estado actual.
     */
    public function derivarNuredHijo(DerivarNuredHijoRequest $request, Expediente $expediente): JsonResponse
    {
        $hijo = $this->nuredHijoService->crearHijo(
            padre: $expediente,
            actor: $request->user(),
            motivo: $request->input('motivo') ?? '',
            viaDestino: $request->input('via_destino'),
            informeActuadoId: (int) $request->validated()['informe_actuado_id'],
            ipOrigen: $request->ip(),
        );

        return (new ExpedienteResource($hijo->load([
            'reglamento',
            'estadoActual',
            'creador',
            'partesVigentes',
        ])))->response()->setStatusCode(201);
    }

    /**
     * Relaciones a cargar con with() para evitar N+1 en el recurso de Ventanilla.
     *
     * @return array<int, string>
     */
    protected function relacionesHistorialVentanilla(bool $detalle = false): array
    {
        $relaciones = [
            'reglamento',
            'estadoActual',
            'asignacionActiva.usuario',
            'asignacionActiva.rol',
        ];

        if (! $detalle) {
            return $relaciones;
        }

        return array_merge($relaciones, [
            'partesVigentes',
        ]);
    }

    /**
     * Relaciones a cargar con with() para evitar N+1 en el recurso.
     *
     * @return array<int, string>
     */
    protected function relacionesDetalle(): array
    {
        return [
            'reglamento',
            'estadoActual.padre',
            'creador',
            'asignacionActiva.usuario',
            'asignacionActiva.rol',
            'partesVigentes',
            'plazos',
            'actuados.tipoActuado',
            'actuados.estadoAnterior',
            'actuados.estadoNuevo',
            'actuados.usuario',
            'actuados.adjuntos',
        ];
    }
}
