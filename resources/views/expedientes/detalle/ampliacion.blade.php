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
                            <i class="fa-solid" :class="submittingAmpliacion ? 'fa-spinner fa-spin' : 'fa-paper-plane'"></i>
                            <span x-text="submittingAmpliacion ? 'Enviando...' : 'Solicitar ampliación'"></span>
                        </button>
                    </div>
                </form>

                <div x-show="esEncargada() && estadoCodigo() === 'PENDIENTE_APROBACION_AMPLIACION' && tieneActuado('ACT_SOLICITAR_AMPLIACION') && !tieneActuado('ACT_APROBAR_AMPLIACION')"
                    x-cloak class="border-t border-gris-claro pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-gris">Revise la solicitud y apruebe la ampliación para devolver el expediente al operador.</p>
                        <button type="button" @click="submitAprobarAmpliacion()"
                            :disabled="submittingAprobarAmpliacion"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-xs font-semibold hover:bg-verde-institucional transition disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="fa-solid" :class="submittingAprobarAmpliacion ? 'fa-spinner fa-spin' : 'fa-circle-check'"></i>
                            <span x-text="submittingAprobarAmpliacion ? 'Aprobando...' : 'Aprobar ampliación'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

    <!-- Modal: solicitud de ampliación enviada -->
    <div x-show="modalAmpliacionEnviadaOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-[2px] p-4" x-cloak>
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-white/20"
            @click.away="modalAmpliacionEnviadaOpen = false; window.location.href = '/expedientes'">
            <div class="bg-verde-profundo px-6 py-4 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-white/15 flex items-center justify-center">
                        <i class="fa-solid fa-paper-plane text-white"></i>
                    </div>
                    <div>
                        <p class="text-white font-bold text-sm">Solicitud enviada</p>
                        <p class="text-white/70 text-xs">Ampliación de plazo</p>
                    </div>
                </div>
                <button type="button" @click="modalAmpliacionEnviadaOpen = false; window.location.href = '/expedientes'" class="text-white/70 hover:text-white transition" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="px-6 py-5 space-y-3">
                <p class="text-sm text-grafito" x-text="mensajeAmpliacionEnviada || 'La solicitud de ampliación fue enviada a la Encargada para su aprobación.'"></p>
                <p class="text-xs text-gris">El expediente quedará en la bandeja de la Encargada hasta que se apruebe la ampliación.</p>
            </div>
            <div class="px-6 pb-5 flex justify-end">
                <button type="button" @click="modalAmpliacionEnviadaOpen = false; window.location.href = '/expedientes'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional transition">
                    <i class="fa-solid fa-arrow-left"></i> Ir a la bandeja
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: ampliación aprobada -->
    <div x-show="modalAmpliacionAprobadaOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-[2px] p-4" x-cloak>
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-white/20"
            @click.away="modalAmpliacionAprobadaOpen = false; window.location.href = '/bandeja-supervision'">
            <div class="bg-verde-profundo px-6 py-4 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-white/15 flex items-center justify-center">
                        <i class="fa-solid fa-circle-check text-white"></i>
                    </div>
                    <div>
                        <p class="text-white font-bold text-sm">Ampliación aprobada</p>
                        <p class="text-white/70 text-xs">Solicitud aprobada para el técnico</p>
                    </div>
                </div>
                <button type="button" @click="modalAmpliacionAprobadaOpen = false; window.location.href = '/bandeja-supervision'" class="text-white/70 hover:text-white transition" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="px-6 py-5 space-y-3">
                <p class="text-sm text-grafito" x-text="mensajeAmpliacionAprobada || 'Se aprobó la ampliación para el técnico. El expediente regresó a ejecución en su bandeja.'"></p>
                <p class="text-xs text-gris">El expediente ya no está en tu bandeja de supervisión.</p>
            </div>
            <div class="px-6 pb-5 flex justify-end">
                <button type="button" @click="modalAmpliacionAprobadaOpen = false; window.location.href = '/bandeja-supervision'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional transition">
                    <i class="fa-solid fa-arrow-left"></i> Ir a bandeja de supervisión
                </button>
            </div>
        </div>
    </div>
