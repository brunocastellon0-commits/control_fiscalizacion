@extends('layouts.app')

@section('titulo', 'Tipos de actuado')
@section('subtitulo', 'Parametrice los tipos de actuado, su flujo (origen/destino), roles habilitados y plazos.')
@section('acciones')
    <button type="button" @click="$dispatch('nuevo-actuado')"
        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C] transition whitespace-nowrap">
        <i class="fa-solid fa-plus"></i> Nuevo tipo
    </button>
@endsection

@section('contenido')
<div class="p-6 flex flex-col gap-3 lg:h-[calc(100dvh-7.75rem)]"
    x-data="gestionCatalogoActuados()" x-init="cargar()" @nuevo-actuado.window="abrirCrear()">

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 shrink-0">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <h2 class="text-base font-bold text-slate-800 whitespace-nowrap">Filtros</h2>
            <div class="flex flex-col sm:flex-row sm:flex-wrap lg:flex-nowrap items-stretch sm:items-center gap-2 w-full lg:w-auto lg:ml-auto">
                <div class="relative sm:w-56">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text" x-model="filtros.buscar" @input.debounce.400ms="cargar()" placeholder="Buscar código o nombre..."
                        class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm">
                </div>
                <select x-model="filtros.fase" @change="cargar()" class="sm:w-40 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">Todas las fases</option>
                    <template x-for="f in fases" :key="f"><option :value="f" x-text="f"></option></template>
                </select>
                <select x-model="filtros.rol_id" @change="cargar()" class="sm:w-44 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">Todos los roles</option>
                    <template x-for="r in roles" :key="r.id"><option :value="r.id" x-text="r.nombre"></option></template>
                </select>
                <select x-model="filtros.activo" @change="cargar()" class="sm:w-36 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">Todos</option>
                    <option value="1">Activos</option>
                    <option value="0">Inactivos</option>
                </select>
                <button type="button" @click="limpiarFiltros()" class="px-3 py-2 rounded-lg text-sm text-slate-600 hover:bg-gray-100">Limpiar</button>
            </div>
        </div>
    </div>

    <template x-if="error">
        <div class="shrink-0 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
            <i class="fa-solid fa-circle-exclamation mr-2"></i><span x-text="error"></span>
        </div>
    </template>

    <div class="flex-1 min-h-0 flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="flex-1 min-h-0 overflow-auto">
            <table class="min-w-full text-sm border-separate border-spacing-0">
                <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">
                    <tr>
                        <th class="text-left px-3 py-3 font-semibold">Orden</th>
                        <th class="text-left px-3 py-3 font-semibold">Código / Nombre</th>
                        <th class="text-left px-3 py-3 font-semibold">Fase</th>
                        <th class="text-left px-3 py-3 font-semibold">Origen → Destino</th>
                        <th class="text-left px-3 py-3 font-semibold">Plazos</th>
                        <th class="text-left px-3 py-3 font-semibold">Roles habilitados</th>
                        <th class="text-center px-3 py-3 font-semibold">Estado</th>
                        <th class="text-right px-3 py-3 font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="cargando">
                        <tr><td colspan="8" class="px-3 py-8 text-center text-gray-500"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Cargando...</td></tr>
                    </template>
                    <template x-if="!cargando && actuados.length === 0">
                        <tr><td colspan="8" class="px-3 py-8 text-center text-gray-500">No hay tipos de actuado con los filtros seleccionados.</td></tr>
                    </template>
                    <template x-for="a in paginados()" :key="a.id">
                        <tr class="border-b border-gray-200 hover:bg-gray-50/70">
                            <td class="px-3 py-3 border-b border-gray-200 text-gray-600" x-text="a.orden"></td>
                            <td class="px-3 py-3 border-b border-gray-200">
                                <div class="font-medium text-slate-800" x-text="a.nombre"></div>
                                <div class="text-xs text-gray-500 font-mono" x-text="a.codigo"></div>
                                <div class="flex gap-1 mt-1">
                                    <span x-show="a.es_automatico" class="px-1.5 py-0.5 rounded text-[10px] bg-amber-100 text-amber-800">Automático</span>
                                    <span x-show="a.protegido" class="px-1.5 py-0.5 rounded text-[10px] bg-slate-100 text-slate-700">Sistema</span>
                                    <span x-show="a.requiere_adjunto" class="px-1.5 py-0.5 rounded text-[10px] bg-blue-100 text-blue-700">Requiere adjunto</span>
                                </div>
                            </td>
                            <td class="px-3 py-3 border-b border-gray-200 text-gray-700" x-text="a.fase"></td>
                            <td class="px-3 py-3 border-b border-gray-200 text-gray-700">
                                <span x-text="a.estado_origen ? a.estado_origen.codigo : 'Cualquiera'"></span>
                                <i class="fa-solid fa-arrow-right mx-1 text-gray-400 text-xs"></i>
                                <span x-text="a.estado_destino ? a.estado_destino.codigo : 'Sin cambio'"></span>
                            </td>
                            <td class="px-3 py-3 border-b border-gray-200 text-xs text-gray-700">
                                <div><span class="text-gray-400">Abre:</span> <span x-text="nombreTipoPlazo(a.abre_tipo_plazo)"></span></div>
                                <div><span class="text-gray-400">Cierra:</span> <span x-text="(a.cierra_tipos_plazo||[]).length ? a.cierra_tipos_plazo.map(c => nombreTipoPlazo(c)).join(', ') : '-' "></span></div>
                            </td>
                            <td class="px-3 py-3 border-b border-gray-200 text-xs text-gray-700">
                                <template x-if="!a.roles_asignados || a.roles_asignados.length===0"><span class="text-gray-400">-</span></template>
                                <template x-for="ra in (a.roles_asignados||[])" :key="ra.id+'-'+(ra.reglamento_id||'n')">
                                    <div class="mb-0.5"><span class="font-medium" x-text="ra.codigo"></span><span class="text-gray-400" x-text="ra.reglamento_id ? ' (regl. #'+ra.reglamento_id+')' : ' (cualquier acuerdo)'"></span></div>
                                </template>
                            </td>
                            <td class="px-3 py-3 border-b border-gray-200 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                    :class="a.activo ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'"
                                    x-text="a.activo ? 'Activo' : 'Inactivo'"></span>
                            </td>
                            <td class="px-3 py-3 border-b border-gray-200 text-right whitespace-nowrap">
                                <button @click="abrirEditar(a)" :disabled="a.protegido"
                                    :class="a.protegido ? 'text-gray-300 cursor-not-allowed' : 'text-[#0F4C3A] hover:text-[#1E7A52]'"
                                    class="px-2 py-1" :title="a.protegido ? 'Tipo de sistema: no editable' : 'Editar'">
                                    <i class="fa-solid" :class="a.protegido ? 'fa-lock' : 'fa-pen-to-square'"></i>
                                </button>
                                <button x-show="a.activo && !a.protegido" @click="desactivar(a)" class="text-red-600 hover:text-red-800 px-2 py-1" title="Desactivar">
                                    <i class="fa-solid fa-ban"></i>
                                </button>
                                <button x-show="!a.activo && !a.protegido" @click="reactivar(a)" class="text-[#0F4C3A] hover:text-[#1E7A52] px-2 py-1" title="Reactivar">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="!error && actuados.length > 0" class="shrink-0 bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 flex items-center justify-between gap-2">
        <p class="text-sm text-slate-700">Mostrando <span class="font-medium" x-text="rangoDesde()"></span>-<span class="font-medium" x-text="rangoHasta()"></span> de <span class="font-medium" x-text="actuados.length"></span></p>
        <div class="flex items-center gap-1.5">
            <button type="button" @click="cambiarPagina(pagina-1)" :disabled="pagina<=1" class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 disabled:opacity-40"><i class="fa-solid fa-chevron-left text-xs"></i></button>
            <span class="text-sm text-slate-600 px-2" x-text="pagina + ' / ' + totalPaginas()"></span>
            <button type="button" @click="cambiarPagina(pagina+1)" :disabled="pagina>=totalPaginas()" class="w-9 h-9 rounded-lg bg-gray-100 text-slate-600 disabled:opacity-40"><i class="fa-solid fa-chevron-right text-xs"></i></button>
        </div>
    </div>
    <!-- MODAL -->
    <div x-show="modalAbierto" x-cloak @keydown.escape.window="if (modalAbierto) cerrarModal()">
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-3xl p-6 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-slate-800" x-text="editando ? 'Editar tipo de actuado' : 'Nuevo tipo de actuado'"></h2>
                    <button @click="cerrarModal()" class="text-gray-500 hover:text-slate-800"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <template x-if="editando && editando.protegido">
                    <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-3 text-sm">
                        <i class="fa-solid fa-lock mr-2"></i>Tipo de sistema: visible pero no editable.
                    </div>
                </template>
                <form @submit.prevent="guardar()" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Código <span class="text-red-600">*</span></label>
                            <input type="text" x-model="formulario.codigo" :disabled="!!editando" maxlength="60" required
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono disabled:bg-gray-100" placeholder="ACT_MI_ACTUADO">
                            <p class="text-[11px] text-gray-500 mt-1">Mayúsculas, números y guion bajo. No se cambia luego.</p>
                            <p x-show="errores.codigo" class="text-xs text-red-600 mt-1" x-text="errores.codigo"></p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nombre <span class="text-red-600">*</span></label>
                            <input type="text" x-model="formulario.nombre" :disabled="bloqueado()" maxlength="150" required
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100">
                            <p x-show="errores.nombre" class="text-xs text-red-600 mt-1" x-text="errores.nombre"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Fase <span class="text-red-600">*</span></label>
                            <select x-model="formulario.fase" :disabled="bloqueado()" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100">
                                <template x-for="f in fases" :key="f"><option :value="f" x-text="f"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Orden (paso)</label>
                            <input type="number" min="0" max="65535" x-model.number="formulario.orden" :disabled="bloqueado()"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Estado origen</label>
                            <select x-model="formulario.estado_origen_id" :disabled="bloqueado() || bloqueadoFlujo()" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100">
                                <option value="">Cualquiera</option>
                                <template x-for="e in estados" :key="e.id"><option :value="e.id" x-text="e.codigo + ' - ' + e.nombre"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Estado destino</label>
                            <select x-model="formulario.estado_destino_id" :disabled="bloqueado() || bloqueadoFlujo()" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100">
                                <option value="">Sin cambio</option>
                                <template x-for="e in estados" :key="e.id"><option :value="e.id" x-text="e.codigo + ' - ' + e.nombre"></option></template>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Abre plazo</label>
                            <select x-model="formulario.abre_tipo_plazo" :disabled="bloqueado() || bloqueadoFlujo()" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100">
                                <option value="">No abre plazo</option>
                                <template x-for="t in tiposPlazo" :key="t.codigo"><option :value="t.codigo" x-text="t.nombre"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Cierra plazos (puede elegir varios)</label>
                            <div class="border border-gray-300 rounded-lg px-3 py-2 text-sm max-h-28 overflow-auto bg-white" :class="(bloqueado()||bloqueadoFlujo()) ? 'bg-gray-100 opacity-70' : ''">
                                <template x-for="t in tiposPlazo" :key="t.codigo">
                                    <label class="flex items-center gap-2 py-0.5">
                                        <input type="checkbox" :value="t.codigo" x-model="formulario.cierra_tipos_plazo" :disabled="bloqueado() || bloqueadoFlujo()" class="rounded border-gray-300">
                                        <span x-text="t.nombre"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" x-model="formulario.requiere_adjunto" :disabled="bloqueado()" class="rounded border-gray-300"> Requiere adjunto PDF</label>
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" x-model="formulario.es_automatico" :disabled="!!editando" class="rounded border-gray-300"> Automático (solo sistema)</label>
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" x-model="formulario.activo" :disabled="bloqueado()" class="rounded border-gray-300"> Activo</label>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Descripción</label>
                        <textarea x-model="formulario.descripcion" rows="2" :disabled="bloqueado()" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100"></textarea>
                    </div>

                    <div class="border border-gray-200 rounded-lg p-3">
                        <div class="flex items-center justify-between mb-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Roles habilitados (quién puede emitirlo)</p>
                                <p class="text-xs text-gray-500">Reglamento vacío = cualquier acuerdo de ese rol. Sin filas = usa rol legado.</p>
                            </div>
                            <button type="button" @click="agregarRol()" :disabled="bloqueado()" class="text-sm px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50 disabled:opacity-50">Agregar rol</button>
                        </div>
                        <template x-if="formulario.roles_asignados.length === 0">
                            <p class="text-xs text-gray-500">Sin asignaciones específicas.</p>
                        </template>
                        <div class="space-y-2">
                            <template x-for="(ra, idx) in formulario.roles_asignados" :key="idx">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                                    <div class="md:col-span-5">
                                        <select x-model="ra.rol_id" :disabled="bloqueado()" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100">
                                            <option value="">Seleccione rol</option>
                                            <template x-for="r in roles" :key="r.id"><option :value="r.id" x-text="r.codigo + ' - ' + r.nombre"></option></template>
                                        </select>
                                    </div>
                                    <div class="md:col-span-6">
                                        <select x-model="ra.reglamento_id" :disabled="bloqueado()" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm disabled:bg-gray-100">
                                            <option value="">Cualquier acuerdo</option>
                                            <template x-for="rg in reglamentos" :key="rg.id"><option :value="rg.id" x-text="rg.codigo + ' - ' + rg.nombre"></option></template>
                                        </select>
                                    </div>
                                    <div class="md:col-span-1 text-right">
                                        <button type="button" @click="quitarRol(idx)" :disabled="bloqueado()" class="text-red-600 hover:text-red-800 px-2 py-2 disabled:opacity-40"><i class="fa-solid fa-trash"></i></button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <p x-show="errores.roles_asignados" class="text-xs text-red-600 mt-1" x-text="errores.roles_asignados"></p>
                    </div>

                    <template x-if="editando && editando.tiene_emitidos">
                        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2"><i class="fa-solid fa-circle-info mr-1"></i>Este tipo ya fue emitido: no se permite cambiar su flujo/plazos, solo datos descriptivos, orden, adjunto, activo y roles.</p>
                    </template>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="cerrarModal()" class="px-4 py-2 rounded-lg text-sm border border-gray-300 text-slate-700 hover:bg-gray-50">Cancelar</button>
                        <button type="submit" :disabled="guardando || bloqueado()" class="bg-[#0F4C3A] text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-[#0B3A2C] disabled:opacity-60">
                            <i class="fa-solid fa-floppy-disk mr-1.5" x-show="!guardando"></i>
                            <i class="fa-solid fa-spinner fa-spin mr-1.5" x-show="guardando"></i>
                            <span x-text="guardando ? 'Guardando...' : 'Guardar'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
