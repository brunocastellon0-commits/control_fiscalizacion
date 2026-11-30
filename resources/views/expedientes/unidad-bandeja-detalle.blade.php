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
                            <p class="text-xs text-gris uppercase tracking-wide">Naturaleza</p>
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
                        <div class="md:col-span-2">
                            <p class="text-xs text-gris uppercase tracking-wide">Resumen de hechos</p>
                            <p class="text-grafito whitespace-pre-line" x-text="expediente.resumen_hechos || '—'"></p>
                        </div>
                    </div>
                </section>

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
                                    <li class="py-3 first:pt-0 last:pb-0">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-sm font-semibold text-grafito"
                                                x-text="transferencia.tipo === 'REMISION' ? 'Remisión recibida' : 'Recepción registrada'"></span>
                                            <span class="text-xs text-gris" x-text="formatoFecha(transferencia.fecha)"></span>
                                        </div>
                                        <p class="text-sm text-grafito mt-1 whitespace-pre-line" x-text="transferencia.motivo || '—'"></p>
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

                etiquetaVia(via) {
                    if (via === 'INGRESO_DISTRITAL') {
                        return 'Ingreso desde distrital';
                    }
                    if (via === 'INGRESO_VERBAL') {
                        return 'Ingreso verbal';
                    }
                    return via || '—';
                },

                etiquetaNaturaleza(naturaleza) {
                    if (naturaleza === 'JURISDICCIONAL') {
                        return 'Jurisdiccional';
                    }
                    if (naturaleza === 'ADMINISTRATIVA') {
                        return 'Administrativa';
                    }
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

                volver() {
                    window.location.href = '/unidad/bandeja';
                },
            };
        }
    </script>
@endsection
