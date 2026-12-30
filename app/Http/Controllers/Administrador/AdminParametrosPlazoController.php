<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Models\CatalogoSubtipoPlazo;
use App\Models\CatalogoTipoPlazo;
use App\Models\ParametroPlazo;
use App\Models\Reglamento;
use App\Services\ReglamentoAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminParametrosPlazoController extends Controller
{
    public function __construct(private readonly ReglamentoAdminService $reglamentoAdminService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);

        $query = ParametroPlazo::query()->with(['reglamento:id,codigo,nombre,version,estado_publicacion', 'catalogoTipoPlazo:codigo,nombre'])->orderBy('reglamento_id')->orderBy('tipo_plazo')->orderBy('subtipo');
        if ($request->filled('reglamento_id')) {
            $query->where('reglamento_id', (int) $request->input('reglamento_id'));
        }

        return response()->json([
            'data' => $query->get()->map(fn (ParametroPlazo $p) => $this->formatear($p)),
            'reglamentos' => Reglamento::query()->orderByDesc('id')->get(['id', 'codigo', 'nombre', 'version', 'estado_publicacion', 'activo']),
            'tipos_plazo' => CatalogoTipoPlazo::query()
                ->activos()->orderBy('orden')->orderBy('codigo')
                ->get(['codigo', 'nombre'])
                ->map(fn (CatalogoTipoPlazo $tipo): array => ['codigo' => $tipo->codigo, 'nombre' => $tipo->nombre])
                ->all(),
            'subtipos_por_tipo' => CatalogoSubtipoPlazo::opcionesPorTipo(),
            'modos_calculo' => ParametroPlazo::MODOS,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $datos = $this->validar($request);
        $reglamento = Reglamento::findOrFail($datos['reglamento_id']);
        $this->reglamentoAdminService->assertEditableConfig($reglamento);
        $this->assertUnico($datos);

        $parametro = ParametroPlazo::create($datos);

        return response()->json(['message' => 'Parámetro de plazo creado.', 'data' => $this->formatear($parametro->load('reglamento:id,codigo,nombre,version,estado_publicacion'))], 201);
    }

    public function update(Request $request, ParametroPlazo $parametroPlazo): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $datos = $this->validar($request, $parametroPlazo->id);
        $reglamento = Reglamento::findOrFail($datos['reglamento_id']);
        $this->reglamentoAdminService->assertEditableConfig($reglamento);
        if ($parametroPlazo->reglamento_id !== (int) $datos['reglamento_id']) {
            // mover entre reglamentos no permitido si alguno congelado
            $origen = Reglamento::find($parametroPlazo->reglamento_id);
            if ($origen) {
                $this->reglamentoAdminService->assertEditableConfig($origen);
            }
        }
        $this->assertUnico($datos, $parametroPlazo->id);

        if ($parametroPlazo->plazos()->exists()) {
            // no cambiar semántica de parámetro ya usado: solo permitir activar/desactivar/base_legal
            $parametroPlazo->update([
                'base_legal' => $datos['base_legal'] ?? null,
                'activo' => $datos['activo'] ?? $parametroPlazo->activo,
            ]);

            return response()->json(['message' => 'Parámetro ya usado en plazos: solo se actualizó base legal/activo (conservando integridad histórica).', 'data' => $this->formatear($parametroPlazo->fresh('reglamento:id,codigo,nombre,version,estado_publicacion'))]);
        }

        $parametroPlazo->update($datos);

        return response()->json(['message' => 'Parámetro de plazo actualizado.', 'data' => $this->formatear($parametroPlazo->fresh('reglamento:id,codigo,nombre,version,estado_publicacion'))]);
    }

    public function destroy(Request $request, ParametroPlazo $parametroPlazo): JsonResponse
    {
        $this->authorize('gestionar', Reglamento::class);
        $reglamento = $parametroPlazo->reglamento;
        if ($reglamento) {
            $this->reglamentoAdminService->assertEditableConfig($reglamento);
        }
        if ($parametroPlazo->plazos()->exists()) {
            $parametroPlazo->update(['activo' => false]);

            return response()->json(['message' => 'Parámetro referenciado por plazos: se desactivó en lugar de eliminar.', 'data' => $this->formatear($parametroPlazo->fresh('reglamento:id,codigo,nombre,version,estado_publicacion'))]);
        }
        $parametroPlazo->delete();

        return response()->json(['message' => 'Parámetro de plazo eliminado.']);
    }

    private function validar(Request $request, ?int $ignoreId = null): array
    {
        $datos = $request->validate([
            'reglamento_id' => ['required', 'integer', 'exists:reglamentos,id'],
            'tipo_plazo' => ['required', 'string', CatalogoTipoPlazo::ruleActivo()],
            'subtipo' => [
                'nullable',
                'string',
                'max:40',
                Rule::exists('catalogo_subtipos_plazo', 'codigo')
                    ->where('tipo_plazo', $request->input('tipo_plazo'))
                    ->where('activo', true),
            ],
            'modo_calculo' => ['required', 'string', Rule::in(ParametroPlazo::MODOS)],
            'dias_habiles' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'base_legal' => ['nullable', 'string', 'max:150'],
            'config' => ['nullable', 'array'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $subtiposActivos = CatalogoSubtipoPlazo::query()
            ->activos()
            ->where('tipo_plazo', $datos['tipo_plazo'])
            ->pluck('codigo')->all();

        if ($subtiposActivos !== [] && empty($datos['subtipo'])) {
            throw ValidationException::withMessages(['subtipo' => 'Este tipo de plazo requiere seleccionar un subtipo del catálogo.']);
        }
        if ($subtiposActivos === [] && ! empty($datos['subtipo'])) {
            throw ValidationException::withMessages(['subtipo' => 'Este tipo de plazo no admite subtipo.']);
        }

        if (($datos['modo_calculo'] ?? null) === ParametroPlazo::MODO_DIAS_HABILES && empty($datos['dias_habiles'])) {
            throw ValidationException::withMessages(['dias_habiles' => 'Los días hábiles son obligatorios cuando el modo de cálculo es por días hábiles.']);
        }
        if (($datos['modo_calculo'] ?? null) === ParametroPlazo::MODO_FECHA_MPA) {
            $datos['dias_habiles'] = $datos['dias_habiles'] ?? null; // informativo opcional
        }

        return $datos;
    }

    private function assertUnico(array $datos, ?int $ignoreId = null): void
    {
        $q = ParametroPlazo::query()
            ->where('reglamento_id', $datos['reglamento_id'])
            ->where('tipo_plazo', $datos['tipo_plazo'])
            ->where(function ($qq) use ($datos): void {
                if (($datos['subtipo'] ?? null) === null || $datos['subtipo'] === '') {
                    $qq->whereNull('subtipo');
                } else {
                    $qq->where('subtipo', $datos['subtipo']);
                }
            });
        if ($ignoreId) {
            $q->whereKeyNot($ignoreId);
        }
        if ($q->exists()) {
            throw ValidationException::withMessages(['tipo_plazo' => 'Ya existe un parámetro para este reglamento, tipo de plazo y subtipo.']);
        }
    }

    private function formatear(ParametroPlazo $p): array
    {
        $p->loadMissing('catalogoTipoPlazo:codigo,nombre');

        return [
            'id' => $p->id,
            'reglamento_id' => $p->reglamento_id,
            'reglamento' => $p->reglamento ? ['id' => $p->reglamento->id, 'codigo' => $p->reglamento->codigo, 'nombre' => $p->reglamento->nombre, 'version' => $p->reglamento->version, 'estado_publicacion' => $p->reglamento->estado_publicacion] : null,
            'tipo_plazo' => $p->tipo_plazo,
            'tipo_plazo_nombre' => $p->catalogoTipoPlazo?->nombre,
            'subtipo' => $p->subtipo,
            'modo_calculo' => $p->modo_calculo ?? ParametroPlazo::MODO_DIAS_HABILES,
            'dias_habiles' => $p->dias_habiles,
            'base_legal' => $p->base_legal,
            'config' => $p->config,
            'activo' => (bool) $p->activo,
        ];
    }
}
