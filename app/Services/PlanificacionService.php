<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\Asignacion;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Plazo;
use App\Models\Rol;
use App\Models\Usuario;
use App\Notifications\CronogramaCargado;
use App\Notifications\MpaCargado;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanificacionService
{
    public const CODIGO_ACT_CRONOGRAMA = 'ACT_CRONOGRAMA_TRABAJO';

    public const CODIGO_ACT_MPA = 'ACT_MPA';

    public const CODIGO_ACT_VISTO_BUENO = 'ACT_VISTO_BUENO_PLANIFICACION';

    public const CODIGO_ACT_DEVOLUCION = 'ACT_DEVOLUCION_OBSERVACION';

    public const REGLAMENTO_AC022 = 'AC_022_2018';

    public const REGLAMENTO_AC054 = 'AC_054_2018';

    public const REGLAMENTO_AC055 = 'AC_055_2018';

    public const ESTADO_PLANIFICACION = 'EN_PLANIFICACION';

    public const ESTADO_PENDIENTE_VISTO_BUENO = 'PENDIENTE_VISTO_BUENO';

    public const ESTADO_EJECUCION = 'EN_EJECUCION';

    public const TIPO_PLAZO_PLANIFICACION = 'PLANIFICACION';

    public const METADATO_FECHA_LIMITE = 'fecha_limite';

    public static function catalogoPlanificacionParaRol(Expediente $expediente, int $rolId): ?CatalogoActuado
    {
        $catalogos = CatalogoActuado::query()
            ->activos()
            ->whereIn('codigo', [static::CODIGO_ACT_CRONOGRAMA, static::CODIGO_ACT_MPA])
            ->where(function ($query) use ($expediente, $rolId) {
                $query->whereHas('roles', function ($roles) use ($expediente, $rolId) {
                    $roles->where('roles.id', $rolId)
                        ->where(function ($pivote) use ($expediente) {
                            $pivote->whereNull('catalogo_actuado_roles.reglamento_id')
                                ->orWhere('catalogo_actuado_roles.reglamento_id', $expediente->reglamento_id);
                        });
                })->orWhere(function ($legacy) use ($rolId) {
                    $legacy->whereDoesntHave('roles')
                        ->where('rol_id', $rolId);
                });
            })
            ->get();

        return $catalogos->count() === 1 ? $catalogos->first() : null;
    }

    public function __construct(
        protected ActuadoService $actuadoService,
        protected PlazoCalculatorService $calculadoraPlazo,
    ) {}

    /**
     * US-2.4: carga la planificación del expediente. Transaccional:
     *
     * 1. Valida que el expediente esté en EN_PLANIFICACION.
     * 2. Resuelve el actuado según el reglamento: AC_022_2018 → Cronograma
     *    (Técnico); AC_054_2018/AC_055_2018 → MPA (Auditor). El MPA exige
     *    fecha_limite_propuesta, que se guarda en metadatos del actuado.
     * 3. Cierra el plazo de PLANIFICACION (el operador cumplió al entregar).
     * 4. Tanto con el Cronograma de Trabajo como con el MPA el operador
     *    conserva la bandeja y el expediente pasa a EN_EJECUCION. Con el MPA
     *    el reloj usa la fecha límite propuesta y arranca el día hábil
     *    siguiente; la Encargada solo recibe un aviso para revisar y dar VB.
     */
    public function cargarPlanificacion(
        Expediente $expediente,
        Usuario $emisor,
        string $descripcion,
        ?string $fechaLimitePropuesta,
        ?UploadedFile $adjunto = null,
        ?int $diasHabilesPropuestos = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $emisor, $descripcion, $fechaLimitePropuesta, $adjunto, $diasHabilesPropuestos) {
            $this->validarEstado($expediente, static::ESTADO_PLANIFICACION);

            $catalogo = $this->catalogoSegunReglamento($expediente, $emisor->rol_id);
            $esCronograma = $catalogo->codigo === static::CODIGO_ACT_CRONOGRAMA;

            $metadatos = ['tipo' => 'PLANIFICACION'];
            $fechaLimite = null;

            if ($catalogo->codigo === static::CODIGO_ACT_MPA) {
                if ($fechaLimitePropuesta !== null && $fechaLimitePropuesta !== '') {
                    $fecha = Carbon::createFromFormat('Y-m-d', $fechaLimitePropuesta);

                    if ($fecha === false
                        || $fecha->format('Y-m-d') !== $fechaLimitePropuesta
                        || $fecha->lessThanOrEqualTo(Carbon::today())) {
                        throw ValidationException::withMessages([
                            'fecha_limite_propuesta' => 'La fecha límite propuesta debe ser válida y futura.',
                        ]);
                    }

                    $fechaLimite = $fecha;
                    $metadatos[static::METADATO_FECHA_LIMITE] = $fechaLimitePropuesta;
                    $diasHabilesExplicitos = 0;
                } else {
                    $diasHabilesPropuestos ??= $this->diasHabilesDesdeFecha($fechaLimitePropuesta);

                    if ($diasHabilesPropuestos < 1 || $diasHabilesPropuestos > 32767) {
                        throw ValidationException::withMessages([
                            'dias_habiles_propuestos' => 'El plazo del MPA debe estar entre 1 y 32767 días hábiles.',
                        ]);
                    }

                    $fechaLimite = $this->calculadoraPlazo->calculateDueDate(now(), $diasHabilesPropuestos);
                    $metadatos[static::METADATO_FECHA_LIMITE] = $fechaLimite->format('Y-m-d');
                    $metadatos['dias_habiles_propuestos'] = $diasHabilesPropuestos;
                    $diasHabilesExplicitos = $diasHabilesPropuestos;
                }
            } else {
                $diasHabilesExplicitos = null;
            }

            $this->cerrarPlazoPlanificacion($expediente);

            $encargada = $this->resolverEncargada();
            $estadoNuevoIdExplicito = CatalogoEstado::where('codigo', static::ESTADO_EJECUCION)->firstOrFail()->id;

            $actuado = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $catalogo,
                emisor: $emisor,
                descripcion: $descripcion,
                metadatos: $metadatos,
                adjunto: $adjunto,
                fechaLimiteExplicita: $fechaLimite,
                estadoNuevoIdExplicito: $estadoNuevoIdExplicito,
                diasHabilesExplicitos: $diasHabilesExplicitos,
            );

            if ($esCronograma) {
                $encargada->notify(new CronogramaCargado(
                    expediente: $expediente,
                    actuado: $actuado,
                    descripcion: $descripcion,
                    adjunto: $actuado->adjuntos()->latest('id')->first(),
                ));
            } else {
                $encargada->notify(new MpaCargado(
                    expediente: $expediente,
                    actuado: $actuado,
                    descripcion: $descripcion,
                    adjunto: $actuado->adjuntos()->latest('id')->first(),
                ));
            }

            return $actuado;
        }, 3);
    }

    private function diasHabilesDesdeFecha(?string $fechaLimitePropuesta): int
    {
        if ($fechaLimitePropuesta === null || $fechaLimitePropuesta === '') {
            throw ValidationException::withMessages([
                'dias_habiles_propuestos' => 'El MPA exige indicar el plazo en días hábiles.',
            ]);
        }

        $fecha = Carbon::createFromFormat('Y-m-d', $fechaLimitePropuesta);

        if ($fecha === false || $fecha->format('Y-m-d') !== $fechaLimitePropuesta || $fecha->lessThanOrEqualTo(Carbon::today())) {
            throw ValidationException::withMessages([
                'fecha_limite_propuesta' => 'La fecha límite propuesta debe ser válida y futura.',
            ]);
        }

        return max(1, $this->calculadoraPlazo->businessDaysBetween(Carbon::today(), $fecha));
    }

    /**
     * US-2.4: la Encargada registra el Visto Bueno a la Planificación como
     * actuado de control. No cambia el estado procesal, no reasigna la bandeja
     * y no abre ni cierra relojes: el MPA ya dejó el expediente en EJECUCION.
     * Transaccional y documentalmente idempotente por expediente.
     */
    public function aprobarVistoBueno(Expediente $expediente, Usuario $encargada, string $descripcion, ?UploadedFile $adjunto = null): Actuado
    {
        return DB::transaction(function () use ($expediente, $encargada, $descripcion, $adjunto) {
            $planificacion = $this->planificacionMasReciente($expediente);

            if ($planificacion?->tipoActuado?->codigo !== static::CODIGO_ACT_MPA) {
                throw ValidationException::withMessages([
                    'expediente' => 'El expediente no tiene un MPA registrado para revisar.',
                ]);
            }

            if ($this->vistoBuenoYaRegistrado($expediente)) {
                throw ValidationException::withMessages([
                    'expediente' => 'El Visto Bueno del MPA ya fue registrado.',
                ]);
            }

            $actuado = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(static::CODIGO_ACT_VISTO_BUENO),
                emisor: $encargada,
                descripcion: $descripcion,
                metadatos: [
                    'tipo' => 'VISTO_BUENO',
                    'planificacion_actuado_id' => $planificacion->id,
                ],
                adjunto: $adjunto,
                estadoNuevoIdExplicito: $expediente->estado_actual_id,
            );

            Actuado::whereKey($planificacion->id)->update([
                'revisado_por' => $encargada->id,
                'revisado_en' => now(),
            ]);

            return $actuado;
        }, 3);
    }

    /**
     * US-2.5: la Encargada devuelve la planificación con observaciones.
     * Transaccional:
     *
     * 1. Valida que el expediente esté en PENDIENTE_VISTO_BUENO.
     * 2. Resuelve el operador original (última asignación inactiva: quien
     *    envió la planificación).
     * 3. Emite ACT_DEVOLUCION_OBSERVACION vía ActuadoService, que desactiva
     *    la bandeja de la Encargada, reasigna al operador original, retorna
     *    el expediente a EN_PLANIFICACION y reabre el plazo de PLANIFICACION
     *    (2 días hábiles). El plazo anterior permanece CERRADO como evidencia.
     */
    public function devolverPlanificacion(Expediente $expediente, Usuario $encargada, string $justificacion, ?UploadedFile $adjunto = null): Actuado
    {
        return DB::transaction(function () use ($expediente, $encargada, $justificacion, $adjunto) {
            $this->validarEstado($expediente, static::ESTADO_PENDIENTE_VISTO_BUENO);

            $operadorOriginal = $this->operadorOriginalDelExpediente($expediente);

            return $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(static::CODIGO_ACT_DEVOLUCION),
                emisor: $encargada,
                descripcion: $justificacion,
                usuarioDestinoId: $operadorOriginal->id,
                metadatos: ['tipo' => 'DEVOLUCION'],
                adjunto: $adjunto,
            );
        }, 3);
    }

    /**
     * Valida que el estado actual del expediente sea el esperado.
     */
    protected function validarEstado(Expediente $expediente, string $codigoEsperado): void
    {
        $estado = $expediente->estadoActual()->first();

        if ($estado?->codigo !== $codigoEsperado) {
            throw ValidationException::withMessages([
                'expediente' => "El expediente debe estar en {$codigoEsperado}.",
            ]);
        }
    }

    /**
     * Resuelve el actuado de planificación según el reglamento del expediente:
     * AC_022_2018 → Cronograma; AC_054/055 → MPA. Otros acuerdos no soportan
     * planificación en esta etapa.
     */
    protected function catalogoSegunReglamento(Expediente $expediente, int $rolId): CatalogoActuado
    {
        $catalogo = static::catalogoPlanificacionParaRol($expediente, $rolId);
        $codigo = $catalogo?->codigo;

        if ($codigo === null) {
            throw ValidationException::withMessages([
                'expediente' => 'El reglamento del expediente no define una planificación (Cronograma o MPA).',
            ]);
        }

        return $catalogo;
    }

    /**
     * Valida la fecha límite propuesta del MPA: obligatoria, con formato
     * calendario estricto y mayor a la fecha de hoy.
     */
    protected function validarFechaLimite(?string $fechaLimitePropuesta): Carbon
    {
        if ($fechaLimitePropuesta === null || $fechaLimitePropuesta === '') {
            throw ValidationException::withMessages([
                'fecha_limite_propuesta' => 'El MPA exige una fecha límite propuesta.',
            ]);
        }

        $fecha = Carbon::createFromFormat('Y-m-d', $fechaLimitePropuesta);

        if ($fecha === false || $fecha->format('Y-m-d') !== $fechaLimitePropuesta) {
            throw ValidationException::withMessages([
                'fecha_limite_propuesta' => 'La fecha límite debe tener el formato YYYY-MM-DD.',
            ]);
        }

        if ($fecha->startOfDay()->lessThanOrEqualTo(Carbon::today())) {
            throw ValidationException::withMessages([
                'fecha_limite_propuesta' => 'La fecha límite debe ser mayor a la fecha de hoy.',
            ]);
        }

        return $fecha;
    }

    /**
     * Cierra el plazo de planificación vigente (el operador ya entregó).
     */
    protected function cerrarPlazoPlanificacion(Expediente $expediente): void
    {
        Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_PLANIFICACION)
            ->where('estado', 'VIGENTE')
            ->update(['estado' => 'CERRADO']);
    }

    /**
     * Encargada activa de la unidad (sistema no depende de IDs hardcodeados).
     */
    protected function resolverEncargada(): Usuario
    {
        return Usuario::query()
            ->where('activo', true)
            ->whereHas('rol', fn ($query) => $query->where('codigo', Rol::CODIGO_ENCARGADA))
            ->orderBy('id')
            ->firstOrFail();
    }

    /**
     * Último actuado de planificación cargado (Cronograma o MPA).
     */
    protected function planificacionMasReciente(Expediente $expediente): ?Actuado
    {
        return Actuado::where('expediente_id', $expediente->id)
            ->whereHas('tipoActuado', fn ($query) => $query->whereIn('codigo', [
                static::CODIGO_ACT_CRONOGRAMA,
                static::CODIGO_ACT_MPA,
            ]))
            ->latest('id')
            ->first();
    }

    /**
     * Indica si ya existe el Visto Bueno de la planificación del expediente.
     */
    protected function vistoBuenoYaRegistrado(Expediente $expediente): bool
    {
        return Actuado::where('expediente_id', $expediente->id)
            ->whereHas('tipoActuado', fn ($query) => $query->where('codigo', static::CODIGO_ACT_VISTO_BUENO))
            ->exists();
    }

    /**
     * Fecha límite dinámica guardada en el MPA (si la planificación fue un MPA).
     */
    protected function fechaLimiteDePlanificacion(?Actuado $planificacion): ?Carbon
    {
        if ($planificacion === null) {
            return null;
        }

        $fechaLimite = $planificacion->contenido[static::METADATO_FECHA_LIMITE] ?? null;

        return is_string($fechaLimite) ? Carbon::parse($fechaLimite) : null;
    }

    /**
     * Operador con la asignación del expediente previa al paso por la bandeja
     * de la Encargada (búsqueda sobre asignaciones inactivas, la más reciente).
     */
    protected function operadorOriginalDelExpediente(Expediente $expediente): Usuario
    {
        $asignacionOperador = Asignacion::where('expediente_id', $expediente->id)
            ->where('activa', false)
            ->orderByDesc('fecha_asignacion')
            ->first();

        if ($asignacionOperador === null) {
            throw ValidationException::withMessages([
                'expediente' => 'No se encontró la asignación original del operador.',
            ]);
        }

        return Usuario::findOrFail($asignacionOperador->usuario_id);
    }

    /**
     * Catálogo de actuado por código.
     */
    protected function catalogoPorCodigo(string $codigo): CatalogoActuado
    {
        return CatalogoActuado::where('codigo', $codigo)->firstOrFail();
    }
}
