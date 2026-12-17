<div class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden" x-data="{ abierto: false }">
    <button type="button" @click="abierto = !abierto"
        class="w-full bg-gris-claro/60 px-4 py-3 flex items-center justify-between gap-2 text-left hover:bg-gris-claro/80 transition-colors"
        :class="abierto ? 'border-b border-gris-claro' : ''">
        <h3 class="text-sm font-bold text-grafito uppercase tracking-wide flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-verde-institucional"></i> Ampliación de plazo
        </h3>
        <div class="flex items-center gap-2.5">
            <span x-show="tieneActuado('ACT_APROBAR_AMPLIACION')"
                class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                Aprobada
            </span>
            <span x-show="tieneActuado('ACT_SOLICITAR_AMPLIACION') && !tieneActuado('ACT_APROBAR_AMPLIACION')"
                class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200">
                En espera
            </span>
            <span x-show="!tieneActuado('ACT_SOLICITAR_AMPLIACION') && !tieneActuado('ACT_APROBAR_AMPLIACION')"
                class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-white text-gris border border-gris-claro">
                Disponible
            </span>
            <i class="fa-solid fa-chevron-down text-xs text-gris transition-transform duration-300 ease-out"
                :class="abierto ? 'rotate-180' : 'rotate-0'"></i>
        </div>
    </button>
    <div class="grid transition-[grid-template-rows] duration-300 ease-in-out"
        :class="abierto ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
        <div class="overflow-hidden min-h-0">
            <div class="p-4 space-y-3">
                <template x-if="tieneActuado('ACT_APROBAR_AMPLIACION')">
                    <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                        <i class="fa-solid fa-circle-check mr-1.5"></i> Ampliación excepcional de <span x-text="expediente?.ampliacion_dias_habiles"></span> días hábiles aprobada por la Encargada.
                    </p>
                </template>
                <template x-if="!tieneActuado('ACT_APROBAR_AMPLIACION') && !tieneActuado('ACT_SOLICITAR_AMPLIACION')">
                    <p class="text-xs text-gris">
                        La ampliación excepcional de <span x-text="expediente?.ampliacion_dias_habiles"></span> días hábiles requiere respaldo PDF y aprobación de la Encargada.
                    </p>
                </template>
                <template x-if="tieneActuado('ACT_SOLICITAR_AMPLIACION') && !tieneActuado('ACT_APROBAR_AMPLIACION')">
                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                        <i class="fa-solid fa-hourglass-half mr-1.5"></i> Solicitud enviada, en espera de visto bueno de la Encargada.
                    </p>
                </template>

                <form @submit.prevent="submitAmpliacion()"
                    x-show="!esEncargada() && expediente?.ampliacion_puede_solicitar && pasoEditable() && estadoCodigo() === 'EN_EJECUCION' && !tieneActuado('ACT_SOLICITAR_AMPLIACION')"
                    x-cloak class="space-y-3 border-t border-gris-claro pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <input type="file" accept="application/pdf,.pdf"
                            @change="archivoAmpliacion = $event.target.files[0] || null"
                            title="PDF obligatorio de respaldo de la solicitud de ampliación."
                            class="archivo-pdf text-xs text-grafito">
                        <button type="submit" :disabled="submittingAmpliacion || !archivoAmpliacion"
                            :title="`Solicita ${expediente?.ampliacion_dias_habiles} días hábiles adicionales sujetos a aprobación de la Encargada`"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-verde-institucional bg-verde-institucional/10 text-verde-profundo text-xs font-semibold hover:bg-verde-institucional hover:text-white transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="fa-solid fa-paper-plane"></i> Solicitar ampliación
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
