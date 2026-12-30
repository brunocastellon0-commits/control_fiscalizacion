@extends('layouts.app')

@section('titulo', 'Parámetros de plazo')
@section('subtitulo', 'Gestione plazos reglamentarios (días hábiles) y fechas límite derivadas de MPA aprobado, por versión de reglamento.')

@section('contenido')
<div class="p-6" x-data="parametrosAdmin()" x-init="init()">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Parámetros de plazo</h2>
                <p class="text-sm text-slate-500 mt-0.5">Seleccione un reglamento. La edición se bloquea automáticamente en versiones publicadas/vigentes/históricas.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <select x-model="reglamentoId" @change="cargar()" class="border border-gray-300 rounded-lg px-3 py-2 text-sm min-w-[280px]">
                    <option value="">Seleccione reglamento...</option>
                    <template x-for="r in reglamentos" :key="r.id"><option :value="String(r.id)" x-text="`${r.codigo} · v${r.version} (${r.estado_publicacion})`"></option></template>
                </select>
                <button @click="abrirCrear()" :disabled="!reglamentoId || reglamentoCongelado" class="bg-[#0F4C3A] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#0B3A2C] disabled:opacity-50"><i class="fa-solid fa-plus mr-1"></i> Nuevo</button>
            </div>
        </div>

        <template x-if="error"><div class="mx-6 mt-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm" x-text="error"></div></template>
        <template x-if="reglamentoId && reglamentoCongelado"><div class="mx-6 mt-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-3 text-sm"><i class="fa-solid fa-lock mr-2"></i>Reglamento congelado: no se puede modificar su configuración. Use “Nueva versión” desde el detalle del reglamento.</div></template>

        <div class="overflow-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-slate-600"><tr><th class="text-left px-4 py-3">Tipo</th><th class="text-left px-4 py-3">Subtipo</th><th class="text-left px-4 py-3">Modo</th><th class="text-left px-4 py-3">Días hábiles</th><th class="text-left px-4 py-3">Base legal</th><th class="text-left px-4 py-3">Activo</th><th class="text-right px-4 py-3">Acciones</th></tr></thead>
                <tbody>
                    <template x-if="!reglamentoId"><tr><td colspan="7" class="px-4 py-6 text-slate-500">Seleccione un reglamento para ver sus parámetros.</td></tr></template>
                    <template x-if="reglamentoId && cargando"><tr><td colspan="7" class="px-4 py-6 text-slate-500">Cargando...</td></tr></template>
                    <template x-if="reglamentoId && !cargando && items.length===0"><tr><td colspan="7" class="px-4 py-6 text-slate-500">Sin parámetros configurados.</td></tr></template>
                    <template x-for="p in items" :key="p.id">
                        <tr class="border-t border-gray-100">
                            <td class="px-4 py-3"><div class="font-medium" x-text="p.tipo_plazo_nombre || p.tipo_plazo"></div><div class="text-[11px] text-slate-400 font-mono" x-text="p.tipo_plazo"></div></td>
                            <td class="px-4 py-3" x-text="p.subtipo || '-' "></td>
                            <td class="px-4 py-3"><span class="inline-flex px-2 py-0.5 rounded-full text-xs" :class="p.modo_calculo==='FECHA_MPA'?'bg-blue-100 text-blue-700':'bg-slate-100 text-slate-700'" x-text="p.modo_calculo"></span></td>
                            <td class="px-4 py-3" x-text="p.dias_habiles ?? '-' "></td>
                            <td class="px-4 py-3" x-text="p.base_legal || '-' "></td>
                            <td class="px-4 py-3" x-text="p.activo ? 'Sí':'No'"></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button @click="abrirEditar(p)" :disabled="reglamentoCongelado" class="text-verde-profundo px-2 disabled:opacity-40" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                <button @click="eliminar(p)" :disabled="reglamentoCongelado" class="text-red-600 px-2 disabled:opacity-40" title="Desactivar"><i class="fa-solid fa-ban"></i></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-xl p-6" @click.outside="modal=false">
            <h3 class="text-lg font-bold mb-4" x-text="form.id ? 'Editar parámetro' : 'Nuevo parámetro'"></h3>
            <form @submit.prevent="guardar()" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium mb-1">Tipo de plazo *</label><select x-model="form.tipo_plazo" @change="onTipoChange()" class="w-full border rounded-lg px-3 py-2 text-sm"><template x-for="t in tiposPlazo" :key="t.codigo"><option :value="t.codigo" x-text="t.nombre"></option></template></select></div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Subtipo <span x-show="subtiposDisponibles.length">*</span></label>
                        <select x-model="form.subtipo" :required="subtiposDisponibles.length > 0" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="" x-text="subtiposDisponibles.length ? '-- Seleccione subtipo --' : 'No aplica'"></option>
                            <template x-for="s in subtiposDisponibles" :key="s.codigo"><option :value="s.codigo" x-text="s.nombre"></option></template>
                        </select>
                    </div>
                </div>
                <p class="text-xs text-slate-500" x-show="subtiposDisponibles.length">El subtipo se define desde la naturaleza del expediente (administrada en “Tipos de plazo”), no desde el reglamento.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium mb-1">Modo de cálculo *</label><select x-model="form.modo_calculo" class="w-full border rounded-lg px-3 py-2 text-sm"><template x-for="m in modosCalculo" :key="m"><option :value="m" x-text="m"></option></template></select></div>
                    <div><label class="block text-xs font-medium mb-1">Días hábiles <span x-show="form.modo_calculo==='DIAS_HABILES'">*</span></label><input type="number" min="1" x-model="form.dias_habiles" class="w-full border rounded-lg px-3 py-2 text-sm" :required="form.modo_calculo==='DIAS_HABILES'"></div>
                </div>
                <p class="text-xs text-slate-500" x-show="form.modo_calculo==='FECHA_MPA'">Modo FECHA_MPA: no usa días fijos; la fecha límite se toma del MPA aprobado (auditorías financieras/jurisdiccionales).</p>
                <div><label class="block text-xs font-medium mb-1">Base legal</label><input x-model="form.base_legal" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.activo"> Activo</label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="modal=false" class="px-4 py-2 rounded-lg border text-sm">Cancelar</button><button type="submit" class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm">Guardar</button></div>
            </form>
        </div>
    </div>
