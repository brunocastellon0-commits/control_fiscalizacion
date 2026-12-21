<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Models\CatalogoEstado;
use App\Models\CatalogoTipoPlazo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCatalogoTiposPlazoController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('gestionar', CatalogoTipoPlazo::class);

        $tipos = CatalogoTipoPlazo::query()
            ->with('estado:id,codigo,nombre')
            ->withCount(['parametrosPlazo', 'catalogoActuados', 'plazos'])
            ->orderBy('orden')->orderBy('codigo')->get();

        return response()->json([
            'data' => $tipos->map(fn (CatalogoTipoPlazo $tipo): array => $this->formatear($tipo)),
            'estados' => CatalogoEstado::query()->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('gestionar', CatalogoTipoPlazo::class);

        $datos = $request->validate($this->rules());

        return response()->json([
            'message' => 'Tipo de plazo creado.',
            'data' => $this->formatear(CatalogoTipoPlazo::create($datos)->load('estado:id,codigo,nombre')),
        ], 201);
    }

    public function update(Request $request, CatalogoTipoPlazo $catalogoTipoPlazo): JsonResponse
    {
        $this->authorize('gestionar', CatalogoTipoPlazo::class);

        $datos = $request->validate($this->rules($catalogoTipoPlazo->id));
        if (array_key_exists('codigo', $datos) && $datos['codigo'] !== $catalogoTipoPlazo->codigo) {
            throw ValidationException::withMessages(['codigo' => 'El código técnico de un tipo de plazo no puede modificarse.']);
        }
        unset($datos['codigo']);

        $catalogoTipoPlazo->update($datos);

        return response()->json([
            'message' => 'Tipo de plazo actualizado.',
            'data' => $this->formatear($catalogoTipoPlazo->fresh('estado:id,codigo,nombre')),
        ]);
    }

    public function destroy(CatalogoTipoPlazo $catalogoTipoPlazo): JsonResponse
    {
        $this->authorize('gestionar', CatalogoTipoPlazo::class);

        if ($catalogoTipoPlazo->esReferenciado()) {
            throw ValidationException::withMessages([
                'tipo_plazo' => 'No se puede eliminar un tipo de plazo referenciado; desactívelo en su lugar.',
            ]);
        }
        $catalogoTipoPlazo->delete();

        return response()->json(['message' => 'Tipo de plazo eliminado.']);
    }

    private function rules(?int $ignoreId = null): array
    {
        $requerido = $ignoreId === null ? ['required'] : ['sometimes', 'required'];
        $opcional = $ignoreId === null ? [] : ['sometimes'];
        $unique = Rule::unique('catalogo_tipos_plazo', 'codigo');
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'codigo' => [...$requerido, 'string', 'max:30', 'regex:/^[A-Z0-9_]+$/', $unique],
            'nombre' => [...$requerido, 'string', 'max:120'],
            'estado_id' => [...$opcional, 'nullable', 'integer', 'exists:catalogo_estados,id'],
            'descripcion' => [...$opcional, 'nullable', 'string', 'max:65535'],
            'activo' => [...$opcional, 'boolean'],
            'orden' => [...$opcional, 'integer', 'min:0', 'max:65535'],
        ];
    }

    private function formatear(CatalogoTipoPlazo $tipo): array
    {
        return [
            'id' => $tipo->id,
            'codigo' => $tipo->codigo,
            'nombre' => $tipo->nombre,
            'estado_id' => $tipo->estado_id,
            'estado' => $tipo->estado ? ['id' => $tipo->estado->id, 'codigo' => $tipo->estado->codigo, 'nombre' => $tipo->estado->nombre] : null,
            'descripcion' => $tipo->descripcion,
            'activo' => (bool) $tipo->activo,
            'orden' => (int) $tipo->orden,
            'referenciado' => ($tipo->parametros_plazo_count ?? 0) > 0
                || ($tipo->catalogo_actuados_count ?? 0) > 0
                || ($tipo->plazos_count ?? 0) > 0,
        ];
    }
}
