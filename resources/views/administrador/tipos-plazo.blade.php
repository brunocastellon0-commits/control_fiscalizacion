@extends('layouts.app')

@section('titulo', 'Tipos de plazo')
@section('subtitulo', 'Administre el catálogo técnico de relojes. Los códigos referenciados no se eliminan; pueden desactivarse.')

@section('contenido')
<div class="p-6 space-y-6" x-data="tiposPlazoAdmin()" x-init="cargar(); cargarSubtipos()" @keydown.escape.window="if (modal) cerrarModal(); if (modalSubtipo) cerrarModalSubtipo()">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Catálogo de tipos de plazo</h2>
                <p class="text-sm text-slate-500 mt-0.5" x-text="`${tipos.length} tipo(s)`"></p>
            </div>
            <div class="flex gap-2">
                <input type="text" x-model="q" @input.debounce.300ms="filtrar()" placeholder="Buscar..." class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <button @click="abrirCrear()" class="bg-[#0F4C3A] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#0B3A2C]"><i class="fa-solid fa-plus mr-1"></i> Nuevo tipo</button>
            </div>
        </div>
        <template x-if="error"><div class="mx-6 mt-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm" x-text="error"></div></template>
        <div class="overflow-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-slate-600"><tr><th class="text-left px-4 py-3">Código</th><th class="text-left px-4 py-3">Nombre</th><th class="text-left px-4 py-3">Estado</th><th class="text-left px-4 py-3">Orden</th><th class="text-left px-4 py-3">Flags</th><th class="text-right px-4 py-3">Acciones</th></tr></thead>
                <tbody>
                    <template x-if="cargando"><tr><td colspan="6" class="px-4 py-6 text-slate-500">Cargando...</td></tr></template>
                    <template x-if="!cargando && tiposFiltrados.length===0"><tr><td colspan="6" class="px-4 py-6 text-slate-500">Sin tipos de plazo.</td></tr></template>
                    <template x-for="t in tiposFiltrados" :key="t.id">
                        <tr class="border-t border-gray-100">
                            <td class="px-4 py-3 font-mono text-xs" x-text="t.codigo"></td>
                            <td class="px-4 py-3" x-text="t.nombre"></td>
                            <td class="px-4 py-3 text-slate-500" x-text="t.estado ? t.estado.codigo : '— (sin cambio)'"></td>
                            <td class="px-4 py-3 text-slate-500" x-text="t.orden"></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs mr-1" :class="t.activo?'bg-green-100 text-green-700':'bg-gray-100 text-gray-600'" x-text="t.activo?'Activo':'Inactivo'"></span>
                                <span x-show="t.referenciado" class="inline-flex px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-700">Referenciado</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button @click="abrirEditar(t)" class="text-verde-profundo px-2" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                <button @click="eliminar(t)" class="text-red-600 px-2" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Subtipos de plazo y naturaleza del expediente</h2>
                <p class="text-sm text-slate-500 mt-0.5">Las opciones del selector de área al abrir una causa y los subtipos de los parámetros de plazo se leen de este catálogo.</p>
            </div>
            <div class="flex gap-2">
                <input type="text" x-model="qSubtipo" placeholder="Buscar..." class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <button @click="abrirSubtipoCrear()" class="bg-[#0F4C3A] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#0B3A2C]"><i class="fa-solid fa-plus mr-1"></i> Nuevo subtipo</button>
            </div>
        </div>
        <div class="overflow-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-slate-600"><tr><th class="text-left px-4 py-3">Código</th><th class="text-left px-4 py-3">Tipo de plazo</th><th class="text-left px-4 py-3">Nombre</th><th class="text-left px-4 py-3">Orden</th><th class="text-left px-4 py-3">Flags</th><th class="text-right px-4 py-3">Acciones</th></tr></thead>
                <tbody>
                    <template x-if="cargandoSubtipos"><tr><td colspan="6" class="px-4 py-6 text-slate-500">Cargando...</td></tr></template>
                    <template x-if="!cargandoSubtipos && subtiposFiltrados.length===0"><tr><td colspan="6" class="px-4 py-6 text-slate-500">Sin subtipos de plazo.</td></tr></template>
                    <template x-for="s in subtiposFiltrados" :key="s.id">
                        <tr class="border-t border-gray-100">
                            <td class="px-4 py-3 font-mono text-xs" x-text="s.codigo"></td>
                            <td class="px-4 py-3" x-text="s.tipo_plazo_nombre || s.tipo_plazo"></td>
                            <td class="px-4 py-3" x-text="s.nombre"></td>
                            <td class="px-4 py-3 text-slate-500" x-text="s.orden"></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs mr-1" :class="s.activo?'bg-green-100 text-green-700':'bg-gray-100 text-gray-600'" x-text="s.activo?'Activo':'Inactivo'"></span>
                                <span x-show="s.es_naturaleza_expediente" class="inline-flex px-2 py-0.5 rounded-full text-xs mr-1 bg-blue-100 text-blue-700">Naturaleza de expediente</span>
                                <span x-show="s.referenciado" class="inline-flex px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-700">Referenciado</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button @click="abrirSubtipoEditar(s)" class="text-verde-profundo px-2" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                <button @click="eliminarSubtipo(s)" class="text-red-600 px-2" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6">
            <h3 class="text-lg font-bold mb-4" x-text="form.id ? 'Editar tipo de plazo' : 'Nuevo tipo de plazo'"></h3>
            <form @submit.prevent="guardar()" class="space-y-3">
                <div><label class="block text-xs font-medium mb-1">Código técnico *</label><input x-model="form.codigo" required :disabled="!!form.id" class="w-full border rounded-lg px-3 py-2 text-sm font-mono" placeholder="EJECUCION"><p class="text-xs text-slate-500 mt-1">No se puede modificar después de crear el tipo.</p></div>
                <div><label class="block text-xs font-medium mb-1">Nombre *</label><input x-model="form.nombre" required class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-medium mb-1">Estado que abre</label><select x-model="form.estado_id" class="w-full border rounded-lg px-3 py-2 text-sm"><option value="">(Ninguno)</option><template x-for="e in estados" :key="e.id"><option :value="String(e.id)" x-text="`${e.codigo} - ${e.nombre}`"></option></template></select></div>
                <div><label class="block text-xs font-medium mb-1">Orden</label><input type="number" min="0" x-model="form.orden" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-medium mb-1">Descripción</label><textarea x-model="form.descripcion" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm"></textarea></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.activo"> Disponible para nuevas configuraciones</label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="cerrarModal()" class="px-4 py-2 rounded-lg border text-sm">Cancelar</button><button type="submit" :disabled="guardando" class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm disabled:opacity-60">Guardar</button></div>
            </form>
        </div>
    </div>

    <div x-show="modalSubtipo" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6">
            <h3 class="text-lg font-bold mb-4" x-text="formSubtipo.id ? 'Editar subtipo de plazo' : 'Nuevo subtipo de plazo'"></h3>
            <form @submit.prevent="guardarSubtipo()" class="space-y-3">
                <div><label class="block text-xs font-medium mb-1">Código técnico *</label><input x-model="formSubtipo.codigo" required :disabled="!!formSubtipo.id" class="w-full border rounded-lg px-3 py-2 text-sm font-mono" placeholder="JURISDICCIONAL"><p class="text-xs text-slate-500 mt-1">No se puede modificar después de crear el subtipo.</p></div>
                <div><label class="block text-xs font-medium mb-1">Tipo de plazo *</label><select x-model="formSubtipo.tipo_plazo" required :disabled="!!formSubtipo.id" class="w-full border rounded-lg px-3 py-2 text-sm"><template x-for="t in tiposPlazo" :key="t.codigo"><option :value="t.codigo" x-text="t.nombre"></option></template></select></div>
                <div><label class="block text-xs font-medium mb-1">Nombre *</label><input x-model="formSubtipo.nombre" required class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-medium mb-1">Orden</label><input type="number" min="0" x-model="formSubtipo.orden" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-medium mb-1">Descripción</label><textarea x-model="formSubtipo.descripcion" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm"></textarea></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="formSubtipo.es_naturaleza_expediente"> Disponible como naturaleza al abrir un expediente</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="formSubtipo.activo"> Disponible para nuevas configuraciones</label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="cerrarModalSubtipo()" class="px-4 py-2 rounded-lg border text-sm">Cancelar</button><button type="submit" :disabled="guardandoSubtipo" class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm disabled:opacity-60">Guardar</button></div>
            </form>
        </div>
    </div>
