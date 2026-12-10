@extends('layouts.app')

@section('titulo', 'Monitoreo de Expedientes')
@section('subtitulo', 'Supervise la asignación, responsables y cumplimiento de plazos.')

@section('contenido')
    <div class="p-6 flex flex-col gap-3 lg:h-[calc(100dvh-6.5rem)]" x-data="monitoreoExpedientes()" x-init="cargar()">

        <template x-if="error">
            <div class="shrink-0 bg-[#F15A24]/10 border border-[#F15A24]/30 text-[#B53F12] rounded-xl p-4 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                    <span x-text="error"></span>
                </div>
                <button type="button" @click="cargar()" class="underline font-medium">Reintentar</button>
            </div>
        </template>

        <!-- RESUMEN -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 shrink-0">

            <div class="bg-white rounded-xl border border-gris-claro p-4">
                <p class="text-[10px] text-gris uppercase">Total</p>
                <p class="text-xl font-bold text-grafito" x-text="resumen.total"></p>
            </div>

            <div class="bg-white rounded-xl border border-gris-claro p-4">
                <p class="text-[10px] text-gris uppercase">Sin asignar</p>
                <p class="text-xl font-bold text-amber-600" x-text="resumen.sin_asignar"></p>
            </div>

            <div class="bg-white rounded-xl border border-gris-claro p-4">
                <p class="text-[10px] text-gris uppercase">En trámite</p>
                <p class="text-xl font-bold text-verde-profundo" x-text="resumen.en_tramite"></p>
            </div>

            <div class="bg-white rounded-xl border border-gris-claro p-4">
                <p class="text-[10px] text-gris uppercase">Por vencer</p>
                <p class="text-xl font-bold text-amber-600" x-text="resumen.por_vencer"></p>
            </div>

            <div class="bg-white rounded-xl border border-gris-claro p-4">
                <p class="text-[10px] text-gris uppercase">Fuera de plazo</p>
                <p class="text-xl font-bold text-red-600" x-text="resumen.fuera_plazo"></p>
            </div>

        </div>

        <!-- FILTROS -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 shrink-0">
            <div class="flex flex-col lg:flex-row lg:items-center gap-3">
                <div class="flex items-center gap-2 shrink-0">
                    <h2 class="text-base font-bold text-slate-800 whitespace-nowrap">Filtros de búsqueda</h2>
                </div>

                <div class="flex flex-col sm:flex-row sm:flex-wrap lg:flex-nowrap items-stretch sm:items-center gap-2 w-full lg:w-auto lg:ml-auto">
                    <div class="relative sm:w-64 lg:w-72">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="text" x-model="filtros.buscar" @input.debounce.400ms="cargar()" aria-label="Buscar"
                            placeholder="Buscar por NURED o descripción..."
                            class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                    </div>

                    <select x-model="filtros.responsable" @change="cargar()" aria-label="Responsable"
                        class="sm:w-40 border border-gray-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                        <option value="">Todos los responsables</option>
                        <option value="TECNICO">Técnicos</option>
                        <option value="AUDITOR">Auditores</option>
                    </select>

                    <select x-model="filtros.estado" @change="cargar()" aria-label="Estado"
                        class="sm:w-44 border border-gray-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                        <option value="">Todos los estados</option>
                        <option value="SIN_ASIGNAR">Sin asignar</option>
                        <option value="EN_TRAMITE">En trámite</option>
                        <option value="POR_VENCER">Por vencer</option>
                        <option value="FUERA_DE_PLAZO">Fuera de plazo</option>
                    </select>

                    <select x-model="filtros.orden" @change="cargar()" aria-label="Ordenar"
                        class="sm:w-40 border border-gray-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                        <option value="plazo">Por plazo</option>
                        <option value="reciente">Más recientes</option>
                        <option value="antiguo">Más antiguos</option>
                    </select>

                    <button type="button" @click="limpiarFiltros()"
                        class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-gray-100 transition whitespace-nowrap">
                        <i class="fa-solid fa-filter-circle-xmark"></i> Limpiar
                    </button>
                    <button type="button" @click="cargar()" :disabled="cargando"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-800 hover:bg-gray-50 transition whitespace-nowrap disabled:opacity-50">
                        <i class="fa-solid fa-arrows-rotate" :class="{ 'fa-spin': cargando }"></i> Actualizar
                    </button>
                </div>
            </div>
        </div>

        <!-- TABLA -->
        <div class="flex-1 min-h-0 flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

            <div class="flex-1 min-h-0 overflow-auto">

                <table class="min-w-full text-sm border-separate border-spacing-0">

                    <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">

                        <tr>

                            <th class="text-left px-3 py-3 text-[11px] font-semibold text-white">
                                Expediente
                            </th>

                            <th class="text-left px-3 py-3 text-[11px] font-semibold text-white">
                                Responsable
                            </th>

                            <th class="text-left px-3 py-3 text-[11px] font-semibold text-white">
                                Designación
                            </th>

                            <th class="text-left px-3 py-3 text-[11px] font-semibold text-white">
                                Plazo
                            </th>

                            <th class="text-left px-3 py-3 text-[11px] font-semibold text-white">
                                Estado
                            </th>

                            <th class="text-right px-3 py-3 text-[11px] font-semibold text-white">
                                Acción
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <template x-for="exp in expedientesPaginados()" :key="exp.id">

                            <tr class="border-b border-gray-300 hover:bg-gray-50/70 transition-colors">

                                <!-- EXPEDIENTE -->
                                <td class="px-3 py-4 border-b border-gray-300">

                                    <p class="font-semibold text-grafito" x-text="exp.nurej"></p>

                                    <p class="text-xs text-gris max-w-[250px] truncate" x-text="exp.descripcion"></p>

                                    <p class="text-[10px] text-gris mt-1" x-text="'Ingreso: ' + exp.fecha_ingreso">
                                    </p>

                                </td>

                                <!-- RESPONSABLE -->
                                <td class="px-3 py-4 border-b border-gray-300">

                                    <template x-if="exp.responsable">

                                        <div>

                                            <div class="flex items-center gap-2">

                                                <div class="w-7 h-7 rounded-full
                                                            bg-verde-institucional/20
                                                            flex items-center justify-center">

                                                    <i :class="exp.responsable.rol === 'AUDITOR'
                                                            ? 'fa-solid fa-user-shield'
                                                            : 'fa-solid fa-user-gear'" class="text-xs text-verde-profundo">
                                                    </i>

                                                </div>

                                                <div>

                                                    <p class="text-xs font-semibold text-grafito"
                                                        x-text="exp.responsable.nombre">
                                                    </p>

                                                    <p class="text-[10px] text-gris" x-text="exp.responsable.rol">
                                                    </p>

                                                </div>

                                            </div>

                                        </div>

                                    </template>

                                    <template x-if="!exp.responsable">

                                        <span class="text-xs text-amber-600 font-medium">
                                            <i class="fa-solid fa-circle-exclamation mr-1"></i>
                                            Sin asignar
                                        </span>

                                    </template>

                                </td>

                                <!-- DESIGNACIÓN -->
                                <td class="px-3 py-4 border-b border-gray-300">

                                    <template x-if="exp.designacion">

                                        <div>

                                            <p class="text-xs text-grafito" x-text="exp.designacion.fecha">
                                            </p>

                                            <p class="text-[10px] text-gris">
                                                Designado por:
                                            </p>

                                            <p class="text-xs font-medium text-grafito" x-text="exp.designacion.por">
                                            </p>

                                        </div>

                                    </template>

                                    <template x-if="!exp.designacion">

                                        <span class="text-xs text-gris">
                                            Pendiente
                                        </span>

                                    </template>

                                </td>

                                <!-- PLAZO -->
                                <td class="px-3 py-4 border-b border-gray-300 min-w-[180px]">

                                    <div x-show="exp.plazo">

                                        <div class="flex justify-between text-[10px] mb-1">

                                            <span class="text-gris">
                                                <span x-text="exp.plazo.transcurridos"></span>
                                                días transcurridos
                                            </span>

                                            <span class="font-semibold" :class="{
                                                      'text-verde-profundo': exp.plazo.dias_restantes > 5,
                                                      'text-amber-600': exp.plazo.dias_restantes <= 5 && exp.plazo.dias_restantes > 0,
                                                      'text-red-600': exp.plazo.dias_restantes <= 0
                                                  }">

                                                <template x-if="exp.plazo.dias_restantes > 0">
                                                    <span x-text="exp.plazo.dias_restantes + ' días restantes'"></span>
                                                </template>

                                                <template x-if="exp.plazo.dias_restantes <= 0">
                                                    <span>Vencido</span>
                                                </template>

                                            </span>

                                        </div>

                                        <div class="h-2 bg-gris-claro rounded-full overflow-hidden">

                                            <div class="h-full rounded-full" :class="{
                                                    'bg-verde-profundo': exp.plazo.dias_restantes > 5,
                                                    'bg-amber-400': exp.plazo.dias_restantes <= 5 && exp.plazo.dias_restantes > 0,
                                                    'bg-red-500': exp.plazo.dias_restantes <= 0
                                                }" :style="'width:' + exp.plazo.porcentaje + '%'">
                                            </div>

                                        </div>

                                        <p class="text-[10px] text-gris mt-1" x-text="'Límite: ' + exp.plazo.fecha_limite">
                                        </p>

                                    </div>

                                    <span x-show="!exp.plazo" class="text-xs text-gris">
                                        Sin plazo
                                    </span>

                                </td>

                                <!-- ESTADO -->
                                <td class="px-3 py-4 border-b border-gray-300">

                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold" :class="{
                                            'bg-gris-claro text-gris':
                                                exp.estado === 'SIN_ASIGNAR',

                                            'bg-[#8CC63F]/20 text-[#3F5E1B]':
                                                exp.estado === 'EN_TRAMITE',

                                            'bg-amber-100 text-amber-700':
                                                exp.estado === 'POR_VENCER',

                                            'bg-red-100 text-red-700':
                                                exp.estado === 'FUERA_DE_PLAZO'
                                        }" x-text="textoEstado(exp.estado)">
                                    </span>

                                </td>

                                <!-- ACCIÓN -->
                                <td class="px-3 py-4 border-b border-gray-300 text-right">

                                    <a :href="'/expedientes/' + exp.id" class="inline-flex items-center justify-center
                                               w-8 h-8 rounded-lg border border-gris-claro
                                               hover:bg-gris-claro">

                                        <i class="fa-solid fa-eye text-xs text-grafito"></i>

                                    </a>

                                </td>

                            </tr>

                        </template>

                    </tbody>

                </table>

            </div>

            <!-- SIN RESULTADOS -->
            <div x-show="!cargando && expedientes.length === 0" class="p-10 text-center text-gris">

                <i class="fa-solid fa-folder-open text-3xl mb-2"></i>

                <p class="text-sm">
                    No se encontraron expedientes.
                </p>

            </div>

        </div>

        <!-- PAGINACIÓN -->
        <div x-show="!error && expedientes.length > 0"
            class="shrink-0 bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-sm text-slate-700">
                Mostrando <span class="font-medium text-slate-800" x-text="rangoDesde()"></span>
                - <span class="font-medium text-slate-800" x-text="rangoHasta()"></span>
                de <span class="font-medium text-slate-800" x-text="expedientes.length"></span> registros
            </p>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="cambiarPagina(pagina - 1)" :disabled="pagina <= 1"
                    class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed" aria-label="Página anterior">
                    <i class="fa-solid fa-chevron-left text-xs"></i>
                </button>
                <template x-for="n in totalPaginas()" :key="`p-${n}`">
                    <button type="button" @click="cambiarPagina(n)"
                        class="w-9 h-9 rounded-lg text-sm font-semibold transition"
                        :class="n === pagina ? 'bg-slate-800 text-white' : 'bg-gray-100 text-slate-700 hover:bg-gray-200'"
                        x-text="n"></button>
                </template>
                <button type="button" @click="cambiarPagina(pagina + 1)" :disabled="pagina >= totalPaginas()"
                    class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 hover:bg-gray-200 disabled:opacity-40 disabled:cursor-not-allowed" aria-label="Página siguiente">
                    <i class="fa-solid fa-chevron-right text-xs"></i>
                </button>
            </div>
        </div>

    </div>

    <script>

        function monitoreoExpedientes() {

            return {

                expedientes: [],

                resumen: {
                    total: 0,
                    sin_asignar: 0,
                    en_tramite: 0,
                    por_vencer: 0,
                    fuera_plazo: 0
                },

                filtros: {
                    buscar: '',
                    responsable: '',
                    estado: '',
                    orden: 'plazo'
                },

                pagina: 1,

                porPagina: 15,

                cargando: true,

                error: '',


                async cargar() {

                    this.cargando = true;
                    this.error = '';
                    this.pagina = 1;

                    try {

                        const params = new URLSearchParams();


                        if (this.filtros.buscar) {

                            params.set(
                                'buscar',
                                this.filtros.buscar
                            );

                        }


                        if (this.filtros.responsable) {

                            params.set(
                                'responsable',
                                this.filtros.responsable
                            );

                        }


                        if (this.filtros.estado) {

                            params.set(
                                'estado',
                                this.filtros.estado
                            );

                        }


                        if (this.filtros.orden) {

                            params.set(
                                'orden',
                                this.filtros.orden
                            );

                        }


                        const url =
                            `/api/admin/monitoreo?${params.toString()}`;


                        const respuesta = await window.apiFetch(url);

                        if (!respuesta.ok) {
                            throw new Error(
                                respuesta.data?.message || 'No se pudo cargar el monitoreo de expedientes.'
                            );
                        }

                        this.expedientes = respuesta.data?.data ?? [];
                        this.resumen = respuesta.data?.resumen ?? {
                            total: 0,
                            sin_asignar: 0,
                            en_tramite: 0,
                            por_vencer: 0,
                            fuera_plazo: 0
                        };

                    } catch (error) {
                        this.error = error.message || 'Ocurrió un error al cargar los expedientes.';
                        this.expedientes = [];
                        this.resumen = {
                            total: 0,
                            sin_asignar: 0,
                            en_tramite: 0,
                            por_vencer: 0,
                            fuera_plazo: 0
                        };

                    } finally {

                        this.cargando = false;

                    }

                },


                expedientesPaginados() {

                    const inicio =
                        (this.pagina - 1) * this.porPagina;

                    return this.expedientes.slice(
                        inicio,
                        inicio + this.porPagina
                    );

                },


                totalPaginas() {

                    return Math.max(
                        1,
                        Math.ceil(
                            this.expedientes.length / this.porPagina
                        )
                    );

                },


                rangoDesde() {

                    if (this.expedientes.length === 0) {
                        return 0;
                    }

                    return (this.pagina - 1) * this.porPagina + 1;

                },


                rangoHasta() {

                    return Math.min(
                        this.pagina * this.porPagina,
                        this.expedientes.length
                    );

                },


                cambiarPagina(pagina) {

                    if (
                        pagina < 1 ||
                        pagina > this.totalPaginas()
                    ) {
                        return;
                    }

                    this.pagina = pagina;

                },


                limpiarFiltros() {

                    this.filtros = {
                        buscar: '',
                        responsable: '',
                        estado: '',
                        orden: 'plazo'
                    };

                    this.pagina = 1;

                    this.cargar();

                },


                textoEstado(estado) {

                    const estados = {

                        SIN_ASIGNAR:
                            'Sin asignar',

                        EN_TRAMITE:
                            'En trámite',

                        POR_VENCER:
                            'Por vencer',

                        FUERA_DE_PLAZO:
                            'Fuera de plazo'

                    };

                    return estados[estado] || estado;

                },


                claseSemaforo(plazo) {

                    if (!plazo) {
                        return 'bg-gris-claro';
                    }

                    switch (plazo.codigo_color) {

                        case 'VERDE':
                            return 'bg-verde-profundo';

                        case 'AMARILLO':
                            return 'bg-amber-400';

                        case 'ROJO':
                        case 'FUERA_DE_PLAZO':
                            return 'bg-red-500';

                        default:
                            return 'bg-gris';

                    }

                }

            };

        }

    </script>
@endsection