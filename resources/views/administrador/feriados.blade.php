@extends('layouts.app')

@section('titulo', 'Gestión de Feriados')
@section('subtitulo', 'Administre los días que no deben ser considerados dentro de los plazos.')
@section('acciones')
    <button type="button" @click="$dispatch('nuevo-feriado')"
        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C] transition whitespace-nowrap">
        <i class="fa-solid fa-calendar-plus"></i> Registrar feriado
    </button>
@endsection

@section('contenido')

<div
    class="p-6 flex flex-col gap-3 lg:h-[calc(100dvh-7.75rem)]"
    x-data="gestionFeriados()"
    x-init="cargar()"
    @nuevo-feriado.window="abrirCrear()"
>

    <!-- INFORMACIÓN -->
    <!-- <div class="shrink-0 bg-azul-petroleo/10 border border-azul-petroleo/20
                rounded-xl p-4 text-sm text-azul-petroleo">

        <i class="fa-solid fa-circle-info mr-2"></i>

        Los feriados registrados serán considerados automáticamente
        para el cálculo de los plazos de los expedientes.

    </div> -->

    <!-- FILTROS -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 shrink-0">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="flex items-center gap-2 shrink-0">
                <h2 class="text-base font-bold text-slate-800 whitespace-nowrap">Filtros de búsqueda</h2>
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap lg:flex-nowrap items-stretch sm:items-center gap-2 w-full lg:w-auto lg:ml-auto">
                <div class="relative sm:w-64 lg:w-72">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text" x-model="filtros.buscar" @input="onFiltroTexto()" aria-label="Buscar"
                        placeholder="Buscar por descripción o ámbito..."
                        class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                </div>

                <select x-model="filtros.ambito" @change="cargar()" aria-label="Ámbito"
                    class="sm:w-44 border border-gray-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                    <option value="">Todos los ámbitos</option>
                    <template x-for="ambito in ambitos" :key="ambito">
                        <option :value="ambito" x-text="formatearAmbito(ambito)"></option>
                    </template>
                </select>

                <select x-model="filtros.anio" @change="cargar()" aria-label="Año"
                    class="sm:w-36 border border-gray-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:border-slate-500 focus:ring-slate-500">
                    <option value="">Todos los años</option>
                    <template x-for="anio in anios" :key="anio">
                        <option :value="anio" x-text="anio"></option>
                    </template>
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

    <!-- ERROR -->
    <template x-if="error">
        <div class="shrink-0 bg-red-50 border border-red-200 text-red-700
                    rounded-xl p-4 text-sm">
            <i class="fa-solid fa-circle-exclamation mr-2"></i>
            <span x-text="error"></span>
        </div>
    </template>


    <!-- TABLA -->
    <div class="flex-1 min-h-0 flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

        <div class="flex-1 min-h-0 overflow-auto">

            <table class="min-w-full text-sm border-separate border-spacing-0">

                <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">

                    <tr>

                        <th class="text-left px-3 py-3 text-xs font-semibold">
                            Fecha
                        </th>

                        <th class="text-left px-3 py-3 text-xs font-semibold">
                            Descripción
                        </th>

                        <th class="text-left px-3 py-3 text-xs font-semibold">
                            Ámbito
                        </th>

                        <th class="text-right px-3 py-3 text-xs font-semibold">
                            Acciones
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <!-- CARGANDO -->

                    <template x-if="cargando">

                        <tr>

                            <td
                                colspan="4"
                                class="px-3 py-10 text-center text-gris"
                            >

                                <i class="fa-solid fa-spinner fa-spin text-lg"></i>

                                <p class="mt-2">
                                    Cargando feriados...
                                </p>

                            </td>

                        </tr>

                    </template>


                    <!-- SIN DATOS -->

                    <template x-if="!cargando && feriados.length === 0">

                        <tr>

                            <td
                                colspan="4"
                                class="px-3 py-10 text-center text-gris"
                            >

                                <i class="fa-regular fa-calendar-xmark text-2xl"></i>

                                <p class="mt-2 font-medium">
                                    No se encontraron feriados.
                                </p>

                            </td>

                        </tr>

                    </template>


                    <!-- DATOS -->

                    <template
                        x-for="feriado in feriadosPaginados()"
                        :key="feriado.id"
                    >

                        <tr class="border-b border-gray-300 hover:bg-gray-50/70 transition-colors">

                            <!-- FECHA -->

                            <td class="px-3 py-4 border-b border-gray-300">

                                <span
                                    class="font-semibold text-grafito"
                                    x-text="formatearFecha(feriado.fecha)"
                                ></span>

                            </td>


                            <!-- DESCRIPCIÓN -->

                            <td class="px-3 py-4 border-b border-gray-300">

                                <p
                                    class="font-medium text-grafito"
                                    x-text="feriado.descripcion"
                                ></p>

                            </td>


                            <!-- ÁMBITO -->

                            <td class="px-3 py-4 border-b border-gray-300">

                                <span
                                    class="px-2 py-1 rounded-full
                                           bg-azul-petroleo/10
                                           text-azul-petroleo
                                           text-[10px] font-semibold"
                                    x-text="formatearAmbito(feriado.ambito)"
                                ></span>

                            </td>


                            <!-- ACCIONES -->

                            <td class="px-3 py-4 border-b border-gray-300">

                                <div class="flex justify-end gap-2">

                                    <button
                                        @click="abrirEditar(feriado)"
                                        title="Editar"
                                        class="w-8 h-8 rounded-lg
                                               border border-gris-claro
                                               hover:bg-gris-claro transition"
                                    >

                                        <i class="fa-solid fa-pen text-xs"></i>

                                    </button>


                                    <button
                                        @click="eliminar(feriado)"
                                        title="Eliminar"
                                        class="w-8 h-8 rounded-lg
                                               border border-red-200
                                               text-red-600
                                               hover:bg-red-50 transition"
                                    >

                                        <i class="fa-solid fa-trash text-xs"></i>

                                    </button>

                                </div>

                            </td>

                        </tr>

                    </template>

                </tbody>

            </table>

        </div>

    </div>

    <!-- PAGINACIÓN -->
    <div x-show="!error && feriados.length > 0"
        class="shrink-0 bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <p class="text-sm text-slate-700">
            Mostrando <span class="font-medium text-slate-800" x-text="rangoDesde()"></span>
            - <span class="font-medium text-slate-800" x-text="rangoHasta()"></span>
            de <span class="font-medium text-slate-800" x-text="feriados.length"></span> registros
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


    <!-- MODAL -->
    <div
        x-show="modalAbierto"
        x-cloak
        @keydown.escape.window="if (modalAbierto) cerrarModal()"
        class="fixed inset-0 z-50 bg-black/40
               flex items-center justify-center p-4"
    >

        <div
            class="bg-white rounded-xl shadow-xl
                   w-full max-w-md"
        >

            <!-- CABECERA MODAL -->

            <div
                class="p-5 border-b border-gris-claro
                       flex items-center justify-between"
            >

                <div>

                    <h2 class="font-bold text-grafito">

                        <span
                            x-text="modoEdicion
                                ? 'Editar feriado'
                                : 'Registrar feriado'"
                        ></span>

                    </h2>

                    <p class="text-xs text-gris mt-1">
                        Complete los datos del feriado.
                    </p>

                </div>


                <button @click="cerrarModal()">

                    <i class="fa-solid fa-xmark text-gris"></i>

                </button>

            </div>


            <!-- FORMULARIO -->

            <form
                @submit.prevent="guardar()"
                class="p-5 space-y-4"
            >

                <!-- FECHA -->

                <div>

                    <label
                        class="block text-xs font-medium text-grafito mb-1"
                    >
                        Fecha
                    </label>

                    <input
                        type="date"
                        x-model="form.fecha"
                        required
                        class="w-full border border-gris-claro
                               rounded-lg px-3 py-2 text-sm"
                    >

                </div>


                <!-- DESCRIPCIÓN -->

                <div>

                    <label
                        class="block text-xs font-medium text-grafito mb-1"
                    >
                        Descripción
                    </label>

                    <input
                        type="text"
                        x-model="form.descripcion"
                        required
                        maxlength="255"
                        placeholder="Ej. Día de la Independencia de Bolivia"
                        class="w-full border border-gris-claro
                               rounded-lg px-3 py-2 text-sm"
                    >

                </div>


                <!-- ÁMBITO -->

                <div>

                    <label
                        class="block text-xs font-medium text-grafito mb-1"
                    >
                        Ámbito
                    </label>

                    <select
                        x-model="form.ambito"
                        required
                        class="w-full border border-gris-claro
                               rounded-lg px-3 py-2 text-sm"
                    >

                        <option value="NACIONAL">
                            Nacional
                        </option>

                        <option value="DEPARTAMENTAL">
                            Departamental
                        </option>

                        <option value="INSTITUCIONAL">
                            Institucional
                        </option>

                    </select>

                </div>


                <!-- ERRORES -->

                <template x-if="erroresForm">

                    <div
                        class="p-3 rounded-lg
                               bg-red-50 border border-red-200
                               text-red-700 text-xs
                               whitespace-pre-line"
                        x-text="erroresForm"
                    ></div>

                </template>


                <!-- BOTONES -->

                <div
                    class="flex justify-end gap-2
                           pt-2"
                >

                    <button
                        type="button"
                        @click="cerrarModal()"
                        class="px-4 py-2 rounded-lg
                               border border-gris-claro
                               text-sm text-grafito
                               hover:bg-gris-claro"
                    >
                        Cancelar
                    </button>


                    <button
                        type="submit"
                        :disabled="guardando"
                        class="px-4 py-2 rounded-lg
                               bg-verde-profundo
                               text-white text-sm
                               hover:bg-verde-institucional
                               disabled:opacity-50"
                    >

                        <i
                            class="fa-solid fa-spinner fa-spin mr-1.5"
                            x-show="guardando"
                        ></i>

                        <span
                            x-text="modoEdicion
                                ? 'Guardar cambios'
                                : 'Registrar feriado'"
                        ></span>

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>

