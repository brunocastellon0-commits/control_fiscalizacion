@extends('layouts.app')

@section('titulo', 'Detalle de Expediente')

@section('contenido')
    @php
        $rolUsuario = auth()->user()?->rol?->codigo;
    @endphp
    <div x-data="detalleExpediente({{ (int) $expedienteId }}, @js($rolUsuario), @js(auth()->id()))" x-init="init()" @keydown.escape.window="hashActuado = null; avisoPaso = null" class="p-6" x-cloak>
        <div x-show="loading" class="flex justify-center py-20">
            <i class="fa-solid fa-circle-notch fa-spin text-4xl text-verde-institucional"></i>
        </div>

        <template x-if="!loading && error">
            <div class="bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-5 text-sm">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                <span x-text="error"></span>
                <a href="/expedientes" class="ml-3 underline font-medium">Volver a la bandeja</a>
            </div>
        </template>

        <template x-if="!loading && !error && expediente">
            <div class="space-y-6">
                <div class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
                    <div class="bg-[#0F4C3A] px-5 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-200/80 mr-1">Expediente</p>
                                    <h1 class="text-xl sm:text-2xl font-mono font-bold text-white" x-text="expediente.nurej_code"></h1>
                                    <span class="px-2.5 py-1 text-[11px] font-bold rounded border"
                                        :class="claseBadgeEstadoCaratula()"
                                        x-text="expediente.estado_actual?.nombre || expediente.estado_actual?.codigo || 'Sin estado'"></span>
                                </div>

                                <template x-if="expediente.asignacion_activa?.usuario">
                                    <p class="text-xs text-emerald-50/90">
                                        <span class="text-emerald-100/70">Responsable:</span>
                                        <span class="font-semibold text-white" x-text="(expediente.asignacion_activa.usuario.nombres || '') + ' ' + (expediente.asignacion_activa.usuario.apellidos || '')"></span>
                                        <span class="ml-1 px-2 py-0.5 rounded bg-white/15 text-white/90" x-text="expediente.asignacion_activa.rol?.nombre || expediente.asignacion_activa.rol?.codigo || ''"></span>
                                    </p>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="border-b border-gris-claro px-4 py-3 sm:px-5 bg-white">
                        @include('expedientes.detalle.pasos')
                    </div>
                    <div x-show="avisoPaso" x-cloak class="border-t border-amber-300 bg-amber-50 px-5 py-3 flex items-start gap-3 text-sm text-amber-900">
                        <i class="fa-solid fa-circle-info mt-0.5 shrink-0"></i>
                        <div class="flex-1">
                            <p class="font-semibold" x-text="avisoPaso?.titulo"></p>
                            <p class="mt-0.5" x-text="avisoPaso?.mensaje"></p>
                        </div>
                        <button type="button" @click="avisoPaso = null" title="Cerrar aviso" aria-label="Cerrar aviso" class="text-amber-700 hover:text-amber-900">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>


                <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
                    <div class="xl:col-span-2 flex flex-col gap-6">
                        <div x-show="pasoActivo === 'recepcion'" class="flex flex-col gap-6">
                            @include('expedientes.detalle.recepcion')
                        </div>

                        <template x-if="seccionActiva === 'resumen'">
                            <div class="flex flex-col gap-6">
                                <template x-if="pasoActivo === 'admisibilidad'">
                                    <div class="flex flex-col gap-6">
                                        <div>@include('expedientes.detalle.evaluacion')</div>
                                        <div>@include('expedientes.detalle.gestion-rechazo')</div>
                                    </div>
                                </template>

                                <template x-if="pasoActivo === 'planificacion'">
                                    <div>@include('expedientes.detalle.planificacion')</div>
                                </template>

                                <template x-if="pasoActivo === 'ejecucion'">
                                    <div>@include('expedientes.detalle.ejecucion')</div>
                                </template>

                                <template x-if="pasoActivo === 'descargos'">
                                    <div>@include('expedientes.detalle.descargos')</div>
                                </template>

                                <template x-if="pasoActivo === 'cierre'">
                                    <div>@include('expedientes.detalle.cierre')</div>
                                </template>
                            </div>
                        </template>

                        <template x-if="pasoActivo !== 'ejecucion' || esEncargada()">
                            <div>@include('expedientes.detalle.acciones-operativas')</div>
                        </template>

                        <template x-if="estadoCodigo() === 'EN_SUBSANACION' && catalogoActuados.some(c => c.codigo === 'ACT_SUBSANACION_ACEPTADA')">
                            <div id="tarjeta-subsanacion" class="ring-2 ring-verde-institucional/20 rounded-xl">@include('expedientes.detalle.subsanacion')</div>
                        </template>

                        <div>@include('expedientes.detalle.historial-actuados')</div>

                        <template x-if="esAdmin()">
                            <div>@include('expedientes.detalle.trazabilidad')</div>
                        </template>
                    </div>

                    <aside class="space-y-6">
                        @include('expedientes.detalle.estado-expediente')

                        <template x-if="ampliacionConfigurada()">
                            <div>@include('expedientes.detalle.ampliacion')</div>
                        </template>
                    </aside>
                </div>

            </div>
        </template>

        @include('expedientes.detalle.modal-actuado')
        @include('expedientes.detalle.modal-enmienda-actuado')
        @include('expedientes.detalle.nured-hijo')
        @include('expedientes.detalle.remision-unidad')
        @include('expedientes.detalle.modal-hash')

        <div x-show="mostrarModalRecepcion" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-[2px] p-4" x-cloak>
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-white/20" @click.away="mostrarModalRecepcion = false">
                <div class="px-6 py-4 flex items-center justify-between bg-[#0F4C3A]">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-white/15 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-inbox"></i>
                        </span>
                        <div>
                            <h3 class="font-bold text-base text-white">Recepción del expediente</h3>
                            <p class="text-[11px] text-emerald-100/80">Primer ingreso a la bandeja</p>
                        </div>
                    </div>
                    <button type="button" @click="mostrarModalRecepcion = false" class="text-white/70 hover:text-white transition" aria-label="Cerrar">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <p class="text-sm text-grafito/80 leading-relaxed">
                        El expediente llegó a su bandeja mediante el sorteo de la Encargada. Este paso es informativo y no requiere ninguna acción adicional.
                    </p>
                    <div class="flex items-start gap-3 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3">
                        <span class="mt-0.5 text-amber-600 shrink-0"><i class="fa-solid fa-circle-check"></i></span>
                        <p class="text-sm font-medium text-amber-800">Al abrirlo se marcó como recepcionado.</p>
                    </div>
                    <div class="flex justify-end pt-1">
                        <button type="button" @click="mostrarModalRecepcion = false"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:opacity-90 transition shadow-sm">
                            Está bien
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div x-show="modalRechazarIncompetenciaOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-grafito/60 p-4" x-cloak>
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full overflow-hidden border border-gris-claro" @click.away="modalRechazarIncompetenciaOpen = false">
                <div class="bg-gris-claro px-5 py-3.5 flex justify-between items-center border-b border-gris-claro">
                    <h3 class="font-bold text-sm text-grafito uppercase"><i class="fa-solid fa-xmark text-[#B53F12] mr-2"></i> Rechazar derivación a Transparencia</h3>
                    <button type="button" @click="modalRechazarIncompetenciaOpen = false" class="text-gris hover:text-grafito" aria-label="Cerrar">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <form @submit.prevent="confirmarRechazoIncompetencia()" class="p-5 space-y-4">
                    <p class="text-sm text-grafito/80">
                        La solicitud será devuelta al operador asignado y se reanudarán los plazos que estaban congelados.
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-grafito uppercase mb-1">Observaciones (opcional)</label>
                        <textarea x-model="observacionesRechazoIncompetencia" rows="3"
                            placeholder="Indique el motivo de la observación para el operador..."
                            class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 focus:border-verde-institucional focus:ring-verde-institucional text-grafito"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gris-claro">
                        <button type="button" @click="modalRechazarIncompetenciaOpen = false" :disabled="submittingVbIncompetencia"
                            class="px-3 py-2 bg-gris-claro text-grafito rounded-lg text-xs font-medium hover:bg-gris-claro/70 disabled:opacity-50">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="submittingVbIncompetencia"
                            class="px-4 py-2 rounded-lg border border-[#F15A24]/40 bg-[#F15A24]/15 text-[#B53F12] text-xs font-semibold hover:bg-[#F15A24]/25 disabled:opacity-50">
                            <i class="fa-solid" :class="submittingVbIncompetencia ? 'fa-spinner fa-spin' : 'fa-xmark'"></i>
                            <span class="ml-1" x-text="submittingVbIncompetencia ? 'Rechazando...' : 'Confirmar rechazo'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div x-show="modalRechazoRemitidoOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-[2px] p-4" x-cloak>
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full overflow-hidden border border-gris-claro">
                <div class="bg-verde-institucional px-5 py-3.5 flex justify-between items-center border-b border-verde-institucional/80">
                    <h3 class="font-bold text-sm text-white uppercase">
                        <i class="fa-solid fa-circle-check mr-2"></i> Rechazo remitido a la Encargada
                    </h3>
                </div>
                <div class="p-5 space-y-4">
                    <p class="text-sm text-grafito leading-relaxed">
                        El rechazo ha sido registrado correctamente y el expediente fue remitido a la Encargada de la unidad para su conocimiento y gestión correspondiente.
                    </p>
                    <p class="text-sm text-grafito leading-relaxed">
                        A partir de este momento, usted ya no cuenta con acciones pendientes sobre este expediente en su bandeja de trabajo.
                    </p>
                    <div class="flex justify-end pt-3 border-t border-gris-claro">
                        <button type="button" @click="window.location.href = '/operativo/historial'"
                            class="px-4 py-2 rounded-lg bg-verde-institucional text-white text-xs font-semibold hover:bg-verde-institucional/90">
                            <i class="fa-solid fa-clock-rotate-left mr-1"></i> Ir al historial de expedientes
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div x-show="modalObservacionRegistradaOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-[2px] p-4" x-cloak>
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full overflow-hidden border border-gris-claro">
                <div class="bg-verde-institucional px-5 py-3.5 flex justify-between items-center border-b border-verde-institucional/80">
                    <h3 class="font-bold text-sm text-white uppercase">
                        <i class="fa-solid fa-circle-check mr-2"></i> Observación registrada
                    </h3>
                </div>
                <div class="p-5 space-y-4">
                    <p class="text-sm text-grafito leading-relaxed">
                        La observación ha sido registrada correctamente. El expediente queda en espera de la subsanación por parte del interesado.
                    </p>
                    <p class="text-sm text-grafito leading-relaxed">
                        El plazo para presentar la subsanación es de <span class="font-semibold">3 días hábiles</span>.
                    </p>
                    <div class="flex justify-end pt-3 border-t border-gris-claro">
                        <button type="button" @click="modalObservacionRegistradaOpen = false"
                            class="px-4 py-2 rounded-lg bg-verde-institucional text-white text-xs font-semibold hover:bg-verde-institucional/90">
                            <i class="fa-solid fa-check mr-1"></i> Entendido
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function detalleExpediente(id, rolInicial = null, usuarioId = null) {
            return {
                expedienteId: id,
                rolInicial: rolInicial,
                usuarioId: usuarioId,
                expediente: null,
                loading: true,
                error: null,
                hashActuado: null,

                pasoActivo: 'recepcion',
                seccionActiva: 'resumen',
                avisoPaso: null,
                mostrarModalRecepcion: false,
                trazabilidadAbierta: false,
                seguimientoPestana: 'plazos',

                // Actuados / catálogo (B4.5)
                modalActuadoOpen: false,
                modalNuredHijoOpen: false,
                submittingNuredHijo: false,
                errorNuredHijo: null,
                formNuredHijo: { informe_actuado_id: '', motivo: '', via_destino: 'JURIDICO' },
                confirmarFaseModalOpen: false,
                submittingPasarFase: false,
                catalogoActuados: [],
                catalogoCargado: false,
                cargandoCatalogoActuados: false,
                modalActuadoFijo: false,
                requiereAdjunto: false,
                archivoSeleccionado: null,
                submittingActuado: false,
                errorActuado: null,
                formActuado: { catalogo_actuado_id: '', descripcion: '' },

                // Evaluación (B4.1)
                requisitos: [],
                cargandoRequisitos: false,
                errorRequisitos: null,
                submittingEvaluacion: false,
                resultadoEvaluacion: null,
                detalleObservacion: '',
                archivoActuado: null,
                forzarRechazo: false,

                // Impugnación (RN-08): remisión del PDF por el operador y resolución por la Encargada
                formImpugnacion: { descripcion: 'Impugnación presentada por el ciudadano dentro del plazo de 1 día hábil.' },
                archivoImpugnacion: null,
                formResolucion: { justificacion: '' },
                archivoResolucion: null,

                // Subsanación en tres tiempos (RN-03): presentar | aceptar | rechazar
                formSubsanacion: {
                    descripcion: '',
                    aceptarDescripcion: 'Subsanación presentada por el interesado y verificada por el operador.',
                },
                archivosSubsanacion: {},
                submittingSubsanacion: false,
                errorSubsanacion: null,

                // Planificación (paso 3)
                submittingPlanificacion: false,
                errorPlanificacion: null,
                formPlanificacion: { descripcion: '', dias_habiles_propuestos: null },
                archivoPlanificacion: null,
                submittingVistoBuenoPlanificacion: false,
                formVistoBuenoPlanificacion: { descripcion: '' },
                archivoVistoBuenoPlanificacion: null,
                submittingDevolverPlanificacion: false,
                formDevolverPlanificacion: { justificacion: '' },
                archivoDevolverPlanificacion: null,

                // Ejecución (paso 4)
                submittingAmpliacion: false,
                formAmpliacion: { justificacion: '' },
                archivoAmpliacion: null,
                modalAmpliacionEnviadaOpen: false,
                mensajeAmpliacionEnviada: '',
                submittingAprobarAmpliacion: false,
                modalAmpliacionAprobadaOpen: false,
                mensajeAmpliacionAprobada: '',
                submittingDescargos: false,
                formDescargos: { comunicar: { descripcion: '' }, recibir: { descripcion: '' } },
                archivoComunicacion: null,
                archivoRecepcion: null,

                // Cierre (paso 5)
                submittingVistoBuenoFinal: false,
                formVistoBuenoFinal: { descripcion: '' },
                archivoVistoBuenoFinal: null,
                submittingReparto: false,
                formReparto: { destino: '', justificacion: '' },
                archivoReparto: null,
                destinosReparto: ['Juzgado Disciplinario', 'Sumariante', 'Asesoría Legal', 'Asesoría Jurídica'],

                // Enmienda de actuado (Fase B)
                modalEnmiendaActuadoOpen: false,
                submittingEnmiendaActuado: false,
                errorEnmiendaActuado: null,
                enmiendaActuadoObjetivo: null,
                formEnmiendaActuado: { descripcion: '', motivo: '' },
                archivoEnmiendaActuado: null,

                // Rechazo remitido a Encargada (cierre de trabajo del operador)
                modalRechazoRemitidoOpen: false,

                // Observación registrada (informativo para el operador)
                modalObservacionRegistradaOpen: false,
                evaluacionAbierta: true,

                // Remisión/recepción (B4.9 / CTR-04,05)
                modalRemisionOpen: false,
                modoRemision: 'remitir',
                submittingRemision: false,
                errorRemision: null,
                archivoRemision: null,
                formRemision: { unidad_id: '', motivo: '' },
                unidadesRemision: [],
                cargandoUnidadesRemision: false,

                // Incompetencia (B4.2 / CTR-10)
                modalIncompetenciaOpen: false,
                ocultarPanelSolicitud: false,
                destacarTransparencia: false,
                submittingIncompetencia: false,
                modalRechazarIncompetenciaOpen: false,
                observacionesRechazoIncompetencia: '',
                submittingVbIncompetencia: false,
                unidadesTransparencia: [],
                cargandoUnidadesTransparencia: false,
                archivoIncompetencia: null,
                archivoVbIncompetencia: null,
                formIncompetencia: { unidad_destino_id: '', motivo: '' },

                get pasos() {
                    return this.expediente?.pasos || [];
                },


                async init() {
                    await this.cargarExpediente();
                    await this.cargarCatalogoActuados();
                    await this.cargarRequisitos();
                },

                rolUsuarioActual() {
                    return this.rolInicial || '';
                },

                esEncargada() {
                    return this.rolUsuarioActual() === 'ENCARGADA';
                },

                esInformeTecnicoConRecomendacion(actuado) {
                    return [
                        'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD_RECOMENDACION',
                        'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD_RECOMENDACION',
                    ].includes(actuado?.tipo_actuado?.codigo);
                },

                informesTecnicosConRecomendacion() {
                    return (this.expediente?.actuados || []).filter(actuado => this.esInformeTecnicoConRecomendacion(actuado));
                },

                puedeCrearNuredHijo() {
                    return this.esEncargada()
                        && this.expediente?.reglamento?.codigo === 'AC_022_2018'
                        && this.informesTecnicosConRecomendacion().length > 0;
                },

                abrirModalNuredHijo(informeActuado = null) {
                    const informes = this.informesTecnicosConRecomendacion();
                    this.formNuredHijo = {
                        informe_actuado_id: informeActuado?.id ? String(informeActuado.id) : String(informes[0]?.id || ''),
                        motivo: '',
                        via_destino: 'JURIDICO',
                    };
                    this.errorNuredHijo = null;
                    this.modalNuredHijoOpen = true;
                },

                async crearNuredHijo() {
                    if (this.submittingNuredHijo) return;
                    this.submittingNuredHijo = true;
                    this.errorNuredHijo = null;
                    try {
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/nured-hijo`, {
                            method: 'POST',
                            body: this.formNuredHijo,
                        });
                        if (ok || status === 201) {
                            this.modalNuredHijoOpen = false;
                            window.apiToast('exito', 'NUREJ hijo creado y enviado a la bandeja de sorteo.');
                            await this.recargarTrasAccion();
                        } else {
                            this.errorNuredHijo = data?.message || 'No se pudo crear el NUREJ hijo.';
                            if (data?.errors) window.apiToast('error', this.errorNuredHijo, data.errors);
                        }
                    } catch (e) {
                        this.errorNuredHijo = e.message || 'Error al crear el NUREJ hijo.';
                    } finally {
                        this.submittingNuredHijo = false;
                    }
                },

                esAdmin() {
                    return this.rolUsuarioActual() === 'ADMIN';
                },

                estadoPrincipal() {
                    const estado = this.expediente?.estado_actual;
                    return estado?.estado_padre?.nombre || estado?.nombre || 'Sin estado';
                },

                subestado() {
                    const estado = this.expediente?.estado_actual;
                    return estado?.estado_padre ? (estado?.nombre || '—') : '—';
                },

                plazoVigenteFase() {
                    return [...(this.expediente?.plazos || [])]
                        .filter(plazo => plazo.estado === 'VIGENTE')
                        .sort((a, b) => new Date(a.fecha_limite || 0) - new Date(b.fecha_limite || 0))[0] || null;
                },

                actuadosDescendentes() {
                    return [...(this.expediente?.actuados || [])]
                        .sort((a, b) => (b.id || 0) - (a.id || 0));
                },

                abrirAdjuntoActuado(actuado) {
                    const adjunto = (actuado?.adjuntos || [])[0];
                    if (!adjunto) {
                        return;
                    }
                    window.open(`/api/adjuntos/${adjunto.id}/descargar?inline=1`, '_blank', 'noopener');
                },

                descargarAdjuntoActuado(actuado) {
                    const adjunto = (actuado?.adjuntos || [])[0];
                    if (!adjunto) {
                        return;
                    }
                    window.open(`/api/adjuntos/${adjunto.id}/descargar`, '_blank', 'noopener');
                },

                usaCronograma() {
                    return this.expediente?.planificacion_actuado_codigo === 'ACT_CRONOGRAMA_TRABAJO';
                },

                ampliacionConfigurada() {
                    return this.expediente?.ampliacion_configurada === true;
                },

                descargosConfigurados() {
                    return this.expediente?.descargos_configurados === true;
                },

                estadoCodigo() {
                    return this.expediente?.estado_actual?.codigo || '';
                },

                estadoFinal() {
                    return this.expediente?.estado_actual?.es_final === true
                        || ['CONCLUIDO', 'CONCLUIDO_REMITIDO', 'DERIVADO_TRANSPARENCIA', 'ARCHIVO_DEFINITIVO', 'ARCHIVO_POR_ABANDONO']
                            .includes(this.estadoCodigo());
                },

                puedeSolicitarIncompetencia() {
                    return !this.esEncargada() && this.pasoEditable();
                },

                pasoPorCodigo(codigo) {
                    return this.pasos.find(paso => paso.codigo === codigo) || null;
                },

                etiquetaPaso(codigo) {
                    const etiquetas = { completado: 'Completado', activo: 'En curso', bloqueado: 'Bloqueado' };
                    return etiquetas[this.pasoPorCodigo(codigo)?.estado] || '—';
                },

                pasoActivoServicio() {
                    return this.pasos.find(paso => paso.estado === 'activo') || null;
                },

                progresoPasos() {
                    const total = this.pasos.length;
                    if (total === 0) {
                        return 0;
                    }
                    if (total === 1) {
                        return this.pasos[0].estado === 'completado' ? 100 : 0;
                    }

                    const indiceActivo = this.pasos.findIndex(paso => paso.estado === 'activo');
                    if (indiceActivo >= 0) {
                        return Math.min(100, Math.max(0, (indiceActivo / (total - 1)) * 100));
                    }

                    const completados = this.pasos.filter(paso => paso.estado === 'completado').length;
                    if (completados === 0) {
                        return 0;
                    }

                    return Math.min(100, ((completados - 1) / (total - 1)) * 100);
                },

                etiquetaProgresoPasos() {
                    const paso = this.pasoActivoServicio();
                    if (paso) {
                        return `Paso ${paso.numero} de ${this.pasos.length} · ${paso.nombre}`;
                    }

                    const completados = this.pasos.filter(paso => paso.estado === 'completado');
                    const ultimo = completados[completados.length - 1];

                    return ultimo
                        ? `Paso ${ultimo.numero} de ${this.pasos.length} · ${ultimo.nombre} · completado`
                        : '';
                },

                pasoCompletado(codigo = this.pasoActivo) {
                    return this.pasoPorCodigo(codigo)?.estado === 'completado';
                },

                pasoEditable() {
                    const paso = this.pasoPorCodigo(this.pasoActivo);
                    return !!paso
                        && paso.codigo !== 'recepcion'
                        && paso.estado === 'activo'
                        && !this.estadoFinal();
                },

                resultadoEvaluacionGuardado() {
                    const decisivos = [
                        'ACT_ADMISION',
                        'ACT_OBSERVACION',
                        'ACT_RECHAZO',
                        'ACT_SUBSANACION_RECHAZADA',
                        'ACT_RESOLUCION_REVOCA_RECHAZO',
                    ];
                    const ultimo = [...(this.expediente?.actuados || [])]
                        .filter(actuado => decisivos.includes(actuado.tipo_actuado?.codigo))
                        .sort((a, b) => (b.id || 0) - (a.id || 0))[0];
                    const resultado = ultimo?.tipo_actuado?.codigo;

                    if (resultado === 'ACT_ADMISION' || resultado === 'ACT_RESOLUCION_REVOCA_RECHAZO') {
                        return { resultado: 'ACT_ADMISION' };
                    }
                    if (resultado === 'ACT_OBSERVACION') {
                        return {
                            resultado: 'ACT_OBSERVACION',
                            requisitos_faltantes: (this.requisitos || []).filter(req => !req._cumplido).length,
                        };
                    }
                    if (resultado === 'ACT_RECHAZO' || resultado === 'ACT_SUBSANACION_RECHAZADA') {
                        return {
                            resultado: 'ACT_RECHAZO',
                            faltantes_criticos: (this.requisitos || []).filter(req => req.es_critico && !req._cumplido).map(req => req.id),
                        };
                    }
                    return null;
                },

                resultadoEvaluacionVista() {
                    const guardado = this.resultadoEvaluacionGuardado();
                    if (this.resultadoEvaluacion || guardado) {
                        return this.resultadoEvaluacion || guardado;
                    }
                    if (!this.requisitos || this.requisitos.length === 0) {
                        return null;
                    }
                    const faltantes = this.requisitos.filter(r => !r._cumplido);
                    if (faltantes.length === 0) {
                        return { resultado: 'ACT_ADMISION' };
                    }
                    return {
                        resultado: faltantes.some(r => r.es_critico) ? 'ACT_RECHAZO' : 'ACT_OBSERVACION',
                    };
                },

                colorEvaluacion() {
                    const resultado = this.resultadoEvaluacionVista()?.resultado;
                    if (resultado === 'ACT_OBSERVACION') {
                        return 'observacion';
                    }
                    if (resultado === 'ACT_RECHAZO') {
                        return 'rechazo';
                    }
                    return null;
                },

                colorEstadoAdmisibilidad() {
                    const estado = this.estadoCodigo();
                    if (['RECHAZADO', 'EN_IMPUGNACION'].includes(estado)) {
                        return 'rechazo';
                    }
                    if (['OBSERVADO', 'EN_SUBSANACION'].includes(estado)) {
                        return 'observacion';
                    }
                    return this.colorEvaluacion();
                },

                claseBadgeEstadoCaratula() {
                    const estado = this.estadoCodigo();
                    if (['PENDIENTE_SORTEO', 'SIN_ASIGNAR'].includes(estado)) {
                        return 'bg-slate-100 text-slate-700 border-slate-300';
                    }
                    if (estado === 'EN_EVALUACION') {
                        return 'bg-blue-50 text-blue-700 border-blue-200';
                    }
                    if (['OBSERVADO', 'EN_SUBSANACION'].includes(estado)) {
                        return 'bg-amber-50 text-amber-800 border-amber-300';
                    }
                    if (['RECHAZADO', 'EN_IMPUGNACION', 'ARCHIVO_DEFINITIVO', 'ARCHIVO_POR_ABANDONO'].includes(estado)) {
                        return 'bg-rose-50 text-rose-800 border-rose-200';
                    }
                    if (['EN_PLANIFICACION', 'PENDIENTE_VISTO_BUENO_PLANIFICACION'].includes(estado)) {
                        return 'bg-indigo-50 text-indigo-700 border-indigo-200';
                    }
                    if (['EN_EJECUCION', 'EN_INVESTIGACION', 'PENDIENTE_APROBACION_AMPLIACION', 'EN_DESCARGOS'].includes(estado)) {
                        return 'bg-emerald-50 text-emerald-800 border-emerald-300';
                    }
                    if (['EN_CIERRE', 'PENDIENTE_VISTO_BUENO_FINAL', 'CONCLUIDO', 'CONCLUIDO_REMITIDO'].includes(estado)) {
                        return 'bg-emerald-50 text-emerald-800 border-emerald-300';
                    }
                    if (['REMITIDO_UNIDAD_EXTERNA', 'DERIVADO_TRANSPARENCIA', 'PENDIENTE_APROBACION_INCOMPETENCIA'].includes(estado)) {
                        return 'bg-orange-50 text-orange-800 border-orange-200';
                    }
                    return 'bg-gris-claro text-grafito border-gris-claro';
                },

                semaforoAdmisibilidadExpediente() {
                    const color = this.colorEstadoAdmisibilidad();
                    if (color === 'rechazo') {
                        return {
                            tipo: 'rechazo',
                            etiqueta: 'Rechazado',
                            icono: 'fa-circle-xmark',
                            caja: 'bg-rose-50 border-rose-200',
                            circulo: 'bg-rose-100 text-rose-700',
                            punto: 'bg-rose-600',
                            texto: 'text-rose-800',
                        };
                    }
                    if (color === 'observacion') {
                        return {
                            tipo: 'observacion',
                            etiqueta: 'Observado',
                            icono: 'fa-triangle-exclamation',
                            caja: 'bg-amber-50 border-amber-200',
                            circulo: 'bg-amber-100 text-amber-800',
                            punto: 'bg-amber-500',
                            texto: 'text-amber-900',
                        };
                    }
                    const estado = this.estadoCodigo();
                    if (['PENDIENTE_SORTEO', 'EN_EVALUACION'].includes(estado) && !this.tieneActuado('ACT_ADMISION')) {
                        return {
                            tipo: 'pendiente',
                            etiqueta: 'Pendiente de admisión',
                            icono: 'fa-hourglass-half',
                            caja: 'bg-slate-50 border-slate-200',
                            circulo: 'bg-slate-200 text-slate-600',
                            punto: 'bg-slate-400',
                            texto: 'text-slate-700',
                        };
                    }
                    return {
                        tipo: 'admitido',
                        etiqueta: 'Admitido',
                        icono: 'fa-circle-check',
                        caja: 'bg-emerald-50 border-emerald-200',
                        circulo: 'bg-emerald-100 text-emerald-700',
                        punto: 'bg-emerald-600',
                        texto: 'text-emerald-900',
                    };
                },

                esEvaluacionEditable() {
                    return this.pasoEditable()
                        && this.estadoCodigo() === 'EN_EVALUACION'
                        && !this.resultadoEvaluacionGuardado();
                },

                requisitosFaltantes() {
                    return (this.requisitos || []).filter(r => !r._cumplido);
                },

                requisitosFaltantesCriticos() {
                    return this.requisitosFaltantes().filter(r => r.es_critico);
                },

                actuadoPrevisto() {
                    if (this.forzarRechazo) {
                        return 'ACT_RECHAZO';
                    }
                    const resultado = this.resultadoEvaluacionVista()?.resultado;
                    return resultado === 'ACT_ADMISION' ? null : resultado;
                },

                seleccionarActuadoPdf(event) {
                    const input = event?.target;
                    const archivo = input?.files?.[0] ?? null;

                    if (!archivo) {
                        this.archivoActuado = null;
                        return;
                    }

                    const esPdf = archivo.type === 'application/pdf'
                        || archivo.name.toLowerCase().endsWith('.pdf');

                    if (!esPdf) {
                        this.archivoActuado = null;
                        if (input) {
                            input.value = '';
                        }
                        window.apiToast('error', 'Solo se aceptan archivos PDF.');
                        return;
                    }

                    if (archivo.size > 10 * 1024 * 1024) {
                        this.archivoActuado = null;
                        if (input) {
                            input.value = '';
                        }
                        window.apiToast('error', 'El PDF no puede superar los 10 MB.');
                        return;
                    }

                    this.archivoActuado = archivo;
                },

                quitarActuadoPdf() {
                    this.archivoActuado = null;
                    const input = document.getElementById('doc-actuado-evaluacion');
                    if (input) {
                        input.value = '';
                    }
                },

                tamanoActuadoPdf() {
                    if (!this.archivoActuado) {
                        return '';
                    }

                    const kb = this.archivoActuado.size / 1024;
                    return kb >= 1024
                        ? (kb / 1024).toFixed(1) + ' MB'
                        : Math.max(1, Math.round(kb)) + ' KB';
                },

                puedeGuardarEvaluacion() {
                    if (!this.esEvaluacionEditable() || this.submittingEvaluacion) {
                        return false;
                    }

                    if (this.forzarRechazo) {
                        return !!this.archivoActuado;
                    }

                    const resultado = this.resultadoEvaluacionVista()?.resultado;
                    if (!resultado || resultado === 'ACT_ADMISION') {
                        return true;
                    }

                    if (!this.archivoActuado) {
                        return false;
                    }

                    if (resultado === 'ACT_OBSERVACION'
                        && (this.detalleObservacion || '').trim().length < 10) {
                        return false;
                    }

                    return true;
                },

                motivoGuardadoEvaluacion() {
                    if (this.puedeGuardarEvaluacion()) {
                        return '';
                    }

                    if (!this.esEvaluacionEditable()) {
                        return 'La evaluación solo puede guardarse desde el estado En evaluación.';
                    }

                    if (this.forzarRechazo) {
                        return 'Adjunte el PDF del actuado de rechazo para habilitar el guardado.';
                    }

                    const resultado = this.resultadoEvaluacionVista()?.resultado;
                    if (resultado === 'ACT_OBSERVACION') {
                        return (this.detalleObservacion || '').trim().length < 10
                            ? 'Complete el detalle de la observación (mínimo 10 caracteres) y adjunte el PDF del actuado.'
                            : 'Adjunte el PDF del actuado de observación para habilitar el guardado.';
                    }

                    if (resultado === 'ACT_RECHAZO') {
                        return 'Adjunte el PDF del actuado de rechazo para habilitar el guardado.';
                    }

                    return 'Marque todos los requisitos o adjunte el documento del actuado.';
                },

                esSubsanacionPendiente() {
                    return ['OBSERVADO', 'EN_SUBSANACION'].includes(this.estadoCodigo());
                },

                esImpugnacionPendiente() {
                    return this.estadoCodigo() === 'EN_IMPUGNACION';
                },

                seleccionarPaso(paso) {
                    if (!paso) {
                        return;
                    }
                    if (paso.estado === 'bloqueado') {
                        this.avisoPaso = {
                            titulo: `Paso ${paso.numero} bloqueado: ${paso.nombre}`,
                            mensaje: paso.mensaje_bloqueo || 'Complete el paso anterior para continuar.',
                        };
                        return;
                    }
                    this.pasoActivo = paso.codigo;
                    this.guardarPasoActivo();
                    this.seccionActiva = 'resumen';
                    this.trazabilidadAbierta = false;
                    this.avisoPaso = paso.estado === 'completado' && paso.codigo !== 'recepcion'
                        ? {
                            titulo: `Paso ${paso.numero} completado: ${paso.nombre}`,
                            mensaje: 'Este paso solo puede consultarse. Los datos registrados se muestran bloqueados para conservar la trazabilidad.',
                        }
                        : null;
                },


                pasoSiguiente() {
                    const actual = this.pasoPorCodigo(this.pasoActivo);
                    if (!actual) {
                        return null;
                    }
                    const indice = this.pasos.findIndex(paso => paso.codigo === actual.codigo);
                    return indice >= 0 && indice + 1 < this.pasos.length ? this.pasos[indice + 1] : null;
                },

                tieneActividadControl() {
                    return (this.expediente?.actuados || []).some(a => a.tipo_actuado?.codigo === 'ACT_ACTIVIDAD_CONTROL');
                },

                ejecucionSatisfechaParaAvance() {
                    return this.descargosConfigurados()
                        ? this.tieneActuado('ACT_COMUNICACION_HALLAZGOS')
                        : this.tieneActividadControl();
                },

                puedeAvanzarPorActividadControl() {
                    const actual = this.pasoPorCodigo(this.pasoActivo);
                    return !!actual
                        && actual.codigo === 'ejecucion'
                        && actual.estado === 'activo'
                        && !!this.pasoSiguiente()
                        && this.ejecucionSatisfechaParaAvance();
                },

                puedeEmitirActuado() {
                    return this.pasoEditable()
                        && this.catalogoCargado
                        && this.catalogoActuadosFiltrados().length > 0;
                },

                puedeAvanzarPaso() {
                    const actual = this.pasoPorCodigo(this.pasoActivo);

                    return !!actual
                        && !!this.pasoSiguiente()
                        && (actual.estado === 'completado' || this.puedeAvanzarPorActividadControl());
                },

                etiquetaSiguientePaso() {
                    const siguiente = this.pasoSiguiente();
                    return siguiente ? `Siguiente paso: ${siguiente.nombre}` : '';
                },

                irASiguientePaso() {
                    if (!this.puedeAvanzarPaso()) {
                        return;
                    }

                    const actual = this.pasoPorCodigo(this.pasoActivo);
                    const siguiente = this.pasoSiguiente();
                    if (!siguiente) {
                        return;
                    }

                    // Ejecución: subir la primera actividad de control habilita "Siguiente paso",
                    // pero el paso 4 se marca completado recién al hacer clic aquí.
                    if (actual && actual.codigo === 'ejecucion' && actual.estado === 'activo' && this.ejecucionSatisfechaParaAvance()) {
                        actual.estado = 'completado';
                        actual.mensaje_bloqueo = null;
                        if (siguiente.estado === 'bloqueado') {
                            siguiente.estado = 'activo';
                            siguiente.mensaje_bloqueo = null;
                        }
                    }

                    this.seleccionarPaso(siguiente);
                    if (siguiente.estado === 'bloqueado') {
                        this.$nextTick(() => window.scrollTo({ top: 0, behavior: 'smooth' }));
                    }
                },

                etiquetaResultadoEvaluacion(codigo) {
                    const etiquetas = {
                        ACT_ADMISION: 'Admisión',
                        ACT_OBSERVACION: 'Observación',
                        ACT_RECHAZO: 'Rechazo',
                    };
                    return etiquetas[codigo] || codigo || 'Registrado';
                },

                detalleResultadoEvaluacion(resumen) {
                    if (!resumen) {
                        return '';
                    }
                    if (resumen.resultado === 'ACT_ADMISION') {
                        return 'Todos los requisitos de admisibilidad cumplidos.';
                    }
                    if (resumen.resultado === 'ACT_OBSERVACION') {
                        return `${Number(resumen.requisitos_faltantes || 0)} requisito(s) no crítico(s) sin cumplir.`;
                    }
                    if (resumen.resultado === 'ACT_RECHAZO') {
                        return `${(resumen.faltantes_criticos || []).length} requisito(s) crítico(s) ausente(s).`;
                    }
                    return '';
                },

                partesPorTipo(tipo) {
                    return (this.expediente?.partes_vigentes || [])
                        .filter(parte => (parte.tipo || '').toUpperCase() === tipo);
                },

                partesOtras() {
                    return (this.expediente?.partes_vigentes || [])
                        .filter(parte => !['DENUNCIANTE', 'DENUNCIADO'].includes((parte.tipo || '').toUpperCase()));
                },

                actuadosRecientes(limite = 3) {
                    const actuados = this.expediente?.actuados || [];
                    return actuados.slice(-limite).reverse();
                },

                sincronizarPasoActivo({ forzar = false } = {}) {
                    const actual = this.pasoPorCodigo(this.pasoActivo);
                    if (!forzar && actual && actual.estado === 'activo') {
                        return;
                    }
                    const activo = this.pasoActivoServicio();
                    if (activo) {
                        this.pasoActivo = activo.codigo;
                        this.guardarPasoActivo();
                        this.avisoPaso = null;
                        return;
                    }
                    const completados = this.pasos.filter(paso => paso.estado === 'completado');
                    if (completados.length > 0) {
                        this.pasoActivo = completados[completados.length - 1].codigo;
                        this.guardarPasoActivo();
                        this.avisoPaso = null;
                    }
                },

                guardarPasoActivo() {
                    try {
                        sessionStorage.setItem(`paso-activo-${this.expedienteId}`, this.pasoActivo);
                    } catch (e) {
                        return;
                    }
                },

                tieneActuado(codigo) {
                    return (this.expediente?.actuados || []).some(actuado => actuado.tipo_actuado?.codigo === codigo);
                },

                actuadoDe(codigo) {
                    return (this.expediente?.actuados || []).find(actuado => actuado.tipo_actuado?.codigo === codigo) || null;
                },

                tieneInformeFinal() {
                    return (this.expediente?.actuados || []).some(actuado => (actuado.tipo_actuado?.codigo || '').startsWith('ACT_INFORME'));
                },

                actuadosFinales() {
                    return (this.catalogoActuados || []).filter(actuado => (actuado.codigo || '').startsWith('ACT_INFORME'));
                },

                async cargarExpediente() {
                    this.loading = true;
                    this.error = null;
                    try {
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}`);
                        if (ok) {
                            this.expediente = { ...(data.data || data), ...(data.meta || {}) };

                            const pasosValidos = ['recepcion', 'admisibilidad', 'planificacion', 'ejecucion', 'descargos', 'cierre'];
                            let pasoGuardado = null;
                            try {
                                pasoGuardado = sessionStorage.getItem(`paso-activo-${this.expedienteId}`);
                            } catch (e) {
                                pasoGuardado = null;
                            }
                            this.pasoActivo = pasosValidos.includes(pasoGuardado)
                                ? pasoGuardado
                                : (data?.meta?.paso_activo_inicial || 'recepcion');
                            this.seccionActiva = 'resumen';
                            this.avisoPaso = null;
                            if (data?.meta?.recepcion_registrada === true) {
                                this.mostrarModalRecepcion = true;
                            }
                        } else if (status === 403) {
                            window.apiToast('error', data?.message || 'No tiene permisos para ver este expediente.');
                            setTimeout(() => window.location.href = '/expedientes', 1500);
                        } else {
                            this.error = data?.message || 'No se pudo cargar el expediente.';
                        }
                    } catch (e) {
                        this.error = e.message || 'Error al cargar el expediente.';
                    } finally {
                        this.loading = false;
                    }
                },

                async recargarTrasAccion() {
                    await this.cargarExpediente();
                    await this.cargarCatalogoActuados();
                    await this.cargarRequisitos();
                },

                async cargarCatalogoActuados() {
                    this.cargandoCatalogoActuados = true;
                    try {
                        const params = new URLSearchParams();
                        params.set('expediente_id', String(this.expedienteId));
                        const estadoOrigenId = this.expediente?.estado_actual?.id || this.expediente?.estado_actual_id;
                        if (estadoOrigenId) params.set('estado_origen_id', String(estadoOrigenId));
                        const { ok, data } = await window.apiFetch(`/api/catalogo/actuados?${params.toString()}`);
                        if (ok) {
                            this.catalogoActuados = data.data || [];
                        } else {
                            this.catalogoActuados = [];
                        }
                    } catch (e) {
                        this.catalogoActuados = [];
                    } finally {
                        this.cargandoCatalogoActuados = false;
                        this.catalogoCargado = true;
                    }
                },

                async abrirModalActuado(catalogoId = null, fijo = false) {
                    this.modalActuadoOpen = true;
                    this.modalActuadoFijo = !!fijo;
                    this.confirmarFaseModalOpen = false;
                    this.errorActuado = null;
                    this.formActuado = { catalogo_actuado_id: catalogoId ? String(catalogoId) : '', descripcion: '' };
                    this.archivoSeleccionado = null;
                    this.requiereAdjunto = false;
                    const input = document.getElementById('adjuntoActuado');
                    if (input) input.value = '';
                    await this.cargarCatalogoActuados();
                    if (catalogoId) this.verificarRequisitoAdjunto();
                },
                async abrirModalComplementacionDenuncia() {
                    await this.cargarCatalogoActuados();
                    const cat = (this.catalogoActuados || []).find(c => c.codigo === 'ACT_COMPLEMENTACION_DENUNCIA');
                    if (!cat) {
                        window.apiToast('error', 'No se encontro el tipo \"Complementacion de denuncia\". Ejecute el seeder de catalogo.');
                        return;
                    }
                    await this.abrirModalActuado(cat.id, true);
                },
                cerrarModalActuado() {
                    this.confirmarFaseModalOpen = false;
                    this.modalActuadoOpen = false;
                    this.modalActuadoFijo = false;
                },

                actuadoSeleccionado() {
                    return this.catalogoActuados.find(c => String(c.id) === String(this.formActuado.catalogo_actuado_id)) || null;
                },

                catalogoActuadosFiltrados() {
                    const lista = this.catalogoActuados || [];
                    if (this.modalActuadoFijo) {
                        return lista.filter(c => String(c.id) === String(this.formActuado.catalogo_actuado_id));
                    }
                    if (this.pasoActivo === 'cierre') {
                        return lista.filter(c => (c.codigo || '').startsWith('ACT_INFORME'));
                    }
                    // Actuados de emisión automática o con flujo propio: no se
                    // ofrecen en el selector manual de "Emitir actuado".
                    const codigosNoManuales = [
                        'ACT_REGISTRO_DIGITALIZACION',
                        'ACT_SOLICITAR_AMPLIACION',
                        'ACT_APROBAR_AMPLIACION',
                    ];
                    return lista.filter(c =>
                        !(c.codigo || '').startsWith('ACT_INFORME')
                        && !codigosNoManuales.includes(c.codigo || '')
                    );
                },

                estadoActualEtiqueta() {
                    return this.expediente?.estado_actual?.nombre || this.expediente?.estado_actual?.codigo || 'actual';
                },

                estadoDestinoSeleccionado() {
                    const seleccionado = this.actuadoSeleccionado();
                    return seleccionado?.estado_destino?.nombre || seleccionado?.estado_destino?.codigo || '';
                },

                actuadoSeleccionadoCambiaFase() {
                    const seleccionado = this.actuadoSeleccionado();
                    const actualId = this.expediente?.estado_actual?.id || this.expediente?.estado_actual_id;
                    return !!(seleccionado?.estado_destino && String(seleccionado.estado_destino.id) !== String(actualId));
                },

                fasePendiente() {
                    const actualId = this.expediente?.estado_actual?.id || this.expediente?.estado_actual_id;
                    return [...(this.expediente?.actuados || [])]
                        .reverse()
                        .find(a => a.cambiar_fase === false
                            && a.estado_nuevo
                            && a.estado_anterior
                            && String(a.estado_nuevo.id) !== String(a.estado_anterior.id)
                            && String(a.estado_anterior.id) === String(actualId)) || null;
                },

                verificarRequisitoAdjunto() {
                    const seleccionado = this.actuadoSeleccionado();
                    this.requiereAdjunto = !!(seleccionado && (seleccionado.requiere_adjunto || seleccionado.requiereAdjunto));
                },
                manejarArchivoActuado(event) { this.archivoSeleccionado = event.target.files[0] || null; },

                async submitActuado() {
                    this.errorActuado = null;
                    if (this.actuadoSeleccionadoCambiaFase() && !this.confirmarFaseModalOpen) {
                        this.confirmarFaseModalOpen = true;
                        return;
                    }
                    await this.ejecutarSubmitActuado(true);
                },

                async ejecutarSubmitActuado(cambiarFase = true) {
                    if (!this.archivoSeleccionado) {
                        this.errorActuado = 'Debe adjuntar el PDF de respaldo del actuado.';
                        return;
                    }
                    this.submittingActuado = true;
                    this.errorActuado = null;
                    try {
                        const formData = new FormData();
                        formData.append('catalogo_actuado_id', this.formActuado.catalogo_actuado_id);
                        formData.append('cambiar_fase', cambiarFase ? '1' : '0');
                        if (this.archivoSeleccionado) {
                            formData.append('adjunto', this.archivoSeleccionado);
                        }
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/actuados`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok || status === 201) {
                            window.apiToast('exito', data?.message || 'Actuado registrado correctamente.');
                            this.confirmarFaseModalOpen = false;
                            this.modalActuadoOpen = false;
                            await this.recargarTrasAccion();
                        } else {
                            this.errorActuado = data?.message || 'No se pudo registrar el actuado.';
                            if (data?.errors) window.apiToast('error', this.errorActuado, data.errors);
                        }
                    } catch (e) {
                        this.errorActuado = e.message || 'Error al registrar el actuado.';
                    } finally {
                        this.submittingActuado = false;
                    }
                },

                async pasarDeFase() {
                    if (this.submittingPasarFase) return;
                    this.submittingPasarFase = true;
                    try {
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/pasar-fase`, {
                            method: 'POST',
                        });
                        if (ok) {
                            window.apiToast('exito', data?.message || 'Cambio de fase aplicado correctamente.');
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo aplicar el cambio de fase.');
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al aplicar el cambio de fase.');
                    } finally {
                        this.submittingPasarFase = false;
                    }
                },

                async cargarRequisitos() {
                    this.cargandoRequisitos = true;
                    this.errorRequisitos = null;
                    try {
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/requisitos`);
                        if (ok) {
                            const lista = data.data || data || [];
                            this.requisitos = (Array.isArray(lista) ? lista : []).map(r => {
                                const cumplido = !!(r.cumplido ?? r.cumple ?? false);

                                return {
                                    ...r,
                                    _cumplido: cumplido,
                                };
                            });
                        } else if (status === 403 || status === 404) {
                            this.requisitos = [];
                            this.errorRequisitos = data?.message || null;
                        } else {
                            this.errorRequisitos = data?.message || 'No se pudieron cargar los requisitos.';
                        }
                    } catch (e) {
                        this.errorRequisitos = e.message || 'Error al cargar requisitos.';
                        this.requisitos = [];
                    } finally {
                        this.cargandoRequisitos = false;
                        this.evaluacionAbierta = this.esEvaluacionEditable();
                    }
                },

                async submitEvaluacion() {
                    if (!this.puedeGuardarEvaluacion()) {
                        return;
                    }

                    this.submittingEvaluacion = true;
                    this.resultadoEvaluacion = null;

                    try {
                        const formData = new FormData();

                        this.requisitos.forEach((r, index) => {
                            formData.append(`requisitos[${index}][requisito_id]`, r.id);
                            formData.append(`requisitos[${index}][cumple]`, r._cumplido ? '1' : '0');
                        });
                        formData.append('detalle_observacion', this.detalleObservacion || '');

                        if (this.forzarRechazo) {
                            formData.append('forzar_rechazo', '1');
                        }

                        if (this.archivoActuado) {
                            formData.append('documento_actuado', this.archivoActuado);
                        }

                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/evaluacion`, {
                            method: 'POST',
                            body: formData,
                        });

                        if (ok || status === 201) {
                            this.resultadoEvaluacion = data?.resumen || data?.data || data || { resultado: 'Registrado' };
                            this.detalleObservacion = '';
                            this.forzarRechazo = false;
                            this.quitarActuadoPdf();
                            if (this.resultadoEvaluacion?.resultado === 'ACT_RECHAZO') {
                                // Un solo paso: el rechazo ya se remitió a la Encargada.
                                // No se recarga ni se abre el formato porque el operador pierde el acceso.
                                window.apiToast('exito', 'Rechazo registrado y enviado a la Encargada.');
                                this.modalRechazoRemitidoOpen = true;
                            } else {
                                window.apiToast('exito', 'Evaluación de admisibilidad registrada.');
                                await this.recargarTrasAccion();
                                if (this.resultadoEvaluacion?.resultado === 'ACT_OBSERVACION') {
                                    this.evaluacionAbierta = false;
                                    this.modalObservacionRegistradaOpen = true;
                                    this.$nextTick(() => {
                                        const tarjeta = document.getElementById('tarjeta-subsanacion');
                                        if (tarjeta) {
                                            tarjeta.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                        }
                                    });
                                }
                            }
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo registrar la evaluación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al registrar la evaluación.');
                    } finally {
                        this.submittingEvaluacion = false;
                    }
                },

                seleccionarImpugnacionPdf(event) {
                    const input = event?.target;
                    const archivo = input?.files?.[0] ?? null;

                    if (!archivo) {
                        this.archivoImpugnacion = null;
                        return;
                    }

                    const esPdf = archivo.type === 'application/pdf'
                        || archivo.name.toLowerCase().endsWith('.pdf');

                    if (!esPdf) {
                        this.archivoImpugnacion = null;
                        if (input) {
                            input.value = '';
                        }
                        window.apiToast('error', 'Solo se aceptan archivos PDF.');
                        return;
                    }

                    if (archivo.size > 10 * 1024 * 1024) {
                        this.archivoImpugnacion = null;
                        if (input) {
                            input.value = '';
                        }
                        window.apiToast('error', 'El PDF no puede superar los 10 MB.');
                        return;
                    }

                    this.archivoImpugnacion = archivo;
                },

                quitarImpugnacionPdf() {
                    this.archivoImpugnacion = null;
                    const input = document.getElementById('impug-archivo');
                    if (input) {
                        input.value = '';
                    }
                },

                async remitirImpugnacion() {
                    if (this.estadoCodigo() !== 'RECHAZADO' || this.submittingEvaluacion) {
                        return;
                    }

                    if (!this.archivoImpugnacion) {
                        window.apiToast('error', 'Debe adjuntar el PDF de la impugnación presentada por el ciudadano.');
                        return;
                    }

                    this.submittingEvaluacion = true;
                    try {
                        const formData = new FormData();
                        formData.append('archivo', this.archivoImpugnacion);

                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/impugnacion/remitir`, {
                            method: 'POST',
                            body: formData,
                        });

                        if (ok || status === 201) {
                            window.apiToast('exito', 'Impugnación remitida. La Encargada de la unidad la resolverá.');
                            setTimeout(() => { window.location.href = '/expedientes'; }, 1200);
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo remitir la impugnación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al remitir la impugnación.');
                    } finally {
                        this.submittingEvaluacion = false;
                    }
                },

                async ratificarRechazo() {
                    if (!this.esImpugnacionPendiente() || this.submittingEvaluacion) {
                        return;
                    }

                    if (!this.archivoResolucion) {
                        window.apiToast('error', 'Debe adjuntar el PDF de respaldo de la resolución.');
                        return;
                    }

                    this.submittingEvaluacion = true;
                    try {
                        const formData = new FormData();
                        formData.append('ratifica', '1');
                        formData.append('archivo', this.archivoResolucion);

                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/impugnacion/resolver`, {
                            method: 'POST',
                            body: formData,
                        });

                        if (ok || status === 200) {
                            window.apiToast('exito', 'Rechazo ratificado. El expediente quedó archivado.');
                            this.formResolucion = { justificacion: '' };
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo ratificar el rechazo.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al ratificar el rechazo.');
                    } finally {
                        this.submittingEvaluacion = false;
                    }
                },

                async revocarRechazo() {
                    if (!this.esImpugnacionPendiente() || this.submittingEvaluacion) {
                        return;
                    }

                    if (!this.archivoResolucion) {
                        window.apiToast('error', 'Debe adjuntar el PDF de respaldo de la resolución.');
                        return;
                    }

                    this.submittingEvaluacion = true;
                    try {
                        const formData = new FormData();
                        formData.append('ratifica', '0');
                        formData.append('archivo', this.archivoResolucion);

                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/impugnacion/resolver`, {
                            method: 'POST',
                            body: formData,
                        });

                        if (ok || status === 200) {
                            window.apiToast('exito', 'Rechazo revocado. El expediente pasó a planificación.');
                            this.formResolucion = { justificacion: '' };
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo revocar el rechazo.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al revocar el rechazo.');
                    } finally {
                        this.submittingEvaluacion = false;
                    }
                },

                async submitPlanificacion() {
                    if (!this.archivoPlanificacion) {
                        this.errorPlanificacion = 'Debe adjuntar el PDF de la planificación.';
                        return;
                    }
                    this.submittingPlanificacion = true;
                    this.errorPlanificacion = null;
                    try {
                        const formData = new FormData();
                        if (!this.usaCronograma()) {
                            formData.append('dias_habiles_propuestos', this.formPlanificacion.dias_habiles_propuestos);
                        }
                        if (this.archivoPlanificacion) {
                            formData.append('adjunto', this.archivoPlanificacion);
                        }
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/planificacion`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok || status === 201) {
                            window.apiToast('exito', data?.message || 'Planificación registrada correctamente.');
                            this.formPlanificacion = { descripcion: '', dias_habiles_propuestos: null };
                            this.archivoPlanificacion = null;
                            await this.recargarTrasAccion();
                        } else {
                            this.errorPlanificacion = data?.message || 'No se pudo registrar la planificación.';
                            window.apiToast('error', this.errorPlanificacion, data?.errors);
                        }
                    } catch (e) {
                        this.errorPlanificacion = e.message || 'Error al registrar la planificación.';
                    } finally {
                        this.submittingPlanificacion = false;
                    }
                },

                async submitVistoBuenoPlanificacion() {
                    if (!this.archivoVistoBuenoPlanificacion) {
                        window.apiToast('error', 'Debe adjuntar el PDF de aprobación.');
                        return;
                    }
                    this.submittingVistoBuenoPlanificacion = true;
                    try {
                        const formData = new FormData();
                        if (this.archivoVistoBuenoPlanificacion) {
                            formData.append('adjunto', this.archivoVistoBuenoPlanificacion);
                        }
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/planificacion/visto-bueno`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok) {
                            window.apiToast('exito', data?.message || 'Planificación aprobada.');
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo aprobar la planificación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al aprobar la planificación.');
                    } finally {
                        this.submittingVistoBuenoPlanificacion = false;
                    }
                },

                async submitDevolverPlanificacion() {
                    if (!this.archivoDevolverPlanificacion) {
                        window.apiToast('error', 'Debe adjuntar el PDF de devolución.');
                        return;
                    }
                    this.submittingDevolverPlanificacion = true;
                    try {
                        const formData = new FormData();
                        if (this.archivoDevolverPlanificacion) {
                            formData.append('adjunto', this.archivoDevolverPlanificacion);
                        }
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/planificacion/devolver`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok) {
                            window.apiToast('exito', data?.message || 'Planificación devuelta con observaciones.');
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo devolver la planificación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al devolver la planificación.');
                    } finally {
                        this.submittingDevolverPlanificacion = false;
                    }
                },

                async submitAmpliacion() {
                    if (!this.archivoAmpliacion) {
                        window.apiToast('error', 'Debe adjuntar el PDF de respaldo de la ampliación.');
                        return;
                    }
                    this.submittingAmpliacion = true;
                    try {
                        const formData = new FormData();
                        if (this.archivoAmpliacion) {
                            formData.append('adjunto', this.archivoAmpliacion);
                        }
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/ampliacion`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok || status === 201) {
                            const mensaje = data?.message || 'Solicitud de ampliación enviada. El expediente quedó en la bandeja de la Encargada hasta su aprobación.';
                            this.formAmpliacion = { justificacion: '' };
                            this.archivoAmpliacion = null;
                            this.mensajeAmpliacionEnviada = mensaje;
                            this.modalAmpliacionEnviadaOpen = true;
                            return;
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo solicitar la ampliación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al solicitar la ampliación.');
                    } finally {
                        this.submittingAmpliacion = false;
                    }
                },

                async submitAprobarAmpliacion() {
                    this.submittingAprobarAmpliacion = true;
                    try {
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/ampliacion/aprobar`, {
                            method: 'POST',
                        });
                        if (ok || status === 201) {
                            const mensaje = data?.message || 'Ampliación aprobada. El expediente regresó a ejecución en la bandeja del operador.';
                            this.mensajeAmpliacionAprobada = mensaje;
                            this.modalAmpliacionAprobadaOpen = true;
                            return;
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo aprobar la ampliación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al aprobar la ampliación.');
                    } finally {
                        this.submittingAprobarAmpliacion = false;
                    }
                },

                async submitDescargos(tipo) {
                    const archivo = tipo === 'comunicar' ? this.archivoComunicacion : this.archivoRecepcion;
                    if (!archivo) {
                        window.apiToast('error', 'Debe adjuntar el PDF de respaldo.');
                        return;
                    }
                    this.submittingDescargos = true;
                    try {
                        const formData = new FormData();
                        formData.append('adjunto', archivo);
                        const endpoint = tipo === 'comunicar' ? 'descargos/comunicar' : 'descargos/recibir';
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/${endpoint}`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok || status === 201) {
                            window.apiToast('exito', data?.message || 'Operación registrada correctamente.');
                            this.formDescargos[tipo].descripcion = '';
                            if (tipo === 'comunicar') {
                                this.archivoComunicacion = null;
                            } else {
                                this.archivoRecepcion = null;
                            }
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo registrar la operación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al registrar la operación.');
                    } finally {
                        this.submittingDescargos = false;
                    }
                },

                async submitVistoBuenoFinal() {
                    if (!this.archivoVistoBuenoFinal) {
                        window.apiToast('error', 'Debe adjuntar el PDF de aprobación.');
                        return;
                    }
                    this.submittingVistoBuenoFinal = true;
                    try {
                        const formData = new FormData();
                        if (this.archivoVistoBuenoFinal) {
                            formData.append('adjunto', this.archivoVistoBuenoFinal);
                        }
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/cierre/visto-bueno`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok) {
                            window.apiToast('exito', data?.message || 'Visto Bueno Final registrado.');
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo registrar el Visto Bueno Final.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al registrar el Visto Bueno Final.');
                    } finally {
                        this.submittingVistoBuenoFinal = false;
                    }
                },

                async submitReparto() {
                    if (!this.archivoReparto) {
                        window.apiToast('error', 'Debe adjuntar el PDF del reparto.');
                        return;
                    }
                    this.submittingReparto = true;
                    try {
                        const formData = new FormData();
                        formData.append('destino', this.formReparto.destino);
                        formData.append('adjunto', this.archivoReparto);
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/cierre/reparto`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok) {
                            window.apiToast('exito', data?.message || 'Reparto institucional ejecutado.');
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo ejecutar el reparto.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al ejecutar el reparto.');
                    } finally {
                        this.submittingReparto = false;
                    }
                },

                actuadosConEnmienda() {
                    return (this.expediente?.actuados || [])
                        .map(a => a.actuado_referencia_id)
                        .filter(id => id !== null && id !== undefined);
                },

                esActuadoEnmendado(actuado) {
                    return this.actuadosConEnmienda().includes(actuado?.id);
                },

                puedeEnmendarActuado(actuado) {
                    if (!actuado) {
                        return false;
                    }
                    // El sorteo jamás se enmienda (solo se consulta).
                    if (actuado.tipo_actuado?.codigo === 'ACT_SORTEO_INICIAL') {
                        return false;
                    }
                    // No se enmienda una enmienda ni un actuado ya enmendado.
                    if ((actuado.actuado_referencia_id ?? null) !== null || this.esActuadoEnmendado(actuado)) {
                        return false;
                    }
                    // Solo el autor del actuado puede enmendarlo; los demás
                    // lo leen pero no lo modifican.
                    return (actuado.usuario?.id ?? null) === (this.usuarioId ?? null);
                },

                async abrirModalEnmiendaActuado(actuado) {
                    this.enmiendaActuadoObjetivo = actuado;
                    this.formEnmiendaActuado = { descripcion: actuado?.descripcion || '', motivo: '' };
                    this.errorEnmiendaActuado = null;
                    this.modalEnmiendaActuadoOpen = true;
                },

                imprimirBoletaRechazo(actuadoId) {
                    const redirigir = () => { window.location.href = '/expedientes'; };

                    if (!actuadoId) {
                        redirigir();
                        return;
                    }

                    window.imprimirPdf({
                        url: `/api/expedientes/${this.expedienteId}/actuados/${actuadoId}/formato-rechazo`,
                        titulo: 'Formato de rechazo',
                        alCerrar: redirigir,
                    });
                },

                imprimirFormatoObservacion(actuado) {
                    window.imprimirPdf({
                        url: `/api/expedientes/${this.expedienteId}/actuados/${actuado.id}/formato-observacion`,
                        titulo: 'Formato de observación',
                    });
                },

                observacionActuada() {
                    return this.actuadosDescendentes()
                        .find(a => a.tipo_actuado?.codigo === 'ACT_OBSERVACION') || null;
                },

                requisitosObservados() {
                    return this.requisitos.filter(r => r.cumple === false);
                },

                setArchivoSubsanacion(requisitoId, event) {
                    const archivo = event?.target?.files?.[0] ?? null;
                    if (!archivo) {
                        const copia = { ...this.archivosSubsanacion };
                        delete copia[requisitoId];
                        this.archivosSubsanacion = copia;
                        return;
                    }
                    const esPdf = archivo.type === 'application/pdf' || archivo.name.toLowerCase().endsWith('.pdf');
                    if (!esPdf) {
                        window.apiToast('error', 'Solo se aceptan archivos PDF.');
                        event.target.value = '';
                        return;
                    }
                    if (archivo.size > 10 * 1024 * 1024) {
                        window.apiToast('error', 'El PDF no puede superar los 10 MB.');
                        event.target.value = '';
                        return;
                    }
                    this.archivosSubsanacion = { ...this.archivosSubsanacion, [requisitoId]: archivo };
                },

                quitarArchivoSubsanacion(requisitoId) {
                    const copia = { ...this.archivosSubsanacion };
                    delete copia[requisitoId];
                    this.archivosSubsanacion = copia;
                    const input = document.getElementById(`subs-archivo-${requisitoId}`);
                    if (input) input.value = '';
                },

                hayArchivosSubsanacion() {
                    return Object.keys(this.archivosSubsanacion || {}).length > 0;
                },

                buildFormDataSubsanacion(campos = {}) {
                    const formData = new FormData();
                    let i = 0;
                    for (const [requisitoId, archivo] of Object.entries(this.archivosSubsanacion || {})) {
                        formData.append(`documentos[${i}][requisito_id]`, String(requisitoId));
                        formData.append(`documentos[${i}][archivo]`, archivo);
                        i++;
                    }
                    for (const [clave, valor] of Object.entries(campos)) {
                        if (valor !== null && valor !== undefined && valor !== '') {
                            formData.append(clave, valor);
                        }
                    }
                    return formData;
                },

                limpiarArchivosSubsanacion() {
                    this.archivosSubsanacion = {};
                    document.querySelectorAll('input[id^="subs-archivo-"]').forEach(input => { input.value = ''; });
                },

                async presentarSubsanacion() {
                    if (this.submittingSubsanacion) return;
                    this.errorSubsanacion = null;
                    if (!this.hayArchivosSubsanacion()) {
                        this.errorSubsanacion = 'Debe adjuntar al menos un PDF de subsanación.';
                        return;
                    }
                    this.submittingSubsanacion = true;
                    try {
                        const formData = this.buildFormDataSubsanacion();
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/subsanacion/presentar`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok || status === 201) {
                            window.apiToast('exito', data?.message || 'Presentación de subsanación registrada.');
                            await this.recargarTrasAccion();
                        } else {
                            this.errorSubsanacion = data?.message || 'No se pudo registrar la presentación.';
                            if (data?.errors) window.apiToast('error', this.errorSubsanacion, data.errors);
                        }
                    } catch (e) {
                        this.errorSubsanacion = e.message || 'Error al registrar la presentación.';
                    } finally {
                        this.submittingSubsanacion = false;
                    }
                },

                async aceptarSubsanacion() {
                    if (this.submittingSubsanacion) return;
                    this.errorSubsanacion = null;
                    if (!this.hayArchivosSubsanacion()) {
                        this.errorSubsanacion = 'Debe adjuntar al menos un PDF de subsanación.';
                        return;
                    }
                    this.submittingSubsanacion = true;
                    try {
                        const formData = this.buildFormDataSubsanacion();
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/subsanacion/aceptar`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok || status === 201) {
                            window.apiToast('exito', data?.message || 'Subsanación aceptada correctamente.');
                            this.limpiarArchivosSubsanacion();
                            await this.recargarTrasAccion();
                        } else {
                            this.errorSubsanacion = data?.message || 'No se pudo aceptar la subsanación.';
                            if (data?.errors) window.apiToast('error', this.errorSubsanacion, data.errors);
                        }
                    } catch (e) {
                        this.errorSubsanacion = e.message || 'Error al aceptar la subsanación.';
                    } finally {
                        this.submittingSubsanacion = false;
                    }
                },

                async rechazarSubsanacion() {
                    if (this.submittingSubsanacion) return;
                    this.errorSubsanacion = null;
                    if (!this.hayArchivosSubsanacion()) {
                        this.errorSubsanacion = 'Debe adjuntar al menos un PDF de subsanación.';
                        return;
                    }
                    this.submittingSubsanacion = true;
                    try {
                        const formData = this.buildFormDataSubsanacion();
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/subsanacion/rechazar`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok || status === 201) {
                            window.apiToast('exito', data?.message || 'Subsanación rechazada y enviada a la Encargada.');
                            this.limpiarArchivosSubsanacion();
                            this.modalRechazoRemitidoOpen = true;
                        } else {
                            this.errorSubsanacion = data?.message || 'No se pudo rechazar la subsanación.';
                            if (data?.errors) window.apiToast('error', this.errorSubsanacion, data.errors);
                        }
                    } catch (e) {
                        this.errorSubsanacion = e.message || 'Error al rechazar la subsanación.';
                    } finally {
                        this.submittingSubsanacion = false;
                    }
                },
                cerrarModalEnmiendaActuado() { this.modalEnmiendaActuadoOpen = false; },
                async submitEnmiendaActuado() {
                    if (!this.enmiendaActuadoObjetivo) {
                        return;
                    }
                    this.submittingEnmiendaActuado = true;
                    this.errorEnmiendaActuado = null;
                    try {
                        const body = new FormData();
                        if (this.formEnmiendaActuado.descripcion) body.append('descripcion', this.formEnmiendaActuado.descripcion);
                        if (this.formEnmiendaActuado.motivo) body.append('motivo', this.formEnmiendaActuado.motivo);
                        if (this.archivoEnmiendaActuado) body.append('adjunto', this.archivoEnmiendaActuado);
                        const { ok, status, data } = await window.apiFetch(
                            `/api/expedientes/${this.expedienteId}/actuados/${this.enmiendaActuadoObjetivo.id}/enmienda`,
                            { method: 'POST', body },
                        );
                        if (ok || status === 200 || status === 201) {
                            window.apiToast('exito', 'Enmienda del actuado registrada correctamente.');
                            this.modalEnmiendaActuadoOpen = false;
                            await this.cargarExpediente();
                        } else {
                            this.errorEnmiendaActuado = data?.message
                                || data?.errors?.actuado?.[0]
                                || data?.errors?.motivo?.[0]
                                || data?.errors?.descripcion?.[0]
                                || data?.errors?.requisitos?.[0]
                                || 'No se pudo registrar la enmienda.';
                        }
                    } catch (e) {
                        this.errorEnmiendaActuado = e.message || 'Error al registrar la enmienda.';
                    } finally {
                        this.submittingEnmiendaActuado = false;
                    }
                },

                async cargarUnidadesTransparencia() {
                    this.cargandoUnidadesTransparencia = true;
                    try {
                        const { ok, data } = await window.apiFetch('/api/unidades?tipo=TRANSPARENCIA');
                        if (ok) {
                            this.unidadesTransparencia = data.data || [];
                            if (this.unidadesTransparencia.length === 1 && !this.formIncompetencia.unidad_destino_id) {
                                this.formIncompetencia.unidad_destino_id = String(this.unidadesTransparencia[0].id);
                            }
                        } else {
                            this.unidadesTransparencia = [];
                        }
                    } catch (e) {
                        this.unidadesTransparencia = [];
                    } finally {
                        this.cargandoUnidadesTransparencia = false;
                    }
                },

                manejarArchivoIncompetencia(event) {
                    this.archivoIncompetencia = event.target.files[0] || null;
                },

                async abrirModalIncompetencia() {
                    this.formIncompetencia = { unidad_destino_id: '', motivo: '' };
                    this.archivoIncompetencia = null;
                    const input = document.getElementById('adjuntoIncompetencia');
                    if (input) input.value = '';
                    this.modalIncompetenciaOpen = true;
                    this.ocultarPanelSolicitud = false;
                    this.destacarTransparencia = true;
                    this.$nextTick(() => {
                        const panel = document.getElementById('panel-derivacion-transparencia');
                        if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    });
                    setTimeout(() => { this.destacarTransparencia = false; }, 2800);
                    await this.cargarUnidadesTransparencia();
                },
                async submitIncompetenciaSolicitud() {
                    if (!this.formIncompetencia.unidad_destino_id) {
                        window.apiToast('error', 'Seleccione la unidad de destino.');
                        return;
                    }
                    if (!this.archivoIncompetencia) {
                        window.apiToast('error', 'Adjunte el documento de respaldo en PDF.');
                        return;
                    }
                    this.submittingIncompetencia = true;
                    try {
                        const formData = new FormData();
                        formData.append('unidad_destino_id', String(this.formIncompetencia.unidad_destino_id));
                        if (this.formIncompetencia.motivo) formData.append('motivo', this.formIncompetencia.motivo);
                        formData.append('adjunto', this.archivoIncompetencia);
                        const { ok, status, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/incompetencia/solicitar`, {
                            method: 'POST',
                            body: formData,
                        });
                        if (ok || status === 201) {
                            window.apiToast('exito', data?.message || 'Solicitud de derivación enviada.');
                            this.modalIncompetenciaOpen = false;
                            this.ocultarPanelSolicitud = false;
                            await this.cargarExpediente();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo enviar la solicitud de derivación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al solicitar la derivación.');
                    } finally {
                        this.submittingIncompetencia = false;
                    }
                },
                solicitudIncompetenciaAbierta() {
                    if (this.estadoCodigo() !== 'EN_EVALUACION') {
                        return null;
                    }
                    const actuados = this.expediente?.actuados || [];
                    let ultimaSolicitud = null;
                    let ultimoVbId = 0;
                    for (const a of actuados) {
                        const codigo = a?.tipo_actuado?.codigo;
                        if (codigo === 'ACT_SOLICITUD_INCOMPETENCIA' && (a.id || 0) > (ultimaSolicitud?.id || 0)) {
                            ultimaSolicitud = a;
                        }
                        if (codigo === 'ACT_VB_INCOMPETENCIA' && (a.id || 0) > ultimoVbId) {
                            ultimoVbId = a.id || 0;
                        }
                    }
                    return ultimaSolicitud && (ultimaSolicitud.id || 0) > ultimoVbId ? ultimaSolicitud : null;
                },

                tieneSolicitudIncompetenciaAbierta() {
                    return this.solicitudIncompetenciaAbierta() !== null;
                },

                resumenSolicitud() {
                    return this.expediente?.solicitud_incompetencia || null;
                },

                panelSolicitudVisible() {
                    return this.resumenSolicitud() !== null && !this.ocultarPanelSolicitud;
                },

                abrirModalRechazarIncompetencia() {
                    this.observacionesRechazoIncompetencia = '';
                    this.modalRechazarIncompetenciaOpen = true;
                },

                async confirmarRechazoIncompetencia() {
                    await this.resolverIncompetencia(false, this.observacionesRechazoIncompetencia || null);
                    this.modalRechazarIncompetenciaOpen = false;
                },

                async resolverIncompetencia(aprobado, observaciones = null) {
                    if (this.submittingVbIncompetencia) return;
                    if (!this.archivoVbIncompetencia) {
                        window.apiToast('error', 'Debe adjuntar el PDF de respaldo del visto bueno.');
                        return;
                    }
                    this.submittingVbIncompetencia = true;
                    try {
                        const body = new FormData();
                        body.append('aprobado', aprobado ? '1' : '0');
                        if (observaciones) body.append('observaciones', observaciones);
                        body.append('adjunto', this.archivoVbIncompetencia);
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${this.expedienteId}/incompetencia/visto-bueno`, {
                            method: 'POST',
                            body,
                        });
                        if (ok) {
                            window.apiToast('exito', data?.message || (aprobado ? 'Derivación aprobada.' : 'Derivación rechazada.'));
                            await this.recargarTrasAccion();
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo resolver la derivación.', data?.errors);
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'Error al resolver la derivación.');
                    } finally {
                        this.submittingVbIncompetencia = false;
                    }
                },

                async cargarUnidadesRemision() {
                    this.cargandoUnidadesRemision = true;
                    try {
                        const { ok, data } = await window.apiFetch('/api/unidades?externas=1');
                        this.unidadesRemision = ok ? (data.data || []) : [];
                    } catch (e) {
                        this.unidadesRemision = [];
                    } finally {
                        this.cargandoUnidadesRemision = false;
                    }
                },

                async abrirModalRemision(modo) {
                    this.modoRemision = modo;
                    this.formRemision = { unidad_id: '', motivo: '' };
                    this.archivoRemision = null;
                    this.errorRemision = null;
                    const input = document.getElementById('adjuntoRemision');
                    if (input) input.value = '';
                    this.modalRemisionOpen = true;
                    await this.cargarUnidadesRemision();
                },
                cerrarModalRemision() { this.modalRemisionOpen = false; },
                manejarArchivoRemision(event) { this.archivoRemision = event.target.files[0] || null; },
                async submitRemision() {
                    this.submittingRemision = true;
                    this.errorRemision = null;
                    if (!this.archivoRemision) {
                        this.errorRemision = 'Debe adjuntar el PDF de respaldo.';
                        this.submittingRemision = false;
                        return;
                    }
                    try {
                        const endpoint = this.modoRemision === 'remitir'
                            ? `/api/expedientes/${this.expedienteId}/remitir-unidad`
                            : `/api/expedientes/${this.expedienteId}/registrar-recepcion`;

                        const formData = new FormData();
                        if (this.modoRemision === 'remitir') {
                            formData.append('unidad_id', this.formRemision.unidad_id);
                        } else {
                            formData.append('unidad_origen_id', this.formRemision.unidad_id);
                        }
                        if (this.formRemision.motivo) formData.append('motivo', this.formRemision.motivo);
                        formData.append('adjunto', this.archivoRemision);

                        const { ok, status, data } = await window.apiFetch(endpoint, { method: 'POST', body: formData });
                        if (ok || status === 201) {
                            window.apiToast('exito', data?.message || (this.modoRemision === 'remitir' ? 'Causa remitida correctamente.' : 'Recepción registrada correctamente.'));
                            this.modalRemisionOpen = false;
                            await this.cargarExpediente();
                        } else {
                            this.errorRemision = data?.message || 'No se pudo completar la operación.';
                            if (data?.errors) window.apiToast('error', this.errorRemision, data.errors);
                        }
                    } catch (e) {
                        this.errorRemision = e.message || 'Error al procesar la solicitud.';
                    } finally {
                        this.submittingRemision = false;
                    }
                },

                plazosOrdenados() {
                    return [...(this.expediente?.plazos || [])].sort((a, b) => new Date(a.fecha_limite || 0) - new Date(b.fecha_limite || 0));
                },
                semEtiqueta(color) {
                    const map = { VERDE: 'En plazo', AMARILLO: 'Próximo a vencer', ROJO: 'Vence pronto', FUERA_DE_PLAZO: 'Fuera de plazo' };
                    return map[color] || (color || 'Sin semáforo');
                },
                getSemaforoClass(color) {
                    const map = {
                        VERDE: 'bg-[#8CC63F]/20 text-[#3F5E1B] border-[#8CC63F]/40',
                        AMARILLO: 'bg-amber-50 text-amber-800 border-amber-200',
                        ROJO: 'bg-[#F15A24]/10 text-[#B53F12] border-[#F15A24]/30',
                        FUERA_DE_PLAZO: 'bg-grafito/10 text-grafito border-grafito/30'
                    };
                    return map[color] || 'bg-gris-claro text-gris border-gris-claro';
                },
                getSemaforoDotClass(color) {
                    const map = { VERDE: 'bg-[#8CC63F]', AMARILLO: 'bg-amber-500', ROJO: 'bg-[#F15A24]', FUERA_DE_PLAZO: 'bg-grafito' };
                    return map[color] || 'bg-gris';
                },
                formatDate(dateStr) {
                    if (!dateStr) return '';
                    const d = new Date(dateStr);
                    return isNaN(d) ? '' : d.toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric' });
                },
                formatDateTime(dateStr) {
                    if (!dateStr) return '';
                    const d = new Date(dateStr);
                    return isNaN(d) ? '' : d.toLocaleString('es-ES', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                }
            };
        }
    </script>
@endsection















