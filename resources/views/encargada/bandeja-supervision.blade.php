@extends('layouts.app')

@section('titulo', 'Bandeja de supervisión')
@section('subtitulo', 'Causas que requieren su revisión o decisión como Encargada.')

@section('contenido')
<div class="p-4 lg:p-5 flex flex-col gap-3 lg:h-[calc(100vh-6.5rem)]"
    x-data="bandejaSupervisionEncargada()" x-init="cargar()" x-cloak>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-4 py-3 shrink-0">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <h2 class="text-sm font-bold text-slate-800 whitespace-nowrap">Filtros</h2>
            <div class="flex flex-col sm:flex-row sm:flex-wrap lg:flex-nowrap items-stretch sm:items-center gap-2 w-full lg:w-auto lg:ml-auto">
                <select x-model="filtros.categoria" @change="cargar(1)" aria-label="Categoría"
                    class="sm:w-56 border border-gray-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                    <option value="">Todas las categorías</option>
                    <option value="planificacion">Planificación (cronogramas y MPA)</option>
                    <option value="observacion">Avisos de observación</option>
                    <option value="rechazo">Avisos de rechazo</option>
                    <option value="subsanacion">Subsanaciones aceptadas</option>
                    <option value="impugnacion">Impugnaciones</option>
                </select>
                <div class="relative sm:w-64 lg:w-72">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text" x-model="filtros.q" @input.debounce.400ms="cargar(1)" aria-label="Buscar por NUREJ"
                        placeholder="Buscar por NUREJ (ej. 123/2026)"
                        class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                </div>
                <button type="button" @click="limpiarFiltros()"
                    class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-gray-100 transition whitespace-nowrap">
                    <i class="fa-solid fa-filter-circle-xmark"></i> Limpiar
                </button>
                <button type="button" @click="cargar(meta.current_page)"
                    class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-800 hover:bg-gray-50 transition whitespace-nowrap">
                    <i class="fa-solid fa-arrows-rotate" :class="{ 'fa-spin': cargando }"></i> Actualizar
                </button>
            </div>
        </div>
    </div>

    <template x-if="error">
        <div class="bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-3 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shrink-0">
            <div><i class="fa-solid fa-triangle-exclamation mr-2"></i><span x-text="error"></span></div>
            <button type="button" @click="cargar(meta.current_page)" class="underline font-medium">Reintentar</button>
        </div>
    </template>

    <template x-if="!cargando && !error && items.length === 0">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-center text-gray-500 flex-1 flex flex-col items-center justify-center">
            <span class="w-14 h-14 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mb-3">
                <i class="fa-solid fa-clipboard-check text-xl"></i>
            </span>
            <p class="font-semibold text-slate-800">No hay pendientes de supervisión</p>
            <p class="text-sm mt-1">Cuando existan actuaciones que requieran su decisión aparecerán aquí.</p>
        </div>
    </template>

    <section class="flex-1 min-h-0 bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col overflow-hidden"
        x-show="!error && items.length > 0">
        <div class="px-4 py-2.5 border-b border-gray-100 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-verde-profundo flex items-center justify-center">
                    <i class="fa-solid fa-clipboard-check text-[11px]"></i>
                </span>
                <h2 class="text-xs font-bold uppercase tracking-wide text-verde-profundo">Causas en supervisión</h2>
            </div>
            <span class="text-[11px] font-semibold text-gray-500">
                <span x-text="meta.total"></span> expediente(s)
            </span>
        </div>

        <div class="flex-1 min-h-0 overflow-y-auto p-3 space-y-2.5" x-ref="listaSupervision">
            <template x-for="item in items" :key="item.expediente_id">
                <article class="rounded-lg border border-gray-200 border-l-4 bg-white shadow-sm"
                    :class="estiloPrioridad(item).borde">
                    <div class="px-4 py-3 flex items-start gap-3">
                        <button type="button" @click="toggle(item.expediente_id)"
                            class="mt-1 shrink-0 w-7 h-7 rounded-md border border-gray-200 bg-gray-50 text-gray-500 hover:bg-gray-100 flex items-center justify-center"
                            :aria-label="estaAbierto(item.expediente_id) ? 'Ocultar notificaciones' : 'Ver notificaciones'">
                            <i class="fa-solid text-[11px]" :class="estaAbierto(item.expediente_id) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                        </button>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <a :href="`/expedientes/${item.expediente_id}`"
                                            class="font-mono font-bold text-base text-slate-800 hover:underline"
                                            x-text="item.nurej_code || item.nurej || 'Expediente'"></a>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wide"
                                            :class="estiloPrioridad(item).chip" x-text="item.prioridad?.etiqueta || 'Al día'"></span>
                                        <span x-show="item.estado_actual?.nombre"
                                            class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-semibold"
                                            :class="claseEstado(item.estado_actual)" x-text="item.estado_actual?.nombre"></span>
                                        <span x-show="item.recepcionado !== undefined && item.recepcionado !== null"
                                            class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-semibold"
                                            :class="item.recepcionado ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                            x-text="item.recepcionado ? 'Recepcionado' : 'No recepcionado'"></span>
                                    </div>
                                    <p class="mt-1.5 text-sm text-slate-700 leading-snug line-clamp-2" x-text="resumen(item)"></p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                                        <span x-show="item.asignado_a"><i class="fa-solid fa-user mr-1.5 text-gray-400"></i><span x-text="item.asignado_a"></span></span>
                                        <span class="text-gray-300" x-show="item.asignado_a">|</span>
                                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                                            <i class="fa-regular fa-bell text-gray-400"></i>
                                            <span x-text="(item.total_notificaciones || 0) + ' por revisar'"></span>
                                        </span>
                                    </div>
                                </div>

                                <div class="shrink-0 flex items-center gap-2">
                                    <span x-show="(item.pendientes_accion || 0) > 0"
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-100 text-red-700">
                                        <span x-text="item.pendientes_accion"></span>&nbsp;por decidir
                                    </span>
                                    <a :href="`/expedientes/${item.expediente_id}`"
                                        class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-slate-700 hover:bg-gray-50 transition">
                                        <i class="fa-regular fa-folder-open"></i> Abrir expediente
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div x-show="estaAbierto(item.expediente_id)" x-transition
                        class="border-t border-gray-200 bg-gray-50/70 pl-10 pr-4 py-3">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Notificaciones del expediente</p>
                            <p class="text-[11px] text-gray-500">Selecciona una notificación para revisarla en el expediente.</p>
                        </div>
                        <div class="space-y-2">
                            <template x-for="n in (item.notificaciones || [])" :key="n.id || n.actuado_id">
                                <div class="rounded-lg border border-gray-200 bg-white px-3 py-3 flex flex-col lg:flex-row lg:items-start gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold uppercase tracking-wide"
                                                :class="claseCategoria(n.categoria)" x-text="etiquetaCategoria(n.categoria)"></span>
                                            <span class="text-sm font-medium text-slate-800" x-text="n.accion_pendiente || 'Documento informativo'"></span>
                                            <span x-show="n.requiere_accion"
                                                class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">Requiere decisión</span>
                                            <span x-show="n.visto_bueno_dado"
                                                class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700">Visto Bueno registrado</span>
                                        </div>
                                        <p class="text-sm text-gray-600 mt-1 leading-snug" x-text="n.descripcion || 'Sin descripción disponible.'"></p>
                                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                                            <span x-show="n.fecha_hora"><i class="fa-regular fa-calendar mr-1.5"></i><span x-text="formatearFecha(n.fecha_hora)"></span></span>
                                        </div>
                                            <template x-if="n.adjuntos && n.adjuntos.length > 0">
                                                <div class="mt-2 flex flex-wrap gap-2">
                                                    <template x-for="adjunto in n.adjuntos" :key="adjunto.id">
                                                        <div class="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-gray-50 overflow-hidden">
                                                            <a :href="adjunto.url" target="_blank" rel="noopener" @click.stop
                                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs text-slate-700 hover:bg-gray-100">
                                                                <i class="fa-solid fa-file-pdf text-red-500"></i><span x-text="adjunto.nombre || 'Ver PDF'"></span>
                                                            </a>
                                                            <a :href="adjunto.url_descarga || adjunto.url" target="_blank" rel="noopener" @click.stop
                                                                class="inline-flex items-center px-2 py-1 text-xs text-slate-500 border-l border-gray-200 hover:bg-gray-100" title="Descargar">
                                                                <i class="fa-solid fa-download"></i>
                                                            </a>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                    </div>
                                    <div class="shrink-0 flex items-center gap-2 lg:pt-0.5">
                                        <button type="button" x-show="n.puede_visto_bueno" @click="darVistoBueno(item)"
                                            :disabled="submittingVistoBueno === item.expediente_id"
                                            class="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-semibold bg-verde-profundo text-white hover:bg-verde-institucional disabled:opacity-50 transition">
                                            <i class="fa-solid" :class="submittingVistoBueno === item.expediente_id ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                            <span x-text="submittingVistoBueno === item.expediente_id ? 'Registrando...' : 'Dar visto bueno'"></span>
                                        </button>
                                        <a :href="`/expedientes/${item.expediente_id}`"
                                            class="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-semibold transition"
                                            :class="n.requiere_accion ? 'bg-[#B53F12] text-white hover:bg-[#8F320D]' : 'border border-slate-300 bg-white text-slate-700 hover:bg-gray-50'">
                                            <i :class="n.requiere_accion ? 'fa-solid fa-gavel' : 'fa-regular fa-eye'"></i>
                                            <span x-text="n.requiere_accion ? 'Resolver impugnación' : 'Revisar'"></span>
                                        </a>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </article>
            </template>
        </div>
    </section>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-4 py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shrink-0"
        x-show="!error && items.length > 0">
        <p class="text-sm text-slate-700">
            Mostrando <span x-text="desde()"></span> - <span x-text="hasta()"></span>
            de <span x-text="meta.total"></span> expedientes
        </p>
        <div class="flex items-center gap-1.5">
            <button type="button" @click="cargar(meta.current_page - 1)" :disabled="!meta.prev_page_url"
                class="w-8 h-8 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
            <template x-for="n in paginas()" :key="n">
                <button type="button" @click="cargar(n)"
                    class="w-8 h-8 rounded-lg text-sm font-semibold transition"
                    :class="n === meta.current_page ? 'bg-slate-800 text-white' : 'bg-gray-100 text-slate-700 hover:bg-gray-200'"
                    x-text="n"></button>
            </template>
            <button type="button" @click="cargar(meta.current_page + 1)" :disabled="!meta.next_page_url"
                class="w-8 h-8 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>
        </div>
    </div>
