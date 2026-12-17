<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCatalogoActuadoRequest;
use App\Http\Requests\UpdateCatalogoActuadoRequest;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\CatalogoTipoPlazo;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Services\ReglamentoAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminCatalogoActuadosController extends Controller
{
    public function __construct(private readonly ReglamentoAdminService $reglamentoAdminService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('gestionar', CatalogoActuado::class);

        $reglamentoId = $request->filled('reglamento_id')
            ? (int) $request->input('reglamento_id')
            : null;

        $query = CatalogoActuado::query()
            ->with([
                'rol:id,codigo,nombre',
                'reglamento:id,codigo,nombre',
                'estadoOrigen:id,codigo,nombre',
                'estadoDestino:id,codigo,nombre',
                'roles:id,codigo,nombre',
            ])
            ->withCount('actuados')
            ->orderBy('fase')
            ->orderBy('orden')
            ->orderBy('nombre');

        if ($request->filled('buscar')) {
            $buscar = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($buscar): void {
                $q->where('nombre', 'like', '%'.$buscar.'%')
                    ->orWhere('codigo', 'like', '%'.$buscar.'%');
            });
        }

        if ($reglamentoId !== null) {
            $query->where(function ($query) use ($reglamentoId): void {
                $query->where('reglamento_id', $reglamentoId)
                    ->orWhereNull('reglamento_id');
            });
        }

        if ($request->filled('fase')) {
            $query->where('fase', (string) $request->input('fase'));
        }

        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('rol_id')) {
            $rolId = (int) $request->input('rol_id');
            $query->where(function ($query) use ($rolId, $reglamentoId): void {
                $query->whereHas('roles', function ($roles) use ($rolId, $reglamentoId): void {
                    $roles->where('roles.id', $rolId);

                    if ($reglamentoId !== null) {
                        $roles->where(function ($pivot) use ($reglamentoId): void {
                            $pivot->whereNull('catalogo_actuado_roles.reglamento_id')
                                ->orWhere('catalogo_actuado_roles.reglamento_id', $reglamentoId);
                        });
                    }
                })->orWhere(function ($legacy) use ($rolId): void {
                    $legacy->whereDoesntHave('roles')
                        ->where('rol_id', $rolId);
                });
            });
        }

        $actuados = $query->get();

        return response()->json([
            'data' => $actuados->map(fn (CatalogoActuado $actuado): array => $this->formatear($actuado, $reglamentoId)),
            'reglamentos' => Reglamento::query()->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
            'roles' => Rol::query()->orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'estados' => CatalogoEstado::query()->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
            'fases' => CatalogoActuado::FASES,
            'tipos_plazo' => CatalogoTipoPlazo::query()
                ->activos()->orderBy('orden')->orderBy('codigo')
                ->get(['codigo', 'nombre'])
                ->map(fn (CatalogoTipoPlazo $tipo): array => ['codigo' => $tipo->codigo, 'nombre' => $tipo->nombre])
                ->all(),
        ]);
    }

    public function store(StoreCatalogoActuadoRequest $request): JsonResponse
    {
        $this->authorize('gestionar', CatalogoActuado::class);

        $datos = $request->validated();
        if (! empty($datos['reglamento_id'])) {
            $reg = Reglamento::findOrFail((int) $datos['reglamento_id']);
            $this->reglamentoAdminService->assertEditableConfig($reg);
        }
        $rolesAsignados = $this->normalizarRolesAsignados($request);

        $actuado = DB::transaction(function () use ($datos, $rolesAsignados): CatalogoActuado {
            $actuado = CatalogoActuado::create([
                'codigo' => $datos['codigo'],
                'nombre' => $datos['nombre'],
                'fase' => $datos['fase'],
                'rol_id' => $datos['rol_id'] ?? null,
                'reglamento_id' => $datos['reglamento_id'] ?? null,
                'estado_origen_id' => $datos['estado_origen_id'] ?? null,
                'estado_destino_id' => $datos['estado_destino_id'] ?? null,
                'es_automatico' => $datos['es_automatico'] ?? false,
                'requiere_adjunto' => $datos['requiere_adjunto'] ?? false,
                'descripcion' => $datos['descripcion'] ?? null,
                'activo' => $datos['activo'] ?? true,
                'orden' => $datos['orden'] ?? 0,
                'abre_tipo_plazo' => $datos['abre_tipo_plazo'] ?? null,
                'cierra_tipos_plazo' => $this->normalizarCierraTipos($datos['cierra_tipos_plazo'] ?? null),
            ]);

            $this->sincronizarRoles($actuado, $rolesAsignados);

            return $actuado;
        });

        return response()->json([
            'message' => 'Tipo de actuado registrado correctamente.',
            'data' => $this->formatear($actuado->fresh(['rol', 'reglamento', 'estadoOrigen', 'estadoDestino', 'roles'])->loadCount('actuados')),
        ], 201);
    }

    public function update(UpdateCatalogoActuadoRequest $request, CatalogoActuado $catalogoActuado): JsonResponse
    {
        $this->authorize('gestionar', CatalogoActuado::class);

        $this->asegurarEditable($catalogoActuado, $request);

        $datos = $request->validated();
        $reglamentoId = $datos['reglamento_id'] ?? $catalogoActuado->reglamento_id;
        if (! empty($reglamentoId)) {
            $reg = Reglamento::find($reglamentoId);
            if ($reg) {
                $this->reglamentoAdminService->assertEditableConfig($reg);
            }
        }
        $rolesAsignados = $request->has('roles_asignados') ? $this->normalizarRolesAsignados($request) : null;

        $actuado = DB::transaction(function () use ($catalogoActuado, $datos, $rolesAsignados): CatalogoActuado {
            $campos = collect($datos)->except(['roles_asignados', 'cierra_tipos_plazo'])->toArray();
            if (array_key_exists('cierra_tipos_plazo', $datos)) {
                $campos['cierra_tipos_plazo'] = $this->normalizarCierraTipos($datos['cierra_tipos_plazo']);
            }
            if ($campos !== []) {
                $catalogoActuado->update($campos);
            }

            if ($rolesAsignados !== null) {
                $this->sincronizarRoles($catalogoActuado, $rolesAsignados);
            }

            return $catalogoActuado;
        });

        return response()->json([
            'message' => 'Tipo de actuado actualizado correctamente.',
            'data' => $this->formatear($actuado->fresh(['rol', 'reglamento', 'estadoOrigen', 'estadoDestino', 'roles'])->loadCount('actuados')),
        ]);
    }

    public function destroy(Request $request, CatalogoActuado $catalogoActuado): JsonResponse
    {
        $this->authorize('gestionar', CatalogoActuado::class);

        if ($catalogoActuado->esProtegido()) {
            abort(422, 'Los tipos de actuado de sistema no se pueden desactivar.');
        }
        if ($catalogoActuado->reglamento_id) {
            $reg = Reglamento::find($catalogoActuado->reglamento_id);
            if ($reg) {
                $this->reglamentoAdminService->assertEditableConfig($reg);
            }
        }

        $catalogoActuado->update(['activo' => false]);

        return response()->json([
            'message' => 'Tipo de actuado desactivado correctamente.',
            'data' => $this->formatear($catalogoActuado->fresh(['rol', 'reglamento', 'estadoOrigen', 'estadoDestino', 'roles'])->loadCount('actuados')),
        ]);
    }

    private function asegurarEditable(CatalogoActuado $catalogoActuado, UpdateCatalogoActuadoRequest $request): void
    {
        if ($catalogoActuado->esProtegido()) {
            abort(422, 'Los tipos de actuado de sistema son visibles pero no se pueden modificar.');
        }

        $tieneEmitidos = $catalogoActuado->actuados()->exists();
        if (! $tieneEmitidos) {
            return;
        }

        $bloqueados = ['estado_origen_id', 'estado_destino_id', 'abre_tipo_plazo', 'cierra_tipos_plazo', 'es_automatico', 'fase'];
        foreach ($bloqueados as $campo) {
            if ($request->exists($campo) && $request->input($campo) != $catalogoActuado->getAttribute($campo)) {
                abort(422, 'Este tipo ya fue emitido; no se puede modificar su configuraci?n de flujo/plazos.');
            }
        }
    }

    /**
     * @return array<int, array{rol_id:int, reglamento_id:int|null}>
     */
    private function normalizarRolesAsignados(Request $request): array
    {
        $asignaciones = $request->input('roles_asignados', []);
        if (! is_array($asignaciones)) {
            return [];
        }

        $resultado = [];
        foreach ($asignaciones as $asignacion) {
            if (! is_array($asignacion) || ! isset($asignacion['rol_id'])) {
                continue;
            }
            $resultado[] = [
                'rol_id' => (int) $asignacion['rol_id'],
                'reglamento_id' => isset($asignacion['reglamento_id']) && $asignacion['reglamento_id'] !== '' ? (int) $asignacion['reglamento_id'] : null,
            ];
        }

        return $resultado;
    }

    /**
     * @return array<int, string>|null
     */
    private function normalizarCierraTipos(mixed $valor): ?array
    {
        if (! is_array($valor)) {
            return null;
        }

        $valores = array_values(array_unique(array_filter($valor, fn ($v) => is_string($v) && $v !== '')));

        return $valores === [] ? null : $valores;
    }

    /**
     * @param  array<int, array{rol_id:int, reglamento_id:int|null}>  $rolesAsignados
     */
    private function sincronizarRoles(CatalogoActuado $actuado, array $rolesAsignados): void
    {
        $permisosActuales = DB::table('catalogo_actuado_roles')
            ->where('catalogo_actuado_id', $actuado->id)
            ->get(['rol_id', 'reglamento_id']);
        $hayPermisosGenerales = $permisosActuales->contains(fn ($permiso): bool => $permiso->reglamento_id === null)
            || collect($rolesAsignados)->contains(fn (array $permiso): bool => $permiso['reglamento_id'] === null);
        $reglamentoIds = $permisosActuales->pluck('reglamento_id')
            ->merge(collect($rolesAsignados)->pluck('reglamento_id'))
            ->filter()
            ->map(fn ($reglamentoId): int => (int) $reglamentoId)
            ->unique()
            ->values();

        $reglamentos = $hayPermisosGenerales
            ? Reglamento::query()->orderBy('id')->lockForUpdate()->get(['id', 'estado_publicacion'])
            : Reglamento::query()->whereKey($reglamentoIds)->orderBy('id')->lockForUpdate()->get(['id', 'estado_publicacion']);
        $reglamentosCongelados = $reglamentos
            ->reject(fn (Reglamento $reglamento): bool => $reglamento->esBorrador())
            ->modelKeys();
        $hayReglamentosCongelados = $reglamentosCongelados !== [];

        $permisosActualesCongelados = $permisosActuales
            ->filter(fn ($permiso): bool => $permiso->reglamento_id === null
                ? $hayReglamentosCongelados
                : in_array((int) $permiso->reglamento_id, $reglamentosCongelados, true));
        $permisosSolicitadosCongelados = collect($rolesAsignados)
            ->filter(fn (array $permiso): bool => $permiso['reglamento_id'] === null
                ? $hayReglamentosCongelados
                : in_array($permiso['reglamento_id'], $reglamentosCongelados, true));
        $clavesActualesCongeladas = $permisosActualesCongelados
            ->map(fn ($permiso): string => $permiso->rol_id.'|'.($permiso->reglamento_id ?? 'null'))
            ->sort()
            ->values();
        $clavesSolicitadasCongeladas = $permisosSolicitadosCongelados
            ->map(fn (array $permiso): string => $permiso['rol_id'].'|'.($permiso['reglamento_id'] ?? 'null'))
            ->sort()
            ->values();

        if ($clavesActualesCongeladas->all() !== $clavesSolicitadasCongeladas->all()) {
            throw ValidationException::withMessages([
                'roles_asignados' => 'No se pueden modificar permisos vinculados a reglamentos publicados o históricos.',
            ]);
        }

        $permisosEditables = DB::table('catalogo_actuado_roles')
            ->where('catalogo_actuado_id', $actuado->id);

        if ($hayReglamentosCongelados) {
            $permisosEditables->whereNotNull('reglamento_id')
                ->whereNotIn('reglamento_id', $reglamentosCongelados);
        }

        $permisosEditables->delete();

        foreach ($rolesAsignados as $asignacion) {
            if ($asignacion['reglamento_id'] === null && $hayReglamentosCongelados) {
                continue;
            }

            if ($asignacion['reglamento_id'] !== null
                && in_array($asignacion['reglamento_id'], $reglamentosCongelados, true)) {
                continue;
            }

            DB::table('catalogo_actuado_roles')->insert([
                'catalogo_actuado_id' => $actuado->id,
                'rol_id' => $asignacion['rol_id'],
                'reglamento_id' => $asignacion['reglamento_id'],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatear(CatalogoActuado $actuado, ?int $reglamentoId = null): array
    {
        $rolesCompletos = $actuado->roles->map(fn (Rol $rol): array => [
            'id' => $rol->id,
            'codigo' => $rol->codigo,
            'nombre' => $rol->nombre,
            'reglamento_id' => $rol->pivot?->reglamento_id,
        ])->values();

        $datos = [
            'id' => $actuado->id,
            'codigo' => $actuado->codigo,
            'nombre' => $actuado->nombre,
            'fase' => $actuado->fase,
            'descripcion' => $actuado->descripcion,
            'orden' => $actuado->orden,
            'activo' => (bool) $actuado->activo,
            'es_automatico' => (bool) $actuado->es_automatico,
            'requiere_adjunto' => (bool) $actuado->requiere_adjunto,
            'abre_tipo_plazo' => $actuado->abre_tipo_plazo,
            'cierra_tipos_plazo' => $actuado->cierra_tipos_plazo ?? [],
            'reglamento' => $actuado->reglamento ? [
                'id' => $actuado->reglamento->id,
                'codigo' => $actuado->reglamento->codigo,
                'nombre' => $actuado->reglamento->nombre,
                'estado_publicacion' => $actuado->reglamento->estado_publicacion,
            ] : null,
            'rol' => $actuado->rol ? [
                'id' => $actuado->rol->id,
                'codigo' => $actuado->rol->codigo,
                'nombre' => $actuado->rol->nombre,
            ] : null,
            'estado_origen' => $actuado->estadoOrigen ? [
                'id' => $actuado->estadoOrigen->id,
                'codigo' => $actuado->estadoOrigen->codigo,
                'nombre' => $actuado->estadoOrigen->nombre,
            ] : null,
            'estado_destino' => $actuado->estadoDestino ? [
                'id' => $actuado->estadoDestino->id,
                'codigo' => $actuado->estadoDestino->codigo,
                'nombre' => $actuado->estadoDestino->nombre,
            ] : null,
            'roles_asignados' => $rolesCompletos
                ->filter(fn (array $rol): bool => $reglamentoId === null
                    || $rol['reglamento_id'] === null
                    || (int) $rol['reglamento_id'] === $reglamentoId)
                ->values(),
            'protegido' => $actuado->esProtegido(),
            'tiene_emitidos' => (int) ($actuado->actuados_count ?? 0) > 0,
        ];

        if ($reglamentoId !== null) {
            $datos['roles_asignados_completos'] = $rolesCompletos;
        }

        return $datos;
    }
}
