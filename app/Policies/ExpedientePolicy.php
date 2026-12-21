<?php

namespace App\Policies;

use App\Models\Adjunto;
use App\Models\CatalogoActuado;
use App\Models\Expediente;
use App\Models\Rol;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Services\AmpliacionService;
use App\Services\CierreExpedienteService;
use App\Services\DescargoFinancieroService;
use App\Services\PlanificacionService;
use App\Services\TransferenciaUnidadService;
use App\Services\TransparenciaService;

class ExpedientePolicy
{
    public function crearActuado(Usuario $user, Expediente $expediente, CatalogoActuado $catalogoActuado): bool
    {
        if (! $user->activo) {
            return false;
        }

        // B2.3 (RF-03): una causa remitida a unidad externa es de solo
        // lectura; ningún rol (incluida la Encargada) emite actuados mientras
        // permanezca en REMITIDO_UNIDAD_EXTERNA. También cubre la enmienda
        // (CTR-09), que autoriza por esta misma ability.
        if ($expediente->estadoActual?->codigo === TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA) {
            return false;
        }

        $esRolDelCatalogo = $catalogoActuado->perteneceAlRolConReglamento(
            rolId: $user->rol_id,
            reglamentoId: $expediente->reglamento_id,
        );

        if (($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA) {
            return $esRolDelCatalogo;
        }

        return $esRolDelCatalogo && $expediente->asignacionActiva?->usuario_id === $user->id;
    }

    /**
     * Evaluación de admisibilidad (RF-04): solo el operador que tiene el
     * expediente asignado en su bandeja. Sin excepciones para jerarquías.
     */
    public function evaluarAdmisibilidad(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        return $expediente->asignacionActiva?->usuario_id === $user->id;
    }

    public function bandejaSorteo(Usuario $user): bool
    {
        return $user->activo && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA;
    }

    public function operadorBandeja(Usuario $user): bool
    {
        if (! $user->activo) {
            return false;
        }

        return in_array($user->rol?->codigo ?? null, [
            Rol::CODIGO_TECNICO,
            Rol::CODIGO_AUD_JURIDICO,
            Rol::CODIGO_AUD_FINANCIERO,
        ], true);
    }

    public function view(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        if (($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA) {
            return true;
        }

        return $expediente->asignacionActiva?->usuario_id === $user->id;
    }

    /**
     * Apertura de causa nueva: solo rol VENTANILLA activo.
     */
    public function aperturaCausa(Usuario $user): bool
    {
        return $user->activo && ($user->rol?->codigo ?? null) === Rol::CODIGO_VENTANILLA;
    }

    /**
     * Historial de lectura de las causas registradas por la Ventanilla.
     */
    public function historialAperturas(Usuario $user): bool
    {
        return $user->activo && ($user->rol?->codigo ?? null) === Rol::CODIGO_VENTANILLA;
    }

    /**
     * Detalle de solo lectura: la Ventanilla solo ve las causas que aperturó.
     */
    public function verDetalleApertura(Usuario $user, Expediente $expediente): bool
    {
        return $this->historialAperturas($user) && $expediente->creado_por === $user->id;
    }

    /**
     * Historial de lectura de los operativos: Técnico, Auditor Jurídico y
     * Auditor Financiero consultan las causas por las que pasaron.
     */
    public function historialAsignaciones(Usuario $user): bool
    {
        return $user->activo && in_array($user->rol?->codigo ?? null, [
            Rol::CODIGO_TECNICO,
            Rol::CODIGO_AUD_JURIDICO,
            Rol::CODIGO_AUD_FINANCIERO,
        ], true);
    }

    /**
     * Detalle de solo lectura del historial operativo. Basta haber tenido una
     * asignación en el expediente, activa o inactiva. No amplía el permiso
     * general `view`, por lo que no habilita acciones ni descargas.
     */
    public function verDetalleHistorialAsignado(Usuario $user, Expediente $expediente): bool
    {
        return $this->historialAsignaciones($user)
            && $expediente->asignaciones()->where('usuario_id', $user->id)->exists();
    }

    /**
     * Historial general de solo lectura de la Encargada. No depende de
     * asignación: el control jerárquico le permite supervisar todas las causas,
     * incluidas las finalizadas y las remitidas a unidad externa.
     */
    public function historialGeneralEncargada(Usuario $user): bool
    {
        return $user->activo
            && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA;
    }

    /**
     * Detalle reducido del historial general. Es una consulta dedicada y no
     * amplía `view`: no habilita acciones ni descarga de adjuntos.
     */
    public function verDetalleHistorialEncargada(Usuario $user, Expediente $expediente): bool
    {
        return $this->historialGeneralEncargada($user);
    }

    /**
     * Boleta de apertura: la Ventanilla que registró la causa y la Encargada.
     * No se reutiliza `view` para no ampliar el acceso al detalle operativo.
     */
    public function descargarBoletaApertura(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($this->historialGeneralEncargada($user)) {
            return true;
        }

        return ($user->rol?->codigo ?? null) === Rol::CODIGO_VENTANILLA
            && (int) $expediente->creado_por === (int) $user->id;
    }

    /**
     * Ficha de sorteo: documento de constancia exclusivo de la Encargada,
     * tal como se definió para el módulo de historial general.
     */
    public function descargarFichaSorteo(Usuario $user, Expediente $expediente): bool
    {
        return $this->historialGeneralEncargada($user);
    }

    /**
     * Formato de observación (procedimiento de observación): lo consulta el
     * operador que tiene la causa asignada (RF-03), la Encargada y ADMIN.
     * No se reutiliza `view` ni `descargarFichaSorteo` para no exponerlo a la
     * Ventanilla ni a operadores sin banda.
     */
    public function verFormatoObservacion(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        $rol = $user->rol?->codigo ?? null;

        if (in_array($rol, [Rol::CODIGO_ENCARGADA, Rol::CODIGO_ADMIN], true)) {
            return true;
        }

        $esOperador = in_array($rol, [
            Rol::CODIGO_TECNICO,
            Rol::CODIGO_AUD_JURIDICO,
            Rol::CODIGO_AUD_FINANCIERO,
        ], true);

        return $esOperador && $expediente->asignacionActiva?->usuario_id === $user->id;
    }

    /**
     * Formato de rechazo de admisibilidad: mismas reglas de consulta que el
     * formato de observación (operador con causa asignada, Encargada, ADMIN).
     */
    public function verFormatoRechazo(Usuario $user, Expediente $expediente): bool
    {
        return $this->verFormatoObservacion($user, $expediente);
    }

    /**
     * Consulta de catalogos de soporte (actuados, reglamentos, estados):
     * roles operativos, Encargada y ADMIN activos. La Ventanilla accede
     * únicamente a reglamentos, que necesita para aperturar causas.
     */
    public function verCatalogoActuados(Usuario $user): bool
    {
        return $this->esRolConAccesoCatalogos($user);
    }

    public function verCatalogoReglamentos(Usuario $user): bool
    {
        return $this->esRolConAccesoCatalogos($user)
            || ($user->activo && ($user->rol?->codigo ?? null) === Rol::CODIGO_VENTANILLA);
    }

    public function verCatalogoEstados(Usuario $user): bool
    {
        return $this->esRolConAccesoCatalogos($user);
    }

    private function esRolConAccesoCatalogos(Usuario $user): bool
    {
        if (! $user->activo) {
            return false;
        }

        return in_array($user->rol?->codigo ?? null, [
            Rol::CODIGO_ENCARGADA,
            Rol::CODIGO_TECNICO,
            Rol::CODIGO_AUD_JURIDICO,
            Rol::CODIGO_AUD_FINANCIERO,
            Rol::CODIGO_ADMIN,
        ], true);
    }

    /**
     * RN-03: el operador asignado acepta la subsanación presentada por el
     * ciudadano. La Encargada solo recibe el aviso para su visto de revisado.
     */
    public function aceptarSubsanacion(Usuario $user, Expediente $expediente): bool
    {
        return $this->resolverSubsanacion($user, $expediente);
    }

    /**
     * RN-03 (presentar): el operador asignado registra los documentos que el
     * interesado presenta; el expediente permanece en EN_SUBSANACION.
     */
    public function presentarSubsanacion(Usuario $user, Expediente $expediente): bool
    {
        return $this->resolverSubsanacion($user, $expediente);
    }

    /**
     * RN-03/RN-08 (rechazar): el operador asignado rechaza la subsanación;
     * el expediente pasa a RECHAZADO y abre el plazo de impugnación.
     */
    public function rechazarSubsanacion(Usuario $user, Expediente $expediente): bool
    {
        return $this->resolverSubsanacion($user, $expediente);
    }

    private function resolverSubsanacion(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        $esOperativo = in_array($user->rol?->codigo ?? null, [
            Rol::CODIGO_TECNICO,
            Rol::CODIGO_AUD_JURIDICO,
            Rol::CODIGO_AUD_FINANCIERO,
        ], true);

        return $esOperativo
            && $expediente->asignacionActiva?->usuario_id === $user->id
            && in_array($expediente->estadoActual?->codigo, ['OBSERVADO', 'EN_SUBSANACION'], true);
    }

    /**
     * RN-08 (Remisión): solo el operador operativo con asignación activa
     * puede remitir para resolución un expediente en estado RECHAZADO.
     */
    public function remitirImpugnacion(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        $esOperativo = in_array($user->rol?->codigo ?? null, [
            Rol::CODIGO_TECNICO,
            Rol::CODIGO_AUD_JURIDICO,
            Rol::CODIGO_AUD_FINANCIERO,
        ], true);

        return $esOperativo
            && $expediente->asignacionActiva?->usuario_id === $user->id
            && $expediente->estadoActual?->codigo === 'RECHAZADO';
    }

    /**
     * RN-08 (Resolución): la Encargada de la misma unidad operativa, con la
     * bandeja activa, ratifica o revoca el rechazo. Los operadores ya no
     * resuelven: solo remiten la impugnación.
     */
    public function resolverImpugnacion(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo || ($user->rol?->codigo ?? null) !== Rol::CODIGO_ENCARGADA) {
            return false;
        }

        if ($expediente->estadoActual?->codigo !== 'EN_IMPUGNACION') {
            return false;
        }

        if ($expediente->asignacionActiva?->usuario_id !== $user->id) {
            return false;
        }

        $unidadOperativa = $expediente->unidadOperativaId();

        return $unidadOperativa === null || $user->unidad_id === $unidadOperativa;
    }

    /**
     * US-2.4: carga de planificación. Solo el operador con la bandeja activa
     * de un expediente en EN_PLANIFICACION, cuyo rol corresponda al tipo de
     * planificación de su reglamento (Técnico-AC022 → Cronograma; Auditor
     * AC054/055 → MPA), resuelto contra la tabla pivote del catálogo.
     */
    public function cargarPlanificacion(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($expediente->estadoActual?->codigo !== PlanificacionService::ESTADO_PLANIFICACION) {
            return false;
        }

        if ($expediente->asignacionActiva?->usuario_id !== $user->id) {
            return false;
        }

        $codigoCatalogo = match ($expediente->reglamento?->codigo) {
            PlanificacionService::REGLAMENTO_AC022 => PlanificacionService::CODIGO_ACT_CRONOGRAMA,
            PlanificacionService::REGLAMENTO_AC054,
            PlanificacionService::REGLAMENTO_AC055 => PlanificacionService::CODIGO_ACT_MPA,
            default => null,
        };

        if ($codigoCatalogo === null) {
            return false;
        }

        $catalogo = CatalogoActuado::where('codigo', $codigoCatalogo)->first();

        return $catalogo?->perteneceAlRolConReglamento(
            rolId: $user->rol_id,
            reglamentoId: $expediente->reglamento_id,
        ) ?? false;
    }

    /**
     * US-2.4: Visto Bueno a la Planificación. Solo la Encargada activa sobre
     * un expediente con MPA registrado y sin Visto Bueno previo; el estado
     * procesal no puede impedir la revisión de control.
     */
    public function aprobarPlanificacion(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo || ($user->rol?->codigo ?? null) !== Rol::CODIGO_ENCARGADA) {
            return false;
        }

        $tieneMpa = $expediente->actuados()
            ->whereHas('tipoActuado', fn ($query) => $query->where('codigo', PlanificacionService::CODIGO_ACT_MPA))
            ->exists();

        $tieneVistoBueno = $expediente->actuados()
            ->whereHas('tipoActuado', fn ($query) => $query->where('codigo', PlanificacionService::CODIGO_ACT_VISTO_BUENO))
            ->exists();

        return $tieneMpa && ! $tieneVistoBueno;
    }