</div>
<script>
function parametrosAdmin(){
    const params = new URLSearchParams(window.location.search);
    return {
        reglamentoId: params.get('reglamento_id') || '',
        reglamentos:[], items:[], tiposPlazo:[], subtiposPorTipo:{}, modosCalculo:['DIAS_HABILES','FECHA_MPA'],
        cargando:false, error:null, modal:false,
        form:{id:null,tipo_plazo:null,subtipo:'',modo_calculo:'DIAS_HABILES',dias_habiles:1,base_legal:'',activo:true},
        get reglamentoCongelado(){ const r=this.reglamentos.find(x=>String(x.id)===String(this.reglamentoId)); return !!(r && r.esta_congelado); },
        get subtiposDisponibles(){ return this.subtiposPorTipo[this.form.tipo_plazo] || []; },
        onTipoChange(){ this.form.subtipo = ''; },
        async init(){ await this.cargarReglamentos(); if(this.reglamentoId) await this.cargar(); },
        async cargarReglamentos(){ const {ok,data}=await window.apiFetch('/api/admin/reglamentos?per_page=200'); if(ok){ this.reglamentos=data.data||[]; } },
        async cargar(){ if(!this.reglamentoId){ this.items=[]; return; } this.cargando=true; this.error=null; try{ const {ok,data}=await window.apiFetch(`/api/admin/parametros-plazo?reglamento_id=${this.reglamentoId}`); if(!ok) throw new Error(data?.message||'Error'); this.items=data.data||[]; this.tiposPlazo=data.tipos_plazo||this.tiposPlazo; this.subtiposPorTipo=data.subtipos_por_tipo||{}; this.modosCalculo=data.modos_calculo||this.modosCalculo; } catch(e){ this.error=e.message; } finally { this.cargando=false; } },
        abrirCrear(){ this.form={id:null,tipo_plazo:this.tiposPlazo[0]?.codigo||null,subtipo:'',modo_calculo:'DIAS_HABILES',dias_habiles:1,base_legal:'',activo:true}; this.modal=true; },
        abrirEditar(p){ this.form={id:p.id,tipo_plazo:p.tipo_plazo,subtipo:p.subtipo||'',modo_calculo:p.modo_calculo||'DIAS_HABILES',dias_habiles:p.dias_habiles,base_legal:p.base_legal||'',activo:!!p.activo}; this.modal=true; },
        async guardar(){ this.error=null; try{ const body={...this.form, reglamento_id:Number(this.reglamentoId), subtipo:this.form.subtipo||null, dias_habiles:this.form.dias_habiles===''?null:Number(this.form.dias_habiles)}; const url=this.form.id?`/api/admin/parametros-plazo/${this.form.id}`:'/api/admin/parametros-plazo'; const {ok,data}=await window.apiFetch(url,{method:this.form.id?'PUT':'POST', body}); if(!ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'Error'); this.modal=false; if(window.apiToast) window.apiToast('exito', data.message||'Guardado'); await this.cargar(); } catch(e){ this.error=e.message; } },
        async eliminar(p){ if(!confirm('¿Desactivar este parámetro?')) return; try{ const {ok,data}=await window.apiFetch(`/api/admin/parametros-plazo/${p.id}`,{method:'DELETE'}); if(!ok) throw new Error(data?.message||'Error'); await this.cargar(); } catch(e){ this.error=e.message; } },
    }
}
</script>
@endsection
