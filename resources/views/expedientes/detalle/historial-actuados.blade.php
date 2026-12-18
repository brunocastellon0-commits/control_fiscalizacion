<div class="bg-white rounded-xl border border-[#2A5F6F]/20 shadow-sm overflow-hidden" x-data="{ abierto: false }">
    <button type="button" @click="abierto = !abierto"
        class="w-full bg-[#2A5F6F]/10 px-4 py-3 flex items-center justify-between gap-2 text-left hover:bg-[#2A5F6F]/20 transition-colors"
        :class="abierto ? 'border-b border-[#2A5F6F]/20' : ''">
        <h3 class="text-sm font-bold text-[#2A5F6F] uppercase tracking-wide flex items-center gap-2">
            <i class="fa-solid fa-file-lines text-[#2A5F6F]"></i> Historial de actuados
        </h3>
        <div class="flex items-center gap-2.5">
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-white text-[#2A5F6F] border border-[#2A5F6F]/20"
                x-text="(expediente.actuados || []).length + ' registro(s)'"></span>
            <i class="fa-solid fa-chevron-down text-xs text-gris transition-transform duration-300 ease-out"
                :class="abierto ? 'rotate-180' : 'rotate-0'"></i>
        </div>
    </button>
    <div class="grid transition-[grid-template-rows] duration-300 ease-in-out"
        :class="abierto ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
        <div class="overflow-hidden min-h-0">
            <div class="p-4">
                <template x-if="actuadosDescendentes().length > 0">
                    <ul class="space-y-2">
                        <template x-for="actuado in actuadosDescendentes()" :key="actuado.id">
                            <li class="p-3 rounded-lg border border-gris-claro border-l-[3px] flex items-start gap-3 transition-colors"
                                :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                    ? 'bg-verde-institucional/[0.04] border-l-verde-institucional'
                                    : ((actuado.actuado_referencia_id ?? null) !== null
                                        ? 'bg-amber-50/50 border-l-amber-500/80'
                                        : 'bg-azul-petroleo/[0.03] border-l-azul-petroleo')">
                                <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                                    :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                        ? 'bg-verde-institucional/10 text-verde-profundo'
                                        : ((actuado.actuado_referencia_id ?? null) !== null
                                            ? 'bg-amber-100/70 text-amber-800'
                                            : 'bg-azul-petroleo/10 text-azul-petroleo')">
                                    <i class="fa-solid text-xs"
                                        :class="(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id)
                                            ? 'fa-arrow-right-arrow-left'
                                            : ((actuado.actuado_referencia_id ?? null) !== null ? 'fa-pen-to-square' : 'fa-file-signature')"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                                        <span class="text-[11px] font-extrabold uppercase tracking-wide text-[#065F46] bg-[#065F46]/15 px-2 py-0.5 rounded"
                                            x-text="formatDate(actuado.fecha_hora || actuado.created_at)"></span>
                                        <span class="text-sm font-semibold text-grafito"
                                            x-text="actuado.tipo_actuado?.nombre || actuado.tipo_actuado?.codigo || 'Actuado'"></span>
                                        <span x-show="actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id"
                                            class="text-[10px] px-2 py-0.5 rounded-full bg-verde-institucional/10 text-verde-profundo font-bold uppercase">Cambio de fase</span>
                                        <span x-show="!(actuado.estado_anterior_id && actuado.estado_nuevo_id && actuado.estado_anterior_id !== actuado.estado_nuevo_id) && (actuado.actuado_referencia_id ?? null) === null"
                                            class="text-[10px] px-2 py-0.5 rounded-full bg-azul-petroleo/10 text-azul-petroleo font-bold uppercase">Actuado</span>
                                        <span x-show="(actuado.actuado_referencia_id ?? null) !== null"
                                            class="text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold uppercase"
                                            :title="`Corrige el actuado #${actuado.actuado_referencia_id}`">Enmienda</span>
                                        <span x-show="esActuadoEnmendado(actuado)"
                                            class="text-[10px] px-1.5 py-0.5 rounded bg-verde-institucional/15 text-verde-profundo font-bold uppercase"
                                            title="Este actuado ya tiene una enmienda registrada">Enmendado</span>
                                    </div>
                                    <p class="text-xs text-gris mt-0.5 break-words" x-text="actuado.descripcion || ''"></p>
                                </div>
                                <button type="button" x-show="puedeEnmendarActuado(actuado)"
                                    @click="abrirModalEnmiendaActuado(actuado)"
                                    title="Corrige el respaldo o detalle de este actuado; el original permanece inmutable"
                                    class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#7C3AED] bg-white text-xs font-semibold text-[#7C3AED] hover:bg-[#7C3AED]/10 transition-colors">
                                    <i class="fa-solid fa-pen-to-square"></i> Enmendar
                                </button>
                                <button type="button" x-show="puedeCrearNuredHijo() && esInformeTecnicoConRecomendacion(actuado)"
                                    @click="abrirModalNuredHijo(actuado)"
                                    title="Crear un NUREJ hijo a partir de este informe recomendado"
                                    class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-verde-institucional bg-white text-xs font-semibold text-verde-profundo hover:bg-verde-institucional/10 transition-colors">
                                    <i class="fa-solid fa-code-branch"></i> Crear NUREJ hijo
                                </button>
                                <button type="button" @click="abrirAdjuntoActuado(actuado)"
                                    :disabled="!(actuado.adjuntos || []).length"
                                    :title="(actuado.adjuntos || []).length
                                        ? 'Abre el PDF adjunto de este actuado'
                                        : 'Este actuado no tiene documento adjunto'"
                                    class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-medium hover:bg-blue-100 transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-blue-50">
                                    <i class="fa-solid fa-eye"></i> Ver actuado
                                </button>
                                <button type="button" x-show="actuado.tipo_actuado?.codigo === 'ACT_OBSERVACION'"
                                    @click="imprimirFormatoObservacion(actuado)"
                                    title="Imprime el formato de observación entregado al interesado"
                                    class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gris-claro bg-white text-xs font-medium text-grafito hover:bg-gris-claro/40 transition">
                                    <i class="fa-solid fa-print"></i> Formato
                                </button>
                            </li>
                        </template>
                    </ul>
                </template>
                <template x-if="actuadosDescendentes().length === 0">
                    <p class="text-sm text-gris text-center py-4">Aún no hay actuados registrados en este expediente.</p>
                </template>
            </div>
        </div>
    </div>
</div>