    /**
     * US-2.5: devolución de la planificación con observaciones. Solo la
     * Encargada activa sobre un expediente en PENDIENTE_VISTO_BUENO.
     */
    public function devolverPlanificacion(Usuario $user, Expediente $expediente): bool
    {
        return $user->activo
            && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA
            && $expediente->estadoActual?->codigo === PlanificacionService::ESTADO_PENDIENTE_VISTO_BUENO;
    }

    /**
     * US-2.6: solicitud de ampliación de plazo. Solo el Técnico con la bandeja
     * activa de un expediente en EN_EJECUCION, cuyo rol corresponda al
     * reglamento AC022 (pivote del catálogo de actuados).
     */
    public function solicitarAmpliacion(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($expediente->estadoActual?->codigo !== AmpliacionService::ESTADO_EJECUCION) {
            return false;
        }

        if ($expediente->asignacionActiva?->usuario_id !== $user->id) {
            return false;
        }

        $catalogo = CatalogoActuado::where('codigo', AmpliacionService::CODIGO_ACT_SOLICITAR_AMPLIACION)->first();

        return $catalogo?->perteneceAlRolConReglamento(
            rolId: $user->rol_id,
            reglamentoId: $expediente->reglamento_id,
        ) ?? false;
    }

    /**
     * US-2.6: aprobación de la ampliación de plazo. Solo la Encargada activa
     * sobre un expediente en PENDIENTE_APROBACION_AMPLIACION.
     */
    public function aprobarAmpliacion(Usuario $user, Expediente $expediente): bool
    {
        return $user->activo
            && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA
            && $expediente->estadoActual?->codigo === AmpliacionService::ESTADO_PENDIENTE_APROBACION_AMPLIACION;
    }

