<div x-show="modalNuredHijoOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-grafito/60 p-4" x-cloak>
    <div class="bg-white rounded-xl shadow-2xl max-w-xl w-full overflow-hidden border border-gris-claro" @click.away="modalNuredHijoOpen = false">
        <div class="bg-verde-profundo text-white px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-base"><i class="fa-solid fa-code-branch mr-2"></i>Crear NUREJ hijo</h3>
                <p class="text-xs text-white/75 mt-1">La nueva auditoría tendrá un proceso independiente.</p>
            </div>
            <button type="button" @click="modalNuredHijoOpen = false" class="text-white/70 hover:text-white" aria-label="Cerrar">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form @submit.prevent="crearNuredHijo()" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-grafito uppercase mb-1">Informe técnico con recomendación <span class="text-[#F15A24]">*</span></label>
                <select x-model="formNuredHijo.informe_actuado_id" required class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2.5 focus:border-verde-institucional focus:ring-verde-institucional text-grafito bg-white">
                    <option value="">Seleccione el informe que fundamenta la creación</option>
                    <template x-for="informe in informesTecnicosConRecomendacion()" :key="informe.id">
                        <option :value="String(informe.id)" x-text="`${informe.tipo_actuado?.nombre || 'Informe técnico'} · ${formatDate(informe.fecha_hora)}`"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-grafito uppercase mb-1">Motivo de la creación <span class="text-[#F15A24]">*</span></label>
                <textarea x-model="formNuredHijo.motivo" required minlength="10" maxlength="5000" rows="3"
                    class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2.5 focus:border-verde-institucional focus:ring-verde-institucional text-grafito"
                    placeholder="Indique el motivo de la nueva auditoría relacionado con el informe seleccionado."></textarea>
            </div>

            <p x-show="errorNuredHijo" class="text-sm text-[#B53F12] bg-[#F15A24]/10 border border-[#F15A24]/20 rounded-lg p-3">
                <i class="fa-solid fa-circle-exclamation mr-1"></i><span x-text="errorNuredHijo"></span>
            </p>

            <div class="flex justify-end gap-3 pt-3 border-t border-gris-claro">
                <button type="button" @click="modalNuredHijoOpen = false" :disabled="submittingNuredHijo"
                    class="px-4 py-2 bg-gris-claro text-grafito rounded-lg text-sm font-medium hover:bg-gris-claro/70 disabled:opacity-50">Cancelar</button>
                <button type="submit" :disabled="submittingNuredHijo || !formNuredHijo.informe_actuado_id || formNuredHijo.motivo.trim().length < 10"
                    class="px-5 py-2 bg-verde-profundo text-white rounded-lg text-sm font-semibold hover:bg-verde-institucional disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fa-solid" :class="submittingNuredHijo ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                    <span class="ml-2" x-text="submittingNuredHijo ? 'Creando...' : 'Crear NUREJ hijo'"></span>
                </button>
            </div>
        </form>
    </div>
</div>
