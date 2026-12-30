@extends('layouts.app')

@section('titulo', 'Consulta del historial')
@section('subtitulo', 'Información completa del expediente. Vista de solo lectura.')

@section('contenido')
    <div class="p-4 lg:p-5 flex flex-col gap-3 bg-[#E8EEEA] lg:h-[calc(100vh-4.5rem)]"
        x-data="detalleHistorialOperativo({{ (int) $expedienteId }})" x-init="cargar()" x-cloak>

        {{-- Cabecera --}}
        <div
            class="rounded-xl bg-[#0F4C3A] shadow-md px-5 py-4 flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between shrink-0">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-200/80">Expediente</p>
                <div class="flex flex-wrap items-center gap-3 mt-0.5">
                    <h1 class="text-2xl sm:text-3xl font-mono font-bold tracking-tight text-white"
                        x-text="expediente?.nurej_code || 'Cargando...'"></h1>
                    <span class="px-2.5 py-1 rounded-full bg-white/15 text-white text-[11px] font-semibold border border-white/20">
                        Solo consulta
                    </span>
                    <template x-if="expediente?.es_final">
                        <span class="px-2.5 py-1 rounded-full bg-emerald-200/20 text-emerald-50 text-[11px] font-semibold border border-emerald-100/30">
                            Expediente finalizado
                        </span>
                    </template>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="volver()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white/10 border border-white/20 text-white text-sm font-medium hover:bg-white/20 transition">
                    <i class="fa-solid fa-arrow-left"></i> Volver al historial
                </button>
            </div>
        </div>

        <template x-if="cargando">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-center text-gray-500">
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
            <div class="flex-1 min-h-0 flex flex-col gap-3">
                <template x-if="!expediente.es_final">
                    <section class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden shrink-0">
                        <div class="px-4 py-2.5 bg-emerald-50/70 border-b border-emerald-100 flex items-center gap-2">
                            <i class="fa-solid fa-list-check text-verde-profundo text-sm"></i>
                            <h2 class="text-xs font-bold text-verde-profundo uppercase tracking-wide">Etapa del expediente</h2>
                        </div>
                        <div class="p-3">
                            <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                                <template x-for="paso in expediente.pasos || []" :key="paso.codigo">
                                    <button type="button" @click="pasoSeleccionado = paso.codigo"
                                        class="rounded-lg border px-3 py-2 text-left text-xs transition"
                                        :class="pasoSeleccionado === paso.codigo
                                            ? 'border-[#0F4C3A] bg-[#0F4C3A]/10 text-verde-profundo ring-1 ring-[#0F4C3A]/20'
                                            : 'border-gray-200 text-gray-600 hover:border-[#0F4C3A]/40 hover:bg-gray-50'">
                                        <span class="block font-bold" x-text="`Paso ${paso.numero}: ${paso.nombre}`"></span>
                                        <span class="block mt-0.5" x-text="etiquetaPaso(paso.estado)"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </section>
                </template>

                <div class="grid grid-cols-1 lg:grid-cols-5 gap-3 flex-1 min-h-0">
                    <section class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col min-h-0 overflow-hidden">
                        <div class="px-4 py-2.5 bg-emerald-50/70 border-b border-emerald-100 flex items-center gap-2 shrink-0">
                            <svg class="w-4 h-4 text-verde-profundo" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z" />
                            </svg>
                            <h2 class="text-xs font-bold text-verde-profundo uppercase tracking-wide">Datos generales</h2>
                        </div>

                        <div class="p-3 overflow-y-auto">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <template x-for="c in campos()" :key="c.label">
                                    <div class="rounded-lg bg-gray-50 border border-gray-100 px-3 py-2.5 flex items-start gap-2.5">
                                        <span class="w-8 h-8 rounded-lg bg-[#123A2D]/10 text-verde-profundo flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="c.icono" />
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500" x-text="c.label"></p>
                                            <p class="text-[13px] font-semibold text-gray-800 break-words" :class="c.mono ? 'font-mono' : ''" x-text="c.valor"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="mt-3 rounded-lg border border-gray-200 overflow-hidden">
                                <div class="px-3 py-2 bg-emerald-50/70 border-b border-emerald-100 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <i class="fa-solid fa-users text-verde-profundo text-xs"></i>
                                        <h3 class="text-[11px] font-bold text-verde-profundo uppercase tracking-wide">Partes procesales</h3>
                                    </div>
                                    <span class="text-[10px] font-semibold text-gray-500" x-text="(expediente.partes_vigentes || []).length + ' registrada(s)'"></span>
                                </div>
                                <div class="p-2.5 space-y-1.5">
                                    <template x-for="parte in (expediente.partes_vigentes || [])" :key="parte.id">
                                        <div class="flex items-center gap-2 rounded-md border px-3 py-2"
                                            :class="parte.tipo === 'DENUNCIANTE' ? 'bg-[#F4FBF6] border-[#BFE3CB]' : 'bg-[#FFF7F7] border-[#F2C9C9]'">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide shrink-0"
                                                :class="parte.tipo === 'DENUNCIANTE' ? 'bg-[#DCEBDD] text-verde-profundo' : 'bg-[#FDE8E8] text-[#991B1B]'"
                                                x-text="parte.tipo === 'DENUNCIANTE' ? 'Denunciante' : 'Denunciado'"></span>
                                            <span class="text-[13px] font-semibold break-words"
                                                :class="parte.tipo === 'DENUNCIANTE' ? 'text-verde-profundo' : 'text-[#991B1B]'"
                                                x-text="parte.nombre_completo || '-'"></span>
                                        </div>
                                    </template>
                                    <p x-show="(expediente.partes_vigentes || []).length === 0" class="text-sm text-gray-500 text-center py-2">No hay partes registradas.</p>
                                </div>
                            </div>

                            <div class="mt-3 rounded-lg border border-gray-200 overflow-hidden">
                                <div class="px-3 py-2 bg-emerald-50/70 border-b border-emerald-100 flex items-center gap-2">
                                    <i class="fa-solid fa-hourglass-half text-verde-profundo text-xs"></i>
                                    <h3 class="text-[11px] font-bold text-verde-profundo uppercase tracking-wide">Plazos</h3>
                                </div>
                                <div class="p-2.5 space-y-1.5">
                                    <template x-if="(expediente.plazos || []).length === 0">
                                        <p class="text-sm text-gray-500 text-center py-2">No hay plazos registrados.</p>
                                    </template>
                                    <template x-for="plazo in (expediente.plazos || [])" :key="plazo.id">
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                                            <span class="font-semibold text-gray-800" x-text="plazo.tipo_plazo || 'Plazo'"></span>
                                            <span class="text-gray-600 text-xs" x-text="`${formatoFecha(plazo.fecha_inicio)} al ${formatoFecha(plazo.fecha_limite)}`"></span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white text-gray-700 border border-gray-200 text-[10px] font-semibold" x-text="plazo.estado || '-'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="lg:col-span-3 bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col min-h-0 overflow-hidden">
                        <div class="px-4 py-2.5 bg-emerald-50/70 border-b border-emerald-100 flex items-center justify-between gap-2 shrink-0">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-verde-profundo" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <h2 class="text-xs font-bold text-verde-profundo uppercase tracking-wide">Historial de actuados</h2>
                            </div>
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-white text-verde-profundo border border-emerald-100"
                                x-text="(expediente.actuados || []).length + ' registro(s)'"></span>
                        </div>
                        <div class="flex-1 min-h-0 overflow-y-auto p-4">
                            <template x-if="actuadosDescendentes().length === 0">
                                <p class="text-sm text-gray-500 text-center py-4">Aún no hay actuados registrados en este expediente.</p>
                            </template>
                            <template x-if="actuadosDescendentes().length > 0">
                                <ul class="space-y-2">
                                    <template x-for="actuado in actuadosDescendentes()" :key="actuado.id">
                                        <li class="p-3 rounded-lg border border-gray-200 border-l-[3px] flex items-start gap-3"
                                            :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                                ? 'bg-verde-institucional/[0.04] border-l-verde-institucional'
                                                : 'bg-azul-petroleo/[0.03] border-l-azul-petroleo'">
                                            <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                                                :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                                    ? 'bg-verde-institucional/10 text-verde-profundo'
                                                    : 'bg-azul-petroleo/10 text-azul-petroleo'">
                                                <i class="fa-solid text-xs"
                                                    :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                                        ? 'fa-arrow-right-arrow-left'
                                                        : 'fa-file-signature'"></i>
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                                                    <span class="text-[11px] font-extrabold uppercase tracking-wide text-[#065F46] bg-[#065F46]/15 px-2 py-0.5 rounded"
                                                        x-text="formatoFecha(actuado.fecha_hora || actuado.created_at)"></span>
                                                    <span class="text-sm font-semibold text-grafito"
                                                        x-text="actuado.tipo_actuado?.nombre || actuado.tipo_actuado?.codigo || 'Actuado'"></span>
                                                    <span x-show="actuado.tipo_actuado?.codigo === 'ACT_RESOLUCION_RATIFICA_RECHAZO'"
                                                        class="text-xs font-semibold text-amber-800"
                                                        x-text="`Remitido a Sucre · ${tiempoTranscurrido(actuado.fecha_hora || actuado.created_at)}`"></span>
                                                    <span x-show="actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id"
                                                        class="text-[10px] px-2 py-0.5 rounded-full bg-verde-institucional/10 text-verde-profundo font-bold uppercase">Cambio de fase</span>
                                                </div>
                                                <p class="text-xs text-gray-600 mt-0.5 break-words" x-text="actuado.descripcion || '-'"></p>
                                                <p class="text-xs text-gray-500 mt-0.5" x-show="actuado.estado_nuevo?.nombre || actuado.estado_nuevo?.codigo"
                                                    x-text="'Estado: ' + (actuado.estado_nuevo?.nombre || actuado.estado_nuevo?.codigo || '')"></p>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                            </template>
                        </div>
                    </section>
                </div>
            </div>
        </template>
    </div>

    <script>
        function detalleHistorialOperativo(id) {
            return {
                expedienteId: id,
                expediente: null,
                cargando: true,
                error: null,
                pasoSeleccionado: null,

                async cargar() {
                    this.cargando = true;
                    this.error = null;
                    try {
                        const { ok, data } = await window.apiFetch(`/api/operativo/historial/${this.expedienteId}`);
                        if (ok) {
                            this.expediente = data.data || data;
                            const activo = (this.expediente.pasos || []).find((paso) => paso.estado === 'activo');
                            const completados = (this.expediente.pasos || []).filter((paso) => paso.estado === 'completado');
                            this.pasoSeleccionado = activo?.codigo || completados[completados.length - 1]?.codigo || null;
                        } else {
                            this.error = data?.message || 'No se pudo cargar el detalle del expediente.';
                        }
                    } catch (e) {
                        this.error = e.message || 'Ocurrió un error al cargar el detalle.';
                    } finally {
                        this.cargando = false;
                    }
                },

                pasoActual() {
                    return (this.expediente?.pasos || []).find((paso) => paso.codigo === this.pasoSeleccionado) || null;
                },

                etiquetaPaso(estado) {
                    const etiquetas = { completado: 'Completado', activo: 'En curso', bloqueado: 'Bloqueado' };
                    return etiquetas[estado] || '-';
                },

                campos() {
                    const exp = this.expediente || {};
                    return [
                        { label: 'NURED', valor: exp.nurej_code || '-', icono: 'M7 20l4-16m2 16l4-16M6 9h14M4 15h14', mono: true },
                        { label: 'Fecha de ingreso', valor: this.formatoFecha(exp.fecha_ingreso), icono: 'M8 7V3m8 4V3M5 11h14M5 20h14a1 1 0 001-1V7a1 1 0 00-1-1H5a1 1 0 00-1 1v12a1 1 0 001 1z' },
                        { label: 'Origen de ingreso', valor: exp.via === 'INGRESO_DISTRITAL' ? 'Ingreso desde distrital' : (exp.via === 'INGRESO_VERBAL' ? 'Ingreso verbal' : (exp.via || '-')), icono: 'M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z' },
                        { label: 'N.° de hoja de ruta', valor: exp.numero_hoja_ruta || '-', icono: 'M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a2 2 0 01-2-2V6a2 2 0 012-2z' },
                        { label: 'Área', valor: this.etiquetaNaturaleza(exp.naturaleza), icono: 'M3 7h18M3 12h18M3 17h18' },
                        { label: 'Reglamento', valor: exp.reglamento?.nombre || exp.reglamento?.codigo || '-', icono: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253' },
                        { label: 'Estado actual', valor: exp.estado_actual?.nombre || exp.estado_actual?.codigo || '-', icono: 'M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z' },
                        { label: 'Responsable actual', valor: this.nombreResponsable(exp.asignacion_activa), icono: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0' },
                        { label: 'Registrado por', valor: this.nombreResponsable(exp.creador), icono: 'M5.121 17.804A9 9 0 1118.88 17.8M15 11a3 3 0 11-6 0 3 3 0 016 0z' },
                        { label: 'Resumen de hechos', valor: exp.resumen_hechos || '-', icono: 'M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a2 2 0 01-2-2V6a2 2 0 012-2z' },
                    ];
                },

                actuadosDescendentes() {
                    return [...(this.expediente?.actuados || [])].sort((a, b) => {
                        const fa = new Date(a.fecha_hora || a.created_at || 0).getTime();
                        const fb = new Date(b.fecha_hora || b.created_at || 0).getTime();
                        return fb - fa;
                    });
                },

                etiquetaNaturaleza(naturaleza) {
                    if (naturaleza === 'JURISDICCIONAL') {
                        return 'Jurisdiccional';
                    }
                    if (naturaleza === 'ADMINISTRATIVA') {
                        return 'Administrativa';
                    }
                    return '-';
                },

                nombreResponsable(dato) {
                    const usuario = dato?.usuario || dato;
                    if (!usuario?.nombres && !usuario?.apellidos) {
                        return 'Sin asignar';
                    }
                    return [usuario.nombres, usuario.apellidos].filter(Boolean).join(' ').trim();
                },

                formatoFecha(valor) {
                    if (!valor) {
                        return '-';
                    }
                    const fecha = new Date(valor);
                    if (Number.isNaN(fecha.getTime())) {
                        return valor;
                    }
                    return new Intl.DateTimeFormat('es-BO', {
                        dateStyle: 'short',
                        timeStyle: 'short',
                    }).format(fecha);
                },

                tiempoTranscurrido(valor) {
                    if (!valor) {
                        return 'sin fecha registrada';
                    }

                    const fecha = new Date(valor);
                    if (Number.isNaN(fecha.getTime())) {
                        return 'sin fecha registrada';
                    }

                    const segundos = Math.max(0, Math.floor((Date.now() - fecha.getTime()) / 1000));
                    const relativo = new Intl.RelativeTimeFormat('es', { numeric: 'auto' });
                    const unidades = [
                        ['year', 31536000],
                        ['month', 2592000],
                        ['day', 86400],
                        ['hour', 3600],
                        ['minute', 60],
                        ['second', 1],
                    ];
                    const [unidad, duracion] = unidades.find(([, duracion]) => segundos >= duracion) || unidades[5];
                    const cantidad = Math.floor(segundos / duracion);

                    return relativo.format(-cantidad, unidad);
                },

                volver() {
                    window.location.href = '/operativo/historial';
                },
            };
        }
    </script>
@endsection