function gestionCatalogoActuados() {
    const formularioVacio = () => ({ codigo:'', nombre:'', fase:'ADMISIBILIDAD', orden:0, estado_origen_id:'', estado_destino_id:'', abre_tipo_plazo:'', cierra_tipos_plazo:[], requiere_adjunto:false, es_automatico:false, activo:true, descripcion:'', roles_asignados:[] });

    return {
        actuados: [],
        reglamentos: [],
        roles: [],
        estados: [],
        fases: [],
        tiposPlazo: [],
        cargando: false,
        guardando: false,
        error: null,
        modalAbierto: false,
        editando: null,
        _snapshot: null,
        errores: {},
        filtros: { buscar: '', reglamento_id: '', fase: '', rol_id: '', activo: '' },
        pagina: 1,
        porPagina: 15,
        formulario: formularioVacio(),
        formVacio: formularioVacio,
        nombreTipoPlazo(codigo) {
            if (!codigo) return '-';
            return this.tiposPlazo.find(t => t.codigo === codigo)?.nombre || codigo;
        },
        async cargar() {
            this.cargando = true; this.error = null; this.pagina = 1;
            try {
                const p = new URLSearchParams();
                if (this.filtros.buscar) p.set('buscar', this.filtros.buscar);
                if (this.filtros.reglamento_id) p.set('reglamento_id', this.filtros.reglamento_id);
                if (this.filtros.fase) p.set('fase', this.filtros.fase);
                if (this.filtros.rol_id) p.set('rol_id', this.filtros.rol_id);
                if (this.filtros.activo !== '') p.set('activo', this.filtros.activo);
                const url = '/api/admin/catalogo-actuados' + (p.toString() ? `?${p}` : '');
                const { ok, data } = await window.apiFetch(url);
                if (!ok) throw new Error(data?.message || 'No se pudieron cargar los tipos de actuado.');
                this.actuados = data.data || [];
                this.reglamentos = data.reglamentos || [];
                this.roles = data.roles || [];
                this.estados = data.estados || [];
                this.fases = data.fases || [];
                this.tiposPlazo = data.tipos_plazo || [];
                if (!this.formulario.fase && this.fases.length) this.formulario.fase = this.fases[0];
            } catch (e) { this.error = e.message; } finally { this.cargando = false; }
        },
        paginados() { const i=(this.pagina-1)*this.porPagina; return this.actuados.slice(i, i+this.porPagina); },
        totalPaginas() { return Math.max(1, Math.ceil(this.actuados.length / this.porPagina)); },
        rangoDesde() { return this.actuados.length === 0 ? 0 : (this.pagina-1)*this.porPagina + 1; },
        rangoHasta() { return Math.min(this.pagina*this.porPagina, this.actuados.length); },
        cambiarPagina(p) { if (p>=1 && p<=this.totalPaginas()) this.pagina=p; },
        limpiarFiltros() { this.filtros = { buscar:'', reglamento_id:'', fase:'', rol_id:'', activo:'' }; this.cargar(); },
        bloqueado() { return !!(this.editando && this.editando.protegido); },
        bloqueadoFlujo() { return !!(this.editando && this.editando.tiene_emitidos); },
        abrirCrear() {
            this.editando = null; this.errores = {}; this.error = null;
            this.formulario = this.formVacio();
            if (this.fases.length) this.formulario.fase = this.fases[0];
            this._snapshot = window.snapshotFormulario(this.formulario);
            this.modalAbierto = true;
        },
        abrirEditar(a) {
            this.editando = a; this.errores = {}; this.error = null;
            this.formulario = {
                codigo: a.codigo, nombre: a.nombre, fase: a.fase || (this.fases[0]||''),
                orden: a.orden ?? 0,
                estado_origen_id: a.estado_origen?.id ?? '',
                estado_destino_id: a.estado_destino?.id ?? '',
                abre_tipo_plazo: a.abre_tipo_plazo || '',
                cierra_tipos_plazo: Array.isArray(a.cierra_tipos_plazo) ? [...a.cierra_tipos_plazo] : [],
                requiere_adjunto: !!a.requiere_adjunto, es_automatico: !!a.es_automatico, activo: !!a.activo,
                descripcion: a.descripcion || '',
                roles_asignados: (a.roles_asignados_completos || a.roles_asignados || []).map(r => ({ rol_id: r.id, reglamento_id: r.reglamento_id ?? '' })),
            };
            this._snapshot = window.snapshotFormulario(this.formulario);
            this.modalAbierto = true;
        },
        cerrarModal(forzar = false) { if (this.guardando && !forzar) return; if (!forzar && !window.confirmarDescartar(this.formulario, this._snapshot)) return; this.modalAbierto = false; this.errores = {}; },
        agregarRol() { this.formulario.roles_asignados.push({ rol_id: '', reglamento_id: '' }); },
        quitarRol(i) { this.formulario.roles_asignados.splice(i,1); },
        payload() {
            return {
                codigo: this.formulario.codigo,
                nombre: this.formulario.nombre,
                fase: this.formulario.fase,
                orden: Number(this.formulario.orden) || 0,
                estado_origen_id: this.formulario.estado_origen_id === '' ? null : Number(this.formulario.estado_origen_id),
                estado_destino_id: this.formulario.estado_destino_id === '' ? null : Number(this.formulario.estado_destino_id),
                abre_tipo_plazo: this.formulario.abre_tipo_plazo || null,
                cierra_tipos_plazo: this.formulario.cierra_tipos_plazo,
                requiere_adjunto: !!this.formulario.requiere_adjunto,
                es_automatico: !!this.formulario.es_automatico,
                activo: !!this.formulario.activo,
                descripcion: this.formulario.descripcion || null,
                roles_asignados: this.formulario.roles_asignados
                    .filter(r => r.rol_id !== '' && r.rol_id !== null)
                    .map(r => ({ rol_id: Number(r.rol_id), reglamento_id: r.reglamento_id === '' ? null : Number(r.reglamento_id) })),
            };
        },
        async guardar() {
            this.guardando = true; this.errores = {};
            try {
                const url = this.editando ? `/api/admin/catalogo-actuados/${this.editando.id}` : '/api/admin/catalogo-actuados';
                const body = this.payload();
                if (this.editando) delete body.codigo; // inmutable
                const { ok, data } = await window.apiFetch(url, { method: this.editando ? 'PUT' : 'POST', body });
                if (!ok) {
                    if (data?.errors) this.errores = Object.fromEntries(Object.entries(data.errors).map(([k,v]) => [k, Array.isArray(v)?v[0]:v]));
                    throw new Error(data?.message || 'No se pudo guardar el tipo de actuado.');
                }
                this._snapshot = window.snapshotFormulario(this.formulario);
                this.modalAbierto = false;
                if (window.apiToast) window.apiToast('exito', data.message || 'Guardado.');
                await this.cargar();
            } catch (e) { this.error = e.message; } finally { this.guardando = false; }
        },
        async desactivar(a) {
            if (!confirm(`¿Desactivar el tipo "${a.nombre}"? No se podrá emitir mientras esté inactivo.`)) return;
            const { ok, data } = await window.apiFetch(`/api/admin/catalogo-actuados/${a.id}`, { method: 'DELETE' });
            if (!ok) { this.error = data?.message || 'No se pudo desactivar.'; return; }
            if (window.apiToast) window.apiToast('exito', data.message || 'Desactivado.');
            await this.cargar();
        },
        async reactivar(a) {
            const { ok, data } = await window.apiFetch(`/api/admin/catalogo-actuados/${a.id}`, { method: 'PUT', body: { activo: true } });
            if (!ok) { this.error = data?.message || 'No se pudo reactivar.'; return; }
            if (window.apiToast) window.apiToast('exito', data.message || 'Reactivado.');
            await this.cargar();
        },
    };
}
</script>
@endsection
