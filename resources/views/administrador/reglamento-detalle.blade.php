@extends('layouts.app')

@section('titulo', 'Configuración de reglamento')
@section('subtitulo', 'Configure plazos por fase, requisitos, flujo y roles. Publique cuando esté completo.')

@section('contenido')
<div class="p-6 flex flex-col gap-4 bg-[#F8FAFC] text-[#25332D]" x-data="detalleReglamento({{ (int) request()->route('reglamento') }})" x-init="cargar()">
    <template x-if="error"><div class="bg-[#FEF2F2] border border-[#FECACA] text-[#B91C1C] rounded-xl p-4 text-sm"><i class="fa-solid fa-circle-exclamation mr-2"></i><span x-text="error"></span></div></template>
    <template x-if="cargando"><div class="bg-white rounded-xl border border-[#E2E8F0] p-6 text-sm text-[#5F6963]"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Cargando...</div></template>

    <div x-show="reglamento" x-cloak class="flex flex-col gap-4">
        <div class="bg-white rounded-xl border border-[#E2E8F0] shadow-sm p-5">
            <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="/administrador/reglamentos" aria-label="Volver a reglamentos" class="text-[#5F6963] hover:text-[#123F32] text-sm"><i class="fa-solid fa-arrow-left"></i></a>
                        <h2 class="text-xl font-bold text-[#25332D] font-mono" x-text="reglamento?.codigo || ''"></h2>
                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-[#E8F0EB] text-[#123F32] border border-[#123F32]/20" x-text="`Versión ${reglamento?.version || ''}`"></span>
                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium" :class="badgeEstado(reglamento?.estado_publicacion)" x-text="reglamento?.estado_publicacion"></span>
                        <span x-show="reglamento?.es_vigente_efectivo" class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-[#E8F0EB] text-[#123F32] border border-[#123F32]/20">Vigente efectivo</span>
                        <span x-show="reglamento?.esta_congelado" class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-[#5F6963] border border-slate-200"><i class="fa-solid fa-lock mr-1"></i>Congelado</span>
                    </div>
                    <p class="text-sm text-[#5F6963] mt-1" x-text="reglamento?.nombre"></p>
                </div>

                <div class="flex flex-col items-start xl:items-end gap-2 shrink-0">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="descargar()" :disabled="!reglamento?.documento"
                            :title="reglamento?.documento ? 'Ver PDF' : 'Sin PDF cargado'"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md border border-[#E2E8F0] bg-gray-50 text-xs font-medium text-[#25332D] hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition">
                            <i class="fa-solid fa-file-pdf text-red-500"></i><span>Ver PDF</span>
                        </button>
                        <button type="button" @click="publicar()" x-show="reglamento && !reglamento.esta_congelado"
                            :disabled="faltantes().length > 0"
                            :title="faltantes().length > 0 ? `No se puede publicar. Falta: ${faltantes().join(', ')}` : 'Publicar reglamento'"
                            class="px-3 py-2 rounded-lg bg-[#059669] text-white text-sm font-semibold hover:bg-[#047857] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#059669] disabled:bg-[#E2E8F0] disabled:text-[#94A3B8] disabled:hover:bg-[#E2E8F0] disabled:cursor-not-allowed">
                            <i class="fa-solid fa-bullhorn mr-1"></i> Publicar
                        </button>
                        <button type="button" @click="marcarVigente()" x-show="reglamento && reglamento.esta_congelado && !reglamento.es_vigente_efectivo"
                            class="px-3 py-2 rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#25332D] hover:bg-[#F8FAFC]">Marcar vigente</button>
                        <button type="button" @click="marcarHistorico()" x-show="reglamento && reglamento.estado_publicacion !== 'HISTORICO' && reglamento.estado_publicacion !== 'BORRADOR'"
                            class="px-3 py-2 rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#25332D] hover:bg-[#F8FAFC]">Marcar histórico</button>
                        <button type="button" @click="abrirNuevaVersion()" x-show="reglamento && reglamento.esta_congelado"
                            class="px-3 py-2 rounded-lg bg-[#123F32] text-white text-sm hover:brightness-95"><i class="fa-solid fa-code-branch mr-1"></i>Nueva versión</button>
                    </div>
                    <p x-show="reglamento && !reglamento.esta_congelado && faltantes().length > 0"
                        class="text-xs text-[#B45309] bg-[#FFFBEB] border border-[#FDE68A] px-2.5 py-1.5 rounded-lg text-right">
                        <i class="fa-solid fa-circle-info mr-1"></i><span x-text="`Falta: ${faltantes().join(', ')}`"></span>
                    </p>
                </div>
            </div>
        </div>

        <div x-show="reglamento" x-cloak class="bg-[#E8F0EB] rounded-xl border border-[#E2E8F0] p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 text-sm">
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#5F6963]">Vigencia</div>
                    <div class="mt-1 font-medium text-[#25332D]" x-text="`${reglamento?.vigente_desde || '-'} a ${reglamento?.vigente_hasta || 'Indefinido'}`"></div>
                    <span x-show="esVencida()" class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-[#FEF2F2] text-[#B91C1C] border border-[#FECACA]">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>Vencida
                    </span>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#5F6963]">Rol de sorteo</div>
                    <div class="mt-1 font-medium" :class="reglamento?.rol_sorteo ? 'text-[#25332D]' : 'text-[#B45309]'" x-text="reglamento?.rol_sorteo?.nombre || 'Pendiente'"></div>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#5F6963]">Expedientes</div>
                    <div class="mt-1 font-medium text-[#25332D]" x-text="reglamento?.conteos?.expedientes ?? 0"></div>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#5F6963]">Documento</div>
                    <div class="mt-1 font-medium truncate" :title="reglamento?.documento?.nombre_original || ''"
                        :class="reglamento?.documento ? 'text-[#25332D]' : 'text-[#B45309]'"
                        x-text="reglamento?.documento?.nombre_original || 'Pendiente (obligatorio para publicar)'"></div>
                    <button type="button" x-show="reglamento && !reglamento.esta_congelado && reglamento.documento"
                        @click="reemplazandoPdf=true; archivoPdf=null"
                        class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#123F32] hover:underline">
                        <i class="fa-solid fa-file-arrow-up"></i> Reemplazar
                    </button>
                </div>
            </div>
        </div>

        <div x-show="reglamento && !reglamento.esta_congelado && (!reglamento.documento || reemplazandoPdf)" x-cloak
            class="bg-white rounded-xl border border-[#E2E8F0] shadow-sm p-4">
            <form @submit.prevent="subirDocumento()" class="flex flex-col sm:flex-row gap-2 sm:items-end">
                <div class="flex-1">
                    <label class="block text-xs font-medium text-[#25332D] mb-1">
                        <span x-text="reglamento?.documento ? 'Reemplazar documento normativo PDF' : 'Documento normativo PDF'"></span> (obligatorio para publicar)
                    </label>
                    <input type="file" accept="application/pdf,.pdf" @change="archivoPdf=$event.target.files[0]" class="w-full border border-[#E2E8F0] rounded-lg px-3 py-2 text-sm">
                    <p class="text-[11px] text-[#5F6963] mt-1" x-show="reglamento?.documento">Se reemplazará el PDF actual al guardar.</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" x-show="reemplazandoPdf" @click="reemplazandoPdf=false; archivoPdf=null" class="px-4 py-2 rounded-lg border border-[#E2E8F0] text-sm text-[#25332D] hover:bg-[#F8FAFC]">Cancelar</button>
                    <button type="submit" :disabled="subiendo || !archivoPdf" class="px-4 py-2 rounded-lg bg-[#123F32] text-white text-sm font-semibold hover:brightness-95 disabled:opacity-50"><span x-text="subiendo ? 'Subiendo...' : 'Subir PDF'"></span></button>
                </div>
            </form>
        </div>

        <div x-show="reglamento?.esta_congelado" x-cloak class="bg-white border border-[#E2E8F0] text-[#5F6963] rounded-lg p-3 text-xs">
            <i class="fa-solid fa-lock mr-1"></i> Esta versión está publicada/congelada (integridad normativa). Para cambiar plazos, requisitos o flujo, usa <button type="button" class="underline font-semibold text-[#123F32]" @click="abrirNuevaVersion()">Nueva versión</button> (clona la configuración a un borrador).
        </div>

        <div x-show="reglamento" x-cloak class="flex flex-col lg:flex-row gap-4 items-start">
            <nav aria-label="Secciones de configuración" class="w-full lg:w-[250px] shrink-0 bg-white rounded-xl border border-[#E2E8F0] shadow-sm p-2 flex flex-col gap-1">
                <template x-for="t in tabs" :key="t.id">
                    <button type="button" @click="tab=t.id; cargarTab()"
                        :aria-current="tab===t.id ? 'page' : 'false'"
                        class="w-full text-left rounded-lg px-3 py-2.5 border-l-[3px] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#059669]"
                        :class="tab===t.id ? 'bg-[#ECFDF5] text-[#064E3B] border-[#059669]' : 'text-[#25332D] border-transparent hover:bg-[#E8F0EB]'">
                        <div class="text-sm font-semibold" x-text="t.label"></div>
                        <div class="mt-0.5 flex items-center gap-1.5 text-[11px]">
                            <span x-show="seccionEstado(t.id).ok" class="inline-flex items-center gap-1 text-[#059669]">
                                <i class="fa-solid fa-circle-check"></i><span x-text="seccionEstado(t.id).texto"></span>
                            </span>
                            <span x-show="seccionEstado(t.id).ok === false"
                                class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]">
                                <i class="fa-solid fa-clock"></i><span x-text="seccionEstado(t.id).texto"></span>
                            </span>
                            <span x-show="seccionEstado(t.id).ok === null" class="text-[#5F6963]"
                                x-text="seccionEstado(t.id).texto"></span>
                        </div>
                    </button>
                </template>
            </nav>

            <div class="flex-1 min-w-0 w-full bg-white rounded-xl border border-[#E2E8F0] shadow-sm overflow-hidden">
                <div x-show="tab==='plazos'">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3 p-5 border-b border-[#E2E8F0]">
                        <div>
                            <h3 class="font-semibold text-[#25332D]">Plazos por fase / tipo</h3>
                            <p class="text-xs text-[#5F6963] mt-1">Define cuántos días hábiles tiene cada fase/proceso para este reglamento. Estos valores no se extraen del PDF: se parametrizan aquí. "FECHA_MPA" usa la fecha del MPA aprobado (auditorías).</p>
                        </div>
                        <div class="flex gap-2 flex-wrap shrink-0">
                            <button type="button" @click="precargarPlantilla()" x-show="reglamento && !reglamento.esta_congelado && plazos.length>0"
                                class="px-3 py-2 rounded-lg bg-[#123F32] text-white text-sm font-semibold hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#123F32]">
                                <i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Precargar tipos faltantes
                            </button>
                            <button type="button" @click="abrirPlazo()" x-show="reglamento && !reglamento.esta_congelado"
                                class="px-3 py-2 rounded-lg border border-[#E2E8F0] text-sm text-[#25332D] hover:bg-[#F8FAFC]">Nuevo parámetro</button>
                        </div>
                    </div>

                    <template x-if="plazos.length===0">
                        <div class="p-10 text-center">
                            <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-[#F1F5F9] text-[#64748B] mb-3"><i class="fa-solid fa-hourglass-half text-lg"></i></span>
                            <p class="font-semibold text-[#25332D]">Todavía no hay plazos configurados</p>
                            <p class="text-sm text-[#5F6963] mt-1">Precarga los tipos de plazo por fase y luego ajusta los días hábiles de este reglamento.</p>
                            <button type="button" @click="precargarPlantilla()" x-show="reglamento && !reglamento.esta_congelado"
                                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#123F32] text-white text-sm font-semibold hover:brightness-95">
                                <i class="fa-solid fa-wand-magic-sparkles"></i> Precargar tipos faltantes
                            </button>
                        </div>
                    </template>

                    <div class="overflow-auto" x-show="plazos.length>0">
                        <table class="min-w-full text-sm border-separate border-spacing-0">
                            <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">
                                <tr>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Fase / tipo de plazo</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Subtipo</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Modo</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Días hábiles</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Base legal / nota</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Activo</th>
                                    <th class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="p in plazos" :key="p.id">
                                    <tr class="border-b border-[#E2E8F0] hover:bg-gray-50/70 transition-colors">
                                        <td class="px-3 py-3 border-b border-[#E2E8F0]"><div class="font-medium text-[#25332D]" x-text="p.tipo_plazo_nombre || p.tipo_plazo"></div><div class="text-[11px] text-[#5F6963] font-mono" x-text="p.tipo_plazo"></div></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="p.subtipo || '—' "></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="p.modo_calculo"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#25332D]" x-text="p.dias_habiles ?? '-' "></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="p.base_legal || '-' "></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="p.activo ? 'Sí' : 'No'"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-right whitespace-nowrap">
                                            <button type="button" @click="editarPlazo(p)" x-show="reglamento && !reglamento.esta_congelado" class="text-[#123F32] px-2" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                            <button type="button" @click="eliminarPlazo(p)" x-show="reglamento && !reglamento.esta_congelado" class="text-[#B91C1C] px-2" title="Desactivar"><i class="fa-solid fa-ban"></i></button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div x-show="tab==='requisitos'">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3 p-5 border-b border-[#E2E8F0]">
                        <div>
                            <h3 class="font-semibold text-[#25332D]">Requisitos de admisibilidad</h3>
                            <p class="text-xs text-[#5F6963] mt-1">Configuración por reglamento. Los requisitos de versiones publicadas no se modifican.</p>
                        </div>
                        <a :href="`/administrador/requisitos?reglamento_id=${reglamentoId}`" class="px-3 py-2 rounded-lg border border-[#E2E8F0] text-sm text-[#25332D] hover:bg-[#F8FAFC] shrink-0">Abrir gestor completo</a>
                    </div>
                    <template x-if="requisitos.length===0">
                        <div class="p-10 text-center">
                            <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-[#F1F5F9] text-[#64748B] mb-3"><i class="fa-solid fa-list-check text-lg"></i></span>
                            <p class="font-semibold text-[#25332D]">Sin requisitos configurados</p>
                            <p class="text-sm text-[#5F6963] mt-1">Puedes cargarlos desde el gestor completo.</p>
                        </div>
                    </template>
                    <div class="overflow-auto" x-show="requisitos.length>0">
                        <table class="min-w-full text-sm border-separate border-spacing-0">
                            <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">
                                <tr>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Orden</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Descripción</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Crítico</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Activo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="r in requisitos" :key="r.id">
                                    <tr class="border-b border-[#E2E8F0] hover:bg-gray-50/70 transition-colors">
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#25332D]" x-text="r.orden"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#25332D]" x-text="r.descripcion"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="r.es_critico?'Sí':'No'"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="r.activo?'Sí':'No'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div x-show="tab==='flujo'">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3 p-5 border-b border-[#E2E8F0]">
                        <div>
                            <h3 class="font-semibold text-[#25332D]">Flujo / Actuados y roles</h3>
                            <p class="text-xs text-[#5F6963] mt-1">Define qué actuado abre/cierra plazos y qué rol puede ejecutarlo. Asignación <strong>específica</strong> = solo este reglamento; <strong>general</strong> = aplica a cualquier reglamento.</p>
                        </div>
                        <a :href="`/administrador/actuados?reglamento_id=${reglamentoId}`" class="px-3 py-2 rounded-lg border border-[#E2E8F0] text-sm text-[#25332D] hover:bg-[#F8FAFC] shrink-0">Abrir gestor completo</a>
                    </div>
                    <template x-if="actuados.length===0">
                        <div class="p-10 text-center">
                            <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-[#F1F5F9] text-[#64748B] mb-3"><i class="fa-solid fa-diagram-project text-lg"></i></span>
                            <p class="font-semibold text-[#25332D]">Sin actuados para este reglamento</p>
                            <p class="text-sm text-[#5F6963] mt-1">Se pueden clonar desde una versión anterior con "Nueva versión", o crear en el gestor completo.</p>
                        </div>
                    </template>
                    <div class="overflow-auto" x-show="actuados.length>0">
                        <table class="min-w-full text-sm border-separate border-spacing-0">
                            <thead class="sticky top-0 z-10 bg-[#0F4C3A] text-white">
                                <tr>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Código</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Nombre</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Fase</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Origen → Destino</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Abre/Cierra plazo</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Roles (general/específico)</th>
                                    <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wide whitespace-nowrap">Activo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="a in actuados" :key="a.id">
                                    <tr class="border-b border-[#E2E8F0] hover:bg-gray-50/70 transition-colors">
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] font-mono text-xs text-[#25332D]" x-text="a.codigo"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#25332D]" x-text="a.nombre"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="a.fase"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963] text-xs" x-text="`${a.estado_origen?.codigo || '-'} → ${a.estado_destino?.codigo || '-'}`"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963] text-xs" x-text="`${a.abre_tipo_plazo || '-'} / ${(a.cierra_tipos_plazo||[]).join(',') || '-'}`"></td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-xs">
                                            <template x-if="!a.roles_asignados || a.roles_asignados.length===0"><span class="text-[#5F6963]">-</span></template>
                                            <template x-for="ra in (a.roles_asignados||[])" :key="ra.id+'-'+(ra.reglamento_id||'g')">
                                                <div><span class="font-medium text-[#25332D]" x-text="ra.codigo"></span> <span class="text-[#5F6963]" x-text="ra.reglamento_id ? '(específico)' : '(general)'"></span></div>
                                            </template>
                                        </td>
                                        <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="a.activo?'Sí':'No'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div x-show="tab==='auditoria'" class="p-5">
                    <h3 class="font-semibold text-[#25332D] mb-3">Auditoría administrativa</h3>
                    <div class="space-y-2">
                        <template x-if="auditorias.length===0"><p class="text-sm text-[#5F6963]">Sin eventos.</p></template>
                        <template x-for="a in auditorias" :key="a.id">
                            <div class="border border-[#E2E8F0] rounded-lg p-3 text-sm">
                                <div class="flex flex-wrap gap-2 items-center">
                                    <span class="font-semibold text-[#25332D]" x-text="a.accion"></span>
                                    <span class="text-xs text-[#5F6963]" x-text="a.created_at || ''"></span>
                                    <span class="text-xs text-[#5F6963]" x-text="a.usuario ? `por ${a.usuario}` : ''"></span>
                                </div>
                                <div class="text-xs text-[#5F6963] mt-1" x-text="`${a.estado_anterior || '-'} → ${a.estado_nuevo || '-'}`"></div>
                                <div class="text-xs text-[#5F6963] mt-1" x-show="a.documento_nombre_original" x-text="`Doc: ${a.documento_nombre_original}`"></div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div x-show="modalPlazo" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-xl p-6" @click.outside="modalPlazo=false">
            <h3 class="text-lg font-bold mb-4" x-text="formPlazo.id ? 'Editar parámetro de plazo' : 'Nuevo parámetro de plazo'"></h3>
            <form @submit.prevent="guardarPlazo()" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium mb-1">Tipo de plazo / fase *</label>
                        <select x-model="formPlazo.tipo_plazo" @change="formPlazo.subtipo = ''" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <template x-for="t in tiposPlazo" :key="t.codigo"><option :value="t.codigo" x-text="t.nombre"></option></template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Subtipo <span x-show="subtiposPlazoDisponibles.length">*</span></label>
                        <select x-model="formPlazo.subtipo" :required="subtiposPlazoDisponibles.length > 0" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="" x-text="subtiposPlazoDisponibles.length ? '-- Seleccione subtipo --' : 'No aplica'"></option>
                            <template x-for="s in subtiposPlazoDisponibles" :key="s.codigo"><option :value="s.codigo" x-text="s.nombre"></option></template>
                        </select>
                    </div>
                </div>
                <p class="text-xs text-[#5F6963]" x-show="subtiposPlazoDisponibles.length">El subtipo se define desde la naturaleza del expediente (administrada en “Tipos de plazo”), no desde el reglamento.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium mb-1">Modo de cálculo *</label>
                        <select x-model="formPlazo.modo_calculo" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="DIAS_HABILES">Días hábiles</option>
                            <option value="FECHA_MPA">Fecha límite por MPA</option>
                        </select>
                    </div>
                    <div><label class="block text-xs font-medium mb-1">Días hábiles <span x-show="formPlazo.modo_calculo==='DIAS_HABILES'">*</span></label><input type="number" min="1" x-model="formPlazo.dias_habiles" class="w-full border rounded-lg px-3 py-2 text-sm" :required="formPlazo.modo_calculo==='DIAS_HABILES'"></div>
                </div>
                <p class="text-xs text-[#5F6963]" x-show="formPlazo.modo_calculo==='FECHA_MPA'">FECHA_MPA: la fecha límite se toma del MPA aprobado (no por días fijos).</p>
                <div><label class="block text-xs font-medium mb-1">Base legal / nota</label><input x-model="formPlazo.base_legal" class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Ej. Art. X, Reglamento..."></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="formPlazo.activo"> Activo</label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="modalPlazo=false" class="px-4 py-2 rounded-lg border text-sm">Cancelar</button><button type="submit" class="px-4 py-2 rounded-lg bg-[#123F32] text-white text-sm">Guardar</button></div>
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
                <p class="text-xs text-[#5F6963]">Se clonará la configuración (requisitos/plazos/actuados) a un borrador nuevo. El PDF debe cargarse en la nueva versión.</p>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="modalVersion=false" class="px-4 py-2 rounded-lg border text-sm">Cancelar</button><button type="submit" class="px-4 py-2 rounded-lg bg-[#123F32] text-white text-sm">Crear versión</button></div>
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
        plazos:[], requisitos:[], actuados:[], tiposPlazo:[], subtiposPorTipo:{}, modosCalculo:['DIAS_HABILES','FECHA_MPA'],
        modalPlazo:false, formPlazo:{}, modalVersion:false, formVersion:{version:'',nombre:'',vigente_desde:'',vigente_hasta:''}, archivoPdf:null, reemplazandoPdf:false, subiendo:false,
        get subtiposPlazoDisponibles(){ return this.subtiposPorTipo[this.formPlazo.tipo_plazo] || []; },
        esVencida(){
            const hasta = this.reglamento?.vigente_hasta;
            if(!hasta) return false;
            const hoy = new Date();
            const hoyIso = `${hoy.getFullYear()}-${String(hoy.getMonth()+1).padStart(2,'0')}-${String(hoy.getDate()).padStart(2,'0')}`;
            return hasta < hoyIso;
        },
        faltantes(){
            const r = this.reglamento;
            if(!r) return [];
            const faltantes = [];
            if(!r.documento) faltantes.push('PDF normativo');
            if(!r.rol_sorteo) faltantes.push('rol de sorteo');
            if(!r.vigente_desde) faltantes.push('fecha de vigencia');
            if((r.conteos?.parametros_plazo ?? 0) === 0) faltantes.push('plazos por fase');
            if((r.conteos?.requisitos ?? 0) === 0) faltantes.push('requisitos');
            return faltantes;
        },
        seccionEstado(id){
            const conteos = this.reglamento?.conteos || {};
            if(id==='plazos'){
                const n = conteos.parametros_plazo ?? 0;
                return n > 0 ? {ok:true, texto:`${n} configurados`} : {ok:false, texto:'Pendiente · 0'};
            }
            if(id==='requisitos'){
                const n = conteos.requisitos ?? 0;
                return n > 0 ? {ok:true, texto:`${n} configurados`} : {ok:false, texto:'Pendiente · 0'};
            }
            if(id==='flujo'){
                const n = conteos.actuados ?? 0;
                return n > 0 ? {ok:true, texto:`${n} actuados`} : {ok:false, texto:'Pendiente · 0'};
            }
            return {ok:null, texto:'Historial de cambios'};
        },
        async cargar(){ this.cargando=true; this.error=null; try{ const {ok,data}=await window.apiFetch(`/api/admin/reglamentos/${this.reglamentoId}`); if(!ok) throw new Error(data?.message||'No se pudo cargar.'); this.reglamento=data.data; this.auditorias=data.auditorias||[]; await this.cargarTab(); } catch(e){ this.error=e.message; } finally { this.cargando=false; } },
        async cargarTab(){
            if(this.tab==='plazos'){ const {ok,data}=await window.apiFetch(`/api/admin/parametros-plazo?reglamento_id=${this.reglamentoId}`); if(ok){ this.plazos=data.data||[]; this.tiposPlazo=data.tipos_plazo||this.tiposPlazo; this.subtiposPorTipo=data.subtipos_por_tipo||{}; this.modosCalculo=data.modos_calculo||this.modosCalculo; } }
            if(this.tab==='requisitos'){ const {ok,data}=await window.apiFetch(`/api/admin/requisitos?reglamento_id=${this.reglamentoId}`); if(ok){ this.requisitos=data.data||[]; } }
            if(this.tab==='flujo'){ const {ok,data}=await window.apiFetch(`/api/admin/catalogo-actuados?reglamento_id=${this.reglamentoId}`); if(ok){ this.actuados=data.data||[]; } }
        },
        badgeEstado(e){ return {
            BORRADOR:'bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]',
            PUBLICADO:'bg-slate-100 text-[#25332D] border border-slate-200',
            VIGENTE:'bg-[#123F32]/10 text-[#123F32] border border-[#123F32]/25',
            HISTORICO:'bg-slate-100 text-[#5F6963] border border-slate-200'
        }[e] || 'bg-slate-100 text-[#5F6963] border border-slate-200'; },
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
            const alta = faltantes.flatMap(tipo => {
                const subtipos = this.subtiposPorTipo[tipo.codigo] || [];
                return subtipos.length
                    ? subtipos.map(s => ({ tipo_plazo: tipo.codigo, subtipo: s.codigo }))
                    : [{ tipo_plazo: tipo.codigo, subtipo: null }];
            });
            if(!confirm(`Se crearán ${alta.length} parámetros base (días hábiles = 5, editables) según el catálogo de subtipos. ¿Continuar?`)) return;
            for (const item of alta){
                const {ok,data} = await window.apiFetch('/api/admin/parametros-plazo', {method:'POST', body:{ reglamento_id:this.reglamentoId, tipo_plazo:item.tipo_plazo, subtipo:item.subtipo, modo_calculo:'DIAS_HABILES', dias_habiles:5, base_legal:null, activo:true }});
                if(!ok){ this.error = data?.message || `No se pudo crear ${item.tipo_plazo}.`; break; }
            }
            await this.cargarTab(); await this.cargar();
        }
    }
}
</script>
@endsection