</div>

<script>
    function bandejaSupervisionEncargada() {
        return {
            cargando: false,
            error: null,
            items: [],
            abierto: null,
            submittingVistoBueno: null,
            meta: { total: 0, per_page: 15, current_page: 1, last_page: 1, prev_page_url: null, next_page_url: null },
            filtros: { categoria: '', q: '' },

            async cargar(pagina = 1) {
                if (pagina < 1) pagina = 1;
                if (this.meta.last_page && pagina > this.meta.last_page && pagina !== 1) pagina = this.meta.last_page;
                this.cargando = true;
                this.error = null;
                try {
                    const params = new URLSearchParams();
                    if (this.filtros.categoria) params.set('categoria', this.filtros.categoria);
                    if ((this.filtros.q || '').trim()) params.set('q', this.filtros.q.trim());
                    params.set('page', String(pagina));
                    const { ok, data, status } = await window.apiFetch(`/api/encargada/bandeja-supervision?${params.toString()}`);
                    if (ok) {
                        const payload = data.data ?? [];
                        this.items = Array.isArray(payload) ? payload : [];
                        this.meta = {
                            total: data.meta?.total ?? this.items.length,
                            per_page: data.meta?.per_page ?? 15,
                            current_page: data.meta?.current_page ?? 1,
                            last_page: data.meta?.last_page ?? 1,
                            prev_page_url: data.links?.prev ?? null,
                            next_page_url: data.links?.next ?? null,
                        };
                        this.abierto = null;
                    } else if (status === 404) {
                        this.items = [];
                        this.error = 'La bandeja de supervisión aún no está disponible en el sistema. Intente más tarde.';
                    } else {
                        this.error = data?.message || 'No se pudo cargar la bandeja de supervisión.';
                        this.items = [];
                    }
                } catch (e) {
                    this.error = e.message || 'Error al cargar la bandeja de supervisión.';
                    this.items = [];
                } finally {
                    this.cargando = false;
                    this.$nextTick(() => {
                        if (this.$refs.listaSupervision) this.$refs.listaSupervision.scrollTop = 0;
                    });
                }
            },

            async darVistoBueno(item) {
                this.submittingVistoBueno = item.expediente_id;
                this.error = null;
                try {
                    const { ok, data } = await window.apiFetch(`/api/expedientes/${item.expediente_id}/planificacion/visto-bueno`, {
                        method: 'POST',
                    });
                    if (ok) {
                        window.apiToast('exito', data?.message || 'Visto Bueno registrado.');
                        await this.cargar(this.meta.current_page);
                    } else {
                        window.apiToast('error', data?.message || 'No se pudo registrar el Visto Bueno.', data?.errors);
                    }
                } catch (e) {
                    window.apiToast('error', e.message || 'No se pudo registrar el Visto Bueno.');
                } finally {
                    this.submittingVistoBueno = null;
                }
            },

            limpiarFiltros() {
                this.filtros.categoria = '';
                this.filtros.q = '';
                this.cargar(1);
            },

            toggle(id) {
                this.abierto = this.abierto === id ? null : id;
            },

            estaAbierto(id) {
                return this.abierto === id;
            },

            paginas() {
                const total = this.meta.last_page || 1;
                const actual = this.meta.current_page || 1;
                const inicio = Math.max(1, actual - 2);
                const fin = Math.min(total, inicio + 4);
                const inicioReal = Math.max(1, fin - 4);
                const lista = [];
                for (let i = inicioReal; i <= fin; i++) lista.push(i);
                return lista;
            },

            desde() {
                if (this.meta.total === 0) return 0;
                return ((this.meta.current_page - 1) * this.meta.per_page) + 1;
            },

            hasta() {
                return Math.min(this.meta.current_page * this.meta.per_page, this.meta.total);
            },

            resumen(item) {
                const accion = (item.pendientes_accion || 0) > 0
                    ? `${item.pendientes_accion} pendiente(s) de decisión`
                    : null;
                const base = item.descripcion || item.partes || 'Sin descripción disponible.';
                return accion ? `${accion} · ${base}` : base;
            },

            estiloPrioridad(item) {
                const codigo = item.prioridad?.codigo || 'informativo';
                const map = {
                    accion: { borde: 'border-l-red-600', chip: 'bg-red-100 text-red-800' },
                    rechazo: { borde: 'border-l-red-500', chip: 'bg-red-100 text-red-800' },
                    atencion: { borde: 'border-l-amber-400', chip: 'bg-amber-100 text-amber-800' },
                    informativo: { borde: 'border-l-emerald-500', chip: 'bg-emerald-100 text-emerald-800' },
                };
                return map[codigo] || { borde: 'border-l-gray-300', chip: 'bg-gray-100 text-gray-700' };
            },

            claseEstado(estado) {
                const codigo = String(estado?.codigo || '').toUpperCase();
                if (codigo === 'RECHAZADO') return 'bg-red-100 text-red-800';
                if (codigo === 'EN_IMPUGNACION') return 'bg-orange-100 text-orange-800';
                if (codigo.includes('SUBSAN') || codigo.includes('OBSERV')) return 'bg-amber-100 text-amber-800';
                if (codigo.includes('ADMIT') || codigo.includes('EJECUCION') || codigo.includes('PLANIFIC') || codigo === 'CERRADO') return 'bg-emerald-100 text-emerald-800';
                if (codigo.includes('EVALUACION')) return 'bg-sky-100 text-sky-800';
                return 'bg-slate-100 text-slate-700';
            },

            claseCategoria(categoria) {
                const map = {
                    planificacion: 'bg-sky-100 text-sky-800',
                    cronogramas: 'bg-sky-100 text-sky-800',
                    observacion: 'bg-amber-100 text-amber-800',
                    rechazo: 'bg-red-100 text-red-800',
                    subsanacion: 'bg-emerald-100 text-emerald-800',
                    impugnacion: 'bg-orange-100 text-orange-800',
                };
                return map[categoria] || 'bg-slate-100 text-slate-700';
            },

            etiquetaCategoria(categoria) {
                const map = {
                    planificacion: 'Planificación',
                    cronogramas: 'Cronograma',
                    observacion: 'Observación',
                    rechazo: 'Rechazo',
                    subsanacion: 'Subsanación',
                    impugnacion: 'Impugnación',
                };
                return map[categoria] || 'Notificación';
            },

            formatearFecha(fecha) {
                if (!fecha) return '';
                const d = new Date(fecha);
                return isNaN(d) ? '' : d.toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            }
        };
    }
</script>
@endsection
