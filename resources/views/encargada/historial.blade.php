@extends('layouts.app')

@section('titulo', 'Historial general')
@section('subtitulo', 'Historial de solo lectura de todos los expedientes, con información general y estado.')

@section('contenido')
    <div class="p-6 flex flex-col gap-3 lg:h-[calc(100dvh-4.5rem)]" x-data="historialGeneralEncargada()" x-init="cargar(1)"
        @keydown.escape.window="menuAbierto = null" @resize.window="menuAbierto = null" x-cloak>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 shrink-0">
            <div class="flex flex-col lg:flex-row lg:items-center gap-3">
                <div class="flex items-center gap-2 shrink-0">
                    <h2 class="text-base font-bold text-slate-800 whitespace-nowrap">Filtros de búsqueda</h2>
                </div>

                <div class="flex flex-col sm:flex-row sm:flex-wrap lg:flex-nowrap items-stretch sm:items-center gap-2 w-full lg:w-auto lg:ml-auto">
                    <select x-model="filtros.estado" aria-label="Estado"
                        class="sm:w-56 border border-gray-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                        <option value="">Todos los estados</option>
                        <template x-for="estado in estadosDisponibles()" :key="estado.codigo">
                            <option :value="estado.codigo" x-text="estado.nombre || estado.codigo"></option>
                        </template>
                    </select>

                    <div class="relative sm:w-64 lg:w-72">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="text" x-model="filtros.busqueda" aria-label="Buscar"
                            placeholder="Buscar por NUREJ o resumen..."
                            class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                    </div>

                    <button type="button" @click="limpiarFiltros()"
                        class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-gray-100 transition whitespace-nowrap">
                        <i class="fa-solid fa-filter-circle-xmark"></i> Limpiar
                    </button>
                    <button type="button" @click="cargar(1)"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-800 hover:bg-gray-50 transition whitespace-nowrap">
                        <i class="fa-solid fa-arrows-rotate" :class="{ 'fa-spin': cargando }"></i> Actualizar
                    </button>
                </div>
            </div>
        </div>

        <template x-if="cargando && expedientes.length === 0">
            <div class="space-y-3">
                <template x-for="n in 3" :key="n">
                    <div class="bg-white rounded-xl shadow-sm p-5">
                        <div class="h-4 w-1/3 bg-gris-claro rounded animate-pulse mb-3"></div>
                        <div class="h-3 w-2/3 bg-gris-claro rounded animate-pulse"></div>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="!cargando && error">
            <div class="bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-5 text-sm">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                <span x-text="error"></span>
                <button @click="cargar(meta.current_page || 1)" class="ml-3 underline font-medium">Reintentar</button>
            </div>
        </template>

        <template x-if="!cargando && !error && expedientes.length === 0">
            <div class="bg-white rounded-xl shadow-sm p-10 text-center text-gris">
                <i class="fa-solid fa-folder-open text-4xl mb-3 opacity-40"></i>
                <p class="font-medium text-grafito">Aún no hay expedientes registrados</p>
                <p class="text-sm mt-1">Los expedientes aperturados aparecerán aquí para supervisión.</p>
            </div>
        </template>

        <template x-if="!cargando && !error && expedientes.length > 0 && expedientesFiltrados().length === 0">
            <div class="bg-white rounded-xl shadow-sm p-10 text-center text-gris">
                <i class="fa-solid fa-filter-circle-xmark text-4xl mb-3 opacity-40"></i>
                <p class="font-medium text-grafito">No hay resultados con los filtros aplicados</p>
            </div>
        </template>

        <div x-show="!error && expedientesFiltrados().length > 0"
            class="flex-1 min-h-0 flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="flex-1 min-h-0 overflow-auto" @scroll="menuAbierto = null">
                <table class="min-w-full text-sm border-separate border-spacing-0">
                    <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">
                        <tr>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                                    NUREJ
                                </span>
                            </th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M5 11h14M5 20h14a1 1 0 001-1V7a1 1 0 00-1-1H5a1 1 0 00-1 1v12a1 1 0 001 1z"/></svg>
                                    Fecha de apertura
                                </span>
                            </th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    Vía
                                </span>
                            </th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg>
                                    Reglamento
                                </span>
                            </th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z"/></svg>
                                    Estado actual
                                </span>
                            </th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0"/></svg>
                                    Responsable
                                </span>
                            </th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Recepción
                                </span>
                            </th>
                            <th class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="exp in expedientesFiltrados()" :key="exp.id">
                            <tr class="border-b border-gray-300 hover:bg-gray-50/70 transition-colors">
                                <td class="px-3 py-3 border-b border-gray-300 border-l-4"
                                    :class="{
                                        'border-l-emerald-400': exp.estado_actual?.codigo === 'EN_PLANIFICACION',
                                        'border-l-amber-400': exp.estado_actual?.codigo === 'EN_EVALUACION',
                                        'border-l-violet-400': exp.estado_actual?.codigo === 'PENDIENTE_SORTEO',
                                        'border-l-gray-300': !['EN_PLANIFICACION', 'EN_EVALUACION', 'PENDIENTE_SORTEO'].includes(exp.estado_actual?.codigo),
                                    }">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-gray-50 border border-gray-200 font-mono text-[12px] font-semibold text-verde-profundo whitespace-nowrap" x-text="exp.nurej_code"></span>
                                </td>
                                <td class="px-3 py-3 border-b border-gray-300 text-gray-600 whitespace-nowrap" x-text="formatoFecha(exp.fecha_ingreso)"></td>
                                <td class="px-3 py-3 border-b border-gray-300 text-gray-600" x-text="exp.via || '—'"></td>
                                <td class="px-3 py-3 border-b border-gray-300 text-gray-600" x-text="exp.reglamento?.nombre || exp.reglamento?.codigo || '—'"></td>
                                <td class="px-3 py-3 border-b border-gray-300">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium border"
                                            :class="claseEstado(exp.estado_actual?.codigo)"
                                            x-text="etiquetaEstado(exp)"></span>
                                        <span x-show="exp.estado_actual?.es_final"
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Finalizado
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 border-b border-gray-300 text-gray-600" x-text="nombreResponsable(exp.responsable)"></td>
                                <td class="px-3 py-3 border-b border-gray-300">
                                    <span x-show="exp.recepcionado !== undefined && exp.recepcionado !== null"
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium border"
                                        :class="exp.recepcionado ? 'bg-[#285C3A]/15 text-[#285C3A] border-[#285C3A]/30' : 'bg-amber-100 text-amber-800 border-amber-200'"
                                        x-text="exp.recepcionado ? 'Recepcionado' : 'No recepcionado'"></span>
                                    <span x-show="exp.recepcionado === undefined || exp.recepcionado === null"
                                        class="text-gray-400">—</span>
                                </td>
                                <td class="px-3 py-3 border-b border-gray-300">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click="abrirDetalle(exp.id)"
                                            class="inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-medium hover:bg-blue-100 transition-colors">
                                            Ver detalles
                                        </button>

                                        <button type="button" @click.stop="toggleMenu(exp.id, $event)"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-medium hover:bg-emerald-100 transition-colors">
                                            Descargas
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

        </div>

        <div x-show="!error && expedientesFiltrados().length > 0"
            class="shrink-0 bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-sm text-slate-700">
                Mostrando <span class="font-medium text-slate-800" x-text="rangoDesde()"></span>
                - <span class="font-medium text-slate-800" x-text="rangoHasta()"></span>
                de <span class="font-medium text-slate-800" x-text="meta.total || 0"></span> registros
            </p>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="cargar(meta.current_page - 1)" :disabled="!meta.prev_page_url || cargando"
                    class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed" aria-label="Página anterior">
                    <i class="fa-solid fa-chevron-left text-xs"></i>
                </button>
                <template x-for="pagina in paginasVisibles()" :key="`p-${pagina}`">
                    <button type="button" @click="cargar(pagina)" :disabled="cargando"
                        class="w-9 h-9 rounded-lg text-sm font-semibold transition"
                        :class="pagina === meta.current_page ? 'bg-slate-800 text-white' : 'bg-gray-100 text-slate-700 hover:bg-gray-200'"
                        x-text="pagina"></button>
                </template>
                <button type="button" @click="cargar(meta.current_page + 1)" :disabled="!meta.next_page_url || cargando"
                    class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed" aria-label="Página siguiente">
                    <i class="fa-solid fa-chevron-right text-xs"></i>
                </button>
            </div>
        </div>

        {{-- Dropdown de descargas: teleportado para que no lo recorte la tabla --}}
        <template x-teleport="body">
            <div x-show="menuAbierto !== null" x-cloak @keydown.escape.window="menuAbierto = null">
                <div class="fixed inset-0 z-[90]" @click="menuAbierto = null"></div>

                <div @click.stop
                    :style="{
                        left: menuLeft + 'px',
                        width: menuWidth + 'px',
                        maxHeight: menuMaxHeight + 'px',
                        top: menuAbreArriba ? 'auto' : menuTop + 'px',
                        bottom: menuAbreArriba ? menuBottom + 'px' : 'auto'
                    }"
                    class="fixed z-[100] overflow-y-auto rounded-xl border border-white/10 bg-[#0F4C3A] text-white shadow-2xl">
                    <div class="flex items-start justify-between gap-3 px-4 py-3 border-b border-white/10">
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-white/60">Descargas</p>
                            <p class="text-sm font-bold truncate" x-text="expedienteMenu()?.nurej_code || 'Expediente'"></p>
                        </div>
                        <button type="button" @click="menuAbierto = null" aria-label="Cerrar"
                            class="w-7 h-7 shrink-0 inline-flex items-center justify-center rounded-md bg-white/10 text-white hover:bg-white/20 transition">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3">
                        <section class="rounded-lg border border-white/10 bg-white/10 p-3">
                            <div class="flex items-center gap-2 mb-2">
                                <i class="fa-solid fa-file-lines text-white/80 text-xs"></i>
                                <h3 class="text-[11px] font-bold uppercase tracking-wide">Carátula</h3>
                            </div>
                            <div class="space-y-1.5">
                                <button type="button" x-show="expedienteMenu()?.boleta_apertura"
                                    @click="imprimirDocumento(expedienteMenu()?.boleta_apertura, 'Carátula de apertura'); menuAbierto = null"
                                    class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-white text-[#0F4C3A] text-sm font-semibold hover:bg-white/90 transition">
                                    <i class="fa-solid fa-print"></i> Imprimir carátula
                                </button>
                                <button type="button" x-show="expedienteMenu()?.boleta_apertura"
                                    @click="verDocumento(expedienteMenu()?.boleta_apertura); menuAbierto = null"
                                    class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-white/10 bg-white/10 text-sm font-medium text-white hover:bg-white/20 transition">
                                    <i class="fa-solid fa-eye"></i> Ver carátula
                                </button>
                                <a x-show="expedienteMenu()?.boleta_apertura"
                                    :href="expedienteMenu()?.boleta_apertura?.url_descarga || expedienteMenu()?.boleta_apertura?.url"
                                    @click="menuAbierto = null" target="_blank" rel="noopener"
                                    class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-white/10 bg-white/10 text-sm font-medium text-white hover:bg-white/20 transition">
                                    <i class="fa-solid fa-download"></i> Descargar carátula
                                </a>
                                <p x-show="!expedienteMenu()?.boleta_apertura" class="text-xs text-white/60 text-center py-2">No disponible</p>
                            </div>
                        </section>

                        <section class="rounded-lg border border-white/10 bg-white/10 p-3">
                            <div class="flex items-center gap-2 mb-2">
                                <i class="fa-solid fa-scale-balanced text-white/80 text-xs"></i>
                                <h3 class="text-[11px] font-bold uppercase tracking-wide">Ficha de sorteo</h3>
                            </div>
                            <div class="space-y-1.5">
                                <button type="button" x-show="expedienteMenu()?.ficha_sorteo"
                                    @click="imprimirDocumento(expedienteMenu()?.ficha_sorteo, 'Ficha de sorteo'); menuAbierto = null"
                                    class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-white text-[#0F4C3A] text-sm font-semibold hover:bg-white/90 transition">
                                    <i class="fa-solid fa-print"></i> Imprimir ficha
                                </button>
                                <button type="button" x-show="expedienteMenu()?.ficha_sorteo"
                                    @click="verDocumento(expedienteMenu()?.ficha_sorteo); menuAbierto = null"
                                    class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-white/10 bg-white/10 text-sm font-medium text-white hover:bg-white/20 transition">
                                    <i class="fa-solid fa-eye"></i> Ver ficha
                                </button>
                                <a x-show="expedienteMenu()?.ficha_sorteo"
                                    :href="expedienteMenu()?.ficha_sorteo?.url_descarga || expedienteMenu()?.ficha_sorteo?.url"
                                    @click="menuAbierto = null" target="_blank" rel="noopener"
                                    class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-white/10 bg-white/10 text-sm font-medium text-white hover:bg-white/20 transition">
                                    <i class="fa-solid fa-download"></i> Descargar ficha
                                </a>
                                <button type="button" x-show="!expedienteMenu()?.ficha_sorteo && !expedienteMenu()?.puede_sortear"
                                    @click="generarFicha(expedienteMenu()); menuAbierto = null"
                                    class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-white text-[#0F4C3A] text-sm font-semibold hover:bg-white/90 transition">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i> Generar ficha
                                </button>
                                <p x-show="!expedienteMenu()?.ficha_sorteo && expedienteMenu()?.puede_sortear" class="text-xs text-white/60 text-center py-2">No disponible</p>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        function historialGeneralEncargada() {
            return {
                expedientes: [],
                meta: { current_page: 1, last_page: 1, total: 0, prev_page_url: null, next_page_url: null },
                cargando: false,
                error: null,
                filtros: { busqueda: '', estado: '' },
                menuAbierto: null,
                menuAbreArriba: false,
                menuTop: 0,
                menuBottom: 0,
                menuLeft: 0,
                menuWidth: 440,
                menuMaxHeight: 320,

                async cargar(pagina = 1) {
                    if (pagina < 1) {
                        return;
                    }
                    this.cargando = true;
                    this.error = null;
                    this.menuAbierto = null;
                    try {
                        const { ok, data } = await window.apiFetch(`/api/encargada/historial?page=${pagina}`);
                        if (!ok) {
                            this.error = data?.message || 'No se pudo cargar el historial general.';
                            this.expedientes = [];
                            return;
                        }
                        this.expedientes = data.data || [];
                        const m = data.meta || {};
                        this.meta = {
                            current_page: m.current_page || pagina || 1,
                            last_page: m.last_page || 1,
                            total: typeof m.total === 'number' ? m.total : (this.expedientes.length || 0),
                            from: typeof m.from === 'number' ? m.from : (this.expedientes.length ? 1 : 0),
                            to: typeof m.to === 'number' ? m.to : this.expedientes.length,
                            per_page: typeof m.per_page === 'number' ? m.per_page : this.expedientes.length,
                            prev_page_url: m.prev_page_url || null,
                            next_page_url: m.next_page_url || null,
                        };
                    } catch (e) {
                        this.error = e.message || 'Ocurrió un error al cargar el historial.';
                        this.expedientes = [];
                    } finally {
                        this.cargando = false;
                    }
                },

                limpiarFiltros() {
                    this.filtros.busqueda = '';
                    this.filtros.estado = '';
                    this.cargar(1);
                },

                estadosDisponibles() {
                    const vistos = new Map();
                    (this.expedientes || []).forEach((exp) => {
                        const estado = exp.estado_actual;
                        if (estado?.codigo) {
                            vistos.set(estado.codigo, estado);
                        }
                    });
                    return Array.from(vistos.values());
                },

                expedientesFiltrados() {
                    let lista = [...(this.expedientes || [])];

                    if (this.filtros.estado) {
                        lista = lista.filter((exp) => (exp.estado_actual?.codigo || '') === this.filtros.estado);
                    }

                    const q = (this.filtros.busqueda || '').trim().toLowerCase();
                    if (q) {
                        lista = lista.filter((exp) => {
                            const nurej = (exp.nurej_code || '').toLowerCase();
                            const resumen = (exp.resumen_hechos || '').toLowerCase();
                            return nurej.includes(q) || resumen.includes(q);
                        });
                    }

                    return lista;
                },

                nombreResponsable(responsable) {
                    if (!responsable?.usuario) {
                        return 'Sin asignar';
                    }
                    const nombre = [responsable.usuario.nombres, responsable.usuario.apellidos]
                        .filter(Boolean)
                        .join(' ')
                        .trim();
                    return nombre || 'Sin asignar';
                },

                etiquetaEstado(exp) {
                    const codigo = exp?.estado_actual?.codigo;
                    if (!codigo) {
                        return 'Sin asignar';
                    }
                    return exp?.estado_actual?.nombre || codigo;
                },

                claseEstado(codigo) {
                    const map = {
                        EN_PLANIFICACION: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        EN_EVALUACION: 'bg-amber-50 text-amber-700 border-amber-200',
                        PENDIENTE_SORTEO: 'bg-violet-50 text-violet-700 border-violet-200',
                        SIN_ASIGNAR: 'bg-gray-100 text-gray-600 border-gray-200',
                    };
                    return map[codigo] || 'bg-gray-100 text-gray-600 border-gray-200';
                },


                rangoDesde() {
                    if (this.meta.from) {
                        return this.meta.from;
                    }
                    const total = this.meta.total || 0;
                    if (!total) {
                        return 0;
                    }
                    return ((this.meta.current_page || 1) - 1) * (this.meta.per_page || this.expedientes.length || 0) + 1;
                },

                rangoHasta() {
                    if (this.meta.to) {
                        return this.meta.to;
                    }
                    const desde = this.rangoDesde();
                    if (!desde) {
                        return 0;
                    }
                    return desde + this.expedientes.length - 1;
                },

                paginasVisibles() {
                    const actual = this.meta.current_page || 1;
                    const ultima = this.meta.last_page || 1;
                    const tam = 5;
                    let inicio = Math.max(1, actual - Math.floor(tam / 2));
                    let fin = Math.min(ultima, inicio + tam - 1);
                    inicio = Math.max(1, fin - tam + 1);
                    const paginas = [];
                    for (let i = inicio; i <= fin; i += 1) {
                        paginas.push(i);
                    }
                    return paginas;
                },

                expedienteMenu() {
                    return (this.expedientes || []).find((exp) => exp.id === this.menuAbierto) || null;
                },

                toggleMenu(id, event) {
                    if (this.menuAbierto === id) {
                        this.menuAbierto = null;
                        return;
                    }

                    const rect = event.currentTarget.getBoundingClientRect();
                    const margen = 8;
                    const espacioAbajo = window.innerHeight - rect.bottom;
                    const espacioArriba = rect.top;
                    const abrirArriba = espacioAbajo < 300 && espacioArriba > espacioAbajo;
                    const ancho = Math.min(440, window.innerWidth - margen * 2);

                    this.menuAbierto = id;
                    this.menuAbreArriba = abrirArriba;
                    this.menuTop = rect.bottom + margen;
                    this.menuBottom = window.innerHeight - rect.top + margen;
                    this.menuWidth = ancho;
                    this.menuLeft = Math.min(
                        Math.max(margen, rect.right - ancho),
                        window.innerWidth - ancho - margen
                    );
                    this.menuMaxHeight = abrirArriba
                        ? Math.max(160, espacioArriba - margen * 2)
                        : Math.max(160, espacioAbajo - margen * 2);
                },

                formatoFecha(valor) {
                    if (!valor) {
                        return '—';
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

                imprimirDocumento(documento, titulo) {
                    if (documento?.url) {
                        window.imprimirPdf({
                            url: documento.url,
                            titulo,
                        });
                    }
                },

                verDocumento(documento) {
                    const url = documento?.url || documento?.url_descarga;
                    if (url) {
                        window.open(url, '_blank', 'noopener');
                    }
                },

                async generarFicha(exp) {
                    try {
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${exp.id}/ficha-sorteo/regenerar`, {
                            method: 'POST',
                        });

                        if (ok) {
                            exp.ficha_sorteo = data?.data || null;
                            window.apiToast('exito', 'Ficha de sorteo generada correctamente.');

                            if (exp.ficha_sorteo) {
                                window.imprimirPdf({
                                    url: exp.ficha_sorteo.url,
                                    titulo: 'Ficha de sorteo',
                                });
                            }
                        } else {
                            window.apiToast('error', data?.message || 'No se pudo generar la ficha de sorteo.');
                        }
                    } catch (e) {
                        window.apiToast('error', e.message || 'No se pudo generar la ficha de sorteo.');
                    }
                },

                abrirDetalle(id) {
                    window.location.href = `/encargada/historial/${id}`;
                },
            };
        }
    </script>
@endsection
