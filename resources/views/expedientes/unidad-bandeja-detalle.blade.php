@extends('layouts.app')

@section('titulo', 'Consulta de causa recibida')

@section('contenido')
    <div class="p-6" x-data="detalleUnidad({{ (int) $expedienteId }})" x-init="cargar()" x-cloak>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-mono font-bold text-grafito" x-text="expediente?.nurej_code || 'Cargando...'"></h1>
                    <span class="px-2 py-1 text-xs font-bold rounded bg-gris-claro text-gris">Solo consulta</span>
                    <template x-if="expediente?.estado_actual?.es_final">
                        <span class="px-2 py-1 text-xs font-bold rounded bg-verde-institucional/10 text-verde-profundo">Expediente finalizado</span>
                    </template>
                </div>
                <p class="text-sm text-gris mt-1">Causa recibida por su unidad. Esta vista no permite emitir actuados ni modificar la causa: la recepción la registra la Encargada.</p>
            </div>
            <button type="button" @click="volver()"
                class="inline-flex items-center gap-2 self-start px-4 py-2 rounded-lg border border-gris-claro bg-white text-sm font-semibold text-grafito hover:bg-gris-claro/40">
                <i class="fa-solid fa-arrow-left"></i> Volver a la bandeja
            </button>
        </div>

        <template x-if="cargando">
            <div class="bg-white rounded-xl shadow-sm p-10 text-center text-gris">
                <i class="fa-solid fa-spinner fa-spin text-2xl mr-2"></i> Cargando información...
            </div>
        </template>

        <template x-if="!cargando && error">
            <div class="bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-5 text-sm">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                <span x-text="error"></span>
                <button @click="cargar()" class="ml-3 underline font-medium">Reintentar</button>
            </div>
        </template>

        <template x-if="!cargando && !error && expediente">
            <div class="space-y-5">

                {{-- ─── 1. DATOS GENERALES ──────────────────────────────── --}}
                <section class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
                    <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro">
                        <h2 class="text-sm font-bold text-grafito uppercase">
                            <i class="fa-solid fa-circle-info text-verde-institucional mr-2"></i> Datos generales
                        </h2>
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-xs text-gris uppercase tracking-wide">NURED</p>
                            <p class="font-mono font-semibold text-grafito" x-text="expediente.nurej_code || '—'"></p>
                        </div>
                        <div>
                            <p class="text-xs text-gris uppercase tracking-wide">Fecha de ingreso</p>
                            <p class="text-grafito" x-text="formatoFecha(expediente.fecha_ingreso)"></p>
                        </div>
                        <div>
                            <p class="text-xs text-gris uppercase tracking-wide">Origen de ingreso</p>
                            <p class="text-grafito" x-text="etiquetaVia(expediente.via)"></p>
                        </div>
                        <template x-if="expediente.numero_hoja_ruta">
                            <div>
                                <p class="text-xs text-gris uppercase tracking-wide">Número de hoja de ruta</p>
                                <p class="text-grafito" x-text="expediente.numero_hoja_ruta"></p>
                            </div>
                        </template>
                        <div>
                            <p class="text-xs text-gris uppercase tracking-wide">Área</p>
                            <p class="text-grafito" x-text="etiquetaNaturaleza(expediente.naturaleza)"></p>
                        </div>
                        <div>
                            <p class="text-xs text-gris uppercase tracking-wide">Reglamento</p>
                            <p class="text-grafito" x-text="expediente.reglamento?.nombre || expediente.reglamento?.codigo || '—'"></p>
                        </div>
                        <div>
                            <p class="text-xs text-gris uppercase tracking-wide">Estado actual</p>
                            <p class="text-grafito" x-text="expediente.estado_actual?.nombre || expediente.estado_actual?.codigo || '—'"></p>
                        </div>
                        <template x-if="expediente.unidad_origen">
                            <div>
                                <p class="text-xs text-gris uppercase tracking-wide">Unidad de origen</p>
                                <p class="text-grafito" x-text="expediente.unidad_origen"></p>
                            </div>
                        </template>
                        <template x-if="expediente.unidad_destino">
                            <div>
                                <p class="text-xs text-gris uppercase tracking-wide">Unidad destino</p>
                                <p class="text-grafito" x-text="expediente.unidad_destino"></p>
                            </div>
                        </template>
                        <div class="md:col-span-2">
                            <p class="text-xs text-gris uppercase tracking-wide">Resumen de hechos</p>
                            <p class="text-grafito whitespace-pre-line" x-text="expediente.resumen_hechos || '—'"></p>
                        </div>
                    </div>
                </section>

                {{-- ─── 2. MOTIVO DE LA DERIVACIÓN ──────────────────────── --}}
                <section class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
                    <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro">
                        <h2 class="text-sm font-bold text-grafito uppercase">
                            <i class="fa-solid fa-comment-dots text-verde-institucional mr-2"></i> Motivo de la derivación
                        </h2>
                    </div>
                    <div class="p-4 text-sm space-y-4">

                        {{-- Resumen CTR-10 cuando existe solicitud de incompetencia --}}
                        <template x-if="resumenSolicitud()">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold uppercase tracking-wide text-gris">Estado:</span>
                                    <span
                                        :class="{
                                            'bg-yellow-100 text-yellow-800': resumenSolicitud().estado === 'pendiente',
                                            'bg-green-100 text-green-800': resumenSolicitud().estado === 'aprobada',
                                            'bg-red-100 text-red-800': resumenSolicitud().estado === 'rechazada'
                                        }"
                                        class="px-2 py-0.5 rounded text-xs font-semibold"
                                        x-text="etiquetaEstadoSolicitud(resumenSolicitud().estado)">
                                    </span>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <p class="text-xs text-gris uppercase tracking-wide">Fecha de solicitud</p>
                                        <p class="text-grafito" x-text="formatoFecha(resumenSolicitud().fecha_solicitud)"></p>
                                    </div>
                                    <template x-if="resumenSolicitud().fecha_resolucion">
                                        <div>
                                            <p class="text-xs text-gris uppercase tracking-wide">Fecha de resolución / VB</p>
                                            <p class="text-grafito" x-text="formatoFecha(resumenSolicitud().fecha_resolucion)"></p>
                                        </div>
                                    </template>
                                    <template x-if="resumenSolicitud().unidad_destino?.nombre">
                                        <div>
                                            <p class="text-xs text-gris uppercase tracking-wide">Unidad destino solicitada</p>
                                            <p class="text-grafito" x-text="resumenSolicitud().unidad_destino.nombre"></p>
                                        </div>
                                    </template>
                                </div>
                                <div>
                                    <p class="text-xs text-gris uppercase tracking-wide">Motivo registrado</p>
                                    <p class="text-grafito whitespace-pre-line" x-text="resumenSolicitud().motivo || '—'"></p>
                                </div>
                                <template x-if="resumenSolicitud().observaciones">
                                    <div>
                                        <p class="text-xs text-gris uppercase tracking-wide">Observaciones del visto bueno</p>
                                        <p class="text-grafito whitespace-pre-line" x-text="resumenSolicitud().observaciones"></p>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Fallback: motivo de la remisión cuando no hay solicitud cargada --}}
                        <template x-if="!resumenSolicitud()">
                            <div>
                                <p class="text-xs text-gris uppercase tracking-wide mb-1">Motivo de la remisión</p>
                                <p class="text-grafito whitespace-pre-line"
                                    x-text="(expediente.transferencias || []).find(t => t.tipo === 'REMISION')?.motivo || '—'">
                                </p>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- ─── 3. DOCUMENTOS DE RESPALDO ───────────────────────── --}}
                <section class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
                    <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro">
                        <h2 class="text-sm font-bold text-grafito uppercase">
                            <i class="fa-solid fa-folder-open text-verde-institucional mr-2"></i> Documentos de respaldo
                        </h2>
                    </div>
                    <div class="p-4">
                        <template x-if="documentosRespaldo().length === 0">
                            <p class="text-sm text-gris text-center py-2">No hay documentos adjuntos registrados.</p>
                        </template>
                        <template x-if="documentosRespaldo().length > 0">
                            <ul class="divide-y divide-gris-claro">
                                <template x-for="doc in documentosRespaldo()" :key="doc.id">
                                    <li class="py-3 first:pt-0 last:pb-0">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <i class="fa-solid fa-file-pdf text-[#C62828] flex-shrink-0"></i>
                                                <span class="text-sm text-grafito truncate" x-text="doc.nombre_original"></span>
                                                <template x-if="doc.origen">
                                                    <span class="text-xs text-gris bg-gris-claro px-2 py-0.5 rounded whitespace-nowrap" x-text="doc.origen"></span>
                                                </template>
                                            </div>
                                            <div class="flex items-center gap-2 flex-shrink-0">
                                                <button type="button"
                                                    @click="verDocumento(doc)"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-gris-claro bg-white text-xs font-semibold text-grafito hover:bg-gris-claro/40">
                                                    <i class="fa-solid fa-eye"></i> Ver
                                                </button>
                                                <a :href="urlDescarga(doc, false)"
                                                    target="_blank" rel="noopener"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-verde-institucional bg-verde-institucional/10 text-xs font-semibold text-verde-profundo hover:bg-verde-institucional/20">
                                                    <i class="fa-solid fa-download"></i> Descargar
                                                </a>
                                            </div>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </div>
                </section>

                {{-- ─── 4. HISTORIAL DE LA DERIVACIÓN ──────────────────── --}}
                <section class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
                    <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro">
                        <h2 class="text-sm font-bold text-grafito uppercase">
                            <i class="fa-solid fa-clock-rotate-left text-verde-institucional mr-2"></i> Historial de la derivación
                        </h2>
                    </div>
                    <div class="p-4">
                        <template x-if="(expediente.historial_derivacion || []).length === 0">
                            <p class="text-sm text-gris text-center py-2">No hay historial registrado.</p>
                        </template>
                        <template x-if="(expediente.historial_derivacion || []).length > 0">
                            <ol class="relative border-l border-gris-claro ml-3 space-y-6">
                                <template x-for="(paso, idx) in expediente.historial_derivacion" :key="idx">
                                    <li class="ml-6">
                                        <span
                                            :class="iconoHistorial(paso.tipo)"
                                            class="absolute -left-3 flex items-center justify-center w-6 h-6 rounded-full ring-4 ring-white text-xs">
                                        </span>
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                                <span class="text-sm font-semibold text-grafito" x-text="paso.titulo"></span>
                                                <span class="text-xs text-gris" x-text="formatoFecha(paso.fecha)"></span>
                                            </div>
                                            <template x-if="paso.responsable">
                                                <p class="text-xs text-gris mb-1">
                                                    <i class="fa-solid fa-user mr-1"></i>
                                                    <span x-text="(paso.responsable.nombres || '') + ' ' + (paso.responsable.apellidos || '')"></span>
                                                    <template x-if="paso.responsable.rol?.nombre">
                                                        <span> — <span x-text="paso.responsable.rol.nombre"></span></span>
                                                    </template>
                                                </p>
                                            </template>
                                            <template x-if="paso.detalle">
                                                <p class="text-sm text-grafito whitespace-pre-line" x-text="paso.detalle"></p>
                                            </template>
                                            <template x-if="(paso.adjuntos || []).length > 0">
                                                <div class="mt-2 flex flex-wrap gap-2">
                                                    <template x-for="adj in paso.adjuntos" :key="adj.id">
                                                        <div class="flex items-center gap-1.5">
                                                            <button type="button"
                                                                @click="verDocumento(adj)"
                                                                class="inline-flex items-center gap-1 text-xs font-semibold text-verde-profundo hover:underline">
                                                                <i class="fa-solid fa-file-pdf text-[#C62828]"></i>
                                                                <span x-text="adj.nombre_original"></span>
                                                            </button>
                                                            <a :href="urlDescarga(adj, false)" target="_blank" rel="noopener"
                                                                class="text-xs text-gris hover:text-grafito"
                                                                title="Descargar">
                                                                <i class="fa-solid fa-download"></i>
                                                            </a>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </li>
                                </template>
                            </ol>
                        </template>
                    </div>
                </section>

                {{-- ─── 5. REMISIÓN A SU UNIDAD (enriquecida) ──────────── --}}
                <section class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
                    <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro">
                        <h2 class="text-sm font-bold text-grafito uppercase">
                            <i class="fa-solid fa-right-left text-verde-institucional mr-2"></i> Remisión a su unidad
                        </h2>
                    </div>
                    <div class="p-4">
                        <template x-if="(expediente.transferencias || []).length === 0">
                            <p class="text-sm text-gris text-center py-2">No hay registros de remisión para su unidad.</p>
                        </template>
                        <template x-if="(expediente.transferencias || []).length > 0">
                            <ul class="divide-y divide-gris-claro">
                                <template x-for="transferencia in expediente.transferencias" :key="transferencia.id">
                                    <li class="py-4 first:pt-0 last:pb-0">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                            <span class="text-sm font-semibold text-grafito"
                                                x-text="transferencia.tipo === 'REMISION' ? 'Remisión recibida' : 'Recepción registrada'">
                                            </span>
                                            <span class="text-xs text-gris" x-text="formatoFecha(transferencia.fecha)"></span>
                                        </div>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm mb-3">
                                            <template x-if="transferencia.unidad_origen">
                                                <div>
                                                    <p class="text-xs text-gris uppercase tracking-wide">Unidad remitente</p>
                                                    <p class="text-grafito" x-text="transferencia.unidad_origen"></p>
                                                </div>
                                            </template>
                                            <template x-if="transferencia.unidad?.nombre">
                                                <div>
                                                    <p class="text-xs text-gris uppercase tracking-wide">Unidad destino</p>
                                                    <p class="text-grafito" x-text="transferencia.unidad.nombre"></p>
                                                </div>
                                            </template>
                                            <template x-if="transferencia.responsable">
                                                <div>
                                                    <p class="text-xs text-gris uppercase tracking-wide">Responsable</p>
                                                    <p class="text-grafito">
                                                        <span x-text="(transferencia.responsable.nombres || '') + ' ' + (transferencia.responsable.apellidos || '')"></span>
                                                        <template x-if="transferencia.responsable.rol?.nombre">
                                                            <span class="text-gris"> — <span x-text="transferencia.responsable.rol.nombre"></span></span>
                                                        </template>
                                                    </p>
                                                </div>
                                            </template>
                                        </div>
                                        <template x-if="transferencia.motivo">
                                            <div class="mb-3">
                                                <p class="text-xs text-gris uppercase tracking-wide">Observaciones / motivo</p>
                                                <p class="text-sm text-grafito whitespace-pre-line" x-text="transferencia.motivo"></p>
                                            </div>
                                        </template>
                                        <template x-if="(transferencia.adjuntos || []).length > 0">
                                            <div class="mt-1 space-y-1">
                                                <p class="text-xs text-gris uppercase tracking-wide mb-1">Documentos adjuntos</p>
                                                <template x-for="adjunto in transferencia.adjuntos" :key="adjunto.id">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <i class="fa-solid fa-file-pdf text-[#C62828]"></i>
                                                        <span class="text-sm text-grafito" x-text="adjunto.nombre_original"></span>
                                                        <button type="button"
                                                            @click="verDocumento(adjunto)"
                                                            class="inline-flex items-center gap-1 text-xs font-semibold text-verde-profundo hover:underline">
                                                            <i class="fa-solid fa-eye"></i> Ver
                                                        </button>
                                                        <a :href="urlDescarga(adjunto, false)" target="_blank" rel="noopener"
                                                            class="inline-flex items-center gap-1 text-xs font-semibold text-gris hover:text-grafito">
                                                            <i class="fa-solid fa-download"></i> Descargar
                                                        </a>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </div>
                </section>

            </div>
        </template>
    </div>

    <script>
        function detalleUnidad(id) {
            return {
                expedienteId: id,
                expediente: null,
                cargando: true,
                error: null,

                async cargar() {
                    this.cargando = true;
                    this.error = null;
                    try {
                        const { ok, data } = await window.apiFetch(`/api/unidad/bandeja/${this.expedienteId}`);
                        if (ok) {
                            this.expediente = data.data || data;
                        } else {
                            this.error = data?.message || 'No se pudo cargar la causa recibida.';
                        }
                    } catch (e) {
                        this.error = e.message || 'Ocurrió un error al cargar la causa.';
                    } finally {
                        this.cargando = false;
                    }
                },

                /** Devuelve el resumen de solicitud de incompetencia o null. */
                resumenSolicitud() {
                    return this.expediente?.solicitud_incompetencia ?? null;
                },

                /**
                 * Lista deduplicada de todos los adjuntos relevantes para la
                 * sección "Documentos de respaldo": de la solicitud (historial)
                 * y de las transferencias, sin repetir por id. Añade `origen`
                 * para etiquetar la procedencia de cada documento.
                 */
                documentosRespaldo() {
                    const vistos = new Set();
                    const docs = [];

                    // Adjuntos del resumen de solicitud de incompetencia (CTR-10).
                    const resumen = this.resumenSolicitud();
                    if (resumen?.adjuntos) {
                        for (const adj of resumen.adjuntos) {
                            if (!vistos.has(adj.id)) {
                                vistos.add(adj.id);
                                docs.push({ ...adj, origen: 'Solicitud de incompetencia' });
                            }
                        }
                    }

                    // Adjuntos del historial (solicitud + VB, si tienen adjuntos propios).
                    for (const paso of (this.expediente?.historial_derivacion || [])) {
                        for (const adj of (paso.adjuntos || [])) {
                            if (!vistos.has(adj.id)) {
                                vistos.add(adj.id);
                                docs.push({ ...adj, origen: paso.titulo });
                            }
                        }
                    }

                    // Adjuntos de las transferencias (remisión/recepción).
                    for (const t of (this.expediente?.transferencias || [])) {
                        const etiqueta = t.tipo === 'REMISION' ? 'Remisión recibida' : 'Recepción registrada';
                        for (const adj of (t.adjuntos || [])) {
                            if (!vistos.has(adj.id)) {
                                vistos.add(adj.id);
                                docs.push({ ...adj, origen: etiqueta });
                            }
                        }
                    }

                    return docs;
                },

                /**
                 * URL de descarga del adjunto. Con inline=true agrega ?inline=1
                 * para que el servidor responda Content-Disposition: inline y el
                 * navegador abra el visor nativo en nueva pestaña.
                 */
                urlDescarga(adj, inline = false) {
                    const base = adj.url_descarga || `/api/adjuntos/${adj.id}/descargar`;
                    return inline ? base + '?inline=1' : base;
                },

                /** Abre el documento en nueva pestaña (visor nativo del navegador). */
                verDocumento(adj) {
                    window.open(this.urlDescarga(adj, true), '_blank', 'noopener');
                },

                etiquetaEstadoSolicitud(estado) {
                    if (estado === 'pendiente') { return 'Pendiente de visto bueno'; }
                    if (estado === 'aprobada') { return 'Derivación aprobada'; }
                    if (estado === 'rechazada') { return 'Derivación rechazada'; }
                    return estado || '—';
                },

                iconoHistorial(tipo) {
                    const mapa = {
                        solicitud: 'bg-yellow-100 text-yellow-700 fa-solid fa-file-circle-question',
                        visto_bueno: 'bg-blue-100 text-blue-700 fa-solid fa-check-circle',
                        remision: 'bg-verde-institucional/10 text-verde-profundo fa-solid fa-right-left',
                        recepcion: 'bg-green-100 text-green-700 fa-solid fa-inbox',
                    };
                    return mapa[tipo] || 'bg-gris-claro text-gris fa-solid fa-circle';
                },

                etiquetaVia(via) {
                    if (via === 'INGRESO_DISTRITAL') { return 'Ingreso desde distrital'; }
                    if (via === 'INGRESO_VERBAL') { return 'Ingreso verbal'; }
                    return via || '—';
                },

                etiquetaNaturaleza(naturaleza) {
                    if (naturaleza === 'JURISDICCIONAL') { return 'Jurisdiccional'; }
                    if (naturaleza === 'ADMINISTRATIVA') { return 'Administrativa'; }
                    return '—';
                },

                formatoFecha(valor) {
                    if (!valor) { return '—'; }
                    const fecha = new Date(valor);
                    if (Number.isNaN(fecha.getTime())) { return valor; }
                    return new Intl.DateTimeFormat('es-BO', {
                        dateStyle: 'short',
                        timeStyle: 'short',
                    }).format(fecha);
                },

                volver() {
                    window.location.href = '/unidad/bandeja';
                },
            };
        }
    </script>
@endsection
