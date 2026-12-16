<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReglamentoRequest;
use App\Http\Requests\UpdateReglamentoRequest;
use App\Models\Reglamento;
use App\Models\ReglamentoAuditoria;
use App\Models\Rol;
use App\Services\ReglamentoAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminReglamentosController extends Controller
{
    public function __construct(private readonly ReglamentoAdminService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);

        $query = Reglamento::query()
            ->with(['rolSorteo:id,codigo,nombre'])
            ->withCount(['catalogoRequisitos', 'parametrosPlazo', 'catalogoActuados', 'expedientes'])
            ->orderByDesc('id');

        if ($request->filled('buscar')) {
            $buscar = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($buscar): void {
                $q->where('codigo', 'like', '%'.$buscar.'%')
                    ->orWhere('nombre', 'like', '%'.$buscar.'%');
            });
        }
        if ($request->filled('estado_publicacion')) {
            $query->where('estado_publicacion', $request->string('estado_publicacion')->toString());
        }

        $reglamentos = $query->get()->map(fn (Reglamento $r) => $this->formatear($r));

        return response()->json([
            'data' => $reglamentos,
            'roles_sorteo' => Rol::query()->whereIn('codigo', [Rol::CODIGO_TECNICO, Rol::CODIGO_AUD_JURIDICO, Rol::CODIGO_AUD_FINANCIERO])->orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'estados_publicacion' => Reglamento::ESTADOS_PUBLICACION,
        ]);
    }

    public function show(Request $request, Reglamento $reglamento): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $reglamento->load(['rolSorteo:id,codigo,nombre', 'publicadoPor:id,nombres,apellidos', 'documentoSubidoPor:id,nombres,apellidos'])
            ->loadCount(['catalogoRequisitos', 'parametrosPlazo', 'catalogoActuados', 'expedientes']);

        $auditorias = ReglamentoAuditoria::query()
            ->where('reglamento_id', $reglamento->id)
            ->with('usuario:id,nombres,apellidos')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (ReglamentoAuditoria $a) => [
                'id' => $a->id,
                'accion' => $a->accion,
                'estado_anterior' => $a->estado_anterior,
                'estado_nuevo' => $a->estado_nuevo,
                'usuario' => $a->usuario ? $a->usuario->nombres.' '.$a->usuario->apellidos : null,
                'documento_nombre_original' => $a->documento_nombre_original,
                'documento_sha256' => $a->documento_sha256,
                'created_at' => optional($a->created_at)->format('Y-m-d H:i:s'),
            ]);

        return response()->json([
            'data' => $this->formatear($reglamento),
            'auditorias' => $auditorias,
        ]);
    }

    public function store(StoreReglamentoRequest $request): JsonResponse
    {
        $reglamento = $this->service->crear($request->validated(), $request->file('documento'), $request->user(), $request->ip());

        return response()->json(['message' => 'Reglamento creado en borrador.', 'data' => $this->formatear($reglamento)], 201);
    }

    public function update(UpdateReglamentoRequest $request, Reglamento $reglamento): JsonResponse
    {
        $reglamento = $this->service->actualizar($reglamento, $request->validated(), $request->file('documento'), $request->user(), $request->ip());

        return response()->json(['message' => 'Reglamento actualizado.', 'data' => $this->formatear($reglamento)]);
    }

    public function publicar(Request $request, Reglamento $reglamento): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $reglamento = $this->service->publicar($reglamento, $request->user(), $request->ip());

        return response()->json(['message' => 'Reglamento publicado.', 'data' => $this->formatear($reglamento)]);
    }

    public function marcarHistorico(Request $request, Reglamento $reglamento): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $reglamento = $this->service->marcarHistorico($reglamento, $request->user(), $request->ip());

        return response()->json(['message' => 'Reglamento marcado como histórico.', 'data' => $this->formatear($reglamento)]);
    }

    public function marcarVigente(Request $request, Reglamento $reglamento): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $reglamento = $this->service->marcarVigente($reglamento, $request->user(), $request->ip());

        return response()->json(['message' => 'Reglamento marcado como vigente.', 'data' => $this->formatear($reglamento)]);
    }

    public function nuevaVersion(Request $request, Reglamento $reglamento): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $datos = $request->validate([
            'version' => ['required', 'string', 'max:20'],
            'nombre' => ['nullable', 'string', 'max:150'],
            'vigente_desde' => ['required', 'date'],
            'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'],
        ]);
        $nueva = $this->service->crearNuevaVersion($reglamento, $datos, $request->user(), $request->ip());

        return response()->json(['message' => 'Nueva versión creada en borrador.', 'data' => $this->formatear($nueva)], 201);
    }

    public function subirDocumento(Request $request, Reglamento $reglamento): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $request->validate(['documento' => ['required', 'file', 'mimes:pdf', 'max:20480']]);
        $reglamento = $this->service->subirDocumento($reglamento, $request->file('documento'), $request->user(), $request->ip());

        return response()->json(['message' => 'Documento normativo actualizado.', 'data' => $this->formatear($reglamento)]);
    }

    public function descargarDocumento(Request $request, Reglamento $reglamento)
    {
        $this->authorize('gestionar', Reglamento::class);
        abort_if(blank($reglamento->documento_path) || ! Storage::disk(ReglamentoAdminService::DISCO)->exists($reglamento->documento_path), 404, 'El documento no está disponible.');
        $nombre = $reglamento->documento_nombre_original ?: ('reglamento-'.$reglamento->codigo.'-v'.$reglamento->version.'.pdf');

        return Storage::disk(ReglamentoAdminService::DISCO)->download($reglamento->documento_path, $nombre);
    }

    private function formatear(Reglamento $reglamento): array
    {
        return [
            'id' => $reglamento->id,
            'codigo' => $reglamento->codigo,
            'nombre' => $reglamento->nombre,
            'version' => $reglamento->version,
            'vigente_desde' => optional($reglamento->vigente_desde)->toDateString(),
            'vigente_hasta' => optional($reglamento->vigente_hasta)->toDateString(),
            'activo' => (bool) $reglamento->activo,
            'estado_publicacion' => $reglamento->estado_publicacion,
            'es_vigente_efectivo' => $reglamento->esElegibleParaApertura(),
            'esta_congelado' => $reglamento->estaCongelado(),
            'rol_sorteo' => $reglamento->rolSorteo ? ['id' => $reglamento->rolSorteo->id, 'codigo' => $reglamento->rolSorteo->codigo, 'nombre' => $reglamento->rolSorteo->nombre] : null,
            'documento' => $reglamento->documento_path ? [
                'nombre_original' => $reglamento->documento_nombre_original,
                'mime' => $reglamento->documento_mime,
                'tamano_bytes' => $reglamento->documento_tamano_bytes,
                'sha256' => $reglamento->documento_sha256,
                'subido_at' => optional($reglamento->documento_subido_at)->format('Y-m-d H:i:s'),
            ] : null,
            'conteos' => [
                'requisitos' => (int) ($reglamento->catalogo_requisitos_count ?? 0),
                'parametros_plazo' => (int) ($reglamento->parametros_plazo_count ?? 0),
                'actuados' => (int) ($reglamento->catalogo_actuados_count ?? 0),
                'expedientes' => (int) ($reglamento->expedientes_count ?? 0),
            ],
        ];
    }
}
