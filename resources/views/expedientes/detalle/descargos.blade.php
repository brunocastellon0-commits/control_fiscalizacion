    <div class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
        <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro">
            <h3 class="text-sm font-bold text-grafito uppercase"><i class="fa-solid fa-scale-balanced text-verde-institucional mr-2"></i> Fase de descargos (Acuerdo 055)</h3>
        </div>
        <div class="p-4 space-y-4">
            <template x-if="!tieneActuado('ACT_COMUNICACION_HALLAZGOS')">
                <p class="text-xs text-gris">Comunique los hallazgos al auditado para iniciar el plazo de 5 días hábiles de descargos.</p>
            </template>
            <template x-if="tieneActuado('ACT_COMUNICACION_HALLAZGOS') && !tieneActuado('ACT_RECEPCION_DESCARGOS')">
                <p class="rounded-lg border px-3 py-2 text-xs" :class="pasoPorCodigo('descargos')?.estado === 'completado' ? 'border-green-200 bg-green-50 text-green-800' : 'border-amber-300 bg-amber-50 text-amber-900'">
                    <i class="fa-solid mr-1" :class="pasoPorCodigo('descargos')?.estado === 'completado' ? 'fa-circle-check' : 'fa-hourglass-half'"></i>
                    <span x-text="pasoPorCodigo('descargos')?.estado === 'completado' ? 'Vencio el plazo de 5 dias habiles sin recepcion. El MPA se reanudo con el tiempo restante.' : 'Descargos en curso. El reloj principal de la auditoria esta pausado.'"></span>
                </p>
            </template>
            <template x-if="tieneActuado('ACT_RECEPCION_DESCARGOS')">
                <p class="text-xs font-semibold text-green-800"><i class="fa-solid fa-circle-check mr-1"></i> Descargos recibidos; la ejecución se reanudó.</p>
            </template>

            <form @submit.prevent="submitDescargos('recibir')" x-show="!esEncargada() && pasoEditable() && pasoPorCodigo('descargos')?.estado === 'activo' && tieneActuado('ACT_COMUNICACION_HALLAZGOS') && !tieneActuado('ACT_RECEPCION_DESCARGOS')"
                x-cloak class="space-y-3 border-t border-gris-claro pt-3">
                <p class="text-sm font-semibold text-grafito">Registrar recepción de descargos</p>
                <input type="file" accept=".pdf,application/pdf" @change="archivoRecepcion = $event.target.files[0] || null" required
                    class="archivo-pdf w-full text-xs text-grafito">
                <div class="flex justify-end">
                    <button type="submit" :disabled="submittingDescargos"
                        title="Cierra la fase de descargos y habilita el Informe Final"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional disabled:opacity-50">
                        <i class="fa-solid fa-inbox"></i> Registrar descargos
                    </button>
                </div>
            </form>
        </div>
    </div>