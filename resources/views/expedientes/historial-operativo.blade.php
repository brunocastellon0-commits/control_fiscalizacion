@extends('layouts.app')

@section('titulo', 'Historial de expedientes')
@section('subtitulo', 'Expedientes que han pasado por su bandeja, incluidos los que ya fueron transferidos o cerrados.')

@section('contenido')
    <div class="p-6 flex flex-col gap-3 lg:h-[calc(100dvh-4.5rem)]" x-data="historialOperativo()" x-init="cargar(1)" x-cloak>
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
                            @input.debounce.400ms="cargar(1)"
                            placeholder="Buscar por NURED o resumen..."
                            class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm text-slate-800 placeholder:text-gray-400 focus:border-slate-500 focus:ring-slate-500">
                    </div>

                    <div class="flex items-center gap-2 sm:ml-1 shrink-0">
                        <button type="button" @click="filtros.busqueda=''; filtros.estado=''; cargar(1)"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-300 bg-gray-50 text-sm font-medium text-slate-700 hover:bg-gray-100">
                            Limpiar
                        </button>
                        <button type="button" @click="cargar(1)" :disabled="cargando"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-amber-500 text-white text-sm font-semibold hover:bg-amber-600 disabled:opacity-60">
                            <i class="fa-solid fa-rotate" :class="cargando ? 'fa-spin' : ''"></i>
                            Actualizar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <template x-if="cargando && expedientes.length === 0">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-center text-gray-500">
                <i class="fa-solid fa-spinner fa-spin text-2xl mr-2"></i> Cargando historial...
            </div>
        </template>

        <template x-if="error">
            <div class="bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-4 text-sm shrink-0">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                <span x-text="error"></span>
                <button @click="cargar(meta.current_page || 1)" class="ml-3 underline font-medium">Reintentar</button>
            </div>
        </template>

        <template x-if="!cargando && !error && expedientes.length === 0">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-center text-gray-500">
                <i class="fa-solid fa-folder-open text-4xl mb-3 opacity-40"></i>
                <p class="font-medium text-slate-800">Aún no hay expedientes en su historial</p>
                <p class="text-sm mt-1">Cuando reciba asignaciones aparecerán aquí para consulta.</p>
            </div>
        </template>

        <div x-show="!error && expedientes.length > 0"
            class="flex-1 min-h-0 flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="flex-1 min-h-0 overflow-auto">
                <table class="min-w-full text-sm border-separate border-spacing-0">
                    <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">
                        <tr>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                                    NURED
                                </span>
                            </th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M5 11h14M5 20h14a1 1 0 001-1V7a1 1 0 00-1-1H5a1 1 0 00-1 1v12a1 1 0 001 1z"/></svg>
                                    Fecha de asignación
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
                                    <svg class="w-3.5 h-3.5 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Situación
                                </span>
                            </th>
                            <th class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="exp in expedientes" :key="exp.id">
                            <tr class="border-b border-gray-300 hover:bg-gray-50/70 transition-colors">
                                <td class="px-3 py-3 border-b border-gray-300 border-l-4"
                                    :class="{
                                        'border-l-emerald-400': exp.asignacion?.activa,
                                        'border-l-gray-300': !exp.asignacion?.activa,
                                    }">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-gray-50 border border-gray-200 font-mono text-[12px] font-semibold text-verde-profundo whitespace-nowrap"
                                        x-text="exp.nurej_code"></span>
                                </td>
                                <td class="px-3 py-3 border-b border-gray-300 text-gray-600 whitespace-nowrap"
                                    x-text="formatoFecha(exp.asignacion?.fecha_asignacion)"></td>
                                <td class="px-3 py-3 border-b border-gray-300 text-gray-600"
                                    x-text="exp.reglamento?.nombre || exp.reglamento?.codigo || '-'"></td>
                                <td class="px-3 py-3 border-b border-gray-300">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium border bg-gray-100 text-gray-700 border-gray-200"
                                        x-text="exp.estado_actual?.nombre || exp.estado_actual?.codigo || '-'"></span>
                                </td>
                                <td class="px-3 py-3 border-b border-gray-300">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium border"
                                        :class="exp.asignacion?.activa ? 'bg-[#285C3A]/15 text-[#285C3A] border-[#285C3A]/30' : 'bg-slate-100 text-slate-700 border-slate-200'"
                                        x-text="exp.asignacion?.activa ? 'En bandeja' : 'Transferido/Cerrado'"></span>
                                </td>
                                <td class="px-3 py-3 border-b border-gray-300">
                                    <div class="flex items-center justify-end">
                                        <button type="button" @click="abrirDetalle(exp.id)"
                                            class="inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-medium hover:bg-blue-100 transition-colors">
                                            Ver detalles
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="!error && expedientes.length > 0"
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
    </div>

    <script>
        function historialOperativo() {
            return {
                expedientes: [],
                meta: { current_page: 1, last_page: 1, total: 0, prev_page_url: null, next_page_url: null },
                cargando: false,
                error: null,
                filtros: { busqueda: '', estado: '' },

                async cargar(pagina = 1) {
                    if (pagina < 1) {
                        return;
                    }
                    this.cargando = true;
                    this.error = null;
                    try {
                        const params = new URLSearchParams({ page: String(pagina) });
                        if (this.filtros.busqueda.trim()) {
                            params.set('busqueda', this.filtros.busqueda.trim());
                        }
                        if (this.filtros.estado) {
                            params.set('estado', this.filtros.estado);
                        }
                        const { ok, data } = await window.apiFetch(`/api/operativo/historial?${params.toString()}`);
                        if (!ok) {
                            this.error = data?.message || 'No se pudo cargar el historial de expedientes.';
                            this.expedientes = [];
                            return;
                        }
                        this.expedientes = data.data || [];
                        const m = data.meta || {};
                        this.meta = {
                            current_page: m.current_page || pagina || 1,
                            last_page: m.last_page || 1,
                            total: typeof m.total === 'number' ? m.total : this.expedientes.length,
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

                rangoDesde() {
                    if (!this.expedientes.length) {
                        return 0;
                    }
                    return ((this.meta.current_page || 1) - 1) * (this.meta.per_page || this.expedientes.length || 1) + 1;
                },

                rangoHasta() {
                    if (!this.expedientes.length) {
                        return 0;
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

                formatoFecha(valor) {
                    if (!valor) {
                        return '-';
                    }
                    const fecha = new Date(valor);
                    if (Number.isNaN(fecha.getTime())) {
                        return valor;
                    }
                    return new Intl.DateTimeFormat('es-BO', { dateStyle: 'short' }).format(fecha);
                },

                abrirDetalle(id) {
                    window.location.href = `/operativo/historial/${id}`;
                },
            };
        }
    </script>
@endsection
