@extends('layouts.app')

@section('titulo', 'Sorteo de expedientes')
@section('subtitulo', 'El sistema asigna cada causa al funcionario de menor carga del rol según la vía.')

@section('contenido')
    <div class="p-4 lg:p-5 flex flex-col gap-3 lg:h-[calc(100vh-7.5rem)]"
        x-data="bandejaSorteo()" x-init="iniciar()" x-cloak>

        {{-- ============ LISTADO (tarjeta única: cabecera + estados + lista + paginación) ============ --}}
        <div class="flex-1 min-h-0 flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

            {{-- Cabecera integrada --}}
            <div class="shrink-0 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-3 border-b border-gray-200">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-full bg-slate-800 text-white flex items-center justify-center text-sm shrink-0">
                        <i class="fa-solid fa-shuffle"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-800 leading-tight">Pendientes de sorteo</h2>
                        <p class="text-xs text-gray-500 truncate">Asignación automática al funcionario de menor carga.</p>
                    </div>
                    <span x-show="meta.total > 0"
                        class="ml-1 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"
                        x-text="meta.total + ' pendiente(s)'"></span>
                </div>

                <button type="button" @click="cargar(meta.current_page)"
                    class="inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-800 hover:bg-gray-50 transition self-start sm:self-auto shrink-0">
                    <i class="fa-solid fa-arrows-rotate" :class="{ 'fa-spin': cargando }"></i> Actualizar
                </button>
            </div>

            {{-- Cuerpo con scroll --}}
            <div class="flex-1 min-h-0 overflow-y-auto p-3">

                {{-- ERROR --}}
                <template x-if="!cargando && error">
                    <div class="bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-4 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div><i class="fa-solid fa-triangle-exclamation mr-2"></i><span x-text="error"></span></div>
                        <button type="button" @click="cargar(meta.current_page)" class="underline font-medium">Reintentar</button>
                    </div>
                </template>

                {{-- CARGANDO (esqueleto) --}}
                <template x-if="cargando && expedientes.length === 0">
                    <div class="space-y-3">
                        <template x-for="n in 3" :key="n">
                            <div class="bg-gray-100 rounded-xl border border-gray-200 p-5">
                                <div class="h-4 w-1/4 bg-gray-300/70 rounded animate-pulse mb-3"></div>
                                <div class="h-3 w-2/3 bg-gray-300/70 rounded animate-pulse"></div>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- VACÍO --}}
                <template x-if="!cargando && !error && expedientes.length === 0">
                    <div class="text-center text-gray-500 py-10 flex flex-col items-center justify-center">
                        <span class="w-16 h-16 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mb-3">
                            <i class="fa-solid fa-shuffle text-2xl"></i>
                        </span>
                        <p class="font-semibold text-slate-800">No hay expedientes pendientes de sorteo</p>
                        <p class="text-sm mt-1">Cuando se registren causas quedarán listadas aquí.</p>
                    </div>
                </template>

                {{-- LISTA --}}
                <div class="space-y-3" x-show="expedientes.length > 0">
                    <template x-for="exp in expedientes" :key="exp.id">
                        <article class="bg-gray-100 rounded-xl border border-gray-200 border-l-4 border-l-amber-400 shadow-md hover:shadow-lg transition">
                                <div class="grid grid-cols-1 lg:grid-cols-[170px_1fr_150px_130px] items-stretch">

                                    {{-- Col 1: NUREJ + estado --}}
                                    <div class="p-2 flex flex-col justify-center gap-1.5">
                                        <span class="block rounded-md px-2.5 py-1.5 font-mono font-bold text-base leading-tight tracking-tight bg-amber-50 text-amber-900"
                                            x-text="exp.nurej_code"></span>
                                        <span x-show="exp.estado_actual"
                                            class="self-start px-2 py-0.5 rounded text-[10px] uppercase tracking-wide font-bold bg-amber-100 text-amber-800"
                                            x-text="exp.estado_actual?.nombre"></span>
                                    </div>

                                    {{-- Col 2: documento PDF + reglamento --}}
                                    <div class="p-2 lg:border-l border-gray-200 min-w-0 flex flex-col justify-center">
                                        <template x-if="documentoPdf(exp)">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-8 h-8 rounded-md bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-[13px] text-slate-800 font-medium truncate"
                                                        x-text="documentoPdf(exp)?.nombre_original || 'Documento PDF'"></p>
                                                    <p class="text-[11px] text-gray-500 truncate">
                                                        <i class="fa-solid fa-gavel mr-1 text-gray-400"></i>
                                                        <span x-text="exp.reglamento ? exp.reglamento.codigo : 'Sin reglamento'"></span>
                                                    </p>
                                                </div>
                                                <div class="flex items-center gap-1 shrink-0">
                                                    <button type="button" @click="verPdf(exp)" title="Ver PDF"
                                                        class="w-8 h-8 rounded-md bg-white border border-slate-300 text-slate-700 hover:bg-gray-50 flex items-center justify-center">
                                                        <i class="fa-solid fa-eye text-xs"></i>
                                                    </button>
                                                    <a :href="urlAdjunto(documentoPdf(exp)?.id)" target="_blank" rel="noopener" title="Descargar PDF"
                                                        class="w-8 h-8 rounded-md bg-white border border-slate-300 text-slate-700 hover:bg-gray-50 flex items-center justify-center">
                                                        <i class="fa-solid fa-download text-xs"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!documentoPdf(exp)">
                                            <div class="flex items-center gap-2 text-gray-500">
                                                <span class="w-8 h-8 rounded-md bg-gray-100 text-gray-400 flex items-center justify-center shrink-0">
                                                    <i class="fa-solid fa-file-circle-xmark"></i>
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="text-[13px] text-gray-600">Sin documento adjunto</p>
                                                    <p class="text-[11px] text-gray-500 truncate">
                                                        <i class="fa-solid fa-gavel mr-1 text-gray-400"></i>
                                                        <span x-text="exp.reglamento ? exp.reglamento.codigo : 'Sin reglamento'"></span>
                                                    </p>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Col 3: ingreso --}}
                                    <div class="p-2 lg:border-l border-gray-200 flex flex-col justify-center gap-0.5">
                                        <p class="text-[11px] text-gray-500">Ingreso</p>
                                        <p class="text-[13px] font-semibold text-slate-800" x-text="fechaCorta(exp.fecha_ingreso) || '—'"></p>
                                        <p class="text-[11px] text-gray-600 truncate" x-show="exp.creador">
                                            <i class="fa-solid fa-user mr-1 text-gray-400"></i>
                                            <span x-text="nombreCreador(exp)"></span>
                                        </p>
                                    </div>

                                    {{-- Col 4: acción --}}
                                    <div class="p-2 lg:border-l border-gray-200 flex flex-col justify-center">
                                        <button type="button" @click="abrirSorteo(exp)" :disabled="sorteandoId === exp.id"
                                            class="inline-flex items-center justify-center gap-2 px-3 py-1.5 rounded-md bg-[#0F4C3A] text-white text-[13px] font-semibold hover:bg-[#0B3A2C] transition disabled:opacity-50 disabled:cursor-not-allowed">
                                            <i class="fa-solid fa-shuffle"></i>
                                            <span x-text="sorteandoId === exp.id ? 'Asignando...' : 'Sortear'"></span>
                                        </button>
                                    </div>
                                </div>
                        </article>
                    </template>
                </div>
            </div>

            {{-- PIE: paginación integrada --}}
            <div class="shrink-0 px-5 py-3 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2"
                x-show="expedientes.length > 0">
                <p class="text-sm text-slate-700">
                    Mostrando <span x-text="meta.from"></span> - <span x-text="meta.to"></span>
                    de <span x-text="meta.total"></span> registros
                </p>
                <div class="flex items-center gap-1.5" x-show="meta.last_page > 1">
                    <button type="button" @click="cargar(meta.current_page - 1)" :disabled="!meta.prev_page_url"
                        class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="fa-solid fa-chevron-left text-xs"></i>
                    </button>
                    <template x-for="n in paginas()" :key="n">
                        <button type="button" @click="cargar(n)"
                            class="w-9 h-9 rounded-lg text-sm font-semibold transition"
                            :class="n === meta.current_page ? 'bg-slate-800 text-white' : 'bg-gray-100 text-slate-700 hover:bg-gray-200'"
                            x-text="n"></button>
                    </template>
                    <button type="button" @click="cargar(meta.current_page + 1)" :disabled="!meta.next_page_url"
                        class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- ============ MODAL: sorteo individual ============ --}}
        <div x-show="seleccionado" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="seleccionado = null"></div>
            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-slate-800 text-white flex items-center justify-center">
                            <i class="fa-solid fa-shuffle"></i>
                        </span>
                        <div>
                            <h3 class="text-lg font-bold text-slate-800 leading-tight">Sortear expediente</h3>
                            <p class="text-sm text-gray-500">
                                <span class="font-mono font-semibold text-slate-700" x-text="seleccionado?.nurej_code"></span>
                                · Reglamento <span x-text="seleccionado?.reglamento ? seleccionado.reglamento.codigo : '—'"></span>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="seleccionado = null" class="text-gray-400 hover:text-slate-800">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="rounded-lg bg-gray-50 border border-gray-200 p-3 mb-3">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500 mb-2">Documento de respaldo</p>
                    <template x-if="documentoPdf(seleccionado)">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-9 h-9 rounded-md bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </span>
                                <p class="text-sm text-slate-700 truncate"
                                    x-text="documentoPdf(seleccionado)?.nombre_original || 'Documento PDF'"></p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" @click="verPdf(seleccionado)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-gray-50">
                                    <i class="fa-solid fa-eye text-xs"></i> Ver
                                </button>
                                <a :href="urlAdjunto(documentoPdf(seleccionado)?.id)" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-gray-50">
                                    <i class="fa-solid fa-download text-xs"></i> Descargar
                                </a>
                            </div>
                        </div>
                    </template>
                    <template x-if="!documentoPdf(seleccionado)">
                        <p class="text-sm text-gray-500"><i class="fa-solid fa-file-circle-xmark mr-1.5"></i>Sin documento adjunto</p>
                    </template>
                </div>

                <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">
                    <i class="fa-solid fa-circle-info mr-1.5"></i>
                    Sorteo probabilístico a ciegas: el sistema asigna este expediente al funcionario de menor carga
                    del rol según el reglamento (<span x-text="seleccionado?.reglamento?.codigo || '—'"></span>),
                    sin selección manual.
                </div>

                <p x-show="errorSorteo" class="mt-3 text-sm text-[#B53F12]">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i><span x-text="errorSorteo"></span>
                </p>

                <div class="flex justify-end gap-3 mt-5">
                    <button type="button" @click="seleccionado = null"
                        class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-slate-700 hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="button" @click="confirmarSorteo" :disabled="sortearEnviando"
                        class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C] transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fa-solid fa-shuffle mr-1"></i>
                        <span x-text="sortearEnviando ? 'Sorteando...' : 'Ejecutar sorteo'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- ============ MODAL: confirmar "Sortear todo" ============ --}}
        <div x-show="confirmarTodos" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="confirmarTodos = false"></div>
            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                    <div>
                        <h3 class="text-lg font-bold text-slate-800 leading-tight">¿Sortear todas las causas?</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            Se sortearán <strong x-text="meta.total"></strong> causa(s) pendientes de una sola vez.
                            Esta acción asigna cada una al funcionario de menor carga y no se puede deshacer desde aquí.
                        </p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-5">
                    <button type="button" @click="confirmarTodos = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-slate-700 hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="button" @click="sortearTodos()"
                        class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C] transition">
                        <i class="fa-solid fa-shuffle mr-1"></i> Sí, sortear todo
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function bandejaSorteo() {
            return {
                expedientes: [],
                meta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0, prev_page_url: null, next_page_url: null },
                cargando: false,
                error: null,

                seleccionado: null,
                errorSorteo: null,
                sortearEnviando: false,
                sorteandoId: null,
                sortearTodosEnviando: false,
                confirmarTodos: false,

                async iniciar() {
                    const parametros = new URLSearchParams(window.location.search);
                    const expedienteId = parametros.get('expediente');

                    await this.cargar(1, expedienteId);

                    if (expedienteId) {
                        const encontrado = this.expedientes.find((exp) => String(exp.id) === String(expedienteId));

                        if (encontrado) {
                            this.abrirSorteo(encontrado);
                        }

                        window.history.replaceState({}, '', '/bandeja/sorteo');
                        await this.cargar(1);
                    }
                },

                async cargar(pagina, expedienteId = null) {
                    if (pagina < 1) return;
                    this.cargando = true;
                    this.error = null;
                    try {
                        const parametros = new URLSearchParams({ page: String(pagina) });

                        if (expedienteId) {
                            parametros.set('expediente', String(expedienteId));
                        }

                        const { ok, data } = await window.apiFetch(`/api/bandeja/sorteo?${parametros.toString()}`);
                        if (!ok) {
                            this.error = data?.message || 'No se pudo cargar la bandeja de sorteo. Intente nuevamente.';
                            this.expedientes = [];
                            return;
                        }
                        this.expedientes = data.data || [];
                        const m = data.meta || {};
                        this.meta = {
                            current_page: m.current_page || pagina || 1,
                            last_page: m.last_page || 1,
                            total: m.total || 0,
                            from: m.from ?? (this.expedientes.length ? 1 : 0),
                            to: m.to ?? this.expedientes.length,
                            prev_page_url: m.prev_page_url || null,
                            next_page_url: m.next_page_url || null,
                        };
                    } catch (e) {
                        this.error = e.message || 'Ocurrió un error al cargar la bandeja de sorteo.';
                        this.expedientes = [];
                    } finally {
                        this.cargando = false;
                    }
                },

                // Ventana de hasta 5 números de página alrededor de la actual
                paginas() {
                    const total = this.meta.last_page || 1;
                    const actual = this.meta.current_page || 1;
                    let ini = Math.max(1, actual - 2);
                    let fin = Math.min(total, ini + 4);
                    ini = Math.max(1, fin - 4);
                    const lista = [];
                    for (let n = ini; n <= fin; n++) lista.push(n);
                    return lista;
                },

                nombreCreador(exp) {
                    if (!exp?.creador) return '';
                    return [exp.creador.nombres, exp.creador.apellidos].filter(Boolean).join(' ').trim();
                },

                // Adjunto PDF de apertura (actuado ACT_REGISTRO_DIGITALIZACION).
                documentoPdf(exp) {
                    const actuado = (exp?.actuados || []).find(
                        (a) => a?.tipo_actuado?.codigo === 'ACT_REGISTRO_DIGITALIZACION',
                    );
                    return actuado?.adjuntos?.[0] || null;
                },

                // URL del adjunto; con inline=true se sirve embebido para verlo en pestaña nueva.
                urlAdjunto(id, inline = false) {
                    if (!id) return '#';
                    return `/api/adjuntos/${id}/descargar` + (inline ? '?inline=1' : '');
                },

                verPdf(exp) {
                    const doc = this.documentoPdf(exp);
                    if (!doc) return;
                    window.open(this.urlAdjunto(doc.id, true), '_blank', 'noopener');
                },

                async abrirSorteo(exp) {
                    this.seleccionado = exp;
                    this.errorSorteo = null;
                },

                async confirmarSorteo() {
                    this.sortearEnviando = true;
                    this.errorSorteo = null;
                    this.sorteandoId = this.seleccionado.id;

                    try {
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${this.seleccionado.id}/sortear`, {
                            method: 'POST',
                        });
                        if (ok) {
                            const ganador = data?.data?.asignacion_activa?.usuario;
                            const nombre = ganador
                                ? ganador.apellidos + ', ' + ganador.nombres
                                : 'funcionario asignado';

                            const fichaUrl = data?.data?.ficha_sorteo?.url || null;

                            window.apiToast('exito', 'Sorteo completado. Asignado a: ' + nombre + '.');

                            if (fichaUrl) {
                                const enlace = document.createElement('a');
                                enlace.href = fichaUrl;
                                enlace.style.display = 'none';
                                document.body.appendChild(enlace);
                                enlace.click();
                                enlace.remove();
                            }

                            this.seleccionado = null;
                            await this.cargar(this.meta.current_page);
                        } else {
                            const errores = data?.errors;
                            this.errorSorteo = errores
                                ? Object.values(errores).flat().join(' ')
                                : (data?.message || 'No se pudo realizar el sorteo.');
                        }
                    } catch (e) {
                        this.errorSorteo = e.message;
                    } finally {
                        this.sortearEnviando = false;
                        this.sorteandoId = null;
                    }
                },

                fechaCorta(fecha) {
                    if (!fecha) return '';
                    const d = new Date(fecha);
                    return isNaN(d) ? '' : d.toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric' });
                },

                async sortearTodos() {
                    this.confirmarTodos = false;
                    this.sortearTodosEnviando = true;
                    try {
                        const { ok, data } = await window.apiFetch('/api/bandeja/sorteo/todos', { method: 'POST' });
                        if (ok) {
                            window.apiToast('exito', (data?.total ?? 0) + ' causa(s) sorteada(s) correctamente.');
                            await this.cargar(1);
                        } else {
                            const errores = data?.errors;
                            const mensaje = errores
                                ? Object.values(errores).flat().join(' ')
                                : (data?.message || 'No se pudo realizar el sorteo en lote.');
                            this.error = mensaje;
                            window.apiToast('error', mensaje);
                        }
                    } catch (e) {
                        const mensaje = e.message || 'No se pudo realizar el sorteo en lote.';
                        this.error = mensaje;
                        window.apiToast('error', mensaje);
                    } finally {
                        this.sortearTodosEnviando = false;
                    }
                },
            };
        }
    </script>
@endsection