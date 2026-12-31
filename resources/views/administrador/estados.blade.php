@extends('layouts.app')

@section('titulo', 'Estados del expediente')
@section('subtitulo', 'Administre el catálogo de estados y su jerarquía. Los estados críticos o referenciados no se pueden desactivar ni eliminar.')

@section('contenido')
<div class="p-6" x-data="estadosAdmin()" x-init="cargar()">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Catálogo de estados</h2>
                <p class="text-sm text-slate-500 mt-0.5" x-text="`${estados.length} estado(s)`"></p>
            </div>
            <div class="flex gap-2">
                <input type="text" x-model="q" @input.debounce.300ms="cargar()" placeholder="Buscar..." class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <button @click="abrirCrear()" class="bg-[#0F4C3A] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#0B3A2C]"><i class="fa-solid fa-plus mr-1"></i> Nuevo estado</button>
            </div>
        </div>
        <template x-if="error"><div class="mx-6 mt-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm" x-text="error"></div></template>
        <div class="overflow-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-slate-600"><tr><th class="text-left px-4 py-3">Código</th><th class="text-left px-4 py-3">Nombre</th><th class="text-left px-4 py-3">Padre</th><th class="text-left px-4 py-3">Flags</th><th class="text-right px-4 py-3">Acciones</th></tr></thead>
                <tbody>
                    <template x-if="cargando"><tr><td colspan="5" class="px-4 py-6 text-slate-500">Cargando...</td></tr></template>
                    <template x-if="!cargando && estados.length===0"><tr><td colspan="5" class="px-4 py-6 text-slate-500">Sin estados.</td></tr></template>
                    <template x-for="e in estados" :key="e.id">
                        <tr class="border-t border-gray-100">
                            <td class="px-4 py-3 font-mono text-xs" x-text="e.codigo"></td>
                            <td class="px-4 py-3" x-text="e.nombre"></td>
                            <td class="px-4 py-3 text-slate-500" x-text="e.padre ? e.padre.codigo : '-' "></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs mr-1" :class="e.activo?'bg-green-100 text-green-700':'bg-gray-100 text-gray-600'" x-text="e.activo?'Activo':'Inactivo'"></span>
                                <span x-show="e.es_final" class="inline-flex px-2 py-0.5 rounded-full text-xs mr-1 bg-slate-100 text-slate-700">Final</span>
                                <span x-show="e.es_critico" class="inline-flex px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-700">Crítico</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button @click="abrirEditar(e)" class="text-verde-profundo px-2" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                <button @click="eliminar(e)" class="text-red-600 px-2" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" @keydown.escape.window="if (modal) cerrarModal()">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6">
            <h3 class="text-lg font-bold mb-4" x-text="form.id ? 'Editar estado' : 'Nuevo estado'"></h3>
            <form @submit.prevent="guardar()" class="space-y-3">
                <div><label class="block text-xs font-medium mb-1">Código *</label><input x-model="form.codigo" required class="w-full border rounded-lg px-3 py-2 text-sm font-mono" placeholder="EN_EVALUACION"></div>
                <div><label class="block text-xs font-medium mb-1">Nombre *</label><input x-model="form.nombre" required class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-medium mb-1">Estado padre</label><select x-model="form.estado_padre_id" class="w-full border rounded-lg px-3 py-2 text-sm"><option value="">(Sin padre)</option><template x-for="p in padres" :key="p.id"><option :value="String(p.id)" x-text="`${p.codigo} - ${p.nombre}`"></option></template></select></div>
                <div class="flex gap-4 text-sm"><label class="flex items-center gap-2"><input type="checkbox" x-model="form.activo"> Activo</label><label class="flex items-center gap-2"><input type="checkbox" x-model="form.es_final"> Estado final</label><label class="flex items-center gap-2"><input type="checkbox" x-model="form.es_critico"> Crítico</label></div>
                <p class="text-xs text-slate-500">Los estados críticos o referenciados no se pueden desactivar ni eliminar.</p>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="cerrarModal()" class="px-4 py-2 rounded-lg border text-sm">Cancelar</button><button type="submit" :disabled="guardando" class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm disabled:opacity-60">Guardar</button></div>
            </form>
        </div>
    </div>
</div>
<script>
function estadosAdmin(){
    return {
        estados:[], padres:[], cargando:false, error:null, modal:false, guardando:false, _snapshot:null, q:'',
        form:{id:null,codigo:'',nombre:'',estado_padre_id:'',activo:true,es_final:false,es_critico:false},
        mensajeError(data){ return Object.values(data?.errors||{}).flat()[0]||data?.message||'Error al procesar la solicitud.'; },
        async cargar(){ this.cargando=true; this.error=null; try{ const url='/api/admin/catalogo-estados'+(this.q?`?buscar=${encodeURIComponent(this.q)}`:''); const {ok,data}=await window.apiFetch(url); if(!ok) throw new Error(this.mensajeError(data)); this.estados=data.data||[]; this.padres=data.padres||[]; } catch(e){ this.error=e.message; } finally { this.cargando=false; } },
        abrirCrear(){ this.error=null; this.form={id:null,codigo:'',nombre:'',estado_padre_id:'',activo:true,es_final:false,es_critico:false}; this._snapshot=window.snapshotFormulario(this.form); this.modal=true; },
        abrirEditar(e){ this.error=null; this.form={id:e.id,codigo:e.codigo,nombre:e.nombre,estado_padre_id:e.estado_padre_id?String(e.estado_padre_id):'',activo:!!e.activo,es_final:!!e.es_final,es_critico:!!e.es_critico}; this._snapshot=window.snapshotFormulario(this.form); this.modal=true; },
        cerrarModal(forzar=false){ if(this.guardando && !forzar) return; if(!forzar && !window.confirmarDescartar(this.form, this._snapshot)) return; this.modal=false; this.error=null; },
        async guardar(){ this.error=null; this.guardando=true; try{ const body={...this.form, estado_padre_id:this.form.estado_padre_id===''?null:Number(this.form.estado_padre_id)}; const url=this.form.id?`/api/admin/catalogo-estados/${this.form.id}`:'/api/admin/catalogo-estados'; const {ok,data}=await window.apiFetch(url,{method:this.form.id?'PUT':'POST', body}); if(!ok) throw new Error(this.mensajeError(data)); this._snapshot=window.snapshotFormulario(this.form); this.modal=false; if(window.apiToast) window.apiToast('exito', data.message||'Guardado'); await this.cargar(); } catch(e){ this.error=e.message; } finally { this.guardando=false; } },
        async eliminar(e){ if(!confirm(`¿Eliminar ${e.codigo}?`)) return; try{ const {ok,data}=await window.apiFetch(`/api/admin/catalogo-estados/${e.id}`,{method:'DELETE'}); if(!ok) throw new Error(this.mensajeError(data)); if(window.apiToast) window.apiToast('exito', data.message||'Listo'); await this.cargar(); } catch(err){ this.error=err.message; } },
    }
}
</script>
@endsection
