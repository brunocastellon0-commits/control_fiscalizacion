<div class="bg-white rounded-xl border border-[#2A5F6F]/20 shadow-sm overflow-hidden">
    <div class="bg-[#2A5F6F]/10 px-4 py-3 border-b border-[#2A5F6F]/20 flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-sm font-bold text-[#2A5F6F] uppercase"><i class="fa-solid fa-calendar-days text-[#2A5F6F] mr-2"></i> Planificación</h3>
        <span class="text-xs font-semibold px-2 py-1 rounded border"
            :class="pasoPorCodigo('planificacion')?.estado === 'completado'
                ? 'bg-green-50 border-green-200 text-green-800'
                : (pasoPorCodigo('planificacion')?.estado === 'activo'
                    ? 'bg-amber-50 border-amber-200 text-amber-800'
                    : 'bg-gris-claro border-gris-claro text-gris')"
            x-text="etiquetaPaso('planificacion')"></span>
    </div>

    <div class="p-4 space-y-4">
        <p class="text-xs text-gris">
            El Técnico carga el Cronograma de Trabajo (Acuerdo 022) y los Auditores registran el MPA (Acuerdos 054 y 055). La ejecución arranca al registrar la planificación; la Encargada revisa y da el Visto Bueno desde su bandeja de supervisión.
        </p>

        <template x-if="actuadoDe('ACT_CRONOGRAMA_TRABAJO') || actuadoDe('ACT_MPA')">
            <div class="rounded-lg border border-gris-claro bg-gris-claro/30 p-4 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-verde-profundo">
                    Documento presentado: <span x-text="actuadoDe('ACT_CRONOGRAMA_TRABAJO')?.tipo_actuado?.nombre || actuadoDe('ACT_MPA')?.tipo_actuado?.nombre"></span>
                </p>
                <p class="text-sm text-gris whitespace-pre-line" x-text="(actuadoDe('ACT_CRONOGRAMA_TRABAJO') || actuadoDe('ACT_MPA'))?.descripcion || ''"></p>
                <template x-if="(actuadoDe('ACT_CRONOGRAMA_TRABAJO') || actuadoDe('ACT_MPA'))?.adjuntos?.length">
                    <a :href="`/api/adjuntos/${(actuadoDe('ACT_CRONOGRAMA_TRABAJO') || actuadoDe('ACT_MPA')).adjuntos[0].id}/descargar`" target="_blank"
                        class="inline-flex items-center gap-2 text-xs text-verde-institucional hover:underline">
                        <i class="fa-solid fa-file-pdf"></i> Ver documento adjunto
                    </a>
                </template>
                <template x-if="tieneActuado('ACT_VISTO_BUENO_PLANIFICACION')">
                    <p class="text-xs font-semibold text-green-800"><i class="fa-solid fa-circle-check mr-1"></i> Visto Bueno aprobado por la Encargada.</p>
                </template>
            </div>
        </template>

        <form @submit.prevent="submitPlanificacion()" x-show="pasoEditable() && !esEncargada() && expediente?.planificacion_actuado_codigo"
            x-cloak class="space-y-3 border-t border-gris-claro pt-4">
            <p class="text-sm font-semibold text-grafito" x-text="usaCronograma() ? 'Cargar Cronograma de Trabajo' : 'Registrar MPA'"></p>
            <div x-show="!usaCronograma()">
                <label class="block text-xs font-semibold text-grafito uppercase mb-1">Plazo del MPA (días hábiles) <span class="text-[#F15A24]">*</span></label>
                <input type="number" min="1" max="32767" step="1" x-model.number="formPlanificacion.dias_habiles_propuestos" :required="!usaCronograma()"
                    class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 focus:border-verde-institucional focus:ring-verde-institucional">
            </div>
            <div>
                <label class="block text-xs font-semibold text-grafito uppercase mb-1">Documento PDF <span class="text-[#F15A24]">*</span></label>
                <input type="file" accept=".pdf,application/pdf" @change="archivoPlanificacion = $event.target.files[0] || null" required
                    class="archivo-pdf w-full text-xs text-grafito">
                <p class="mt-1 text-[11px] text-gris">PDF, máximo 20 MB.</p>
            </div>
            <p x-show="errorPlanificacion" x-text="errorPlanificacion" class="text-sm text-[#B53F12]"></p>
            <div class="flex justify-end">
                <button type="submit" :disabled="submittingPlanificacion"
                    title="Registra el Cronograma o MPA e inicia la ejecución"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional disabled:opacity-50">
                    <i class="fa-solid" :class="submittingPlanificacion ? 'fa-spinner fa-spin' : 'fa-upload'"></i>
                    <span x-text="submittingPlanificacion ? 'Guardando...' : (usaCronograma() ? 'Subir cronograma' : 'Registrar MPA')"></span>
                </button>
            </div>
        </form>

        @include('expedientes.detalle.visto-bueno-mpa')
    </div>
</div>
