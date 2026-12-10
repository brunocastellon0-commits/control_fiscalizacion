@extends('layouts.app')

@section('titulo', 'Detalle del historial general')
@section('subtitulo', 'Información general y estado del expediente para supervisión.')

@section('contenido')
    <div class="p-4 lg:p-5 flex flex-col gap-3 bg-[#E8EEEA] lg:h-[calc(100vh-4.5rem)]"
        x-data="detalleHistorialEncargada({{ (int) $expedienteId }})" x-init="cargar()" x-cloak>

        {{-- ============ CABECERA (ancla visual) ============ --}}
        <div
            class="rounded-xl bg-[#0F4C3A] shadow-md px-5 py-4 flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between shrink-0">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-200/80">Expediente</p>
                <div class="flex flex-wrap items-center gap-3 mt-0.5">
                    <h1 class="text-2xl sm:text-3xl font-mono font-bold tracking-tight text-white"
                        x-text="expediente?.nurej_code || 'Cargando...'"></h1>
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
                    <button type="button" x-show="expediente?.boleta_apertura"
                        @click="verDocumento(expediente.boleta_apertura)"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md text-xs font-medium text-white hover:bg-white/15 transition"
                        title="Ver carátula de apertura">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        Ver
                    </button>
                    <a x-show="expediente?.boleta_apertura" :href="expediente.boleta_apertura?.url_descarga || expediente.boleta_apertura?.url"
                        target="_blank" rel="noopener"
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

                {{-- Ficha --}}
                <div class="inline-flex items-center rounded-lg bg-white/10 border border-white/15 p-0.5 gap-0.5">
                    <span class="px-2 text-[10px] font-semibold uppercase tracking-wide text-emerald-100/80">Ficha</span>
                    <button type="button" x-show="expediente?.ficha_sorteo"
                        @click="imprimirDocumento(expediente.ficha_sorteo, 'Ficha de sorteo')"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md text-xs font-medium text-white hover:bg-white/15 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Imprimir
                    </button>
                    <button type="button" x-show="expediente?.ficha_sorteo"
                        @click="verDocumento(expediente.ficha_sorteo)"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md text-xs font-medium text-white hover:bg-white/15 transition"
                        title="Ver ficha de sorteo">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        Ver
                    </button>
                    <a x-show="expediente?.ficha_sorteo" :href="expediente.ficha_sorteo?.url_descarga || expediente.ficha_sorteo?.url"
                        target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md text-xs font-medium text-white hover:bg-white/15 transition"
                        title="Descargar ficha de sorteo">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Descargar
                    </a>
                    <button type="button" x-show="expediente && !expediente.ficha_sorteo && !expediente.puede_sortear"
                        @click="generarFicha()"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md text-xs font-medium text-orange-200 hover:bg-white/15 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Generar ficha
                    </button>
                    <span x-show="expediente && !expediente.ficha_sorteo && expediente.puede_sortear"
                        class="px-2.5 py-1.5 text-xs text-white/50">No disponible</span>
                </div>

                <button type="button" @click="volver()"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white text-sm font-semibold text-verde-profundo hover:bg-emerald-50 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Volver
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

                {{-- ----- Franja de estado: 4 tarjetas con color ----- --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 shrink-0">

                    {{-- Estado --}}
                    <div class="rounded-xl border border-l-4 shadow-sm px-4 py-3 flex items-center gap-3"
                        :class="[tarjetaEstado(expediente.estado_actual?.codigo).caja, bordeEstado(expediente.estado_actual?.codigo)]">
                        <span class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                            :class="tarjetaEstado(expediente.estado_actual?.codigo).icono">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">Estado actual</p>
                            <p class="text-sm font-bold text-gray-800 truncate"
                                x-text="expediente.estado_actual?.nombre || expediente.estado_actual?.codigo || '—'"></p>
                            <p x-show="expediente.estado_actual?.es_final" class="text-[11px] font-medium text-slate-600">
                                Finalizado</p>
                        </div>
                    </div>

                    {{-- Plazo --}}
                    <div class="rounded-xl border border-l-4 shadow-sm px-4 py-3 flex items-center gap-3"
                        :class="[tarjetaPlazo(expediente.sem_plazo?.codigo_color).caja, bordePlazo(expediente.sem_plazo?.codigo_color)]">
                        <span class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                            :class="tarjetaPlazo(expediente.sem_plazo?.codigo_color).icono">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">Situación del plazo
                            </p>
                            <template x-if="expediente.sem_plazo">
                                <div>
                                    <p class="text-sm font-bold"
                                        :class="tarjetaPlazo(expediente.sem_plazo.codigo_color).texto"
                                        x-text="etiquetaSemaforo(expediente.sem_plazo.codigo_color)"></p>
                                    <p class="text-[11px] text-gray-600 truncate">
                                        Límite: <span class="font-semibold text-gray-800"
                                            x-text="formatoFecha(expediente.sem_plazo.fecha_limite)"></span>
                                    </p>
                                </div>
                            </template>
                            <template x-if="!expediente.sem_plazo">
                                <p class="text-sm text-gray-500">Sin plazo registrado.</p>
                            </template>
                        </div>
                    </div>

                    {{-- Días restantes --}}
                    <div class="rounded-xl border border-l-4 shadow-sm px-4 py-3 flex items-center gap-3"
                        :class="[tarjetaPlazo(expediente.sem_plazo?.codigo_color).caja, bordePlazo(expediente.sem_plazo?.codigo_color)]">
                        <span class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                            :class="tarjetaPlazo(expediente.sem_plazo?.codigo_color).icono">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">Días restantes</p>
                            <template x-if="expediente.sem_plazo && expediente.sem_plazo.dias_restantes !== null">
                                <p class="leading-tight">
                                    <span class="text-2xl font-bold"
                                        :class="expediente.sem_plazo.dias_restantes < 0 ? 'text-red-700' : 'text-gray-800'"
                                        x-text="expediente.sem_plazo.dias_restantes"></span>
                                    <span class="text-xs text-gray-500"
                                        x-text="expediente.sem_plazo.dias_restantes < 0 ? 'días de retraso' : 'días'"></span>
                                </p>
                            </template>
                            <template x-if="!expediente.sem_plazo || expediente.sem_plazo.dias_restantes === null">
                                <p class="text-sm text-gray-500">—</p>
                            </template>
                        </div>
                    </div>

                    {{-- Responsable --}}
                    <div class="rounded-xl border border-l-4 border-slate-200 bg-slate-50 shadow-sm px-4 py-3 flex items-center gap-3"
                        :class="bordeResponsable(expediente.responsable)">
                        <span
                            class="w-10 h-10 rounded-full bg-[#123A2D] text-white flex items-center justify-center text-sm font-bold shrink-0"
                            x-text="iniciales(expediente.responsable?.usuario)"></span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">Responsable actual
                            </p>
                            <p class="text-sm font-bold text-gray-800 truncate"
                                x-text="nombreResponsable(expediente.responsable)"></p>
                            <p class="text-[11px] text-gray-500 truncate"
                                x-text="expediente.responsable?.rol?.nombre || ''"></p>
                        </div>
                    </div>
                </div>

                {{-- ----- Cuerpo: datos (izquierda) + resumen (derecha) ----- --}}
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-3 flex-1 min-h-0">

                    {{-- Datos generales --}}
                    <section
                        class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col min-h-0 overflow-hidden">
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
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 gap-2.5">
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
                                        x-text="partesVigentes().length + ' registrada(s)'"></span>
                                </div>
                                <div class="p-2.5 space-y-1.5">
                                    <template x-for="parte in partesVigentes()" :key="parte.id || parte.nombre_completo">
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
                                    <p x-show="partesVigentes().length === 0"
                                        class="text-sm text-gray-500 text-center py-2">Sin partes registradas.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Historial de actuados --}}
                    <section
                        class="lg:col-span-3 bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col min-h-0 overflow-hidden">
                        <div
                            class="px-4 py-2.5 bg-emerald-50/70 border-b border-emerald-100 flex items-center justify-between gap-2 shrink-0">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-verde-profundo" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <h2 class="text-xs font-bold text-verde-profundo uppercase tracking-wide">Historial de actuados</h2>
                            </div>
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-white text-verde-profundo border border-emerald-100"
                                x-text="(expediente.actuados || []).length + ' registro(s)'"></span>
                        </div>
                        <div class="flex-1 min-h-0 overflow-y-auto p-4">
                            <template x-if="actuadosDescendentes().length > 0">
                                <ul class="space-y-2">
                                    <template x-for="actuado in actuadosDescendentes()" :key="actuado.id">
                                        <li class="p-3 rounded-lg border border-gris-claro border-l-[3px] flex items-start gap-3 transition-colors"
                                            :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                                ? 'bg-verde-institucional/[0.04] border-l-verde-institucional'
                                                : ((actuado.actuado_referencia_id ?? null) !== null
                                                    ? 'bg-amber-50/50 border-l-amber-500/80'
                                                    : 'bg-azul-petroleo/[0.03] border-l-azul-petroleo')">
                                            <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                                                :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                                    ? 'bg-verde-institucional/10 text-verde-profundo'
                                                    : ((actuado.actuado_referencia_id ?? null) !== null
                                                        ? 'bg-amber-100/70 text-amber-800'
                                                        : 'bg-azul-petroleo/10 text-azul-petroleo')">
                                                <i class="fa-solid text-xs"
                                                    :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                                        ? 'fa-arrow-right-arrow-left'
                                                        : ((actuado.actuado_referencia_id ?? null) !== null ? 'fa-pen-to-square' : 'fa-file-signature')"></i>
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                                                    <span class="text-[11px] font-extrabold uppercase tracking-wide text-[#065F46] bg-[#065F46]/15 px-2 py-0.5 rounded"
                                                        x-text="formatoFecha(actuado.fecha_hora || actuado.created_at)"></span>
                                                    <span class="text-sm font-semibold text-grafito"
                                                        x-text="actuado.tipo_actuado?.nombre || actuado.tipo_actuado?.codigo || 'Actuado'"></span>
                                                    <span x-show="actuado.estado_anterior?.id && actuado.estado_nuevo?.id && actuado.estado_anterior?.id !== actuado.estado_nuevo?.id"
                                                        class="text-[10px] px-2 py-0.5 rounded-full bg-verde-institucional/10 text-verde-profundo font-bold uppercase">Cambio de fase</span>
                                                    <span x-show="!(actuado.estado_anterior?.id && actuado.estado_nuevo?.id && actuado.estado_anterior?.id !== actuado.estado_nuevo?.id) && (actuado.actuado_referencia_id ?? null) === null"
                                                        class="text-[10px] px-2 py-0.5 rounded-full bg-azul-petroleo/10 text-azul-petroleo font-bold uppercase">Actuado</span>
                                                    <span x-show="(actuado.actuado_referencia_id ?? null) !== null"
                                                        class="text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold uppercase"
                                                        :title="`Corrige el actuado #${actuado.actuado_referencia_id}`">Enmienda</span>
                                                </div>
                                                <p class="text-xs text-gris mt-0.5 break-words" x-text="actuado.descripcion || ''"></p>
                                            </div>
                                            <button type="button" @click="abrirAdjuntoActuado(actuado)"
                                                :disabled="!(actuado.adjuntos || []).length"
                                                :title="(actuado.adjuntos || []).length
                                                    ? 'Abre el PDF adjunto de este actuado'
                                                    : 'Este actuado no tiene documento adjunto'"
                                                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-medium hover:bg-blue-100 transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-blue-50">
                                                <i class="fa-solid fa-eye"></i> Ver actuado
                                            </button>
                                            <button type="button" @click="descargarAdjuntoActuado(actuado)"
                                                :disabled="!(actuado.adjuntos || []).length"
                                                :title="(actuado.adjuntos || []).length
                                                    ? 'Descarga el PDF adjunto de este actuado'
                                                    : 'Este actuado no tiene documento adjunto'"
                                                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-blue-200 bg-white text-xs font-medium text-blue-700 hover:bg-blue-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-white">
                                                <i class="fa-solid fa-download"></i> Descargar
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </template>
                            <template x-if="actuadosDescendentes().length === 0">
                                <p class="text-sm text-gris text-center py-4">Aún no hay actuados registrados en este expediente.</p>
                            </template>
                        </div>
                    </section>
                </div>
            </div>
        </template>
    </div>

    <script>
        function detalleHistorialEncargada(id) {
            return {
                expedienteId: id,
                expediente: null,
                cargando: true,
                error: null,

                async cargar() {
                    this.cargando = true;
                    this.error = null;
                    try {
                        const { ok, data } = await window.apiFetch(`/api/encargada/historial/${this.expedienteId}`);
                        if (ok) {
                            this.expediente = data.data || data;
                        } else {
                            this.error = data?.message || 'No se pudo cargar el detalle del expediente.';
                        }
                    } catch (e) {
                        this.error = e.message || 'Ocurrió un error al cargar el detalle.';
                    } finally {
                        this.cargando = false;
                    }
                },

                actuadosDescendentes() {
                    return [...(this.expediente?.actuados || [])].sort((a, b) => (b.id || 0) - (a.id || 0));
                },

                partesVigentes() {
                    const orden = { DENUNCIANTE: 0, DENUNCIADO: 1 };

                    return [...(this.expediente?.partes_vigentes || [])].sort((a, b) => {
                        const ordenA = orden[a.tipo] ?? 2;
                        const ordenB = orden[b.tipo] ?? 2;

                        return ordenA - ordenB || (a.id || 0) - (b.id || 0);
                    });
                },

                abrirAdjuntoActuado(actuado) {
                    const adjunto = (actuado?.adjuntos || [])[0];
                    if (!adjunto?.id) {
                        return;
                    }
                    window.open(`/api/adjuntos/${adjunto.id}/descargar?inline=1`, '_blank', 'noopener');
                },

                descargarAdjuntoActuado(actuado) {
                    const adjunto = (actuado?.adjuntos || [])[0];
                    if (!adjunto?.id) {
                        return;
                    }
                    window.open(`/api/adjuntos/${adjunto.id}/descargar`, '_blank', 'noopener');
                },

                // Fichas de "Datos generales" (label, valor, icono SVG)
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
                            label: 'Registrado por', valor: this.nombrePersona(e.creador),
                            icono: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'
                        },
                        {
                            label: 'Reglamento', valor: e.reglamento?.nombre || e.reglamento?.codigo || '—',
                            icono: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'
                        },
                    );

                    return lista;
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

                nombrePersona(persona) {
                    if (!persona) return '—';
                    return [persona.nombres, persona.apellidos].filter(Boolean).join(' ').trim() || '—';
                },

                nombreResponsable(responsable) {
                    if (!responsable?.usuario) return 'Sin asignar';
                    return this.nombrePersona(responsable.usuario);
                },

                iniciales(persona) {
                    if (!persona) return '?';
                    const n = (persona.nombres || '').trim().charAt(0);
                    const a = (persona.apellidos || '').trim().charAt(0);
                    return (n + a).toUpperCase() || '?';
                },

                // Borde izquierdo de la tarjeta de estado, igual que la tabla del historial
                bordeEstado(codigo) {
                    const mapa = {
                        EN_PLANIFICACION: 'border-l-emerald-400',
                        EN_EVALUACION: 'border-l-amber-400',
                        PENDIENTE_SORTEO: 'border-l-violet-400',
                    };
                    return mapa[codigo] || 'border-l-gray-300';
                },

                // Borde izquierdo de las tarjetas de plazo según el semáforo
                bordePlazo(codigo) {
                    const mapa = {
                        VERDE: 'border-l-emerald-400',
                        AMARILLO: 'border-l-amber-400',
                        ROJO: 'border-l-orange-400',
                        FUERA_DE_PLAZO: 'border-l-red-400',
                    };
                    return mapa[codigo] || 'border-l-gray-300';
                },

                // Verde cuando existe responsable asignado, gris cuando no
                bordeResponsable(responsable) {
                    return responsable?.usuario ? 'border-l-emerald-400' : 'border-l-gray-300';
                },

                // Color de la tarjeta de estado
                tarjetaEstado(codigo) {
                    const mapa = {
                        EN_PLANIFICACION: { caja: 'bg-emerald-50 border-emerald-200', icono: 'bg-emerald-100 text-emerald-700' },
                        EN_EVALUACION: { caja: 'bg-amber-50 border-amber-200', icono: 'bg-amber-100 text-amber-700' },
                        PENDIENTE_SORTEO: { caja: 'bg-violet-50 border-violet-200', icono: 'bg-violet-100 text-violet-700' },
                        SIN_ASIGNAR: { caja: 'bg-gray-100 border-gray-200', icono: 'bg-gray-200 text-gray-600' },
                    };
                    return mapa[codigo] || { caja: 'bg-gray-100 border-gray-200', icono: 'bg-gray-200 text-gray-600' };
                },

                // Color de las tarjetas de plazo según el semáforo
                tarjetaPlazo(color) {
                    const mapa = {
                        VERDE: { caja: 'bg-emerald-50 border-emerald-200', icono: 'bg-emerald-100 text-emerald-700', texto: 'text-emerald-800' },
                        AMARILLO: { caja: 'bg-amber-50 border-amber-200', icono: 'bg-amber-100 text-amber-700', texto: 'text-amber-800' },
                        ROJO: { caja: 'bg-orange-50 border-orange-200', icono: 'bg-orange-100 text-orange-700', texto: 'text-orange-800' },
                        FUERA_DE_PLAZO: { caja: 'bg-red-50 border-red-300', icono: 'bg-red-100 text-red-700', texto: 'text-red-800' },
                    };
                    return mapa[color] || { caja: 'bg-gray-100 border-gray-200', icono: 'bg-gray-200 text-gray-600', texto: 'text-gray-700' };
                },

                etiquetaSemaforo(color) {
                    const mapa = {
                        VERDE: 'En plazo',
                        AMARILLO: 'Próximo a vencer',
                        ROJO: 'Vence pronto',
                        FUERA_DE_PLAZO: 'Fuera de plazo',
                    };
                    return mapa[color] || color || 'Sin semáforo';
                },

                formatoFecha(valor) {
                    if (!valor) return '—';
                    const fecha = new Date(valor);
                    if (Number.isNaN(fecha.getTime())) return valor;
                    return new Intl.DateTimeFormat('es-BO', {
                        dateStyle: 'short',
                        timeStyle: 'short',
                    }).format(fecha);
                },

                imprimirDocumento(documento, titulo) {
                    if (!documento?.url) {
                        return;
                    }
                    window.imprimirPdf({ url: documento.url, titulo });
                },

                verDocumento(documento) {
                    const url = documento?.url || documento?.url_descarga;
                    if (!url) {
                        return;
                    }
                    window.open(url, '_blank', 'noopener');
                },

                async generarFicha() {
                    if (!this.expediente) return;

                    try {
                        const { ok, data } = await window.apiFetch(`/api/expedientes/${this.expediente.id}/ficha-sorteo/regenerar`, {
                            method: 'POST',
                        });

                        if (ok) {
                            this.expediente.ficha_sorteo = data?.data || null;
                            window.apiToast('exito', 'Ficha de sorteo generada correctamente.');

                            if (this.expediente.ficha_sorteo) {
                                window.imprimirPdf({
                                    url: this.expediente.ficha_sorteo.url,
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

                volver() {
                    window.location.href = '/encargada/historial';
                },
            };
        }
    </script>
@endsection