</div>
<script>
function tiposPlazoAdmin(){
    return {
        tipos:[], estados:[], cargando:false, error:null, modal:false, guardando:false, _snapshot:null, q:'',
        form:{id:null,codigo:'',nombre:'',estado_id:'',descripcion:'',activo:true,orden:0},
        subtipos:[], tiposPlazo:[], cargandoSubtipos:false, modalSubtipo:false, guardandoSubtipo:false, _snapshotSubtipo:null, qSubtipo:'',
        formSubtipo:{id:null,codigo:'',tipo_plazo:'',nombre:'',descripcion:'',activo:true,es_naturaleza_expediente:false,orden:0},
        get tiposFiltrados(){ const q=this.q.trim().toLowerCase(); return !q ? this.tipos : this.tipos.filter(t => `${t.codigo} ${t.nombre}`.toLowerCase().includes(q)); },
        get subtiposFiltrados(){ const q=this.qSubtipo.trim().toLowerCase(); return !q ? this.subtipos : this.subtipos.filter(s => `${s.codigo} ${s.nombre} ${s.tipo_plazo}`.toLowerCase().includes(q)); },
        async cargar(){
            this.cargando=true; this.error=null;
            try{
                const {ok,data}=await window.apiFetch('/api/admin/catalogo-tipos-plazo');
                if(!ok) throw new Error(data?.message||'Error');
                this.tipos=data.data||[]; this.estados=data.estados||[];
            } catch(e){ this.error=e.message; } finally { this.cargando=false; }
        },
        filtrar(){},
        abrirCrear(){ this.error=null; this.form={id:null,codigo:'',nombre:'',estado_id:'',descripcion:'',activo:true,orden:this.tipos.length+1}; this._snapshot=window.snapshotFormulario(this.form); this.modal=true; },
        abrirEditar(t){ this.error=null; this.form={id:t.id,codigo:t.codigo,nombre:t.nombre,estado_id:t.estado_id?String(t.estado_id):'',descripcion:t.descripcion||'',activo:!!t.activo,orden:t.orden}; this._snapshot=window.snapshotFormulario(this.form); this.modal=true; },
        cerrarModal(forzar=false){ if(this.guardando && !forzar) return; if(!forzar && !window.confirmarDescartar(this.form, this._snapshot)) return; this.modal=false; this.error=null; },
        async guardar(){
            this.error=null; this.guardando=true;
            try{
                const body={...this.form, estado_id:this.form.estado_id===''?null:Number(this.form.estado_id)};
                const url=this.form.id?`/api/admin/catalogo-tipos-plazo/${this.form.id}`:'/api/admin/catalogo-tipos-plazo';
                const {ok,data}=await window.apiFetch(url,{method:this.form.id?'PUT':'POST',body});
                if(!ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'Error');
                this._snapshot=window.snapshotFormulario(this.form);
                this.modal=false;
                if(window.apiToast) window.apiToast('exito', data.message||'Guardado');
                await this.cargar();
            } catch(e){ this.error=e.message; } finally { this.guardando=false; }
        },
        async eliminar(t){
            if(!confirm(`¿Eliminar ${t.codigo}?`)) return;
            try{
                const {ok,data}=await window.apiFetch(`/api/admin/catalogo-tipos-plazo/${t.id}`,{method:'DELETE'});
                if(!ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'Error');
                if(window.apiToast) window.apiToast('exito', data.message||'Listo');
                await this.cargar();
            } catch(e){ this.error=e.message; }
        },
        async cargarSubtipos(){
            this.cargandoSubtipos=true; this.error=null;
            try{
                const {ok,data}=await window.apiFetch('/api/admin/catalogo-subtipos-plazo');
                if(!ok) throw new Error(data?.message||'Error');
                this.subtipos=data.data||[]; this.tiposPlazo=data.tipos_plazo||[];
            } catch(e){ this.error=e.message; } finally { this.cargandoSubtipos=false; }
        },
        abrirSubtipoCrear(){ this.error=null; this.formSubtipo={id:null,codigo:'',tipo_plazo:this.tiposPlazo[0]?.codigo||'',nombre:'',descripcion:'',activo:true,es_naturaleza_expediente:false,orden:this.subtipos.length+1}; this._snapshotSubtipo=window.snapshotFormulario(this.formSubtipo); this.modalSubtipo=true; },
        abrirSubtipoEditar(s){ this.error=null; this.formSubtipo={id:s.id,codigo:s.codigo,tipo_plazo:s.tipo_plazo,nombre:s.nombre,descripcion:s.descripcion||'',activo:!!s.activo,es_naturaleza_expediente:!!s.es_naturaleza_expediente,orden:s.orden}; this._snapshotSubtipo=window.snapshotFormulario(this.formSubtipo); this.modalSubtipo=true; },
        cerrarModalSubtipo(forzar=false){ if(this.guardandoSubtipo && !forzar) return; if(!forzar && !window.confirmarDescartar(this.formSubtipo, this._snapshotSubtipo)) return; this.modalSubtipo=false; this.error=null; },
        async guardarSubtipo(){
            this.error=null; this.guardandoSubtipo=true;
            try{
                const url=this.formSubtipo.id?`/api/admin/catalogo-subtipos-plazo/${this.formSubtipo.id}`:'/api/admin/catalogo-subtipos-plazo';
                const {ok,data}=await window.apiFetch(url,{method:this.formSubtipo.id?'PUT':'POST',body:this.formSubtipo});
                if(!ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'Error');
                this._snapshotSubtipo=window.snapshotFormulario(this.formSubtipo);
                this.modalSubtipo=false;
                if(window.apiToast) window.apiToast('exito', data.message||'Guardado');
                await this.cargarSubtipos();
            } catch(e){ this.error=e.message; } finally { this.guardandoSubtipo=false; }
        },
        async eliminarSubtipo(s){
            if(!confirm(`¿Eliminar ${s.codigo}?`)) return;
            try{
                const {ok,data}=await window.apiFetch(`/api/admin/catalogo-subtipos-plazo/${s.id}`,{method:'DELETE'});
                if(!ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'Error');
                if(window.apiToast) window.apiToast('exito', data.message||'Listo');
                await this.cargarSubtipos();
            } catch(e){ this.error=e.message; }
        },
    }
}
</script>
@endsection
