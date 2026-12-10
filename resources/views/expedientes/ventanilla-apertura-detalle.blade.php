@extends('layouts.app')

@section('titulo', 'Detalle de apertura')
@section('subtitulo', 'Información general de la causa registrada desde Ventanilla.')

@section('contenido')
    <div class="p-4 lg:p-5 flex flex-col gap-3 bg-[#E8EEEA] lg:h-[calc(100vh-4.5rem)]"
        x-data="detalleAperturaVentanilla({{ (int) $expedienteId }})" x-init="cargar()" x-cloak>

        {{-- ============ CABECERA (ancla visual) ============ --}}
        <div
            class="rounded-xl bg-[#0F4C3A] shadow-md px-5 py-4 flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between shrink-0">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-200/80">Expediente</p>
                <div class="flex flex-wrap items-center gap-3 mt-0.5">
                    <h1 class="text-2xl sm:text-3xl font-mono font-bold tracking-tight text-white"
                        x-text="expediente?.nurej_code || 'Cargando...'"></h1>
                    <span class="px-2 py-1 text-xs font-bold rounded bg-white/15 border border-white/20 text-white/90">Solo lectura</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Carátula --}}
                <div class="inline-flex items-center rounded-lg bg-white/10 border border-white/15 p-0.5 gap-0.5">
                    <span class="px-2 text-[10px] font-semibold uppercase tracking-wide text-emerald-100/80">Carátula</span>
                    <button type="button" x-show="expediente?.boleta_apertura"
                        @click="imprimirDocumento(expediente.boleta_apertura, 'Carátula de apertura')"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md text-xs font-medium text-white hover:bg-white/15 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Imprimir
                    </button>
                    <a x-show="expediente?.boleta_apertura" :href="expediente.boleta_apertura?.url"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md text-xs font-medium text-white hover:bg-white/15 transition"
                        title="Descargar carátula de apertura">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Descargar
                    </a>
                    <span x-show="!expediente?.boleta_apertura" class="px-2.5 py-1.5 text-xs text-white/50">No
                        disponible</span>
                </div>

                <button type="button" @click="volver()"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white text-sm font-semibold text-verde-profundo hover:bg-emerald-50 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Volver a mis aperturas
                </button>
            </div>
        </div>

        {{-- ============ CARGANDO ============ --}}
        <template x-if="cargando">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-center text-gray-500">
                <i class="fa-solid fa-spinner fa-spin text-2xl mr-2"></i> Cargando información...
            </div>
        </template>

        {{-- ============ ERROR ============ --}}
        <template x-if="!cargando && error">
            <div class="bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-5 text-sm">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                <span x-text="error"></span>
                <button @click="cargar()" class="ml-3 underline font-medium">Reintentar</button>
            </div>
        </template>

        {{-- ============ CONTENIDO ============ --}}
        <template x-if="!cargando && !error && expediente">
            <div class="flex flex-col gap-3 flex-1 min-h-0">
                <section
                    class="bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col min-h-0 overflow-hidden">
                    <div
                        class="px-4 py-2.5 bg-emerald-50/70 border-b border-emerald-100 flex items-center gap-2 shrink-0">
                        <svg class="w-4 h-4 text-verde-profundo" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z" />
                        </svg>
                        <h2 class="text-xs font-bold text-verde-profundo uppercase tracking-wide">Datos generales</h2>
                    </div>

                    <div class="p-3 overflow-y-auto">
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2.5">
                            <template x-for="c in campos()" :key="c.label">
                                <div
                                    class="rounded-lg bg-gray-50 border border-gray-100 px-3 py-2.5 flex items-start gap-2.5">
                                    <span
                                        class="w-8 h-8 rounded-lg bg-[#123A2D]/10 text-verde-profundo flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                :d="c.icono" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500"
                                            x-text="c.label"></p>
                                        <p class="text-[13px] font-semibold text-gray-800 break-words"
                                            :class="c.mono ? 'font-mono' : ''" x-text="c.valor"></p>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="mt-3 rounded-lg border border-gray-200 overflow-hidden">
                            <div
                                class="px-3 py-2 bg-emerald-50/70 border-b border-emerald-100 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-users text-verde-profundo text-xs"></i>
                                    <h3 class="text-[11px] font-bold text-verde-profundo uppercase tracking-wide">
                                        Partes procesales</h3>
                                </div>
                                <span class="text-[10px] font-semibold text-gray-500"
                                    x-text="partesOrdenadas().length + ' registrada(s)'"></span>
                            </div>
                            <div class="p-2.5 space-y-1.5">
                                <template x-for="parte in partesOrdenadas()" :key="parte.id || parte.nombre_completo">
                                    <div class="flex items-center gap-2 rounded-md border px-3 py-2"
                                        :class="parte.tipo === 'DENUNCIANTE'
                                            ? 'bg-[#F4FBF6] border-[#BFE3CB]'
                                            : 'bg-[#FFF7F7] border-[#F2C9C9]'">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide shrink-0"
                                            :class="parte.tipo === 'DENUNCIANTE'
                                                ? 'bg-[#DCEBDD] text-verde-profundo'
                                                : 'bg-[#FDE8E8] text-[#991B1B]'"
                                            x-text="parte.tipo === 'DENUNCIANTE' ? 'Denunciante' : 'Denunciado'"></span>
                                        <span class="text-[13px] font-semibold break-words"
                                            :class="parte.tipo === 'DENUNCIANTE' ? 'text-verde-profundo' : 'text-[#991B1B]'"
                                            x-text="parte.nombre_completo || '—'"></span>
                                    </div>
                                </template>
                                <p x-show="partesOrdenadas().length === 0"
                                    class="text-sm text-gray-500 text-center py-2">No hay partes registradas.</p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </template>
    </div>

    <script>
        function detalleAperturaVentanilla(id) {
            return {
                expedienteId: id,
                expediente: null,
                cargando: true,
                error: null,

                async cargar() {
                    this.cargando = true;
                    this.error = null;
                    try {
                        const { ok, data } = await window.apiFetch(`/api/ventanilla/aperturas/${this.expedienteId}`);
                        if (ok) {
                            this.expediente = data.data || data;
                        } else {
                            this.error = data?.message || 'No se pudo cargar el detalle de la apertura.';
                        }
                    } catch (e) {
                        this.error = e.message || 'Ocurrió un error al cargar el detalle.';
                    } finally {
                        this.cargando = false;
                    }
                },

                campos() {
                    const e = this.expediente || {};
                    const lista = [
                        {
                            label: 'NURED', valor: e.nurej_code || '—', mono: true,
                            icono: 'M7 20l4-16m2 16l4-16M6 9h14M4 15h14'
                        },
                        {
                            label: 'Fecha de apertura', valor: this.formatoFecha(e.fecha_ingreso),
                            icono: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'
                        },
                        {
                            label: 'Vía', valor: this.etiquetaVia(e.via),
                            icono: 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'
                        },
                    ];

                    if (e.numero_hoja_ruta) {
                        lista.push({
                            label: 'N.° de hoja de ruta', valor: e.numero_hoja_ruta, mono: true,
                            icono: 'M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a2 2 0 01-2-2V6a2 2 0 012-2z'
                        });
                    }

                    lista.push(
                        {
                            label: 'Naturaleza', valor: this.etiquetaNaturaleza(e.naturaleza),
                            icono: 'M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3'
                        },
                        {
                            label: 'Reglamento', valor: e.reglamento?.nombre || e.reglamento?.codigo || '—',
                            icono: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'
                        },
                    );

                    return lista;
                },

                partesOrdenadas() {
                    const orden = { DENUNCIANTE: 0, DENUNCIADO: 1 };

                    return [...(this.expediente?.partes || [])].sort((a, b) => {
                        const ordenA = orden[a.tipo] ?? 2;
                        const ordenB = orden[b.tipo] ?? 2;

                        return ordenA - ordenB || (a.id || 0) - (b.id || 0);
                    });
                },

                etiquetaVia(via) {
                    if (!via) return '—';
                    const mapa = {
                        INGRESO_VERBAL: 'Ingreso verbal',
                        INGRESO_DISTRITAL: 'Ingreso desde distrital',
                    };
                    return mapa[via] || String(via).replace(/_/g, ' ');
                },

                etiquetaNaturaleza(naturaleza) {
                    if (naturaleza === 'JURISDICCIONAL') return 'Jurisdiccional';
                    if (naturaleza === 'ADMINISTRATIVA') return 'Administrativa';
                    return '—';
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
                        window.imprimirPdf({ url: documento.url, titulo });
                    }
                },

                verBoleta() {
                    const boleta = this.expediente?.boleta_apertura;
                    const url = boleta?.url || boleta?.url_descarga;
                    if (url) {
                        window.open(url, '_blank', 'noopener');
                    }
                },

                volver() {
                    window.location.href = '/ventanilla/aperturas';
                },
            };
        }
    </script>
@endsection
