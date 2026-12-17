@extends('layouts.app')

@section('titulo', 'Configuración de reglamento')
@section('subtitulo', 'Configure plazos por fase, requisitos, flujo y roles. Publique cuando esté completo.')

@section('contenido')
<div class="p-6 flex flex-col gap-4" x-data="detalleReglamento({{ (int) request()->route('reglamento') }})" x-init="cargar()">
    <template x-if="error"><div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm"><i class="fa-solid fa-circle-exclamation mr-2"></i><span x-text="error"></span></div></template>
    <template x-if="cargando"><div class="bg-white rounded-xl border border-gray-200 p-6 text-sm text-slate-500"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Cargando...</div></template>

    <div x-show="reglamento" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="/administrador/reglamentos" class="text-slate-400 hover:text-slate-700 text-sm"><i class="fa-solid fa-arrow-left"></i></a>
                    <h2 class="text-xl font-bold text-slate-800" x-text="`${reglamento?.codigo || ''} — v${reglamento?.version || ''}`"></h2>
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium" :class="badgeEstado(reglamento?.estado_publicacion)" x-text="reglamento?.estado_publicacion"></span>
                    <span x-show="reglamento?.es_vigente_efectivo" class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Vigente efectivo</span>
                    <span x-show="reglamento?.esta_congelado" class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700"><i class="fa-solid fa-lock mr-1"></i>Congelado</span>
                </div>
                <p class="text-sm text-slate-600 mt-1" x-text="reglamento?.nombre"></p>
                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-xs text-slate-600">
                    <div><span class="font-medium text-slate-700">Vigencia:</span> <span x-text="`${reglamento?.vigente_desde || '-'} a ${reglamento?.vigente_hasta || 'Indefinido'}`"></span></div>
                    <div><span class="font-medium text-slate-700">Rol sorteo:</span> <span x-text="reglamento?.rol_sorteo?.nombre || 'Sin definir'"></span></div>
                    <div><span class="font-medium text-slate-700">PDF:</span> <span :class="reglamento?.documento ? 'text-green-700' : 'text-amber-700'" x-text="reglamento?.documento?.nombre_original || 'Pendiente (obligatorio para publicar)'"></span></div>
                    <div><span class="font-medium text-slate-700">Expedientes:</span> <span x-text="reglamento?.conteos?.expedientes ?? 0"></span></div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <button @click="descargar()" x-show="reglamento?.documento" class="px-3 py-2 rounded-lg border border-gray-300 text-sm hover:bg-gray-50"><i class="fa-solid fa-file-pdf mr-1"></i> PDF</button>
                <button @click="publicar()" x-show="reglamento && !reglamento.esta_congelado" class="px-3 py-2 rounded-lg bg-blue-700 text-white text-sm hover:bg-blue-800"><i class="fa-solid fa-bullhorn mr-1"></i> Publicar</button>
                <button @click="marcarVigente()" x-show="reglamento && reglamento.esta_congelado && !reglamento.es_vigente_efectivo" class="px-3 py-2 rounded-lg bg-green-700 text-white text-sm hover:bg-green-800">Marcar vigente</button>
                <button @click="marcarHistorico()" x-show="reglamento && reglamento.estado_publicacion !== 'HISTORICO' && reglamento.estado_publicacion !== 'BORRADOR'" class="px-3 py-2 rounded-lg bg-amber-600 text-white text-sm hover:bg-amber-700">Marcar histórico</button>
                <button @click="abrirNuevaVersion()" x-show="reglamento && reglamento.esta_congelado" class="px-3 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm hover:bg-[#0B3A2C]"><i class="fa-solid fa-code-branch mr-1"></i>Nueva versión</button>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-2 md:grid-cols-5 gap-2 text-xs">
            <div class="rounded-lg border p-3" :class="reglamento?.documento ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50'"><div class="font-semibold">Documento PDF</div><div x-text="reglamento?.documento ? 'Cargado' : 'Pendiente'"></div></div>
            <div class="rounded-lg border p-3" :class="(reglamento?.conteos?.parametros_plazo||0) > 0 ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50'"><div class="font-semibold">Plazos por fase</div><div x-text="`${reglamento?.conteos?.parametros_plazo ?? 0} configurados`"></div></div>
            <div class="rounded-lg border p-3" :class="(reglamento?.conteos?.requisitos||0) > 0 ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-slate-50'"><div class="font-semibold">Requisitos</div><div x-text="`${reglamento?.conteos?.requisitos ?? 0} configurados`"></div></div>
            <div class="rounded-lg border p-3" :class="(reglamento?.conteos?.actuados||0) > 0 ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-slate-50'"><div class="font-semibold">Actuados/flujo</div><div x-text="`${reglamento?.conteos?.actuados ?? 0} configurados`"></div></div>
            <div class="rounded-lg border p-3" :class="reglamento?.rol_sorteo ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50'"><div class="font-semibold">Rol de sorteo</div><div x-text="reglamento?.rol_sorteo?.nombre || 'Pendiente'"></div></div>
        </div>

        <div x-show="reglamento?.esta_congelado" class="mt-4 bg-slate-50 border border-slate-200 text-slate-700 rounded-lg p-3 text-xs">
            <i class="fa-solid fa-lock mr-1"></i> Esta versión está publicada/congelada (integridad normativa). Para cambiar plazos, requisitos o flujo, usa <button class="underline font-semibold" @click="abrirNuevaVersion()">Nueva versión</button> (clona la configuración a un borrador).
        </div>

        <div x-show="reglamento && !reglamento.esta_congelado" class="mt-4 border-t pt-4">
            <div class="flex flex-wrap items-center justify-between gap-2" x-show="reglamento?.documento && !reemplazandoPdf">
                <p class="text-xs text-slate-600">
                    <i class="fa-solid fa-circle-check text-green-700 mr-1"></i>
                    PDF cargado: <span class="font-semibold text-slate-800" x-text="reglamento?.documento?.nombre_original"></span>
                </p>
                <button type="button" @click="reemplazandoPdf=true; archivoPdf=null" class="px-3 py-2 rounded-lg border border-gray-300 text-xs font-semibold text-slate-700 hover:bg-gray-50">Reemplazar PDF</button>
            </div>
            <form x-show="!reglamento?.documento || reemplazandoPdf" @submit.prevent="subirDocumento()" class="flex flex-col sm:flex-row gap-2 sm:items-end mt-2">
                <div class="flex-1">
                    <label class="block text-xs font-medium text-slate-700 mb-1">
                        <span x-text="reglamento?.documento ? 'Reemplazar documento normativo PDF' : 'Documento normativo PDF'"></span> (obligatorio para publicar)
                    </label>
                    <input type="file" accept="application/pdf,.pdf" @change="archivoPdf=$event.target.files[0]" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <p class="text-[11px] text-slate-500 mt-1" x-show="reglamento?.documento">Se reemplazará el PDF actual al guardar.</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" x-show="reemplazandoPdf" @click="reemplazandoPdf=false; archivoPdf=null" class="px-4 py-2 rounded-lg border border-gray-300 text-sm hover:bg-gray-50">Cancelar</button>
                    <button type="submit" :disabled="subiendo || !archivoPdf" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold hover:bg-gray-50 disabled:opacity-50"><span x-text="subiendo ? 'Subiendo...' : 'Subir PDF'"></span></button>
                </div>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden" x-show="reglamento">
        <div class="border-b border-gray-200 px-4 flex gap-4 text-sm overflow-x-auto">
            <template x-for="t in tabs" :key="t.id">
                <button @click="tab=t.id; cargarTab()" class="py-3 border-b-2 font-medium whitespace-nowrap" :class="tab===t.id ? 'border-[#0F4C3A] text-[#0F4C3A]' : 'border-transparent text-slate-500 hover:text-slate-700'">
                    <span x-text="t.label"></span>
                </button>
            </template>
        </div>

        <div class="p-5" x-show="tab==='plazos'">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3 mb-4">
                <div>
                    <h3 class="font-semibold text-slate-800">Plazos por fase / tipo</h3>
                    <p class="text-xs text-slate-500">Define cuántos días hábiles tiene cada fase/proceso para este reglamento. Estos valores no se extraen del PDF: se parametrizan aquí. "FECHA_MPA" usa la fecha del MPA aprobado (auditorías).</p>
                </div>
                <div class="flex gap-2 flex-wrap">
                    <button @click="precargarPlantilla()" x-show="reglamento && !reglamento.esta_congelado" class="px-3 py-2 rounded-lg border border-gray-300 text-sm hover:bg-gray-50"><i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Precargar tipos faltantes</button>
                    <button @click="abrirPlazo()" x-show="reglamento && !reglamento.esta_congelado" class="px-3 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm">Nuevo parámetro</button>
                </div>
            </div>
            <div class="overflow-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="text-left text-slate-500 border-b"><th class="py-2 pr-3">Fase / tipo de plazo</th><th class="py-2 pr-3">Subtipo</th><th class="py-2 pr-3">Modo</th><th class="py-2 pr-3">Días hábiles</th><th class="py-2 pr-3">Base legal / nota</th><th class="py-2 pr-3">Activo</th><th class="py-2 text-right">Acciones</th></tr></thead>
                    <tbody>
                        <template x-if="plazos.length===0"><tr><td colspan="7" class="py-4 text-slate-500">Sin parámetros. Usa “Precargar tipos faltantes” para crear la base por fase y luego ajusta los días.</td></tr></template>
                        <template x-for="p in plazos" :key="p.id">
                            <tr class="border-b border-gray-100">
                                <td class="py-2 pr-3"><div class="font-medium text-slate-800" x-text="p.tipo_plazo_nombre || p.tipo_plazo"></div><div class="text-[11px] text-slate-400 font-mono" x-text="p.tipo_plazo"></div></td>
                                <td class="py-2 pr-3" x-text="p.subtipo || '-' "></td>
                                <td class="py-2 pr-3" x-text="p.modo_calculo"></td>
                                <td class="py-2 pr-3" x-text="p.dias_habiles ?? '-' "></td>
                                <td class="py-2 pr-3" x-text="p.base_legal || '-' "></td>
                                <td class="py-2 pr-3" x-text="p.activo ? 'Sí' : 'No'"></td>
                                <td class="py-2 text-right whitespace-nowrap">
                                    <button @click="editarPlazo(p)" class="text-verde-profundo px-2" x-show="reglamento && !reglamento.esta_congelado" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                    <button @click="eliminarPlazo(p)" class="text-red-600 px-2" x-show="reglamento && !reglamento.esta_congelado" title="Desactivar"><i class="fa-solid fa-ban"></i></button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-5" x-show="tab==='requisitos'">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div><h3 class="font-semibold text-slate-800">Requisitos de admisibilidad</h3><p class="text-xs text-slate-500">Configuración por reglamento. Los requisitos de versiones publicadas no se modifican.</p></div>
                <a :href="`/administrador/requisitos?reglamento_id=${reglamentoId}`" class="px-3 py-2 rounded-lg border border-gray-300 text-sm hover:bg-gray-50">Abrir gestor completo</a>
            </div>
            <div class="overflow-auto">
                <table class="min-w-full text-sm"><thead><tr class="text-left text-slate-500 border-b"><th class="py-2 pr-3">Orden</th><th class="py-2 pr-3">Descripción</th><th class="py-2 pr-3">Crítico</th><th class="py-2 pr-3">Activo</th></tr></thead>
                    <tbody>
                        <template x-if="requisitos.length===0"><tr><td colspan="4" class="py-4 text-slate-500">Sin requisitos.</td></tr></template>
                        <template x-for="r in requisitos" :key="r.id"><tr class="border-b border-gray-100"><td class="py-2 pr-3" x-text="r.orden"></td><td class="py-2 pr-3" x-text="r.descripcion"></td><td class="py-2 pr-3" x-text="r.es_critico?'Sí':'No'"></td><td class="py-2 pr-3" x-text="r.activo?'Sí':'No'"></td></tr></template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-5" x-show="tab==='flujo'">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div><h3 class="font-semibold text-slate-800">Flujo / Actuados y roles</h3><p class="text-xs text-slate-500">Define qué actuado abre/cierra plazos y qué rol puede ejecutarlo. Asignación <strong>específica</strong> = solo este reglamento; <strong>general</strong> = aplica a cualquier reglamento.</p></div>
                <a :href="`/administrador/actuados?reglamento_id=${reglamentoId}`" class="px-3 py-2 rounded-lg border border-gray-300 text-sm hover:bg-gray-50">Abrir gestor completo</a>
            </div>
            <div class="overflow-auto">
                <table class="min-w-full text-sm"><thead><tr class="text-left text-slate-500 border-b"><th class="py-2 pr-3">Código</th><th class="py-2 pr-3">Nombre</th><th class="py-2 pr-3">Fase</th><th class="py-2 pr-3">Origen → Destino</th><th class="py-2 pr-3">Abre/Cierra plazo</th><th class="py-2 pr-3">Roles (general/específico)</th><th class="py-2 pr-3">Activo</th></tr></thead>
                    <tbody>
                        <template x-if="actuados.length===0"><tr><td colspan="7" class="py-4 text-slate-500">Sin actuados para este reglamento. Se pueden clonar desde una versión anterior con “Nueva versión”, o crear en el gestor completo.</td></tr></template>
                        <template x-for="a in actuados" :key="a.id"><tr class="border-b border-gray-100">
                            <td class="py-2 pr-3 font-mono text-xs" x-text="a.codigo"></td>
                            <td class="py-2 pr-3" x-text="a.nombre"></td>
                            <td class="py-2 pr-3" x-text="a.fase"></td>
                            <td class="py-2 pr-3 text-xs" x-text="`${a.estado_origen?.codigo || '-'} → ${a.estado_destino?.codigo || '-'}`"></td>
                            <td class="py-2 pr-3 text-xs" x-text="`${a.abre_tipo_plazo || '-'} / ${(a.cierra_tipos_plazo||[]).join(',') || '-'}`"></td>
                            <td class="py-2 pr-3 text-xs">
                                <template x-if="!a.roles_asignados || a.roles_asignados.length===0"><span class="text-slate-400">-</span></template>
                                <template x-for="ra in (a.roles_asignados||[])" :key="ra.id+'-'+(ra.reglamento_id||'g')">
                                    <div><span class="font-medium" x-text="ra.codigo"></span> <span class="text-slate-400" x-text="ra.reglamento_id ? '(específico)' : '(general)'"></span></div>
                                </template>
                            </td>
                            <td class="py-2 pr-3" x-text="a.activo?'Sí':'No'"></td>
                        </tr></template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-5" x-show="tab==='auditoria'">
            <h3 class="font-semibold text-slate-800 mb-3">Auditoría administrativa</h3>
            <div class="space-y-2">
                <template x-if="auditorias.length===0"><p class="text-sm text-slate-500">Sin eventos.</p></template>
                <template x-for="a in auditorias" :key="a.id">
                    <div class="border border-gray-200 rounded-lg p-3 text-sm">
                        <div class="flex flex-wrap gap-2 items-center">
                            <span class="font-semibold text-slate-800" x-text="a.accion"></span>
                            <span class="text-xs text-slate-500" x-text="a.created_at || ''"></span>
                            <span class="text-xs text-slate-500" x-text="a.usuario ? `por ${a.usuario}` : ''"></span>
                        </div>
                        <div class="text-xs text-slate-600 mt-1" x-text="`${a.estado_anterior || '-'} → ${a.estado_nuevo || '-'}`"></div>
                        <div class="text-xs text-slate-500 mt-1" x-show="a.documento_nombre_original" x-text="`Doc: ${a.documento_nombre_original}`"></div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <div x-show="modalPlazo" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-xl p-6" @click.outside="modalPlazo=false">
            <h3 class="text-lg font-bold mb-4" x-text="formPlazo.id ? 'Editar parámetro de plazo' : 'Nuevo parámetro de plazo'"></h3>
            <form @submit.prevent="guardarPlazo()" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium mb-1">Tipo de plazo / fase *</label>
                        <select x-model="formPlazo.tipo_plazo" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <template x-for="t in tiposPlazo" :key="t.codigo"><option :value="t.codigo" x-text="t.nombre"></option></template>
                        </select>
                    </div>
                    <div><label class="block text-xs font-medium mb-1">Subtipo</label><input x-model="formPlazo.subtipo" class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Opcional (ej. JURISDICCIONAL)"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium mb-1">Modo de cálculo *</label>
                        <select x-model="formPlazo.modo_calculo" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="DIAS_HABILES">Días hábiles</option>
                            <option value="FECHA_MPA">Fecha límite por MPA</option>
                        </select>
                    </div>
                    <div><label class="block text-xs font-medium mb-1">Días hábiles <span x-show="formPlazo.modo_calculo==='DIAS_HABILES'">*</span></label><input type="number" min="1" x-model="formPlazo.dias_habiles" class="w-full border rounded-lg px-3 py-2 text-sm" :required="formPlazo.modo_calculo==='DIAS_HABILES'"></div>
                </div>
                <p class="text-xs text-slate-500" x-show="formPlazo.modo_calculo==='FECHA_MPA'">FECHA_MPA: la fecha límite se toma del MPA aprobado (no por días fijos).</p>
                <div><label class="block text-xs font-medium mb-1">Base legal / nota</label><input x-model="formPlazo.base_legal" class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Ej. Art. X, Reglamento..."></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="formPlazo.activo"> Activo</label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="modalPlazo=false" class="px-4 py-2 rounded-lg border text-sm">Cancelar</button><button type="submit" class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm">Guardar</button></div>
            </form>
        </div>
    </div>

    <div x-show="modalVersion" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6" @click.outside="modalVersion=false">
            <h3 class="text-lg font-bold mb-4">Crear nueva versión (borrador)</h3>
            <form @submit.prevent="crearVersion()" class="space-y-3">
                <div><label class="block text-xs font-medium mb-1">Versión *</label><input x-model="formVersion.version" required class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-medium mb-1">Nombre</label><input x-model="formVersion.nombre" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium mb-1">Vigente desde *</label><input type="date" x-model="formVersion.vigente_desde" required class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-medium mb-1">Vigente hasta</label><input type="date" x-model="formVersion.vigente_hasta" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
                </div>
                <p class="text-xs text-slate-500">Se clonará la configuración (requisitos/plazos/actuados) a un borrador nuevo. El PDF debe cargarse en la nueva versión.</p>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="modalVersion=false" class="px-4 py-2 rounded-lg border text-sm">Cancelar</button><button type="submit" class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm">Crear versión</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function detalleReglamento(reglamentoId){
    const params = new URLSearchParams(window.location.search);
    return {
        reglamentoId, reglamento:null, auditorias:[], cargando:false, error:null, tab: params.get('tab') || 'plazos',
        tabs:[{id:'plazos',label:'Plazos por fase'},{id:'requisitos',label:'Requisitos'},{id:'flujo',label:'Flujo y roles'},{id:'auditoria',label:'Auditoría'}],
        plazos:[], requisitos:[], actuados:[], tiposPlazo:[], modosCalculo:['DIAS_HABILES','FECHA_MPA'],
        modalPlazo:false, formPlazo:{}, modalVersion:false, formVersion:{version:'',nombre:'',vigente_desde:'',vigente_hasta:''}, archivoPdf:null, reemplazandoPdf:false, subiendo:false,
        async cargar(){ this.cargando=true; this.error=null; try{ const {ok,data}=await window.apiFetch(`/api/admin/reglamentos/${this.reglamentoId}`); if(!ok) throw new Error(data?.message||'No se pudo cargar.'); this.reglamento=data.data; this.auditorias=data.auditorias||[]; await this.cargarTab(); } catch(e){ this.error=e.message; } finally { this.cargando=false; } },
        async cargarTab(){
            if(this.tab==='plazos'){ const {ok,data}=await window.apiFetch(`/api/admin/parametros-plazo?reglamento_id=${this.reglamentoId}`); if(ok){ this.plazos=data.data||[]; this.tiposPlazo=data.tipos_plazo||this.tiposPlazo; this.modosCalculo=data.modos_calculo||this.modosCalculo; } }
            if(this.tab==='requisitos'){ const {ok,data}=await window.apiFetch(`/api/admin/requisitos?reglamento_id=${this.reglamentoId}`); if(ok){ this.requisitos=data.data||[]; } }
            if(this.tab==='flujo'){ const {ok,data}=await window.apiFetch(`/api/admin/catalogo-actuados?reglamento_id=${this.reglamentoId}`); if(ok){ this.actuados=data.data||[]; } }
        },
        badgeEstado(e){ return {BORRADOR:'bg-gray-100 text-gray-700',PUBLICADO:'bg-blue-100 text-blue-700',VIGENTE:'bg-green-100 text-green-700',HISTORICO:'bg-amber-100 text-amber-800'}[e]||'bg-gray-100 text-gray-700'; },
        async post(url, body, msg){ this.error=null; const {ok,data}=await window.apiFetch(url,{method:'POST', body}); if(!ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'Error'); if(window.apiToast) window.apiToast('exito', data.message||msg); await this.cargar(); },
        async publicar(){ if(confirm('¿Publicar esta versión? Quedará congelada (salvo transición de vigencia). Requiere PDF, rol de sorteo y vigencia.')) try{ await this.post(`/api/admin/reglamentos/${this.reglamentoId}/publicar`, {}, 'Publicado'); } catch(e){ this.error=e.message; } },
        async marcarHistorico(){ if(confirm('¿Marcar como histórico?')) try{ await this.post(`/api/admin/reglamentos/${this.reglamentoId}/historico`, {}, 'Actualizado'); } catch(e){ this.error=e.message; } },
        async marcarVigente(){ try{ await this.post(`/api/admin/reglamentos/${this.reglamentoId}/vigente`, {}, 'Actualizado'); } catch(e){ this.error=e.message; } },
        abrirNuevaVersion(){ this.formVersion={version:'',nombre:this.reglamento?.nombre||'',vigente_desde:'',vigente_hasta:''}; this.modalVersion=true; },
        async crearVersion(){ try{ const {ok,data}=await window.apiFetch(`/api/admin/reglamentos/${this.reglamentoId}/nueva-version`, {method:'POST', body:this.formVersion}); if(!ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'Error'); window.location.href=`/administrador/reglamentos/${data.data.id}?tab=plazos`; } catch(e){ this.error=e.message; } },
        async subirDocumento(){ if(!this.archivoPdf) return; this.subiendo=true; this.error=null; try{ const fd=new FormData(); fd.append('documento', this.archivoPdf); const token=document.querySelector('meta[name="csrf-token"]')?.content; const resp=await fetch(`/api/admin/reglamentos/${this.reglamentoId}/documento`, {method:'POST', headers:{'Accept':'application/json','X-CSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin', body:fd}); const data=await resp.json().catch(()=>({})); if(!resp.ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'No se pudo subir.'); this.archivoPdf=null; this.reemplazandoPdf=false; if(window.apiToast) window.apiToast('exito', data.message||'Documento cargado.'); await this.cargar(); } catch(e){ this.error=e.message; } finally { this.subiendo=false; } },
        async descargar(){ const token=document.querySelector('meta[name="csrf-token"]')?.content; const resp=await fetch(`/api/admin/reglamentos/${this.reglamentoId}/documento`, {headers:{'Accept':'application/pdf','X-CSRF-TOKEN':token,'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'}); if(!resp.ok){ const d=await resp.json().catch(()=>({})); this.error=d.message||'No se pudo descargar.'; return; } const blob=await resp.blob(); const a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download=(this.reglamento?.documento?.nombre_original||'reglamento.pdf'); a.click(); URL.revokeObjectURL(a.href); },
        abrirPlazo(){ this.formPlazo={id:null, reglamento_id:this.reglamentoId, tipo_plazo:this.tiposPlazo[0]?.codigo||null, subtipo:'', modo_calculo:'DIAS_HABILES', dias_habiles:5, base_legal:'', activo:true}; this.modalPlazo=true; },
        editarPlazo(p){ this.formPlazo={id:p.id, reglamento_id:this.reglamentoId, tipo_plazo:p.tipo_plazo, subtipo:p.subtipo||'', modo_calculo:p.modo_calculo||'DIAS_HABILES', dias_habiles:p.dias_habiles, base_legal:p.base_legal||'', activo:!!p.activo}; this.modalPlazo=true; },
        async guardarPlazo(){ try{ const url=this.formPlazo.id?`/api/admin/parametros-plazo/${this.formPlazo.id}`:'/api/admin/parametros-plazo'; const body={...this.formPlazo, reglamento_id:this.reglamentoId}; if(body.subtipo==='') body.subtipo=null; if(body.dias_habiles==='') body.dias_habiles=null; const {ok,data}=await window.apiFetch(url,{method:this.formPlazo.id?'PUT':'POST', body}); if(!ok) throw new Error(data?.message||Object.values(data?.errors||{}).flat()[0]||'Error'); this.modalPlazo=false; if(window.apiToast) window.apiToast('exito', data.message||'Guardado'); await this.cargarTab(); await this.cargar(); } catch(e){ this.error=e.message; } },
        async eliminarPlazo(p){ if(!confirm('¿Desactivar/eliminar este parámetro?')) return; try{ const {ok,data}=await window.apiFetch(`/api/admin/parametros-plazo/${p.id}`,{method:'DELETE'}); if(!ok) throw new Error(data?.message||'Error'); await this.cargarTab(); await this.cargar(); } catch(e){ this.error=e.message; } },
        async precargarPlantilla(){
            if (!this.reglamento || this.reglamento.esta_congelado) return;
            const existentes = new Set(this.plazos.map(p => `${p.tipo_plazo}||${p.subtipo||''}`));
            const faltantes = this.tiposPlazo.filter(t => !existentes.has(`${t.codigo}||`));
            if (faltantes.length===0){ if(window.apiToast) window.apiToast('info','Ya existen parámetros para todos los tipos base.'); return; }
            if(!confirm(`Se crearán ${faltantes.length} parámetros base (días hábiles = 5, editables) para los tipos faltantes. ¿Continuar?`)) return;
            for (const tipo of faltantes){
                const {ok,data} = await window.apiFetch('/api/admin/parametros-plazo', {method:'POST', body:{ reglamento_id:this.reglamentoId, tipo_plazo:tipo.codigo, subtipo:null, modo_calculo:'DIAS_HABILES', dias_habiles:5, base_legal:null, activo:true }});
                if(!ok){ this.error = data?.message || `No se pudo crear ${tipo.codigo}.`; break; }
            }
            await this.cargarTab(); await this.cargar();
        }
    }
}
</script>
@endsection
