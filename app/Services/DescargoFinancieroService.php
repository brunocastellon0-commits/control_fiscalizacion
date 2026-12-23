<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\CatalogoActuado;
use App\Models\Expediente;
use App\Models\ParametroPlazo;
use App\Models\Plazo;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DescargoFinancieroService
{
    public const CODIGO_ACT_COMUNICACION = 'ACT_COMUNICACION_HALLAZGOS';

    public const CODIGO_ACT_RECEPCION = 'ACT_RECEPCION_DESCARGOS_055';

    public const CODIGO_INFORME_FINANCIERO_CON_RESPONSABILIDAD = 'ACT_INFORME_AUDITORIA_FINANCIERA_CON_RESPONSABILIDAD';

    public const CODIGO_INFORME_FINANCIERO_SIN_RESPONSABILIDAD = 'ACT_INFORME_AUDITORIA_FINANCIERA_SIN_RESPONSABILIDAD';

    /**
     * Informes finales de auditorÃ­a financiera (AC055). Su emisiÃ³n exige la
     * fase de descargos previa (Bloqueo de Salida, RN-09).
     *
     * @var array<int, string>
     */
    public const CODIGOS_INFORMES_FINANCIEROS = [
        self::CODIGO_INFORME_FINANCIERO_CON_RESPONSABILIDAD,
        self::CODIGO_INFORME_FINANCIERO_SIN_RESPONSABILIDAD,
    ];

    public const REGLAMENTO_AC055 = 'AC_055_2018';

    public const ESTADO_EJECUCION = 'EN_EJECUCION';

    public const TIPO_PLAZO_EJECUCION = 'EJECUCION';

    public const TIPO_PLAZO_DESCARGOS = 'DESCARGOS';

    public const ESTADO_PLAZO_VIGENTE = 'VIGENTE';

    public const ESTADO_PLAZO_SUSPENDIDO = 'SUSPENDIDO';

    public const ESTADO_PLAZO_CUMPLIDO = 'CUMPLIDO';

    public function __construct(
        protected ActuadoService $actuadoService,
        protected PlazoCalculatorService $calculadoraPlazo,
    ) {}

    /**
     * RN-09 (Fase 1, AC055): el auditor financiero comunica los hallazgos a
     * los auditados. Transaccional:
     *
     * 1. Valida el reglamento AC055, el estado EN_EJECUCION, que exista un
     *    reloj principal (EJECUCION) VIGENTE y que no haya una fase de
     *    descargos ya registrada (Ãºnica por causa).
     * 2. Emite ACT_COMUNICACION_HALLAZGOS con el oficio adjunto (no-op de
     *    estado: el expediente continÃºa en EN_EJECUCION y la bandeja queda
     *    en el auditor).
     * 3. Congela el reloj principal: EJECUCION -> SUSPENDIDO con
     *    fecha_pausa = hoy; el motor de cÃ¡lculo lo ignora mientras corre
     *    el sub-reloj.
     * 4. Abre el sub-reloj estricto DESCARGOS por los dÃ­as hÃ¡biles del
     *    parÃ¡metro (5, AC055) desde hoy.
     */
    public function comunicarHallazgos(
        Expediente $expediente,
        Usuario $auditor,
        string $descripcion,
        ?UploadedFile $adjunto,
        ?string $ipOrigen = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $auditor, $descripcion, $adjunto, $ipOrigen) {
            $this->validarReglamento($expediente, $auditor);
            $this->validarEstado($expediente, static::ESTADO_EJECUCION);
            $this->validarRelojEjecucionVigente($expediente);
            $this->validarSinDescargosPrevios($expediente);

            $actuado = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(static::CODIGO_ACT_COMUNICACION),
                emisor: $auditor,
                descripcion: $descripcion,
                metadatos: ['tipo' => 'COMUNICACION_HALLAZGOS'],
                ipOrigen: $ipOrigen,
                adjunto: $adjunto,
                estadoNuevoIdExplicito: $expediente->estado_actual_id,
            );

            $this->congelarRelojEjecucion($expediente);
            $this->abrirSubRelojDescargos($expediente, $actuado);

            return $actuado;
        }, 3);
    }

    /**
     * RN-09 (Fase 5, AC055): el auditor financiero recibe los descargos de
     * los auditados. Transaccional:
     *
     * 1. Valida que exista el sub-reloj DESCARGOS VIGENTE y el reloj
     *    principal EJECUCION SUSPENDIDO.
     * 2. Emite ACT_RECEPCION_DESCARGOS con el escrito adjunto (no-op de
     *    estado, la bandeja sigue en el auditor).
     * 3. Cierra el sub-reloj: DESCARGOS -> CUMPLIDO, con referencia al
     *    actuado de recepciÃ³n (evidencia de cierre).
     * 4. Reanuda el reloj principal: EJECUCION -> VIGENTE, fecha_reanudacion
     *    = hoy y fecha_limite recalculada como hoy + los dÃ­as hÃ¡biles que
     *    restaban al momento de la pausa (businessDaysBetween). Si no resta
     *    ningÃºn dÃ­a hÃ¡bil, el lÃ­mite queda en el mismo dÃ­a de reanudaciÃ³n.
     */
    public function recibirDescargos(
        Expediente $expediente,
        Usuario $auditor,
        string $descripcion,
        ?UploadedFile $adjunto,
        ?string $ipOrigen = null,
    ): Actuado {
        return DB::transaction(function () use ($expediente, $auditor, $descripcion, $adjunto, $ipOrigen) {
            $this->validarActuadoHabilitado($expediente, $auditor, static::CODIGO_ACT_RECEPCION);
            $subReloj = $this->plazoDescargosVigente($expediente);
            $relojPrincipal = $this->plazoEjecucionSuspendido($expediente);

            $actuado = $this->actuadoService->registerActuado(
                expediente: $expediente,
                catalogoActuado: $this->catalogoPorCodigo(static::CODIGO_ACT_RECEPCION),
                emisor: $auditor,
                descripcion: $descripcion,
                metadatos: ['tipo' => 'RECEPCION_DESCARGOS'],
                ipOrigen: $ipOrigen,
                adjunto: $adjunto,
                estadoNuevoIdExplicito: $expediente->estado_actual_id,
            );

            $subReloj->update([
                'estado' => static::ESTADO_PLAZO_CUMPLIDO,
                'actuado_cierre_id' => $actuado->id,
            ]);

            $this->reanudarRelojEjecucion($relojPrincipal);

            return $actuado;
        }, 3);
    }

    /**
     * Bloqueo de Salida (RN-09): un Informe Final de auditorÃ­a financiera no
     * puede emitirse si el NURED no registrÃ³ previamente ACT_RECEPCION_DESCARGOS.
     * Lanza 422 (ValidationException) â€” es la defensa en profundidad del
     * endpoint genÃ©rico de emisiÃ³n de actuados.
     */
    public function validarFaseDescargosPrevia(Expediente $expediente): void
    {
        $this->cerrarDescargosVencidos($expediente->id);

        $tieneDescargos = Actuado::where('expediente_id', $expediente->id)
            ->whereHas('tipoActuado', fn ($query) => $query->where('codigo', static::CODIGO_ACT_RECEPCION))
            ->exists();

        $vencioSinRespuesta = Plazo::query()
            ->where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_DESCARGOS)
            ->where('estado', 'VENCIDO')
            ->exists();

        if (! $tieneDescargos && ! $vencioSinRespuesta) {
            throw ValidationException::withMessages([
                'catalogo_actuado_id' => 'La emisión del Informe Final de auditoría financiera exige la fase de descargos previa (RN-09).',
            ]);
        }
    }

    /** Cierra los subplazos vencidos sin recepción y devuelve al MPA su saldo. */
    public function cerrarDescargosVencidos(?int $expedienteId = null): int
    {
        $ids = Plazo::query()
            ->where('tipo_plazo', static::TIPO_PLAZO_DESCARGOS)
            ->where('estado', static::ESTADO_PLAZO_VIGENTE)
            ->when($expedienteId !== null, fn ($query) => $query->where('expediente_id', $expedienteId))
            ->where('fecha_limite', '<', today())
            ->pluck('id');
        $cerrados = 0;

        foreach ($ids as $id) {
            $cerrados += DB::transaction(function () use ($id): int {
                $subReloj = Plazo::query()->lockForUpdate()->find($id);

                if ($subReloj === null || $subReloj->estado !== static::ESTADO_PLAZO_VIGENTE
                    || ! $subReloj->fecha_limite->lt(today())) {
                    return 0;
                }

                $relojPrincipal = Plazo::query()
                    ->where('expediente_id', $subReloj->expediente_id)
                    ->where('tipo_plazo', static::TIPO_PLAZO_EJECUCION)
                    ->where('estado', static::ESTADO_PLAZO_SUSPENDIDO)
                    ->lockForUpdate()
                    ->first();

                if ($relojPrincipal === null) {
                    return 0;
                }

                $subReloj->update(['estado' => 'VENCIDO', 'fuera_de_plazo' => true]);
                $this->reanudarRelojEjecucion($relojPrincipal, $subReloj->fecha_limite);

                return 1;
            }, 3);
        }

        return $cerrados;
    }

    /**
     * Indica si el cÃ³digo de catÃ¡logo corresponde a un Informe Final de
     * auditorÃ­a financiera (sujeto al Bloqueo de Salida).
     */
    public function esInformeFinanciero(string $codigo): bool
    {
        return in_array($codigo, static::CODIGOS_INFORMES_FINANCIEROS, true);
    }

    /**
     * La fase de descargos aplica exclusivamente a la auditorÃ­a financiera
     * (Acuerdo AC-055).
     */
    protected function validarReglamento(Expediente $expediente, Usuario $auditor): void
    {
        $this->validarActuadoHabilitado($expediente, $auditor, static::CODIGO_ACT_COMUNICACION);
    }

    protected function validarActuadoHabilitado(Expediente $expediente, Usuario $usuario, string $codigoActuado): void
    {
        $catalogo = $this->catalogoActivo($codigoActuado);

        if ($catalogo === null || ! $catalogo->perteneceAlRolConReglamento(
            rolId: $usuario->rol_id,
            reglamentoId: $expediente->reglamento_id,
        )) {
            throw ValidationException::withMessages([
                'expediente' => 'El reglamento no habilita este actuado de descargos para el rol del operador.',
            ]);
        }
    }

    /**
     * Configuración disponible para los indicadores y acciones del workstation.
     *
     * @return array{descargos_configurados: bool, descargos_dias_habiles: ?int}
     */
    public function configuracionWorkstation(Expediente $expediente): array
    {
        $comunicacion = $this->catalogoConfigurado($expediente, static::CODIGO_ACT_COMUNICACION);
        $recepcion = $this->catalogoConfigurado($expediente, static::CODIGO_ACT_RECEPCION);
        $parametro = null;

        try {
            $parametro = $this->parametroDescargos($expediente);
        } catch (ValidationException) {
        }

        $configurados = $comunicacion !== null && $recepcion !== null && $parametro !== null;

        return [
            'descargos_configurados' => $configurados,
            'descargos_dias_habiles' => $configurados ? $parametro->dias_habiles : null,
        ];
    }

    protected function catalogoConfigurado(Expediente $expediente, string $codigoActuado): ?CatalogoActuado
    {
        $catalogo = $this->catalogoActivo($codigoActuado);

        if ($catalogo === null) {
            return null;
        }

        if ($catalogo->roles()->exists()) {
            return $catalogo->roles()
                ->where(function ($query) use ($expediente) {
                    $query->whereNull('catalogo_actuado_roles.reglamento_id')
                        ->orWhere('catalogo_actuado_roles.reglamento_id', $expediente->reglamento_id);
                })
                ->exists()
                ? $catalogo
                : null;
        }

        return $catalogo->rol_id !== null
            && ($catalogo->reglamento_id === null || (int) $catalogo->reglamento_id === $expediente->reglamento_id)
            ? $catalogo
            : null;
    }

    protected function catalogoActivo(string $codigoActuado): ?CatalogoActuado
    {
        return CatalogoActuado::query()
            ->where('codigo', $codigoActuado)
            ->where('activo', true)
            ->first();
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
     * La comunicaciÃ³n exige que el reloj principal de EJECUCION estÃ© corriendo.
     */
    protected function validarRelojEjecucionVigente(Expediente $expediente): void
    {
        $existe = Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_EJECUCION)
            ->where('estado', static::ESTADO_PLAZO_VIGENTE)
            ->exists();

        if (! $existe) {
            throw ValidationException::withMessages([
                'expediente' => 'No hay un reloj de EJECUCION vigente que pausar.',
            ]);
        }
    }

    /**
     * La fase de descargos es Ãºnica por expediente: si ya existe un plazo
     * DESCARGOS (en cualquier estado) no se admite una nueva comunicaciÃ³n.
     */
    protected function validarSinDescargosPrevios(Expediente $expediente): void
    {
        $existe = Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_DESCARGOS)
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'expediente' => 'El expediente ya registra una fase de descargos (Ãºnica por causa).',
            ]);
        }
    }

    /**
     * Congela el reloj principal de EJECUCION vigente.
     */
    protected function congelarRelojEjecucion(Expediente $expediente): void
    {
        Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_EJECUCION)
            ->where('estado', static::ESTADO_PLAZO_VIGENTE)
            ->update([
                'estado' => static::ESTADO_PLAZO_SUSPENDIDO,
                'fecha_pausa' => now(),
            ]);
    }

    /**
     * Abre el sub-reloj estricto de descargos por los dÃ­as hÃ¡biles del
     * parÃ¡metro normativo (AC055), calculados desde hoy.
     */
    protected function parametroDescargos(Expediente $expediente): ParametroPlazo
    {
        $parametro = ParametroPlazo::query()
            ->where('reglamento_id', $expediente->reglamento_id)
            ->where('tipo_plazo', static::TIPO_PLAZO_DESCARGOS)
            ->whereNull('subtipo')
            ->where('activo', true)
            ->first();

        if ($parametro === null) {
            throw ValidationException::withMessages([
                'plazo' => 'No hay un parámetro activo de DESCARGOS para el reglamento del expediente.',
            ]);
        }

        if (($parametro->modo_calculo ?? ParametroPlazo::MODO_DIAS_HABILES) !== ParametroPlazo::MODO_DIAS_HABILES) {
            throw ValidationException::withMessages([
                'modo_calculo' => 'El reloj de DESCARGOS requiere un parámetro configurado por días hábiles.',
            ]);
        }

        if ($parametro->dias_habiles === null || $parametro->dias_habiles < 1) {
            throw ValidationException::withMessages([
                'dias_habiles' => 'El parámetro activo de DESCARGOS requiere una cantidad válida de días hábiles.',
            ]);
        }

        return $parametro;
    }

    protected function abrirSubRelojDescargos(Expediente $expediente, Actuado $actuado): void
    {
        $parametro = $this->parametroDescargos($expediente);

        Plazo::create([
            'expediente_id' => $expediente->id,
            'tipo_plazo' => static::TIPO_PLAZO_DESCARGOS,
            'parametro_plazo_id' => $parametro->id,
            'reglamento_version_id' => $expediente->reglamento_id,
            'dias_habiles_otorgados' => $parametro->dias_habiles,
            'fecha_inicio' => now(),
            'fecha_limite' => $this->calculadoraPlazo->calculateDueDate(now(), $parametro->dias_habiles),
            'fecha_limite_origen' => 'CALCULADO',
            'estado' => static::ESTADO_PLAZO_VIGENTE,
            'config_snapshot' => [
                'reglamento_id' => $expediente->reglamento_id,
                'reglamento_codigo' => $expediente->reglamento?->codigo,
                'reglamento_version' => $expediente->reglamento?->version,
                'tipo_plazo' => static::TIPO_PLAZO_DESCARGOS,
                'subtipo' => $parametro->subtipo,
                'modo_calculo' => $parametro->modo_calculo ?? ParametroPlazo::MODO_DIAS_HABILES,
                'dias_habiles' => $parametro->dias_habiles,
                'base_legal' => $parametro->base_legal,
            ],
            'actuado_disparador_id' => $actuado->id,
        ]);
    }

    /**
     * Reanuda el reloj principal congelado: conserva la pausa histÃ³rica
     * (fecha_pausa) y recalcula su vencimiento sumando los dÃ­as hÃ¡biles que
     * restaban al momento de la pausa.
     */
    protected function reanudarRelojEjecucion(Plazo $reloj, ?Carbon $fechaFinDescargos = null): void
    {
        $diasRestantes = $reloj->fecha_pausa !== null
            ? $this->calculadoraPlazo->businessDaysBetween($reloj->fecha_pausa, $reloj->fecha_limite)
            : 0;

        $fechaBase = $fechaFinDescargos ?? Carbon::now();
        $fechaLimite = $diasRestantes > 0
            ? $this->calculadoraPlazo->calculateDueDate($fechaBase, $diasRestantes)
            : $fechaBase->copy()->endOfDay();

        $reloj->update([
            'estado' => static::ESTADO_PLAZO_VIGENTE,
            'fecha_reanudacion' => $fechaFinDescargos?->copy()->addDay() ?? Carbon::now(),
            'fecha_limite' => $fechaLimite,
        ]);
    }

    /**
     * Sub-reloj DESCARGOS vigente del expediente, o 422 si no existe.
     */
    protected function plazoDescargosVigente(Expediente $expediente): Plazo
    {
        $subReloj = Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_DESCARGOS)
            ->where('estado', static::ESTADO_PLAZO_VIGENTE)
            ->lockForUpdate()
            ->first();

        if ($subReloj === null) {
            throw ValidationException::withMessages([
                'expediente' => 'No hay un sub-reloj de DESCARGOS vigente que cerrar.',
            ]);
        }

        if ($subReloj->fecha_limite->lt(today())) {
            throw ValidationException::withMessages([
                'expediente' => 'El plazo de 5 días hábiles para descargos ya venció.',
            ]);
        }

        return $subReloj;
    }

    /**
     * Reloj principal EJECUCION suspendido del expediente, o 422 si no existe.
     */
    protected function plazoEjecucionSuspendido(Expediente $expediente): Plazo
    {
        $reloj = Plazo::where('expediente_id', $expediente->id)
            ->where('tipo_plazo', static::TIPO_PLAZO_EJECUCION)
            ->where('estado', static::ESTADO_PLAZO_SUSPENDIDO)
            ->lockForUpdate()
            ->first();

        if ($reloj === null) {
            throw ValidationException::withMessages([
                'expediente' => 'No hay un reloj de EJECUCION suspendido que reanudar.',
            ]);
        }

        return $reloj;
    }

    /**
     * CatÃ¡logo de actuado por cÃ³digo.
     */
    protected function catalogoPorCodigo(string $codigo): CatalogoActuado
    {
        return CatalogoActuado::where('codigo', $codigo)->firstOrFail();
    }
}
