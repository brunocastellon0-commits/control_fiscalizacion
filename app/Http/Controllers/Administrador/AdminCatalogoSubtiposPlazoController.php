<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Models\CatalogoSubtipoPlazo;
use App\Models\CatalogoTipoPlazo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCatalogoSubtiposPlazoController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('gestionar', CatalogoTipoPlazo::class);

        $subtipos = CatalogoSubtipoPlazo::query()
            ->with('tipoPlazo:id,codigo,nombre')
            ->orderBy('tipo_plazo')->orderBy('orden')->orderBy('codigo')->get();

        return response()->json([
            'data' => $subtipos->map(fn (CatalogoSubtipoPlazo $subtipo): array => $this->formatear($subtipo)),
            'tipos_plazo' => CatalogoTipoPlazo::query()->activos()->orderBy('orden')->orderBy('codigo')->get(['codigo', 'nombre']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('gestionar', CatalogoTipoPlazo::class);

        $datos = $request->validate($this->rules());

        return response()->json([
            'message' => 'Subtipo de plazo creado.',
            'data' => $this->formatear(CatalogoSubtipoPlazo::create($datos)->load('tipoPlazo:id,codigo,nombre')),
        ], 201);
    }

    public function update(Request $request, CatalogoSubtipoPlazo $catalogoSubtipoPlazo): JsonResponse
    {
        $this->authorize('gestionar', CatalogoTipoPlazo::class);

        $datos = $request->validate($this->rules($catalogoSubtipoPlazo->id));
        if (array_key_exists('codigo', $datos) && $datos['codigo'] !== $catalogoSubtipoPlazo->codigo) {
            throw ValidationException::withMessages(['codigo' => 'El código técnico de un subtipo de plazo no puede modificarse.']);
        }
        unset($datos['codigo']);

        if (
            $catalogoSubtipoPlazo->es_naturaleza_expediente
            && array_key_exists('es_naturaleza_expediente', $datos)
            && ! $datos['es_naturaleza_expediente']
            && DB::table('expedientes')->where('naturaleza', $catalogoSubtipoPlazo->codigo)->exists()
        ) {
            throw ValidationException::withMessages([
                'es_naturaleza_expediente' => 'No se puede desvincular una naturaleza ya usada por expedientes; desactive el subtipo en su lugar.',
            ]);
        }

        if (array_key_exists('tipo_plazo', $datos) && $datos['tipo_plazo'] !== $catalogoSubtipoPlazo->tipo_plazo) {
            throw ValidationException::withMessages(['tipo_plazo' => 'El tipo de plazo de un subtipo no puede modificarse.']);
        }

        $catalogoSubtipoPlazo->update($datos);

        return response()->json([
            'message' => 'Subtipo de plazo actualizado.',
            'data' => $this->formatear($catalogoSubtipoPlazo->fresh('tipoPlazo:id,codigo,nombre')),
        ]);
    }

    public function destroy(CatalogoSubtipoPlazo $catalogoSubtipoPlazo): JsonResponse
    {
        $this->authorize('gestionar', CatalogoTipoPlazo::class);

        if ($catalogoSubtipoPlazo->esReferenciado()) {
            throw ValidationException::withMessages([
                'subtipo' => 'No se puede eliminar un subtipo referenciado; desactívelo en su lugar.',
            ]);
        }
        $catalogoSubtipoPlazo->delete();

        return response()->json(['message' => 'Subtipo de plazo eliminado.']);
    }

    private function rules(?int $ignoreId = null): array
    {
        $requerido = $ignoreId === null ? ['required'] : ['sometimes', 'required'];
        $opcional = $ignoreId === null ? [] : ['sometimes'];
        $unique = Rule::unique('catalogo_subtipos_plazo', 'codigo');
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'codigo' => [...$requerido, 'string', 'max:40', 'regex:/^[A-Z0-9_]+$/', $unique],
            'tipo_plazo' => [
                ...$requerido,
                'string',
                'max:30',
                Rule::exists('catalogo_tipos_plazo', 'codigo')->where('activo', true),
            ],
            'nombre' => [...$requerido, 'string', 'max:120'],
            'descripcion' => [...$opcional, 'nullable', 'string', 'max:65535'],
            'activo' => [...$opcional, 'boolean'],
            'es_naturaleza_expediente' => [...$opcional, 'boolean'],
            'orden' => [...$opcional, 'integer', 'min:0', 'max:65535'],
        ];
    }

    private function formatear(CatalogoSubtipoPlazo $subtipo): array
    {
        return [
            'id' => $subtipo->id,
            'codigo' => $subtipo->codigo,
            'tipo_plazo' => $subtipo->tipo_plazo,
            'tipo_plazo_nombre' => $subtipo->tipoPlazo?->nombre,
            'nombre' => $subtipo->nombre,
            'descripcion' => $subtipo->descripcion,
            'activo' => (bool) $subtipo->activo,
            'es_naturaleza_expediente' => (bool) $subtipo->es_naturaleza_expediente,
            'orden' => (int) $subtipo->orden,
            'referenciado' => $subtipo->esReferenciado(),
        ];
    }
}
