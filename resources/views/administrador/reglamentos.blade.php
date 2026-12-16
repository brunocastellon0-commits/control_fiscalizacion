@extends('layouts.app')

@section('titulo', 'Reglamentos')
@section('subtitulo', 'Gestione versiones normativas, vigencia, documento PDF y configuración asociada.')
@section('acciones')
    <button type="button" @click="$dispatch('nuevo-reglamento')"
        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C] transition whitespace-nowrap">
        <i class="fa-solid fa-plus"></i> Nuevo reglamento
    </button>
@endsection

@section('contenido')
<div class="p-6 flex flex-col gap-3" x-data="gestionReglamentos()" x-init="cargar()" @nuevo-reglamento.window="abrirCrear()">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-3 shrink-0">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <h2 class="text-base font-bold text-slate-800 whitespace-nowrap">Filtros</h2>
            <div class="flex flex-col sm:flex-row sm:flex-wrap lg:flex-nowrap items-stretch sm:items-center gap-2 w-full lg:w-auto lg:ml-auto">
                <div class="relative sm:w-72">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text" x-model="filtros.buscar" @input.debounce.400ms="cargar()" placeholder="Buscar por código o nombre..." class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm">
                </div>
                <select x-model="filtros.estado_publicacion" @change="cargar()" class="sm:w-48 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">Todos los estados</option>
                    <template x-for="e in estadosPublicacion" :key="e"><option :value="e" x-text="e"></option></template>
                </select>
                <button type="button" @click="limpiarFiltros()" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-slate-600 hover:bg-gray-100"><i class="fa-solid fa-filter-circle-xmark"></i> Limpiar</button>
            </div>
        </div>
    </div>

    <template x-if="error"><div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm"><i class="fa-solid fa-circle-exclamation mr-2"></i><span x-text="error"></span></div></template>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-auto">
            <table class="min-w-full text-sm border-separate border-spacing-0">
                <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">
                    <tr>
                        <th class="text-left px-3 py-3 font-semibold">Código / Versión</th>
                        <th class="text-left px-3 py-3 font-semibold">Nombre</th>
                        <th class="text-left px-3 py-3 font-semibold">Vigencia</th>
                        <th class="text-left px-3 py-3 font-semibold">Rol sorteo</th>
                        <th class="text-center px-3 py-3 font-semibold">Estado</th>
                        <th class="text-center px-3 py-3 font-semibold">PDF</th>
                        <th class="text-right px-3 py-3 font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="cargando"><tr><td colspan="7" class="px-3 py-8 text-center text-slate-500"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Cargando...</td></tr></template>
                    <template x-if="!cargando && reglamentos.length===0"><tr><td colspan="7" class="px-3 py-8 text-center text-slate-500">No hay reglamentos registrados.</td></tr></template>
                    <template x-for="r in reglamentos" :key="r.id">
                        <tr class="border-b border-gray-200 hover:bg-gray-50/70">
                            <td class="px-3 py-3 border-b border-gray-200"><div class="font-semibold text-slate-800" x-text="r.codigo"></div><div class="text-xs text-slate-500" x-text="`Versión ${r.version}`"></div></td>
                            <td class="px-3 py-3 border-b border-gray-200 text-slate-700" x-text="r.nombre"></td>
                            <td class="px-3 py-3 border-b border-gray-200 text-slate-600 text-xs"><div x-text="`Desde: ${r.vigente_desde || '-'}`"></div><div x-text="`Hasta: ${r.vigente_hasta || 'Indefinido'}`"></div></td>
                            <td class="px-3 py-3 border-b border-gray-200 text-slate-600 text-xs" x-text="r.rol_sorteo ? r.rol_sorteo.nombre : 'Sin definir'"></td>
                            <td class="px-3 py-3 border-b border-gray-200 text-center">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium" :class="badgeEstado(r)" x-text="r.estado_publicacion"></span>
                                <div x-show="r.es_vigente_efectivo" class="text-[10px] text-green-700 mt-1">Vigente efectivo</div>
                            </td>
                            <td class="px-3 py-3 border-b border-gray-200 text-center">
                                <span class="text-xs" :class="r.documento ? 'text-green-700' : 'text-amber-700'" x-text="r.documento ? 'Cargado' : 'Pendiente'"></span>
                            </td>
                            <td class="px-3 py-3 border-b border-gray-200 text-right whitespace-nowrap">
                                <a :href="`/administrador/reglamentos/${r.id}`" class="text-slate-700 hover:text-verde-profundo px-2 py-1" title="Gestionar"><i class="fa-solid fa-gear"></i></a>
                                <button @click="abrirEditar(r)" class="text-verde-profundo hover:text-verde-institucional px-2 py-1" title="Editar"><i class="fa-solid fa-pen-to-square"></i></button>
                                <button x-show="r.documento" @click="descargar(r)" class="text-slate-600 hover:text-slate-900 px-2 py-1" title="Descargar PDF"><i class="fa-solid fa-file-pdf"></i></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div x-show="modalAbierto" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl p-6" @click.outside="cerrarModal()">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-slate-800" x-text="editando ? 'Editar reglamento' : 'Nuevo reglamento (borrador)'"></h2>
                <button @click="cerrarModal()" class="text-slate-500 hover:text-slate-800"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form @submit.prevent="guardar()" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div><label class="block text-xs font-medium text-slate-700 mb-1">Código *</label><input x-model="formulario.codigo" required maxlength="30" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" :disabled="editando && editando.esta_congelado"></div>
                    <div class="md:col-span-2"><label class="block text-xs font-medium text-slate-700 mb-1">Nombre *</label><input x-model="formulario.nombre" required maxlength="150" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div><label class="block text-xs font-medium text-slate-700 mb-1">Versión *</label><input x-model="formulario.version" required maxlength="20" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" :disabled="editando && editando.esta_congelado"></div>
                    <div><label class="block text-xs font-medium text-slate-700 mb-1">Vigente desde *</label><input type="date" x-model="formulario.vigente_desde" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-medium text-slate-700 mb-1">Vigente hasta</label><input type="date" x-model="formulario.vigente_hasta" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><p class="text-[11px] text-slate-500 mt-1">Vacío = indefinido.</p></div>
                    <div><label class="block text-xs font-medium text-slate-700 mb-1">Rol de sorteo</label>
                        <select x-model="formulario.rol_sorteo_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" :disabled="editando && editando.esta_congelado">
                            <option value="">Seleccione...</option>
                            <template x-for="rol in rolesSorteo" :key="rol.id"><option :value="rol.id" x-text="rol.nombre"></option></template>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">Obligatorio para publicar.</p>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Documento normativo (PDF, máx. 20 MB)</label>
                    <input type="file" accept="application/pdf,.pdf" @change="formulario.documento = $event.target.files[0]" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" :disabled="editando && editando.esta_congelado">
                    <p class="text-[11px] text-slate-500 mt-1" x-show="editando && editando.esta_congelado">Versión publicada: el PDF no se puede reemplazar (cree una nueva versión).</p>
                    <p class="text-[11px] text-slate-500 mt-1" x-show="!editando || !editando.esta_congelado">Obligatorio para publicar. Se almacena de forma privada con hash SHA-256.</p>
                </div>
                <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-3 text-xs">
                    El reglamento se crea en <strong>BORRADOR</strong>. Para usarlo en apertura debe publicarse (requiere PDF + rol de sorteo + vigencia). Las versiones publicadas se congelan; los cambios normativos se hacen con “Nueva versión”.
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="cerrarModal()" class="px-4 py-2 rounded-lg text-sm border border-gray-300 text-slate-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" :disabled="guardando" class="bg-verde-profundo text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-verde-institucional disabled:opacity-60">
                        <i class="fa-solid fa-floppy-disk mr-1.5" x-show="!guardando"></i><i class="fa-solid fa-spinner fa-spin mr-1.5" x-show="guardando"></i>
                        <span x-text="guardando ? 'Guardando...' : 'Guardar'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function gestionReglamentos() {
    return {
        reglamentos: [], rolesSorteo: [], estadosPublicacion: [], cargando: false, guardando: false, error: null,
        modalAbierto: false, editando: null,
        filtros: { buscar: '', estado_publicacion: '' },
        formulario: { codigo:'', nombre:'', version:'1.0', vigente_desde:'', vigente_hasta:'', rol_sorteo_id:'', documento:null },
        async cargar() {
            this.cargando = true; this.error = null;
            try {
                const p = new URLSearchParams();
                if (this.filtros.buscar) p.set('buscar', this.filtros.buscar);
                if (this.filtros.estado_publicacion) p.set('estado_publicacion', this.filtros.estado_publicacion);
                const url = '/api/admin/reglamentos' + (p.toString() ? `?${p}` : '');
                const {ok, data} = await window.apiFetch(url);
                if (!ok) throw new Error(data?.message || 'No se pudieron cargar los reglamentos.');
                this.reglamentos = data.data || []; this.rolesSorteo = data.roles_sorteo || []; this.estadosPublicacion = data.estados_publicacion || [];
            } catch (e) { this.error = e.message; } finally { this.cargando = false; }
        },
        limpiarFiltros(){ this.filtros = {buscar:'', estado_publicacion:''}; this.cargar(); },
        badgeEstado(r){
            return {
                'BORRADOR':'bg-gray-100 text-gray-700',
                'PUBLICADO':'bg-blue-100 text-blue-700',
                'VIGENTE':'bg-green-100 text-green-700',
                'HISTORICO':'bg-amber-100 text-amber-800',
            }[r.estado_publicacion] || 'bg-gray-100 text-gray-700';
        },
        abrirCrear(){ this.editando=null; this.error=null; this.formulario={codigo:'',nombre:'',version:'1.0',vigente_desde:'',vigente_hasta:'',rol_sorteo_id:'',documento:null}; this.modalAbierto=true; },
        abrirEditar(r){ this.editando=r; this.error=null; this.formulario={codigo:r.codigo,nombre:r.nombre,version:r.version,vigente_desde:r.vigente_desde||'',vigente_hasta:r.vigente_hasta||'',rol_sorteo_id:r.rol_sorteo?.id||'',documento:null}; this.modalAbierto=true; },
        cerrarModal(){ if(!this.guardando) this.modalAbierto=false; },
        async guardar(){
            this.guardando=true; this.error=null;
            try {
                const fd = new FormData();
                fd.append('codigo', this.formulario.codigo);
                fd.append('nombre', this.formulario.nombre);
                fd.append('version', this.formulario.version);
                fd.append('vigente_desde', this.formulario.vigente_desde);
                if (this.formulario.vigente_hasta) fd.append('vigente_hasta', this.formulario.vigente_hasta);
                if (this.formulario.rol_sorteo_id) fd.append('rol_sorteo_id', this.formulario.rol_sorteo_id);
                if (this.formulario.documento) fd.append('documento', this.formulario.documento);
                const url = this.editando ? `/api/admin/reglamentos/${this.editando.id}` : '/api/admin/reglamentos';
                if (this.editando) fd.append('_method', 'PUT');
                const token = document.querySelector('meta[name="csrf-token"]')?.content;
                const resp = await fetch(url, { method: 'POST', headers: { 'Accept':'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With':'XMLHttpRequest' }, credentials:'same-origin', body: fd });
                const data = await resp.json().catch(()=> ({}));
                if (!resp.ok) throw new Error(data?.message || Object.values(data?.errors||{}).flat()[0] || 'No se pudo guardar.');
                this.modalAbierto=false; if(window.apiToast) window.apiToast('exito', data.message || 'Guardado.'); await this.cargar();
            } catch(e){ this.error=e.message; } finally { this.guardando=false; }
        },
        async descargar(r){
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const resp = await fetch(`/api/admin/reglamentos/${r.id}/documento`, { headers: { 'Accept':'application/pdf', 'X-CSRF-TOKEN': token, 'X-Requested-With':'XMLHttpRequest' }, credentials:'same-origin' });
            if(!resp.ok){ const d=await resp.json().catch(()=>({})); this.error=d.message||'No se pudo descargar.'; return; }
            const blob = await resp.blob(); const a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download=(r.documento?.nombre_original||'reglamento.pdf'); a.click(); URL.revokeObjectURL(a.href);
        }
    }
}
</script>
@endsection