    /**
     * E9-S1 (RN-10): derivación de NURED Hijo. Solo la Encargada activa
     * puede crear un expediente derivado a partir de un padre.
     */
    public function derivarNuredHijo(Usuario $user, Expediente $expediente): bool
    {
        return $user->activo
            && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA;
    }

    /**
     * E10-S1: Visto Bueno Final de cierre. Solo la Encargada activa sobre un
     * expediente en PENDIENTE_VISTO_BUENO_FINAL.
     */
    public function aprobarVistoBuenoFinal(Usuario $user, Expediente $expediente): bool
    {
        return $user->activo
            && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA
            && $expediente->estadoActual?->codigo === CierreExpedienteService::ESTADO_PENDIENTE_VISTO_BUENO_FINAL;
    }

    /**
     * E10-S2: reparto institucional de cierre. Solo la Encargada activa sobre
     * un expediente en LISTO_PARA_REPARTO.
     */
    public function ejecutarRepartoInstitucional(Usuario $user, Expediente $expediente): bool
    {
        return $user->activo
            && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA
            && $expediente->estadoActual?->codigo === CierreExpedienteService::ESTADO_LISTO_PARA_REPARTO;
    }

    /**
     * CTR-10 / B2.2 (RN-09 Fase 5): solicitud de incompetencia. Cualquier
     * operador operativo (Técnico, Auditor Jurídico, Auditor Financiero)
     * activo con el expediente en su bandeja; transversal a los acuerdos
     * (pivote con reglamento_id null). Nunca sobre una causa final ni ya
     * remitida a unidad externa; la Encargada no solicita.
     */
    public function solicitarIncompetencia(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($expediente->asignacionActiva?->usuario_id !== $user->id) {
            return false;
        }

        $estado = $expediente->estadoActual;

        if ($estado === null
            || $estado->es_final
            || $estado->codigo === TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA) {
            return false;
        }

        $catalogo = CatalogoActuado::where('codigo', TransparenciaService::CODIGO_ACT_SOLICITUD)->first();

        return $catalogo?->perteneceAlRolConReglamento(
            rolId: $user->rol_id,
            reglamentoId: $expediente->reglamento_id,
        ) ?? false;
    }

