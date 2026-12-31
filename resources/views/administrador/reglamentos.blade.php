@extends('layouts.app')

@section('titulo', 'Reglamentos')
@section('subtitulo', 'Cree y configure reglamentos (22/54/55 y futuras versiones) con plazos, flujo y roles por reglamento.')

@section('contenido')
<div class="p-6 flex flex-col gap-3" x-data="gestionReglamentos()" x-init="cargar()">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-800">Reglamentos normativos</h2>
                <p class="text-sm text-slate-500 mt-1">Flujo recomendado: crear borrador → configurar plazos/requisitos/actuados → cargar PDF → publicar. Las versiones publicadas se congelan; los cambios se hacen con “Nueva versión”.</p>
            </div>
            <button type="button" @click="abrirCrear()"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C] transition whitespace-nowrap">
                <i class="fa-solid fa-plus"></i> Crear reglamento
            </button>
        </div>
        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3"><div class="font-semibold text-slate-700">1. Borrador</div><div class="text-slate-500 mt-1">Define código, versión/fecha de vigencia y rol de sorteo.</div></div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3"><div class="font-semibold text-slate-700">2. Configuración</div><div class="text-slate-500 mt-1">Parametriza plazos por fase/tipo, requisitos y qué rol ejecuta cada actuado (general o específico).</div></div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3"><div class="font-semibold text-slate-700">3. Publicación</div><div class="text-slate-500 mt-1">Sube el PDF normativo y publica para habilitar apertura/sorteo.</div></div>
        </div>
    </div>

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
                        <th class="text-center px-3 py-3 font-semibold">Configuración</th>
                        <th class="text-right px-3 py-3 font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="cargando"><tr><td colspan="7" class="px-3 py-8 text-center text-slate-500"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Cargando...</td></tr></template>
                    <template x-if="!cargando && reglamentos.length===0"><tr><td colspan="7" class="px-3 py-10 text-center text-slate-500"><div class="font-medium text-slate-700">No hay reglamentos registrados.</div><div class="text-xs mt-1">Crea el primero (ej. AC_022_2018, AC_054_2018 o AC_055_2018) como borrador y luego configúralo.</div><button type="button" @click="abrirCrear()" class="mt-3 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C]"><i class="fa-solid fa-plus"></i> Crear reglamento</button></td></tr></template>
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
                            <td class="px-3 py-3 border-b border-gray-200 text-center text-xs text-slate-600">
                                <div x-text="`${r.conteos?.parametros_plazo ?? 0} plazos`"></div>
                                <div x-text="`${r.conteos?.actuados ?? 0} actuados · ${r.conteos?.requisitos ?? 0} requisitos`"></div>
                                <div :class="r.documento ? 'text-green-700' : 'text-amber-700'" x-text="r.documento ? 'PDF cargado' : 'PDF pendiente'"></div>
                            </td>
                            <td class="px-3 py-3 border-b border-gray-200 text-right whitespace-nowrap">
                                <a :href="`/administrador/reglamentos/${r.id}`" class="inline-flex items-center gap-1 text-slate-700 hover:text-verde-profundo px-2 py-1 font-medium" title="Configurar"><i class="fa-solid fa-sliders"></i><span class="hidden xl:inline">Configurar</span></a>
                                <button @click="abrirEditar(r)" class="text-verde-profundo hover:text-verde-institucional px-2 py-1" title="Editar datos"><i class="fa-solid fa-pen-to-square"></i></button>
                                <button x-show="r.documento" @click="descargar(r)" class="text-slate-600 hover:text-slate-900 px-2 py-1" title="Descargar PDF"><i class="fa-solid fa-file-pdf"></i></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="modalAbierto" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" @keydown.escape.window="if (modalAbierto) cerrarModal()">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-3xl p-6 max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-800" x-text="editando ? 'Editar reglamento' : 'Nuevo reglamento (borrador)'"></h2>
                    <p class="text-xs text-slate-500 mt-1" x-show="!editando">Paso <span x-text="paso"></span> de 2. Se crea como borrador; la configuración de plazos/flujo se hace al guardar.</p>
                </div>
                <button @click="cerrarModal()" class="text-slate-500 hover:text-slate-800"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <div x-show="!editando" class="flex items-center gap-2 mb-5 text-xs">
                <div class="px-3 py-1.5 rounded-full" :class="paso===1 ? 'bg-[#0F4C3A] text-white' : 'bg-green-100 text-green-800'">1. Identidad y vigencia</div>
                <div class="h-px flex-1 bg-gray-200"></div>
                <div class="px-3 py-1.5 rounded-full" :class="paso===2 ? 'bg-[#0F4C3A] text-white' : 'bg-gray-100 text-slate-600'">2. Documento normativo</div>
            </div>

            <form @submit.prevent="guardar()" class="space-y-4">
                <div x-show="editando || paso===1" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div><label class="block text-xs font-medium text-slate-700 mb-1">Código *</label><input x-model="formulario.codigo" required maxlength="30" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" :disabled="editando && editando.esta_congelado" placeholder="Ej: AC_022_2018"><p class="text-[11px] text-slate-500 mt-1">Usa el código oficial. La versión diferencia cambios normativos.</p></div>
                        <div class="md:col-span-2"><label class="block text-xs font-medium text-slate-700 mb-1">Nombre *</label><input x-model="formulario.nombre" required maxlength="150" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" placeholder="Nombre del reglamento"></div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div><label class="block text-xs font-medium text-slate-700 mb-1">Versión *</label><input x-model="formulario.version" required maxlength="20" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" :disabled="editando && editando.esta_congelado" placeholder="1.0"></div>
                        <div><label class="block text-xs font-medium text-slate-700 mb-1">Vigente desde *</label><input type="date" x-model="formulario.vigente_desde" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
                        <div><label class="block text-xs font-medium text-slate-700 mb-1">Vigente hasta</label><input type="date" x-model="formulario.vigente_hasta" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><p class="text-[11px] text-slate-500 mt-1">Vacío = indefinido.</p></div>
                        <div><label class="block text-xs font-medium text-slate-700 mb-1">Rol de sorteo</label>
                            <select x-model="formulario.rol_sorteo_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" :disabled="editando && editando.esta_congelado">
                                <option value="">Seleccione...</option>
                                <template x-for="rol in rolesSorteo" :key="rol.id"><option :value="rol.id" x-text="rol.nombre"></option></template>
                            </select>
                            <p class="text-[11px] text-slate-500 mt-1">Quién recibe expedientes sorteados de este reglamento. Obligatorio para publicar.</p>
                        </div>
                    </div>
                </div>

                <div x-show="editando || paso===2" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Documento normativo (PDF, máx. 20 MB)</label>
                        <input type="file" accept="application/pdf,.pdf" @change="formulario.documento = $event.target.files[0]" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" :disabled="editando && editando.esta_congelado">
                        <p class="text-[11px] text-slate-500 mt-1" x-show="editando && editando.esta_congelado">Versión publicada: el PDF no se puede reemplazar (cree una nueva versión).</p>
                        <p class="text-[11px] text-slate-500 mt-1" x-show="!editando || !editando.esta_congelado">Opcional al crear; obligatorio antes de publicar. Se guarda de forma privada con hash SHA-256.</p>
                    </div>
                    <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-3 text-xs">
                        Al guardar se creará un <strong>borrador</strong>. Luego configura los <strong>plazos por fase/tipo</strong>, requisitos y actuados/roles antes de publicar.
                    </div>
                </div>

                <div class="flex justify-between gap-2 pt-2 border-t border-gray-100">
                    <button type="button" x-show="!editando && paso===2" @click="paso=1" class="px-4 py-2 rounded-lg text-sm border border-gray-300 text-slate-700 hover:bg-gray-50">Atrás</button>
                    <div class="flex gap-2 ml-auto">
                        <button type="button" @click="cerrarModal()" class="px-4 py-2 rounded-lg text-sm border border-gray-300 text-slate-700 hover:bg-gray-50">Cancelar</button>
                        <button type="button" x-show="!editando && paso===1" @click="paso=2" class="px-4 py-2 rounded-lg text-sm bg-slate-800 text-white hover:bg-slate-900">Siguiente</button>
                        <button type="submit" x-show="editando || paso===2" :disabled="guardando" class="bg-verde-profundo text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-verde-institucional disabled:opacity-60">
                            <i class="fa-solid fa-floppy-disk mr-1.5" x-show="!guardando"></i><i class="fa-solid fa-spinner fa-spin mr-1.5" x-show="guardando"></i>
                            <span x-text="guardando ? 'Guardando...' : (editando ? 'Guardar cambios' : 'Crear borrador y configurar')"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function gestionReglamentos() {
    return {
        reglamentos: [], rolesSorteo: [], estadosPublicacion: [], cargando: false, guardando: false, error: null,
        modalAbierto: false, editando: null, paso: 1, _snapshot: null,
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
            return { 'BORRADOR':'bg-gray-100 text-gray-700', 'PUBLICADO':'bg-blue-100 text-blue-700', 'VIGENTE':'bg-green-100 text-green-700', 'HISTORICO':'bg-amber-100 text-amber-800' }[r.estado_publicacion] || 'bg-gray-100 text-gray-700';
        },
        abrirCrear(){ this.editando=null; this.error=null; this.paso=1; this.formulario={codigo:'',nombre:'',version:'1.0',vigente_desde:'',vigente_hasta:'',rol_sorteo_id:'',documento:null}; this._snapshot=window.snapshotFormulario(this.formulario); this.modalAbierto=true; },
        abrirEditar(r){ this.editando=r; this.error=null; this.paso=1; this.formulario={codigo:r.codigo,nombre:r.nombre,version:r.version,vigente_desde:r.vigente_desde||'',vigente_hasta:r.vigente_hasta||'',rol_sorteo_id:r.rol_sorteo?.id||'',documento:null}; this._snapshot=window.snapshotFormulario(this.formulario); this.modalAbierto=true; },
        cerrarModal(forzar=false){ if(this.guardando && !forzar) return; if(!forzar && !window.confirmarDescartar(this.formulario, this._snapshot)) return; this.modalAbierto=false; this.error=null; },
        async guardar(){
            if (!this.editando && this.paso === 1) { this.paso = 2; return; }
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
                this._snapshot=window.snapshotFormulario(this.formulario);
                this.modalAbierto=false;
                if(window.apiToast) window.apiToast('exito', data.message || 'Guardado.');
                if (!this.editando && data?.data?.id) { window.location.href = `/administrador/reglamentos/${data.data.id}?tab=plazos`; return; }
                await this.cargar();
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
