<?php

namespace App\Http\Controllers\Encargada;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarcarRevisadoRequest;
use App\Models\Actuado;
use App\Models\Expediente;
use App\Services\EvaluacionAdmisibilidadService;
use App\Services\ImpugnacionService;
use App\Services\PlanificacionService;
use App\Services\RecepcionBandejaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EncargadaSupervisionController extends Controller
{
    /**
     * Actuados de la bandeja de supervisión. Los resueltos son informativos;
     * la remisión de una impugnación pendiente sí requiere que la Encargada
     * la resuelva.
     *
     * @var array<string, string>
     */
    private const CATEGORIAS = [
        PlanificacionService::CODIGO_ACT_CRONOGRAMA => 'planificacion',
        PlanificacionService::CODIGO_ACT_MPA => 'planificacion',
        EvaluacionAdmisibilidadService::CODIGO_ACT_OBSERVACION => 'observacion',
        EvaluacionAdmisibilidadService::CODIGO_ACT_RECHAZO => 'rechazo',
        EvaluacionAdmisibilidadService::CODIGO_ACT_ACEPTACION_SUBSANACION => 'subsanacion',
        ImpugnacionService::CODIGO_ACT_REMITIR => 'impugnacion',
        ImpugnacionService::CODIGO_ACT_RATIFICA => 'impugnacion',
        ImpugnacionService::CODIGO_ACT_REVOCA => 'impugnacion',
    ];

    /**
     * Bandeja de supervisión agrupada por expediente: cada fila representa un
     * NUREJ y sus notificaciones se despliegan como detalle.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('bandejaSorteo', Expediente::class);

        $categoria = $request->query('categoria');
        if ($categoria === 'cronogramas') {
            $categoria = 'planificacion';
        }

        if ($categoria !== null && $categoria !== '' && ! in_array($categoria, array_values(self::CATEGORIAS), true)) {
            return $this->respuestaVacia();
        }

        $busqueda = trim((string) $request->query('q', ''));
        $codigos = ($categoria !== null && $categoria !== '')
            ? array_keys(self::CATEGORIAS, $categoria, true)
            : array_keys(self::CATEGORIAS);
        $unidadId = $request->user()->unidad_id;

        $aplicarFiltroActuados = function ($query) use ($codigos, $unidadId): void {
            $query->whereHas('tipoActuado', fn ($tipo) => $tipo->whereIn('codigo', $codigos))
                ->whereHas('usuario', fn ($usuario) => $usuario->where('unidad_id', $unidadId));
        };

        $query = Expediente::query()
            ->whereHas('actuados', $aplicarFiltroActuados);

        if ($busqueda !== '') {
            $query->where('nured_code', 'like', '%'.$busqueda.'%');
        }

        $expedientes = $query
            ->orderByDesc(
                Actuado::query()
                    ->select('fecha_hora')
                    ->whereColumn('actuados.expediente_id', 'expedientes.id')
                    ->whereHas('tipoActuado', fn ($tipo) => $tipo->whereIn('codigo', $codigos))
                    ->whereHas('usuario', fn ($usuario) => $usuario->where('unidad_id', $unidadId))
                    ->latest('fecha_hora')
                    ->limit(1)
            )
            ->with([
                'partesVigentes:id,expediente_id,nombre_completo',
                'estadoActual:id,codigo,nombre',
                'asignacionActiva.usuario:id,nombres,apellidos',
                'actuados' => function ($actuados) use ($aplicarFiltroActuados): void {
                    $aplicarFiltroActuados($actuados);
                    $actuados->with([
                        'tipoActuado:id,codigo',
                        'revisadoPor:id,nombres,apellidos',
                        'adjuntos:id,actuado_id,nombre_original',
                    ])->orderByDesc('fecha_hora');
                },
            ])
            ->paginate(15);

        $vistosBueno = Actuado::query()
            ->whereIn('expediente_id', $expedientes->pluck('id'))
            ->whereHas('tipoActuado', fn ($tipo) => $tipo->where('codigo', PlanificacionService::CODIGO_ACT_VISTO_BUENO))
            ->pluck('expediente_id')
            ->flip();

        $datos = $expedientes->getCollection()->map(function (Expediente $expediente) use ($request, $vistosBueno) {
            $usuarioAsignado = $expediente->asignacionActiva?->usuario;
            $partes = $expediente->partesVigentes
                ->pluck('nombre_completo')
                ->filter()
                ->implode(', ');

            $notificaciones = $expediente->actuados->map(function (Actuado $actuado) use ($expediente, $request, $vistosBueno) {
                $contenido = is_array($actuado->contenido) ? $actuado->contenido : [];
                $codigo = $actuado->tipoActuado?->codigo ?? '';
                $categoria = self::CATEGORIAS[$codigo] ?? 'informacion';
                $vistoBuenoDado = $vistosBueno->has($expediente->id);
                $esImpugnacionPendiente = $codigo === ImpugnacionService::CODIGO_ACT_REMITIR
                    && $expediente->estadoActual?->codigo === ImpugnacionService::ESTADO_EN_IMPUGNACION
                    && $expediente->asignacionActiva?->usuario_id === $request->user()->id;

                return [
                    'id' => $actuado->id,
                    'actuado_id' => $actuado->id,
                    'codigo' => $codigo,
                    'categoria' => $categoria,
                    'accion_pendiente' => $esImpugnacionPendiente
                        ? 'Resolver impugnación'
                        : $this->etiquetaAccion($categoria),
                    'requiere_accion' => $esImpugnacionPendiente,
                    'descripcion' => $contenido['descripcion'] ?? $expediente->resumen_hechos,
                    'fecha_hora' => optional($actuado->fecha_hora)->toIso8601String(),
                    'adjuntos' => $actuado->adjuntos->map(fn ($adjunto) => [
                        'id' => $adjunto->id,
                        'nombre' => $adjunto->nombre_original,
                        'url' => '/api/adjuntos/'.$adjunto->id.'/descargar?inline=1',
                        'url_descarga' => '/api/adjuntos/'.$adjunto->id.'/descargar',
                    ])->values()->all(),
                    'revisado' => $actuado->revisado_en !== null,
                    'revisado_por' => $actuado->revisadoPor
                        ? trim($actuado->revisadoPor->nombres.' '.$actuado->revisadoPor->apellidos)
                        : null,
                    'revisado_en' => optional($actuado->revisado_en)->toIso8601String(),
                    'puede_visto_bueno' => $codigo === PlanificacionService::CODIGO_ACT_MPA && ! $vistoBuenoDado,
                    'visto_bueno_dado' => $codigo === PlanificacionService::CODIGO_ACT_MPA && $vistoBuenoDado,
                ];
            })->values()->all();

            $tieneAccion = collect($notificaciones)->contains(fn (array $n) => $n['requiere_accion'] === true);
            $tieneRechazo = $expediente->estadoActual?->codigo === 'RECHAZADO'
                || collect($notificaciones)->contains(fn (array $n) => $n['categoria'] === 'rechazo');
            $tieneObservacion = collect($notificaciones)->contains(fn (array $n) => $n['categoria'] === 'observacion');

            if ($tieneAccion) {
                $prioridad = ['codigo' => 'accion', 'etiqueta' => 'Decisión pendiente'];
            } elseif ($tieneRechazo) {
                $prioridad = ['codigo' => 'rechazo', 'etiqueta' => 'Rechazado'];
            } elseif ($tieneObservacion) {
                $prioridad = ['codigo' => 'atencion', 'etiqueta' => 'Requiere atención'];
            } else {
                $prioridad = ['codigo' => 'informativo', 'etiqueta' => 'Al día'];
            }

            return [
                'expediente_id' => $expediente->id,
                'nurej' => $expediente->nured_code,
                'nurej_code' => $expediente->nured_code,
                'partes' => filled($partes) ? $partes : null,
                'descripcion' => $expediente->resumen_hechos,
                'prioridad' => $prioridad,
                'estado_actual' => $expediente->estadoActual
                    ? [
                        'codigo' => $expediente->estadoActual->codigo,
                        'nombre' => $expediente->estadoActual->nombre,
                    ]
                    : null,
                'asignado_a' => $usuarioAsignado
                    ? trim($usuarioAsignado->nombres.' '.$usuarioAsignado->apellidos)
                    : null,
                'recepcionado' => app(RecepcionBandejaService::class)->fueRecibido($expediente),
                'total_notificaciones' => count($notificaciones),
                'pendientes_accion' => collect($notificaciones)->where('requiere_accion', true)->count(),
                'notificaciones' => $notificaciones,
            ];
        })->values()->all();

        return response()->json([
            'data' => $datos,
            'meta' => [
                'total' => $expedientes->total(),
                'per_page' => $expedientes->perPage(),
                'current_page' => $expedientes->currentPage(),
                'last_page' => $expedientes->lastPage(),
            ],
            'links' => [
                'first' => $expedientes->url(1),
                'last' => $expedientes->url($expedientes->lastPage()),
                'prev' => $expedientes->previousPageUrl(),
                'next' => $expedientes->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Registra el visto de revisado. No cambia estados ni desbloquea nada.
     */
    public function marcarRevisado(MarcarRevisadoRequest $request): JsonResponse
    {
        $actuado = Actuado::with([
            'tipoActuado',
            'usuario',
            'expediente.estadoActual',
            'expediente.asignacionActiva',
        ])->findOrFail($request->validated('actuado_id'));

        $codigo = $actuado->tipoActuado?->codigo ?? '';
        if (! array_key_exists($codigo, self::CATEGORIAS)) {
            abort(404, 'El actuado no corresponde a la bandeja de supervisión.');
        }

        if ($actuado->usuario?->unidad_id !== $request->user()->unidad_id) {
            abort(403, 'El actuado pertenece a otra unidad.');
        }

        $expediente = $actuado->expediente;
        if ($codigo === ImpugnacionService::CODIGO_ACT_REMITIR
            && $expediente?->estadoActual?->codigo === ImpugnacionService::ESTADO_EN_IMPUGNACION
            && $expediente?->asignacionActiva?->usuario_id === $request->user()->id) {
            abort(422, 'Debe resolver la impugnación pendiente; no puede marcarla como revisada.');
        }

        $actuado->update([
            'revisado_por' => $request->user()->id,
            'revisado_en' => now(),
        ]);

        return response()->json([
            'actuado_id' => $actuado->id,
            'revisado' => true,
            'revisado_por' => trim($request->user()->nombres.' '.$request->user()->apellidos),
            'revisado_en' => optional($actuado->revisado_en)->toIso8601String(),
        ]);
    }

    private function etiquetaAccion(string $categoria): string
    {
        return match ($categoria) {
            'planificacion' => 'Planificación presentada',
            'observacion' => 'Aviso de observación (informativo)',
            'rechazo' => 'Aviso de rechazo (informativo)',
            'subsanacion' => 'Subsanación aceptada (informativa)',
            'impugnacion' => 'Impugnación resuelta (informativa)',
            default => 'Documento para revisado',
        };
    }

    private function respuestaVacia(): JsonResponse
    {
        return response()->json([
            'data' => [],
            'meta' => [
                'total' => 0,
                'per_page' => 15,
                'current_page' => 1,
                'last_page' => 1,
            ],
            'links' => [
                'first' => null,
                'last' => null,
                'prev' => null,
                'next' => null,
            ],
        ]);
    }
}