    /**
     * CTR-10 / B2.2: visto bueno de la solicitud de incompetencia. Solo la
     * Encargada activa y mientras la causa espera en EN_EVALUACION; la
     * existencia de la solicitud abierta la valida el service (422).
     */
    public function vistoBuenoIncompetencia(Usuario $user, Expediente $expediente): bool
    {
        return $user->activo
            && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA
            && $expediente->estadoActual?->codigo === TransparenciaService::ESTADO_ESPERA_VB;
    }

    /**
     * RF-05 / CTR-04 (B2.1): remisión a unidad externa. Solo la Encargada
     * activa y nunca sobre una causa ya remitida ni en un estado final
     * (el Reparto Institucional jamás transita por REMITIDO_UNIDAD_EXTERNA).
     */
    public function remitirUnidad(Usuario $user, Expediente $expediente): bool
    {
        if (! $user->activo || ($user->rol?->codigo ?? null) !== Rol::CODIGO_ENCARGADA) {
            return false;
        }

        $estado = $expediente->estadoActual;

        return $estado !== null
            && $estado->codigo !== TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA
            && ! $estado->es_final;
    }

    /**
     * RF-05 / CTR-05 (B2.1): recepción desde unidad externa. Solo la
     * Encargada activa y solo mientras la causa esté remitida.
     */
    public function registrarRecepcion(Usuario $user, Expediente $expediente): bool
    {
        return $user->activo
            && ($user->rol?->codigo ?? null) === Rol::CODIGO_ENCARGADA
            && $expediente->estadoActual?->codigo === TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA;
    }

