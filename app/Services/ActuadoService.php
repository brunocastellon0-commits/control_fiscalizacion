<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\Asignacion;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\ParametroPlazo;
use App\Models\Plazo;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActuadoService
{
    /**
     * Código del actuado automático que cierra el hueco AUD-0021 #2:
     * toda transición que aterrice en ADMITIDO continúa a EN_PLANIFICACION.
     */
    public const CODIGO_PASO_PLANIFICACION = 'ACT_PASO_PLANIFICACION';

    /**
     * Código del actuado de salida de éxito de EN_SUBSANACION (RN-03,
     * AUD-0032 / B1.4): acepta la subsanación presentada, retorna el
     * expediente a EN_EVALUACION y cierra su reloj de subsanación.
     */
    public const CODIGO_ACEPTACION_SUBSANACION = 'ACT_SUBSANACION_ACEPTADA';

    /**
     * Mapa histórico de plazos que abre cada actuado. Se usa como fallback
     * cuando el catálogo no trae `abre_tipo_plazo` configurado en BD.
     */
    protected const MAPA_TIPO_PLAZO = [
        'ACT_SORTEO_INICIAL' => 'EVALUACION',
        'ACT_OBSERVACION' => 'SUBSANACION',
        'ACT_ADMISION' => 'PLANIFICACION',
        'ACT_CRONOGRAMA_TRABAJO' => 'EJECUCION',
        // El reloj de EJECUCION lo abre el MPA (AC054/055) o el Cronograma
        // (AC022); el Visto Bueno es solo una revisión, no cambia plazos.
        'ACT_MPA' => 'EJECUCION',
        'ACT_RECHAZO' => 'IMPUGNACION_REMITIR',
        'ACT_SUBSANACION_RECHAZADA' => 'IMPUGNACION_REMITIR',
        'ACT_SUBSANACION_ACEPTADA' => 'PLANIFICACION',
        'ACT_REMITIR_IMPUGNACION' => 'IMPUGNACION_RESOLVER',
        'ACT_RESOLUCION_REVOCA_RECHAZO' => 'PLANIFICACION',
        'ACT_DEVOLUCION_OBSERVACION' => 'PLANIFICACION',
    ];

    /**
     * Mapa histórico de relojes que cierra cada actuado, usado como fallback
     * cuando el catálogo no trae `cierra_tipos_plazo` configurado en BD.
     */
    protected const MAPA_CIERRA_PLAZO = [
        'ACT_ADMISION' => ['EVALUACION'],
        'ACT_OBSERVACION' => ['EVALUACION'],
        self::CODIGO_ACEPTACION_SUBSANACION => ['SUBSANACION'],
        'ACT_SUBSANACION_RECHAZADA' => ['SUBSANACION'],
        'ACT_INFORME_FINAL' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_INFORME_AUDITORIA_FINANCIERA_CON_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_INFORME_AUDITORIA_FINANCIERA_SIN_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD_RECOMENDACION' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD_RECOMENDACION' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_INFORME_AUDITORIA_JURIDICA_CON_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_INFORME_AUDITORIA_JURIDICA_SIN_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_VISTO_BUENO_FINAL' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        'ACT_REPARTO_INSTITUCIONAL' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
    ];

    protected ?int $estadoAdmitidoId = null;

    protected bool $estadoAdmitidoResuelto = false;

    public function __construct(
        protected PlazoCalculatorService $calculadoraPlazo,
        protected AdjuntoService $adjuntoService,
    ) {}

    /**
     * La configuración de plazos (qué abre/cierra) se administra en BD
     * (`catalogo_actuados.abre_tipo_plazo` / `cierra_tipos_plazo`). Los flujos
     * con reglas especiales siguen identificándose por código en este servicio.
     */

    /**
     * Registra un actuado de forma inmutable (append-only), transiciona el
     * estado del expediente, actualiza la bandeja y abre plazos si aplica.
     *
     * El `hash_anterior` y `hash_actuado` los calcula el trigger de MySQL.
     *
     * @param  Carbon|null  $fechaLimiteExplicita  Fecha límite calendario para
     *                                             plazos de límite fijo (ej. MPA de AC054/055): anula el cálculo
     *                                             por días hábiles. `null` conserva el cálculo normativo estándar.
     * @param  int|null  $estadoNuevoIdExplicito  Estado destino override para
     *                                            actuados cuyo catálogo no define un destino (RN-10): recibe el
     *                                            estado actual del expediente como no-op. `null` usa el catálogo.
     * @param  bool  $cambiarFase  P1: `false` registra el actuado sin aplicar
     *                             la transición de fase (queda como cambio pendiente en
     *                             `contenido.cambiar_fase`); `true` (default) aplica la
     *                             transición en el mismo alta, como siempre.
     */
    public function registerActuado(
        Expediente $expediente,
        CatalogoActuado $catalogoActuado,
        Usuario $emisor,
        string $descripcion,
        ?int $usuarioDestinoId = null,
        array $metadatos = [],
        ?string $ipOrigen = null,
        ?UploadedFile $adjunto = null,
        ?Carbon $fechaLimiteExplicita = null,
        ?int $estadoNuevoIdExplicito = null,
        bool $cambiarFase = true,
        ?int $diasHabilesExplicitos = null,
    ): Actuado {
        return DB::transaction(function () use (
            $expediente,
            $catalogoActuado,
            $emisor,
            $descripcion,
            $usuarioDestinoId,
            $metadatos,
            $ipOrigen,
            $adjunto,
            $fechaLimiteExplicita,
            $estadoNuevoIdExplicito,
            $cambiarFase,
            $diasHabilesExplicitos,
        ) {
            // D-6g (AUD-0033): bloqueo pesimista del expediente antes de
            // validar el estado origen, para que dos emisiones concurrentes
            // no puedan pasar ambas la validación con un estado desactualizado.
            $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);

            if ($catalogoActuado->requiere_adjunto && $adjunto === null) {
                throw ValidationException::withMessages([
                    'adjunto' => 'Este actuado exige adjuntar un documento.',
                ]);
            }

            $this->verificarEstadoOrigen($expediente, $catalogoActuado);

            // B1.4 (AUD-0031/0032): la aceptación de subsanación solo es
            // válida mientras su reloj no haya vencido.
            $this->verificarPlazoSubsanacionNoVencido($expediente, $catalogoActuado);

            $estadoAnteriorId = $expediente->estado_actual_id;
            $estadoNuevoId = $estadoNuevoIdExplicito ?? $catalogoActuado->estado_destino_id;
            $hayTransicion = $estadoNuevoId !== null && $estadoNuevoId !== $estadoAnteriorId;

            // P1: solo puede haber un cambio de fase pendiente por expediente.
            if ($hayTransicion && $this->fasePendiente($expediente) !== null) {
                throw ValidationException::withMessages([
                    'cambiar_fase' => 'Hay un cambio de fase pendiente por aplicar antes de emitir otro actuado que cambie de fase.',
                ]);
            }

            $aplicarTransicion = $hayTransicion ? $cambiarFase : true;

            $contenido = array_merge(
                ['descripcion' => $descripcion],
                $metadatos,
            );

            if ($usuarioDestinoId !== null) {
                $contenido['usuario_destino_id'] = $usuarioDestinoId;
            }

            if ($hayTransicion && ! $aplicarTransicion) {
                $contenido['cambiar_fase'] = false;
            }

            $actuado = Actuado::create([
                'expediente_id' => $expediente->id,
                'catalogo_actuado_id' => $catalogoActuado->id,
                'usuario_id' => $emisor->id,
                'estado_anterior_id' => $estadoAnteriorId,
                'estado_nuevo_id' => $estadoNuevoId,
                'contenido' => $contenido,
                'actuado_referencia_id' => null,
                'ip_origen' => $ipOrigen,
            ]);

            // La cadena de custodia (hash_anterior/hash_actuado) la resuelve el
            // trigger BEFORE INSERT de MySQL; refresh() trae esos valores a la
            // instancia para que queden disponibles sin recargar el registro.
            $actuado->refresh();

            if ($aplicarTransicion && $estadoNuevoId !== null) {
                $expediente->update([
                    'estado_actual_id' => $estadoNuevoId,
                ]);
            }

            if ($usuarioDestinoId !== null) {
                $this->reasignarBandeja($expediente, $usuarioDestinoId, $actuado);
            }

            if ($aplicarTransicion) {
                // B1.3 (AUD-0030): primero cierra los relojes de la fase que el
                // actuado concluye; después abre los de la nueva fase si aplica.
                $this->cerrarPlazosDeFase($expediente, $catalogoActuado, $actuado);

                $this->abrirPlazoSiAplica($expediente, $catalogoActuado, $actuado, $fechaLimiteExplicita, $diasHabilesExplicitos);
            }

            if ($adjunto !== null) {
                $this->adjuntoService->guardarParaActuado($actuado, $adjunto, $emisor);
            }

            // D-6b (AUD-0033): el único camino real hacia ADMITIDO es la
            // revocación del rechazo; en la misma transacción el expediente
            // continúa a EN_PLANIFICACION con un actuado formal encadenado.
            if ($aplicarTransicion
                && $estadoNuevoId !== null
                && $estadoAnteriorId !== $estadoNuevoId
                && $estadoNuevoId === $this->estadoAdmitidoId()) {
                $this->registrarPasoPlanificacion($expediente, $emisor);
            }
            // Derivación automática: si el informe técnico recomienda auditoría (AC_022),
            // se crea el NURED hijo en PENDIENTE_SORTEO para sorteo por la Encargada
            // (destino Auditoría Jurídica / AC_054). Actor = quien registró el informe.
            $this->crearHijoPorRecomendacionSiAplica($expediente, $catalogoActuado, $emisor, $ipOrigen);

            return $actuado;
        }, 3);
    }

    /**
     * P1: último actuado del expediente con un cambio de fase registrado sin
     * aplicar: destino distinto del origen, origen = estado actual y marcador
     * `contenido.cambiar_fase = false` (solo lo escriben las altas diferidas;
     * los actuados históricos no lo traen y su transición ya se aplicó en el
     * mismo alta). La igualdad origen/estado actual garantiza que la
     * transición siga siendo aplicable.
     */
    public function fasePendiente(Expediente $expediente): ?Actuado
    {
        return Actuado::query()
            ->where('expediente_id', $expediente->id)
            ->whereNotNull('estado_nuevo_id')
            ->whereColumn('estado_nuevo_id', '!=', 'estado_anterior_id')
            ->where('estado_anterior_id', $expediente->estado_actual_id)
            ->where('contenido->cambiar_fase', 'false')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * P1: aplica el cambio de fase pendiente del expediente con la misma
     * transacción completa que habría hecho registerActuado: estado, bandeja,
     * cierre/apertura de relojes y salto D-6b. El actuado pendiente no se
     * modifica (append-only): deja de estar pendiente porque el estado actual
     * pasa a coincidir con su destino.
     *
     * @throws ValidationException Cuando no hay cambio pendiente por aplicar.
     */
    public function pasarFase(Expediente $expediente, Usuario $emisor): Actuado
    {
        return DB::transaction(function () use ($expediente, $emisor) {
            $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);

            $pendiente = $this->fasePendiente($expediente);

            if ($pendiente === null) {
                throw ValidationException::withMessages([
                    'cambiar_fase' => 'No hay un cambio de fase pendiente por aplicar.',
                ]);
            }

            $catalogoActuado = $pendiente->tipoActuado;
            $estadoNuevoId = (int) $pendiente->estado_nuevo_id;

            $expediente->update([
                'estado_actual_id' => $estadoNuevoId,
            ]);

            $usuarioDestinoId = $pendiente->contenido['usuario_destino_id'] ?? null;

            if ($usuarioDestinoId !== null) {
                $this->reasignarBandeja($expediente, (int) $usuarioDestinoId, $pendiente);
            }

            $this->cerrarPlazosDeFase($expediente, $catalogoActuado, $pendiente);

            $this->abrirPlazoSiAplica($expediente, $catalogoActuado, $pendiente);

            if ($estadoNuevoId === $this->estadoAdmitidoId()) {
                $this->registrarPasoPlanificacion($expediente, $emisor);
            }

            return $pendiente;
        }, 3);
    }

    /**
     * D-6g (AUD-0033): valida que el estado actual del expediente coincida
     * con el estado origen definido en el catálogo para el actuado. Un origen
     * null significa que el actuado es aplicable desde cualquier estado
     * (actuados no-op como la creación de NURED Hijo o el registro de
     * digitalización). Debe invocarse siempre con el expediente bajo
     * lockForUpdate para que la validación sea atómica frente a concurrencia.
     *
     * @throws ValidationException Cuando el estado actual no es el esperado.
     */
    protected function verificarEstadoOrigen(Expediente $expediente, CatalogoActuado $catalogoActuado): void
    {
        if ($catalogoActuado->estado_origen_id === null) {
            return;
        }

        if ($catalogoActuado->estado_origen_id === $expediente->estado_actual_id) {
            return;
        }

        $esperado = CatalogoEstado::find($catalogoActuado->estado_origen_id)?->codigo
            ?? $catalogoActuado->estado_origen_id;
        $actual = CatalogoEstado::find($expediente->estado_actual_id)?->codigo
            ?? $expediente->estado_actual_id;

        throw ValidationException::withMessages([
            'estado_origen_id' => "El actuado {$catalogoActuado->codigo} solo puede emitirse desde el estado {$esperado}; el expediente está en {$actual}.",
        ]);
    }

    /**
     * B1.4 (AUD-0031/0032): condición de vencimiento para la aceptación de
     * subsanación (RN-03). El vencimiento temporal es independiente de la
     * ejecución del CRON: si `fecha_limite` ya fue superada — comparación
     * estricta contra la fecha actual en la timezone institucional
     * (`app.timezone` = America/La_Paz; la columna `plazos.fecha_limite` es
     * `date`, sin componente horario, y el modelo la castea a `date`) — o el
     * plazo ya está VENCIDO (marca de una corrida previa del CRON), la
     * aceptación se rechaza con 422. Sin plazo parametrizado no hay
     * vencimiento que validar y la aceptación procede; el CRON ejecuta
     * posteriormente la consecuencia del vencimiento (archivo por abandono).
     *
     * @throws ValidationException Cuando el plazo de subsanación ya venció.
     */
    protected function verificarPlazoSubsanacionNoVencido(Expediente $expediente, CatalogoActuado $catalogoActuado): void
    {
        if ($catalogoActuado->codigo !== static::CODIGO_ACEPTACION_SUBSANACION) {
            return;
        }

        $plazo = Plazo::query()
            ->where('expediente_id', $expediente->id)
            ->where('tipo_plazo', 'SUBSANACION')
            ->whereIn('estado', ['VIGENTE', 'VENCIDO'])
            ->orderByDesc('id')
            ->first();

        if ($plazo === null) {
            return;
        }

        if ($plazo->estado === 'VENCIDO' || $plazo->fecha_limite->lt(today())) {
            throw ValidationException::withMessages([
                'plazo' => 'El plazo de subsanación ya venció; no se puede aceptar la subsanación.',
            ]);
        }
    }

    /**
     * D-6b (AUD-0033): emite el actuado automático ACT_PASO_PLANIFICACION
     * dentro de la misma transacción que dejó el expediente en ADMITIDO.
     * No lleva usuario_destino (la bandeja ya la reasignó la revocación) y
     * no tiene entrada en MAPA_TIPO_PLAZO (el plazo PLANIFICACION lo abre
     * la revocación).
     */
    protected function registrarPasoPlanificacion(Expediente $expediente, Usuario $emisor): Actuado
    {
        $catalogoPaso = CatalogoActuado::where('codigo', static::CODIGO_PASO_PLANIFICACION)->firstOrFail();

        return $this->registerActuado(
            expediente: $expediente,
            catalogoActuado: $catalogoPaso,
            emisor: $emisor,
            descripcion: 'Paso automático a EN_PLANIFICACION tras aterrizar en ADMITIDO (AUD-0033, D-6b).',
            metadatos: [
                'tipo' => 'AUTOMATICO',
                'motivo' => 'PASO_ADMITIDO_PLANIFICACION',
            ],
        );
    }

    /**
     * ID del estado ADMITIDO, resuelto una sola vez por instancia. Devuelve
     * null cuando el catálogo de estados no define ADMITIDO (fixtures de
     * tests parciales): en ese caso ningún actuado puede aterrizar ahí y el
     * paso automático no aplica.
     */
    protected function estadoAdmitidoId(): ?int
    {
        if (! $this->estadoAdmitidoResuelto) {
            $this->estadoAdmitidoId = CatalogoEstado::where('codigo', 'ADMITIDO')->first()?->id;
            $this->estadoAdmitidoResuelto = true;
        }

        return $this->estadoAdmitidoId;
    }

    /**
     * Cierra la bandeja activa previa y crea una nueva asignación para el
     * usuario destino, tomando su rol.
     */
    protected function reasignarBandeja(Expediente $expediente, int $usuarioDestinoId, Actuado $actuado): void
    {
        Asignacion::where('expediente_id', $expediente->id)
            ->where('activa', true)
            ->update(['activa' => false]);

        $usuarioDestino = Usuario::findOrFail($usuarioDestinoId);

        Asignacion::create([
            'expediente_id' => $expediente->id,
            'usuario_id' => $usuarioDestinoId,
            'rol_id' => $usuarioDestino->rol_id,
            'actuado_origen_id' => $actuado->id,
            'fecha_asignacion' => now(),
            'activa' => true,
        ]);
    }

    /**
     * Abre un plazo cuando el actuado tiene un tipo de plazo asociado.
     *
     * Cuando se recibe una fecha límite explícita (MPA de AC054/055) esta
     * prevalece sobre el cálculo por días hábiles: el plazo pasa a límite
     * fijo, sin parámetro y con dias_habiles_otorgados 0 (informativo, RN-05).
     * El inicio del reloj es el día hábil siguiente a la presentación.
     */
    protected function abrirPlazoSiAplica(
        Expediente $expediente,
        CatalogoActuado $catalogoActuado,
        Actuado $actuado,
        ?Carbon $fechaLimiteExplicita = null,
        ?int $diasHabilesExplicitos = null,
    ): void {
        $tipoPlazo = $this->resolveTipoPlazo($catalogoActuado);

        if ($tipoPlazo === null) {
            return;
        }

        if ($tipoPlazo === 'EVALUACION'
            && in_array($expediente->reglamento?->codigo, ['AC_054_2018', 'AC_055_2018'], true)) {
            return;
        }

        // B3.2 (RN-05 / AUD-0024): el subtipo del reloj de ejecución se
        // deriva de la naturaleza del expediente. Un expediente sin
        // naturaleza (histórico o NURED hijo pendiente de decisión
        // institucional) no puede abrir EJECUCION con días parametrizados:
        // se rechaza con 422 en lugar de asumir 10/15 días en silencio.
        // El camino con fecha límite explícita (MPA de auditorías, AC054/055)
        // no depende del subtipo y no se bloquea.
        if ($tipoPlazo === 'EJECUCION'
            && $expediente->naturaleza === null
            && $fechaLimiteExplicita === null) {
            throw ValidationException::withMessages([
                'naturaleza' => 'El expediente no tiene naturaleza asignada; no es posible abrir el reloj de ejecución (B3.2).',
            ]);
        }

        $subtipo = $tipoPlazo === 'EJECUCION'
            ? $this->resolveSubtipoEjecucion($expediente)
            : null;

        $parametro = ParametroPlazo::where('reglamento_id', $expediente->reglamento_id)
            ->where('tipo_plazo', $tipoPlazo)
            ->where('subtipo', $subtipo)
            ->first();

        if ($parametro === null && $subtipo !== null) {
            $parametro = ParametroPlazo::where('reglamento_id', $expediente->reglamento_id)
                ->where('tipo_plazo', $tipoPlazo)
                ->whereNull('subtipo')
                ->first();
        }

        if ($parametro === null && $fechaLimiteExplicita === null) {
            return;
        }

        if ($fechaLimiteExplicita !== null) {
            $fechaLimite = $fechaLimiteExplicita->copy()->endOfDay();
            $fechaInicio = $this->calculadoraPlazo->nextBusinessDay(now());
            $diasOtorgados = $diasHabilesExplicitos ?? $parametro?->dias_habiles ?? 0;
        } else {
            $fechaLimite = $this->calculadoraPlazo->calculateDueDate(now(), $parametro->dias_habiles);
            $fechaInicio = now();
            $diasOtorgados = $parametro->dias_habiles;
        }

        $snapshot = [
            'reglamento_id' => $expediente->reglamento_id,
            'reglamento_codigo' => $expediente->reglamento?->codigo,
            'reglamento_version' => $expediente->reglamento?->version,
            'tipo_plazo' => $tipoPlazo,
            'subtipo' => $parametro?->subtipo ?? $subtipo,
            'modo_calculo' => $parametro?->modo_calculo ?? ($fechaLimiteExplicita !== null ? ParametroPlazo::MODO_FECHA_MPA : ParametroPlazo::MODO_DIAS_HABILES),
            'dias_habiles' => $diasHabilesExplicitos ?? $parametro?->dias_habiles,
            'base_legal' => $parametro?->base_legal,
        ];

        Plazo::create([
            'expediente_id' => $expediente->id,
            'tipo_plazo' => $tipoPlazo,
            'parametro_plazo_id' => $parametro?->id,
            'reglamento_version_id' => $expediente->reglamento_id,
            'dias_habiles_otorgados' => $diasOtorgados,
            'fecha_inicio' => $fechaInicio,
            'fecha_limite' => $fechaLimite,
            'fecha_limite_origen' => $fechaLimiteExplicita !== null ? 'MPA' : 'CALCULADO',
            'estado' => 'VIGENTE',
            'config_snapshot' => $snapshot,
            'actuado_disparador_id' => $actuado->id,
        ]);
    }

    /**
     * Devuelve el tipo de plazo que abre un actuado, o null si ninguno.
     */
    protected function resolveTipoPlazo(CatalogoActuado $catalogoActuado): ?string
    {
        return $catalogoActuado->abre_tipo_plazo
            ?? static::MAPA_TIPO_PLAZO[$catalogoActuado->codigo]
            ?? null;
    }

    /**
     * B1.3 (AUD-0030): cierra los relojes VIGENTES de la fase que el actuado
     * concluye, dentro de la misma transacción y lock de registerActuado.
     *
     * Solo actualiza filas en estado VIGENTE (idempotente) y deja intactos los
     * SUSPENDIDO (congelación por transparencia), los relojes pausados de
     * descargos y cualquier otro tipo fuera de MAPA_CIERRA_PLAZO. El cierre
     * queda firmado por el actuado que lo causó: no existe `fecha_cierre` en
     * la tabla `plazos` (decisión de B1.3, opción A sin migración), por lo que
     * la fecha de cierre se deriva de `actuados.fecha_hora` vía
     * `actuado_cierre_id`.
     */
    protected function cerrarPlazosDeFase(
        Expediente $expediente,
        CatalogoActuado $catalogoActuado,
        Actuado $actuado,
    ): void {
        $tipos = is_array($catalogoActuado->cierra_tipos_plazo)
            ? $catalogoActuado->cierra_tipos_plazo
            : (static::MAPA_CIERRA_PLAZO[$catalogoActuado->codigo] ?? []);

        if ($tipos === []) {
            return;
        }

        Plazo::query()
            ->where('expediente_id', $expediente->id)
            ->whereIn('tipo_plazo', $tipos)
            ->where('estado', 'VIGENTE')
            ->update([
                'estado' => 'CERRADO',
                'actuado_cierre_id' => $actuado->id,
            ]);
    }

    /**
     * Resuelve el subtipo del plazo de ejecución a partir de la naturaleza
     * del expediente (B3.2, RN-05): JURISDICCIONAL (10 días hábiles) o
     * ADMINISTRATIVA (15 en AC022). Puede ser null solo en el camino con
     * fecha límite explícita (MPA), donde el subtipo no interviene — el
     * caller (`abrirPlazoSiAplica`) ya bloquea con 422 el caso null sin
     * fecha explícita. La ampliación (+5, ambas naturalezas) usa
     * EJECUCION_AMPLIADA sin subtipo.
     */
    /**
     * Derivacion automatica de NURED hijo cuando el tecnico registra un informe
     * final con recomendacion de auditoria (AC_022). Crea el hijo en
     * PENDIENTE_SORTEO (destino Auditoria Juridica / AC_054) para que la
     * Encargada lo sortee. El actor registrado es quien emitio el informe.
     */
    protected function crearHijoPorRecomendacionSiAplica(
        Expediente $expediente,
        CatalogoActuado $catalogoActuado,
        Usuario $emisor,
        ?string $ipOrigen = null,
    ): void {
        $codigosRecomendacion = [
            'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD_RECOMENDACION',
            'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD_RECOMENDACION',
        ];

        if (! in_array($catalogoActuado->codigo, $codigosRecomendacion, true)) {
            return;
        }

        // Evitar duplicado si ya se genero un hijo para este expediente.
        $yaTieneHijo = Expediente::where('expediente_padre_id', $expediente->id)->exists();
        if ($yaTieneHijo) {
            return;
        }

        app(NuredHijoService::class)->crearHijo(
            padre: $expediente,
            actor: $emisor,
            motivo: 'Derivacion automatica por recomendacion de auditoria (informe tecnico).',
            viaDestino: 'JURIDICO',
            ipOrigen: $ipOrigen,
        );
    }

    protected function resolveSubtipoEjecucion(Expediente $expediente): ?string
    {
        return $expediente->naturaleza;
    }

    /**
     * Pausa el reloj de ejecución (MPA) conservation el tiempo restante.
     * Se llama al emitir ACT_COMUNICACION_HALLAZGOS en AC055.
     * Actualiza el estado a CONGELADO y guarda los días_restantes.
     */
    protected function pausarRelojoEjecucion(Expediente $expediente, Actuado $actuador): void
    {
        $plazo = Plazo::query()
            ->where('expediente_id', $expediente->id)
            ->where('tipo_plazo', 'EJECUCION')
            ->where('estado', 'VIGENTE')
            ->orderByDesc('id')
            ->first();

        if ($plazo === null) {
            return;
        }

        $diasRestantes = $this->calculadoraPlazo->businessDaysBetween($plazo->fecha_limite, now());

        $plazo->update([
            'estado' => 'CONGELADO',
            'tiempo_restante_dias' => $diasRestantes,
            'actuado_congelacion_id' => $actuador->id,
            'fecha_congelacion' => now(),
        ]);
    }

    /**
     * Reanuda el reloj de ejecución (MPA) con el tiempo restante conservado.
     * Se llama al registrar ACT_RECEPCION_DESCARGOS en AC055.
     * Restaura el estado a VIGENTE y recalcula la fecha_limite con los días que quedaban.
     */
    protected function reanudarRelojoEjecucion(Expediente $expediente): void
    {
        $plazo = Plazo::query()
            ->where('expediente_id', $expediente->id)
            ->where('tipo_plazo', 'EJECUCION')
            ->where('estado', 'CONGELADO')
            ->orderByDesc('id')
            ->first();

        if ($plazo === null || ! isset($plazo->tiempo_restante_dias)) {
            return;
        }

        $diasRestantes = $plazo->tiempo_restante_dias;
        $nuevaFechaLimite = $this->calculadoraPlazo->calculateDueDate(now(), $diasRestantes);

        $plazo->update([
            'estado' => 'VIGENTE',
            'fecha_limite' => $nuevaFechaLimite,
            'tiempo_restante_dias' => null,
            'actuado_congelacion_id' => null,
            'fecha_congelacion' => null,
        ]);
    }

    /**
     * Inicia el reloj de descargos (5 días hábiles) de manera independiente.
     * Se llama al emitir ACT_COMUNICACION_HALLAZGOS en AC055, después de pausar
     * el reloj de ejecución. Crea un nuevo registro de Plazo con tipo_plazo 'DESCARGOS'.
     */
    protected function iniciarRelojoDescargos(Expediente $expediente, Actuado $actuador): void
    {
        // Verificar si ya existe un reloj de descargos activo
        $descargoExistente = Plazo::query()
            ->where('expediente_id', $expediente->id)
            ->where('tipo_plazo', 'DESCARGOS')
            ->where('estado', 'VIGENTE')
            ->first();

        if ($descargoExistente !== null) {
            return; // Ya hay un reloj de descargos activo
        }

        $fechaInicio = $this->calculadoraPlazo->nextBusinessDay(now());
        $fechaLimite = $this->calculadoraPlazo->calculateDueDate(now(), 5);

        Plazo::create([
            'expediente_id' => $expediente->id,
            'tipo_plazo' => 'DESCARGOS',
            'dias_habiles_otorgados' => 5,
            'fecha_inicio' => $fechaInicio,
            'fecha_limite' => $fechaLimite,
            'estado' => 'VIGENTE',
            'actuado_disparador_id' => $actuador->id,
            'config_snapshot' => [
                'tipo_plazo' => 'DESCARGOS',
                'dias_habiles' => 5,
                'base_legal' => 'Acuerdo 055 - Fase de descargos',
            ],
        ]);
    }

    /**
     * Finaliza el reloj de descargos y reanuda el de ejecución.
     * Se llama al registrar ACT_RECEPCION_DESCARGOS en AC055.
     * Cierra el plazo DESCARGOS y reanuda el MPA con el tiempo que quedaba.
     */
    protected function finalizarRelojoDescargos(Expediente $expediente, Actuado $actuador): void
    {
        $plazoDescargo = Plazo::query()
            ->where('expediente_id', $expediente->id)
            ->where('tipo_plazo', 'DESCARGOS')
            ->where('estado', 'VIGENTE')
            ->orderByDesc('id')
            ->first();

        if ($plazoDescargo === null) {
            return;
        }

        // Marcar el plazo de descargos como CERRADO
        $plazoDescargo->update([
            'estado' => 'CERRADO',
            'actuado_cierre_id' => $actuador->id,
        ]);

        // Reanudar el reloj de ejecución con el tiempo que quedó
        $this->reanudarRelojoEjecucion($expediente);
    }
}
