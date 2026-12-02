@extends('layouts.app')

@section('titulo', 'Bandeja de supervisión')
@section('subtitulo', 'Causas que requieren su revisión o decisión como Encargada.')

@section('contenido')
<div class="p-4 lg:p-5 flex flex-col gap-3 lg:h-[calc(100vh-6.5rem)]"
    x-data="bandejaSupervisionEncargada()" x-init="cargar()" x-cloak>

        {{-- ============ FILTROS ============ --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 shrink-0">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">

            <div class="flex items-center gap-2 shrink-0">
                <h2 class="text-base font-bold text-slate-800 whitespace-nowrap">Filtros de búsqueda</h2>
            </div>

            {{-- Controles (derecha) --}}
            <div class="flex flex-col sm:flex-row sm:flex-wrap lg:flex-nowrap items-stretch sm:items-center gap-2 w-full lg:w-auto lg:ml-auto">
                <select x-model="filtros.categoria" @change="pagina = 1; cargar()" aria-label="Categoría"
                    class="sm:w-56 border border-gray-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                    <option value="">Todas las categorías</option>
                    <option value="cronogramas">Cronogramas informativos</option>
                    <option value="observacion">Avisos de observación</option>
                    <option value="rechazo">Avisos de rechazo</option>
                    <option value="subsanacion">Subsanaciones aceptadas</option>
                    <option value="impugnacion">Impugnaciones</option>
                </select>

                <div class="relative sm:w-64 lg:w-72">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text" x-model="filtros.q" @input="pagina = 1" aria-label="Buscar por NUREJ"
                        placeholder="Buscar por NUREJ (ej. 123/2026)"
                        class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                </div>

                <button type="button" @click="limpiarFiltros()"
                    class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-gray-100 transition whitespace-nowrap">
                    <i class="fa-solid fa-filter-circle-xmark"></i> Limpiar
                </button>
                <button type="button" @click="cargar()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-800 hover:bg-gray-50 transition whitespace-nowrap">
                    <i class="fa-solid fa-arrows-rotate" :class="{ 'fa-spin': cargando }"></i> Actualizar
                </button>
            </div>
        </div>
    </div>

    {{-- ============ ERROR ============ --}}
    <template x-if="error">
        <div class="bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-4 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shrink-0">
            <div><i class="fa-solid fa-triangle-exclamation mr-2"></i><span x-text="error"></span></div>
            <button type="button" @click="cargar()" class="underline font-medium">Reintentar</button>
        </div>
    </template>

    {{-- ============ VACÍO ============ --}}
    <template x-if="!cargando && !error && filtrados().length === 0">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-center text-gray-500 flex-1 flex flex-col items-center justify-center">
            <span class="w-16 h-16 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mb-3">
                <i class="fa-solid fa-clipboard-check text-2xl"></i>
            </span>
            <p class="font-semibold text-slate-800">No hay pendientes de supervisión</p>
            <p class="text-sm mt-1">Cuando existan actuaciones que requieran su decisión aparecerán aquí.</p>
        </div>
    </template>

    {{-- ============ LISTA (única zona con scroll) ============ --}}
    <section class="flex-1 min-h-0 bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col overflow-hidden"
        x-show="!error && filtrados().length > 0">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-verde-profundo flex items-center justify-center">
                    <i class="fa-solid fa-clipboard-check text-[11px]"></i>
                </span>
                <h2 class="text-xs font-bold uppercase tracking-wide text-verde-profundo">Causas en supervisión</h2>
            </div>
            <span class="text-[11px] font-semibold text-gray-500">
                <span x-text="filtrados().length"></span> causa(s)
            </span>
        </div>

        <div class="flex-1 min-h-0 overflow-y-auto p-3 space-y-3" x-ref="listaSupervision">
        <template x-for="item in paginados()" :key="item.id || item.expediente_id || item.nurej_code">
            <article class="bg-gray-50 rounded-xl border border-gray-200 border-l-4 transition hover:bg-gray-100"
                :class="estilo(item).borde">
                <div class="grid grid-cols-1 lg:grid-cols-[190px_1fr_190px_160px] items-stretch">

                    {{-- Col 1: NUREJ + categoría --}}
                    <div class="p-3 flex flex-col justify-center gap-2">
                        <a :href="`/expedientes/${item.expediente_id || item.id}`"
                            class="block rounded-lg px-3 py-2 font-mono font-bold text-lg tracking-tight hover:underline"
                            :class="estilo(item).caja"
                            x-text="item.nurej_code || item.nurej || 'Expediente'"></a>
                        <span class="self-start px-2.5 py-1 rounded-md text-[10px] uppercase tracking-wide font-bold"
                            :class="estilo(item).chip" x-text="etiquetaAccion(item)"></span>
                        <span x-show="item.recepcionado !== undefined && item.recepcionado !== null"
                            class="self-start px-2.5 py-1 rounded-md text-[10px] uppercase tracking-wide font-bold"
                            :class="item.recepcionado ? 'bg-[#285C3A]/15 text-[#285C3A]' : 'bg-amber-100 text-amber-800'"
                            x-text="item.recepcionado ? 'Recepcionado' : 'No recepcionado'"></span>
                    </div>

                    {{-- Col 2: descripción --}}
                    <div class="p-3 lg:border-l border-gray-200 min-w-0 flex flex-col justify-center">
                        <p class="text-[15px] text-slate-800 leading-snug line-clamp-2"
                            x-text="item.descripcion || item.resumen_hechos || item.partes || 'Sin descripción disponible.'"></p>

                        <div class="mt-1.5 space-y-0.5 text-[13px] text-gray-600">
                            <p x-show="item.asignado_a"><i class="fa-solid fa-user mr-1.5 text-gray-400"></i><span x-text="item.asignado_a"></span></p>
                            <p x-show="item.revisado_en"><i class="fa-regular fa-calendar mr-1.5 text-gray-400"></i>Revisado: <span x-text="formatearFecha(item.revisado_en)"></span></p>
                            <p x-show="item.fecha_limite || (item.plazo_restante !== undefined && item.plazo_restante !== null) || item.semaforo">
                                <i class="fa-solid fa-circle text-[8px] mr-2 align-middle" :class="estilo(item).punto"></i>
                                <span x-text="textoPlazo(item)"></span>
                            </p>
                        </div>

                        <template x-if="item.adjuntos && item.adjuntos.length > 0">
                            <div class="mt-2 flex flex-wrap gap-2">
                                <template x-for="adjunto in item.adjuntos" :key="adjunto.id">
                                    <a :href="adjunto.url" target="_blank"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-gray-200 bg-gray-50 text-xs text-slate-700 hover:bg-gray-100">
                                        <i class="fa-solid fa-file-pdf text-red-500"></i><span x-text="adjunto.nombre || 'Ver PDF'"></span>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- Col 3: estado --}}
                    <div class="p-3 lg:border-l border-gray-200 flex flex-col justify-center">
                        <p class="text-xs text-gray-500 mb-1.5">Estado</p>
                        <span class="self-start px-3 py-1.5 rounded-full text-sm font-semibold"
                            :class="claseEstado(estadoNombre(item))" x-text="estadoNombre(item)"></span>
                    </div>

                    {{-- Col 4: acciones --}}
                    <div class="p-3 lg:border-l border-gray-200 flex flex-col justify-center gap-2">
                        <a :href="`/expedientes/${item.expediente_id || item.id}`"
                            class="inline-flex items-center justify-between gap-2 px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C] transition">
                            <span><i class="fa-regular fa-eye mr-2"></i>Revisar</span>
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </a>
                        <button type="button" x-show="!item.revisado" @click="marcarRevisado(item)"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-slate-700 hover:bg-gray-50 transition">
                            <i class="fa-solid fa-check"></i> Marcar revisado
                        </button>
                    </div>
                </div>
            </article>
        </template>
        </div>
    </section>

    {{-- ============ PIE: paginación ============ --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shrink-0"
        x-show="!error && filtrados().length > 0">
        <p class="text-sm text-slate-700">
            Mostrando <span x-text="desde()"></span> - <span x-text="hasta()"></span>
            de <span x-text="filtrados().length"></span> registros
        </p>
        <div class="flex items-center gap-1.5">
            <button type="button" @click="cambiarPagina(pagina - 1)" :disabled="pagina <= 1"
                class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
            <template x-for="n in totalPaginas()" :key="n">
                <button type="button" @click="cambiarPagina(n)"
                    class="w-9 h-9 rounded-lg text-sm font-semibold transition"
                    :class="n === pagina ? 'bg-slate-800 text-white' : 'bg-gray-100 text-slate-700 hover:bg-gray-200'"
                    x-text="n"></button>
            </template>
            <button type="button" @click="cambiarPagina(pagina + 1)" :disabled="pagina >= totalPaginas()"
                class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed">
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
            pagina: 1,
            porPagina: 5,
            filtros: { categoria: '', q: '' },

            async cargar() {
                this.cargando = true;
                this.error = null;
                try {
                    const params = new URLSearchParams();
                    if (this.filtros.categoria) params.set('categoria', this.filtros.categoria);
                    const qs = params.toString() ? `?${params.toString()}` : '';
                    const { ok, data, status } = await window.apiFetch(`/api/encargada/bandeja-supervision${qs}`);
                    if (ok) {
                        const payload = data.data ?? data.items ?? data ?? [];
                        this.items = Array.isArray(payload) ? payload : (Array.isArray(payload.data) ? payload.data : []);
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
                    this.pagina = 1;
                }
            },

            // ---------- filtrado, orden y paginación ----------
            colorDe(item) {
                return item.semaforo?.codigo_color || item.urgencia || '';
            },

            rango(item) {
                const orden = { FUERA_DE_PLAZO: 0, ROJO: 1, AMARILLO: 2, VERDE: 3 };
                const c = this.colorDe(item);
                return c in orden ? orden[c] : 4;
            },

            filtrados() {
                const q = (this.filtros.q || '').trim().toLowerCase();
                return this.items
                    .filter(i => !q || String(i.nurej_code || i.nurej || '').toLowerCase().includes(q))
                    .slice()
                    .sort((a, b) => this.rango(a) - this.rango(b));
            },

            totalPaginas() {
                return Math.max(1, Math.ceil(this.filtrados().length / this.porPagina));
            },

            paginados() {
                const p = Math.min(this.pagina, this.totalPaginas());
                const ini = (p - 1) * this.porPagina;
                return this.filtrados().slice(ini, ini + this.porPagina);
            },

            cambiarPagina(nuevaPagina) {
                const destino = Math.min(Math.max(1, nuevaPagina), this.totalPaginas());

                if (destino === this.pagina) {
                    return;
                }

                this.pagina = destino;

                this.$nextTick(() => {
                    if (this.$refs.listaSupervision) {
                        this.$refs.listaSupervision.scrollTop = 0;
                    }
                });
            },

            desde() {
                const total = this.filtrados().length;
                return total === 0 ? 0 : (Math.min(this.pagina, this.totalPaginas()) - 1) * this.porPagina + 1;
            },

            hasta() {
                return Math.min(Math.min(this.pagina, this.totalPaginas()) * this.porPagina, this.filtrados().length);
            },

            limpiarFiltros() {
                this.filtros.categoria = '';
                this.filtros.q = '';
                this.pagina = 1;
                this.cargar();
            },

            // ---------- acciones ----------
            async marcarRevisado(item) {
                const { ok, data } = await window.apiFetch('/api/encargada/bandeja-supervision/marcar-revisado', {
                    method: 'POST',
                    body: { actuado_id: item.actuado_id || item.id },
                });
                if (ok) {
                    item.revisado = true;
                    item.revisado_en = data.revisado_en;
                    item.revisado_por = data.revisado_por;
                    window.apiToast('exito', 'Visto de revisado registrado.');
                } else {
                    window.apiToast('error', data?.message || 'No se pudo registrar el visto de revisado.', data?.errors);
                }
            },

            // ---------- etiquetas y estilos ----------
            etiquetaAccion(item) {
                const map = {
                    cronogramas: 'Cronograma cargado',
                    observacion: 'Aviso de observación',
                    rechazo: 'Aviso de rechazo',
                    subsanacion: 'Subsanación aceptada',
                    impugnacion: 'Impugnación',
                };
                return item.accion_pendiente || map[item.categoria] || item.categoria || 'Documento informativo';
            },

            // Color por categoría (borde izquierdo, caja del NUREJ, etiqueta)
            estilo(item) {
                const punto = {
                    VERDE: 'text-emerald-500', AMARILLO: 'text-amber-500',
                    ROJO: 'text-orange-500', FUERA_DE_PLAZO: 'text-red-600',
                }[this.colorDe(item)] || 'text-gray-400';

                const map = {
                    subsanacion: { borde: 'border-l-emerald-500', caja: 'bg-emerald-50 text-emerald-900', chip: 'bg-emerald-100 text-emerald-800' },
                    observacion: { borde: 'border-l-amber-400',   caja: 'bg-amber-50 text-amber-900',     chip: 'bg-amber-100 text-amber-800' },
                    cronogramas: { borde: 'border-l-violet-500',  caja: 'bg-violet-50 text-violet-900',   chip: 'bg-violet-100 text-violet-800' },
                    rechazo:     { borde: 'border-l-red-500',     caja: 'bg-red-50 text-red-900',         chip: 'bg-red-100 text-red-800' },
                    impugnacion: { borde: 'border-l-sky-500',     caja: 'bg-sky-50 text-sky-900',         chip: 'bg-sky-100 text-sky-800' },
                };
                const base = map[item.categoria] || { borde: 'border-l-gray-300', caja: 'bg-gray-100 text-slate-800', chip: 'bg-gray-200 text-gray-700' };
                return { ...base, punto };
            },

            // Estado: ajusta estos campos si tu API los nombra distinto
            estadoNombre(item) {
                return item.estado_actual?.nombre
                    || item.estado?.nombre
                    || (typeof item.estado === 'string' ? item.estado : null)
                    || item.estado_nombre
                    || (item.revisado ? 'Revisado' : 'Pendiente de revisión');
            },

            claseEstado(nombre) {
                const n = String(nombre || '').toLowerCase();
                if (n.includes('planific')) return 'bg-emerald-100 text-emerald-800';
                if (n.includes('revisado')) return 'bg-emerald-100 text-emerald-800';
                if (n.includes('final')) return 'bg-slate-100 text-slate-700';
                if (n.includes('revisi') || n.includes('pendiente') || n.includes('evalua')) return 'bg-amber-100 text-amber-800';
                return 'bg-gray-100 text-gray-700';
            },

            textoPlazo(item) {
                const etiquetas = { VERDE: 'En plazo', AMARILLO: 'Próximo a vencer', ROJO: 'Vence pronto', FUERA_DE_PLAZO: 'Fuera de plazo' };
                const sem = item.semaforo;
                const partes = [];
                const etiqueta = etiquetas[this.colorDe(item)];
                if (etiqueta) partes.push(etiqueta);
                const dias = sem?.dias_restantes ?? item.plazo_restante;
                if (dias != null && this.colorDe(item) !== 'FUERA_DE_PLAZO') partes.push(`${dias} día(s)`);
                if (item.fecha_limite) partes.push(`Límite: ${this.formatearFecha(item.fecha_limite)}`);
                return partes.join(' · ');
            },

            formatearFecha(fecha) {
                if (!fecha) return '';
                const d = new Date(fecha);
                return isNaN(d) ? '' : d.toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric' });
            }
        };
    }
</script>
@endsection