    /**
     * Bandeja de entrada de una unidad externa. Regla por unidad, no por
     * rol: cualquier usuario activo cuya unidad no sea Control y
     * Fiscalización (incluida la Ventanilla de Representación Distrital y
     * los funcionarios de las otras unidades). Control y Fiscalización es
     * la casa: su gente usa las bandejas operativas normales.
     */
    public function bandejaUnidadExterna(Usuario $user): bool
    {
        if (! $user->activo || $user->unidad === null) {
            return false;
        }

        return $user->unidad->codigo !== Unidad::CODIGO_CONTROL;
    }

    /**
     * Consulta de solo lectura de un expediente recibido por la unidad del
     * usuario: existe al menos una remisión cuyo destino fue su unidad.
     * No habilita acciones ni escritura: la recepción la registra la
     * Encargada (CTR-05).
     */
    public function verDetalleUnidadExterna(Usuario $user, Expediente $expediente): bool
    {
        if (! $this->bandejaUnidadExterna($user)) {
            return false;
        }

        return $expediente->transferenciasUnidad()
            ->where('tipo', TransferenciaUnidadService::TIPO_REMISION)
            ->where('unidad_id', $user->unidad_id)
            ->exists();
    }

    /**
     * Descarga de un adjunto (RF-03 ampliado): quien puede `view` el
     * expediente baja cualquier adjunto (comportamiento histórico). Una
     * unidad externa solo baja: (1) los adjuntos del actuado que ampara una
     * transferencia inter-unidad de SU unidad (el PDF de la remisión que
     * le remitió la Encargada) y (2) los adjuntos de la solicitud de
     * incompetencia vinculada al visto bueno que originó esa remisión
     * (cadena solicitud_actuado_id), para que comprenda el motivo
     * recibido. Ningún otro actuado ni expediente.
     */
    public function descargarAdjunto(Usuario $user, Expediente $expediente, Adjunto $adjunto): bool
    {
        if ($this->view($user, $expediente)) {
            return true;
        }

        if ($adjunto->actuado_id === null || ! $this->verDetalleUnidadExterna($user, $expediente)) {
            return false;
        }

        if ($expediente->transferenciasUnidad()
            ->where('unidad_id', $user->unidad_id)
            ->where('actuado_id', $adjunto->actuado_id)
            ->exists()) {
            return true;
        }

        return $expediente->transferenciasUnidad()
            ->where('unidad_id', $user->unidad_id)
            ->whereHas('actuado', fn ($consulta) => $consulta
                ->where('contenido->solicitud_actuado_id', $adjunto->actuado_id))
            ->exists();
    }

    /**
     * E7-S* (RN-09): la comunicación de hallazgos exige al Auditor Financiero
     * activo, asignado a la bandeja del expediente, en estado EN_EJECUCION,
     * dentro de la auditoría financiera (AC055).
     */
    public function comunicarHallazgos(Usuario $user, Expediente $expediente): bool
    {
        return $this->puedeTramitarDescargos($user, $expediente, DescargoFinancieroService::CODIGO_ACT_COMUNICACION);
    }

    /**
     * E7-S* (RN-09): la recepción de descargos comparte los requisitos de
     * bandeja y competencia de la comunicación de hallazgos.
     */
    public function recibirDescargos(Usuario $user, Expediente $expediente): bool
    {
        return $this->puedeTramitarDescargos($user, $expediente, DescargoFinancieroService::CODIGO_ACT_RECEPCION);
    }

    /**
     * Requisitos comunes de la fase de descargos: rol Auditor Financiero
     * activo, bandeja propia y expediente en ejecución bajo el AC055.
     */
    private function puedeTramitarDescargos(Usuario $user, Expediente $expediente, string $codigoActuado): bool
    {
        if (! $user->activo) {
            return false;
        }

        if (($user->rol?->codigo ?? null) !== Rol::CODIGO_AUD_FINANCIERO) {
            return false;
        }

        if ($expediente->estadoActual?->codigo !== DescargoFinancieroService::ESTADO_EJECUCION) {
            return false;
        }

        if ($expediente->asignacionActiva?->usuario_id !== $user->id) {
            return false;
        }

        if ($expediente->reglamento?->codigo !== DescargoFinancieroService::REGLAMENTO_AC055) {
            return false;
        }

        $catalogo = CatalogoActuado::where('codigo', $codigoActuado)->first();

        return $catalogo?->perteneceAlRolConReglamento(
            rolId: $user->rol_id,
            reglamentoId: $expediente->reglamento_id,
        ) ?? false;
    }
}
