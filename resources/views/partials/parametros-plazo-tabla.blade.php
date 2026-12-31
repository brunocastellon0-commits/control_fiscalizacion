@props(['modoDetalle' => false])
<div x-init="init()">
    @if ($modoDetalle)
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3 px-5 py-4 border-b border-gray-200">
            <div>
                <h3 class="font-semibold text-slate-800">Plazos por fase / tipo</h3>
                <p class="text-xs text-slate-500 mt-1">Defina cuántos días hábiles tiene cada fase/proceso o la fecha límite derivada del MPA aprobado. La edición se bloquea automáticamente en versiones publicadas/vigentes/históricas.</p>
            </div>
            <button type="button" @click="abrirCrear()" :disabled="reglamentoCongelado"
                class="shrink-0 bg-[#0F4C3A] text-white px-3 py-2 rounded-lg text-sm font-semibold hover:bg-[#0B3A2C] disabled:opacity-50">
                <i class="fa-solid fa-plus mr-1"></i> Nuevo parámetro
            </button>
        </div>
    @endif

    <template x-if="error"><div class="mx-6 mt-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm" x-text="error"></div></template>
    <template x-if="reglamentoId && reglamentoCongelado"><div class="mx-6 mt-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-3 text-sm"><i class="fa-solid fa-lock mr-2"></i>Reglamento congelado: no se puede modificar su configuración. Use “Nueva versión” desde el detalle del reglamento.</div></template>

    <div x-show="!reglamentoId" x-cloak class="px-6 py-14 text-center">
        <span class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#ECFDF5] text-[#0F4C3A] mb-4 border border-[#0F4C3A]/10">
            <i class="fa-solid fa-scale-balanced text-xl"></i>
        </span>
        <h3 class="text-base font-semibold text-slate-800">Seleccione un reglamento</h3>
        <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">
            Elija una versión de reglamento en el selector superior para consultar o configurar sus plazos reglamentarios en días hábiles.
        </p>
    </div>

    <div x-show="reglamentoId && cargando" x-cloak class="px-6 py-14 text-center">
        <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-[#0F4C3A] mb-3">
            <i class="fa-solid fa-spinner fa-spin text-lg"></i>
        </span>
        <p class="text-sm font-medium text-slate-600">Cargando parámetros de plazo...</p>
    </div>

    <div x-show="reglamentoId && !cargando && items.length === 0" x-cloak class="px-6 py-14 text-center">
        <span class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#F1F5F9] text-[#64748B] mb-4 border border-slate-200/80">
            <i class="fa-solid fa-hourglass-half text-xl"></i>
        </span>
        <h3 class="text-base font-semibold text-slate-800">Todavía no hay parámetros configurados</h3>
        <p class="text-sm text-slate-500 mt-1 max-w-lg mx-auto" x-show="!reglamentoCongelado">
            Este reglamento está en borrador y aún no tiene plazos definidos. Agregue los días hábiles por fase o la fecha límite derivada del MPA aprobado.
        </p>
        <p class="text-sm text-slate-500 mt-1 max-w-lg mx-auto" x-show="reglamentoCongelado">
            Esta versión está congelada y no registró parámetros de plazo. Cree una nueva versión desde el detalle del reglamento para poder configurarlos.
        </p>
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
            <button type="button" @click="abrirCrear()" x-show="!reglamentoCongelado"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C] transition">
                <i class="fa-solid fa-plus"></i> Nuevo parámetro
            </button>
            @unless ($modoDetalle)
                <a :href="`/administrador/reglamentos/${reglamentoId}`"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-slate-700 hover:bg-gray-50 transition">
                    <i class="fa-solid fa-sliders"></i> Ir a configuración del reglamento
                </a>
            @endunless
        </div>
    </div>

    @if ($modoDetalle)
        <div class="overflow-auto" x-show="reglamentoId && !cargando && items.length > 0" x-cloak>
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
                    <template x-for="p in items" :key="p.id">
                        <tr class="border-b border-[#E2E8F0] hover:bg-gray-50/70 transition-colors">
                            <td class="px-3 py-3 border-b border-[#E2E8F0]"><div class="font-medium text-[#25332D]" x-text="p.tipo_plazo_nombre || p.tipo_plazo"></div><div class="text-[11px] text-[#5F6963] font-mono" x-text="p.tipo_plazo"></div></td>
                            <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="p.subtipo || '—' "></td>
                            <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="p.modo_calculo"></td>
                            <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#25332D]" x-text="p.dias_habiles ?? '-' "></td>
                            <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="p.base_legal || '-' "></td>
                            <td class="px-3 py-3 border-b border-[#E2E8F0] text-[#5F6963]" x-text="p.activo ? 'Sí' : 'No'"></td>
                            <td class="px-3 py-3 border-b border-[#E2E8F0] text-right whitespace-nowrap">
                                <button type="button" @click="abrirEditar(p)" :disabled="reglamentoCongelado" class="text-[#123F32] px-2 disabled:opacity-40" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                <button type="button" @click="eliminar(p)" :disabled="reglamentoCongelado" class="text-[#B91C1C] px-2 disabled:opacity-40" title="Desactivar"><i class="fa-solid fa-ban"></i></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    @else
        <div class="overflow-auto" x-show="reglamentoId && !cargando && items.length > 0" x-cloak>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-slate-600"><tr><th class="text-left px-4 py-3">Tipo</th><th class="text-left px-4 py-3">Subtipo</th><th class="text-left px-4 py-3">Modo</th><th class="text-left px-4 py-3">Días hábiles</th><th class="text-left px-4 py-3">Base legal</th><th class="text-left px-4 py-3">Activo</th><th class="text-right px-4 py-3">Acciones</th></tr></thead>
                <tbody>
                    <template x-for="p in items" :key="p.id">
                        <tr class="border-t border-gray-100 hover:bg-gray-50/70 transition-colors">
                            <td class="px-4 py-3"><div class="font-medium" x-text="p.tipo_plazo_nombre || p.tipo_plazo"></div><div class="text-[11px] text-slate-400 font-mono" x-text="p.tipo_plazo"></div></td>
                            <td class="px-4 py-3" x-text="p.subtipo || '—'"></td>
                            <td class="px-4 py-3"><span class="inline-flex px-2 py-0.5 rounded-full text-xs" :class="p.modo_calculo==='FECHA_MPA'?'bg-blue-100 text-blue-700':'bg-slate-100 text-slate-700'" x-text="etiquetaModo(p.modo_calculo)"></span></td>
                            <td class="px-4 py-3" x-text="p.modo_calculo==='FECHA_MPA' ? 'Según MPA' : (p.dias_habiles ?? '—')"></td>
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
    @endif

    <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" @keydown.escape.window="if (modal) cerrarModal()">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#0F4C3A] border border-[#0F4C3A]/10 shrink-0">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </span>
                    <div>
                        <h3 class="text-lg font-bold text-slate-800" x-text="form.id ? 'Editar parámetro de plazo' : 'Nuevo parámetro de plazo'"></h3>
                        <p class="text-xs text-slate-500 mt-0.5">Defina a qué fase corresponde el plazo y cómo se obtiene su fecha límite en este reglamento.</p>
                    </div>
                </div>
                <button type="button" @click="cerrarModal()" class="text-slate-400 hover:text-slate-600 p-1" title="Cerrar"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form @submit.prevent="guardar()" class="p-6 space-y-6">
                <template x-if="error">
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm flex items-start gap-2">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                        <span x-text="error"></span>
                    </div>
                </template>

                <section class="space-y-4">
                    <div class="flex items-center gap-2 border-b border-gray-100 pb-2">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#0F4C3A] text-white text-xs font-semibold">1</span>
                        <h4 class="text-sm font-semibold text-slate-800">Clasificación del plazo</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo de plazo / fase <span class="text-red-600">*</span></label>
                            <select x-model="form.tipo_plazo" @change="onTipoChange()" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]/30 focus:border-[#0F4C3A]">
                                <template x-for="t in tiposPlazo" :key="t.codigo"><option :value="t.codigo" x-text="t.nombre"></option></template>
                            </select>
                            <p class="text-[11px] text-slate-500 mt-1">Fase o trámite del expediente al que se aplica este plazo.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Subtipo <span x-show="subtiposDisponibles.length" class="text-red-600">*</span></label>
                            <select x-model="form.subtipo" :required="subtiposDisponibles.length > 0" :disabled="subtiposDisponibles.length === 0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]/30 focus:border-[#0F4C3A] disabled:bg-slate-50 disabled:text-slate-400">
                                <option value="" x-text="subtiposDisponibles.length ? '-- Seleccione subtipo --' : 'No aplica'"></option>
                                <template x-for="s in subtiposDisponibles" :key="s.codigo"><option :value="s.codigo" x-text="s.nombre"></option></template>
                            </select>
                            <p class="text-[11px] text-slate-500 mt-1" x-show="subtiposDisponibles.length">
                                Naturaleza del expediente. Se administra en
                                <a href="{{ route('administrador.tipos-plazo') }}" target="_blank" rel="noopener" class="text-[#0F4C3A] font-medium underline">Tipos de plazo</a>.
                            </p>
                            <div x-show="!subtiposDisponibles.length" x-cloak class="mt-2 rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 text-[11px] text-slate-600 leading-relaxed">
                                <i class="fa-solid fa-circle-info text-[#0F4C3A] mr-1"></i>
                                <span x-text="`Los subtipos no aplican a «${nombreTipo(form.tipo_plazo)}»: este tipo no tiene subtipos registrados en el catálogo.`"></span>
                                <template x-if="tiposConSubtipos.length">
                                    <span x-text="` Los subtipos solo están disponibles para: ${tiposConSubtipos.join(', ')}.`"></span>
                                </template>
                                <a href="{{ route('administrador.tipos-plazo') }}" target="_blank" rel="noopener" class="text-[#0F4C3A] font-medium underline ml-1">Administrar tipos y subtipos</a>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="space-y-4">
                    <div class="flex items-center gap-2 border-b border-gray-100 pb-2">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#0F4C3A] text-white text-xs font-semibold">2</span>
                        <h4 class="text-sm font-semibold text-slate-800">Cómo se calcula el plazo</h4>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Modo de cálculo <span class="text-red-600">*</span></label>
                        <select x-model="form.modo_calculo" @change="onModoChange()" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]/30 focus:border-[#0F4C3A]">
                            <template x-for="m in modosCalculo" :key="m"><option :value="m" x-text="etiquetaModo(m)"></option></template>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1" x-text="ayudaModo()"></p>
                    </div>
                    <div x-show="form.modo_calculo === 'DIAS_HABILES'" x-cloak class="sm:max-w-xs">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Días hábiles <span class="text-red-600">*</span></label>
                        <input type="number" min="1" max="3650" x-model="form.dias_habiles" :required="form.modo_calculo === 'DIAS_HABILES'" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0F4C3A]/30 focus:border-[#0F4C3A]">
                        <p class="text-[11px] text-slate-500 mt-1">Cantidad de días hábiles (descontando feriados) para este plazo.</p>
                    </div>
                </section>

                <section class="space-y-3">
                    <div class="flex items-center gap-2 border-b border-gray-100 pb-2">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#0F4C3A] text-white text-xs font-semibold">3</span>
                        <h4 class="text-sm font-semibold text-slate-800">Estado</h4>
                    </div>
                    <label class="flex items-start gap-2.5 rounded-lg border border-gray-200 px-3 py-2.5 cursor-pointer hover:bg-gray-50">
                        <input type="checkbox" x-model="form.activo" class="mt-0.5">
                        <span>
                            <span class="block text-sm font-medium text-slate-800">Activo</span>
                            <span class="block text-[11px] text-slate-500">Disponible para aplicarse a los expedientes de este reglamento.</span>
                        </span>
                    </label>
                </section>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                    <button type="button" @click="cerrarModal()" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-slate-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F4C3A] text-white text-sm font-semibold hover:bg-[#0B3A2C]"><i class="fa-solid fa-floppy-disk mr-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