function gestionFeriados() {

    return {

        feriados: [],

        ambitos: [
            'NACIONAL',
            'DEPARTAMENTAL',
            'INSTITUCIONAL'
        ],

        anios: [],

        filtros: {
            buscar: '',
            ambito: '',
            anio: ''
        },

        pagina: 1,

        porPagina: 15,

        cargando: true,

        error: '',

        _debounce: null,

        modalAbierto: false,

        _snapshot: null,

        modoEdicion: false,

        guardando: false,

        erroresForm: '',

        form: {
            id: null,
            fecha: '',
            descripcion: '',
            ambito: 'NACIONAL'
        },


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

                if (this.filtros.ambito) {
                    params.set(
                        'ambito',
                        this.filtros.ambito
                    );
                }

                if (this.filtros.anio) {
                    params.set(
                        'anio',
                        this.filtros.anio
                    );
                }


                const url = `/api/admin/feriados?${params.toString()}`;

                const respuesta =
                    await window.apiFetch(url);


                if (!respuesta.ok) {

                    throw new Error(
                        respuesta.data?.message ||
                        'No se pudieron cargar los feriados.'
                    );

                }


                this.feriados =
                    respuesta.data?.data ?? [];


                if (respuesta.data?.ambitos) {

                    this.ambitos =
                        respuesta.data.ambitos;

                }


                this.generarAnios();

            } catch (e) {

                console.error(
                    'ERROR FERiados:',
                    e
                );

                this.error = e.message;

                this.feriados = [];

            } finally {

                this.cargando = false;

            }

        },


        feriadosPaginados() {

            const inicio =
                (this.pagina - 1) * this.porPagina;

            return this.feriados.slice(
                inicio,
                inicio + this.porPagina
            );

        },


        totalPaginas() {

            return Math.max(
                1,
                Math.ceil(
                    this.feriados.length / this.porPagina
                )
            );

        },


        rangoDesde() {

            if (this.feriados.length === 0) {
                return 0;
            }

            return (this.pagina - 1) * this.porPagina + 1;

        },


        rangoHasta() {

            return Math.min(
                this.pagina * this.porPagina,
                this.feriados.length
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
                ambito: '',
                anio: ''
            };

            this.pagina = 1;

            this.cargar();

        },


        generarAnios() {

            const actual =
                new Date().getFullYear();

            const lista = [];

            for (
                let i = actual - 5;
                i <= actual + 5;
                i++
            ) {

                lista.push(i);

            }

            this.anios = lista;

        },


        onFiltroTexto() {

            clearTimeout(this._debounce);

            this._debounce =
                setTimeout(
                    () => this.cargar(),
                    350
                );

        },


        abrirCrear() {

            this.modoEdicion = false;

            this.erroresForm = '';

            this.form = {

                id: null,

                fecha: '',

                descripcion: '',

                ambito: 'NACIONAL'

            };

            this._snapshot = window.snapshotFormulario(this.form);

            this.modalAbierto = true;

        },


        abrirEditar(feriado) {

            this.modoEdicion = true;

            this.erroresForm = '';

            this.form = {

                id: feriado.id,

                fecha: feriado.fecha
                    ? feriado.fecha.substring(0, 10)
                    : '',

                descripcion:
                    feriado.descripcion ?? '',

                ambito:
                    feriado.ambito ?? 'NACIONAL'

            };

            this._snapshot = window.snapshotFormulario(this.form);

            this.modalAbierto = true;

        },


        cerrarModal(forzar = false) {

            if (this.guardando && !forzar) {
                return;
            }

            if (!forzar && !window.confirmarDescartar(this.form, this._snapshot)) {
                return;
            }

            this.modalAbierto = false;

        },


        async guardar() {

            this.guardando = true;

            this.erroresForm = '';

            try {

                const payload = {

                    fecha: this.form.fecha,

                    descripcion:
                        this.form.descripcion,

                    ambito:
                        this.form.ambito

                };


                const url = this.modoEdicion

                    ? `/api/admin/feriados/${this.form.id}`

                    : '/api/admin/feriados';


                const method = this.modoEdicion
                    ? 'PUT'
                    : 'POST';


                const respuesta =
                    await window.apiFetch(
                        url,
                        {
                            method,
                            body: payload
                        }
                    );


                if (!respuesta.ok) {

                    if (respuesta.data?.errors) {

                        this.erroresForm =
                            Object.values(
                                respuesta.data.errors
                            )
                            .flat()
                            .join('\n');

                    }

                    throw new Error(
                        respuesta.data?.message ||
                        'No se pudo guardar el feriado.'
                    );

                }


                window.apiToast(
                    'exito',
                    respuesta.data?.message ||
                    'Feriado guardado correctamente.'
                );


                this.cerrarModal(true);

                await this.cargar();

            } catch (e) {

                if (!this.erroresForm) {

                    window.apiToast(
                        'error',
                        e.message
                    );

                }

            } finally {

                this.guardando = false;

            }

        },


        async eliminar(feriado) {

            const confirmado = window.confirm(
                `¿Está seguro de eliminar el feriado del ${this.formatearFecha(feriado.fecha)}?`
            );


            if (!confirmado) {
                return;
            }


            try {

                const respuesta =
                    await window.apiFetch(
                        `/api/admin/feriados/${feriado.id}`,
                        {
                            method: 'DELETE'
                        }
                    );


                if (!respuesta.ok) {

                    throw new Error(
                        respuesta.data?.message ||
                        'No se pudo eliminar el feriado.'
                    );

                }


                window.apiToast(
                    'exito',
                    respuesta.data?.message ||
                    'Feriado eliminado correctamente.'
                );


                await this.cargar();

            } catch (e) {

                window.apiToast(
                    'error',
                    e.message
                );

            }

        },


        formatearFecha(fecha) {

            if (!fecha) {
                return '';
            }

            const partes =
                fecha.substring(0, 10).split('-');

            if (partes.length !== 3) {
                return fecha;
            }

            return `${partes[2]}/${partes[1]}/${partes[0]}`;

        },


        formatearAmbito(ambito) {

            const nombres = {

                NACIONAL: 'Nacional',

                DEPARTAMENTAL:
                    'Departamental',

                INSTITUCIONAL:
                    'Institucional'

            };

            return nombres[ambito] ?? ambito;

        }

    };

}

</script>

@endsection