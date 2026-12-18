<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Models\Actuado;
use App\Models\CatalogoEstado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCatalogoEstadosController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('gestionar', CatalogoEstado::class);

        $query = CatalogoEstado::query()->with('padre:id,codigo,nombre')->orderBy('codigo');
        if ($request->filled('buscar')) {
            $buscar = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($buscar): void {
                $q->where('codigo', 'like', '%'.$buscar.'%')->orWhere('nombre', 'like', '%'.$buscar.'%');
            });
        }
        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        return response()->json([
            'data' => $query->get()->map(fn (CatalogoEstado $e) => $this->formatear($e)),
            'padres' => CatalogoEstado::query()->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('gestionar', CatalogoEstado::class);
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_]+$/', 'unique:catalogo_estados,codigo'],
            'nombre' => ['required', 'string', 'max:120'],
            'estado_padre_id' => ['nullable', 'integer', 'exists:catalogo_estados,id'],
            'es_final' => ['sometimes', 'boolean'],
            'activo' => ['sometimes', 'boolean'],
            'es_critico' => ['sometimes', 'boolean'],
        ]);
        if (($datos['es_critico'] ?? false) && ! ($datos['activo'] ?? true)) {
            throw ValidationException::withMessages(['activo' => 'No se puede crear un estado crítico inactivo.']);
        }
        $estado = CatalogoEstado::create($datos);

        return response()->json(['message' => 'Estado creado.', 'data' => $this->formatear($estado->load('padre'))], 201);
    }

    public function update(Request $request, CatalogoEstado $catalogoEstado): JsonResponse
    {
        $this->authorize('gestionar', CatalogoEstado::class);
        $datos = $request->validate([
            'codigo' => ['sometimes', 'required', 'string', 'max:40', 'regex:/^[A-Z0-9_]+$/', Rule::unique('catalogo_estados', 'codigo')->ignore($catalogoEstado->id)],
            'nombre' => ['required', 'string', 'max:120'],
            'estado_padre_id' => ['nullable', 'integer', 'exists:catalogo_estados,id'],
            'es_final' => ['sometimes', 'boolean'],
            'activo' => ['sometimes', 'boolean'],
            'es_critico' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('codigo', $datos) && $datos['codigo'] !== $catalogoEstado->codigo) {
            throw ValidationException::withMessages(['codigo' => 'El código técnico de un estado no puede modificarse.']);
        }
        unset($datos['codigo']);

        if (! empty($datos['estado_padre_id']) && (int) $datos['estado_padre_id'] === (int) $catalogoEstado->id) {
            throw ValidationException::withMessages(['estado_padre_id' => 'Un estado no puede ser su propio padre.']);
        }
        if (! empty($datos['estado_padre_id'])) {
            $this->assertNoCiclo($catalogoEstado->id, (int) $datos['estado_padre_id']);
        }
        if (array_key_exists('activo', $datos) && ! $datos['activo']) {
            if ($catalogoEstado->es_critico || ($datos['es_critico'] ?? false)) {
                throw ValidationException::withMessages(['activo' => 'No se puede desactivar un estado crítico.']);
            }

            if ($catalogoEstado->subestados()->exists()) {
                throw ValidationException::withMessages(['activo' => 'No se puede desactivar un estado que tiene subestados. Primero resuelva las dependencias jerárquicas.']);
            }

            if ($this->tieneReferenciasOperativas($catalogoEstado)) {
                throw ValidationException::withMessages(['activo' => 'No se puede desactivar un estado con referencias operativas.']);
            }
        }

        $catalogoEstado->update($datos);

        return response()->json(['message' => 'Estado actualizado.', 'data' => $this->formatear($catalogoEstado->fresh('padre'))]);
    }

    public function destroy(Request $request, CatalogoEstado $catalogoEstado): JsonResponse
    {
        $this->authorize('gestionar', CatalogoEstado::class);
        if ($catalogoEstado->es_critico) {
            throw ValidationException::withMessages(['estado' => 'No se puede eliminar un estado crítico.']);
        }

        if ($this->tieneReferenciasOperativas($catalogoEstado)) {
            throw ValidationException::withMessages(['estado' => 'No se puede eliminar un estado con referencias operativas.']);
        }

        if ($catalogoEstado->subestados()->exists()) {
            throw ValidationException::withMessages(['estado' => 'No se puede eliminar un estado que tiene subestados.']);
        }
        $catalogoEstado->delete();

        return response()->json(['message' => 'Estado eliminado.']);
    }

    private function assertNoCiclo(int $estadoId, int $padreId): void
    {
        $visitado = $padreId;
        $vistos = [];
        while ($visitado !== null) {
            if ($visitado === $estadoId) {
                throw ValidationException::withMessages(['estado_padre_id' => 'La jerarquía de estados genera un ciclo.']);
            }
            if (isset($vistos[$visitado])) {
                throw ValidationException::withMessages(['estado_padre_id' => 'La jerarquía existente contiene un ciclo y no puede modificarse.']);
            }
            $vistos[$visitado] = true;
            $visitado = CatalogoEstado::whereKey($visitado)->value('estado_padre_id');
        }
    }

    private function tieneReferenciasOperativas(CatalogoEstado $estado): bool
    {
        return $estado->expedientes()->exists()
            || $estado->actuadosOrigen()->exists()
            || $estado->actuadosDestino()->exists()
            || Actuado::query()
                ->where(function ($query) use ($estado): void {
                    $query->where('estado_anterior_id', $estado->id)
                        ->orWhere('estado_nuevo_id', $estado->id);
                })
                ->exists();
    }

    private function formatear(CatalogoEstado $estado): array
    {
        return [
            'id' => $estado->id,
            'codigo' => $estado->codigo,
            'nombre' => $estado->nombre,
            'estado_padre_id' => $estado->estado_padre_id,
            'padre' => $estado->padre ? ['id' => $estado->padre->id, 'codigo' => $estado->padre->codigo, 'nombre' => $estado->padre->nombre] : null,
            'es_final' => (bool) $estado->es_final,
            'activo' => (bool) ($estado->activo ?? true),
            'es_critico' => (bool) ($estado->es_critico ?? false),
        ];
    }
}
