<div class="space-y-4">
    <div class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
        <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-grafito uppercase"><i class="fa-solid fa-magnifying-glass-chart text-verde-institucional mr-2"></i> Ejecuci&oacute;n de la investigaci&oacute;n</h3>
            <span class="text-xs font-semibold px-2 py-1 rounded border"
                :class="pasoPorCodigo('ejecucion')?.estado === 'completado'
                    ? 'bg-green-50 border-green-200 text-green-800'
                    : (pasoPorCodigo('ejecucion')?.estado === 'activo'
                        ? 'bg-amber-50 border-amber-200 text-amber-800'
                        : 'bg-gris-claro border-gris-claro text-gris')"
                x-text="etiquetaPaso('ejecucion')"></span>
        </div>
        <div class="p-4 space-y-4" x-data="{ accionHover: null, codigosEjecucion: ['ACT_SOLICITUD_INFORMACION','ACT_SOLICITUD_DESGLOSE','ACT_SOLICITUD_INSPECCION_INSITU','ACT_SOLICITUD_COPIAS_LEGALIZADAS','ACT_ACTA_VEEDURIA','ACT_ACTA_ENTREGA_DOCUMENTACION','ACT_RECEPCION_DESCARGOS','ACT_RECEPCION_DOCUMENTACION','ACT_RECEPCION_CORRESPONDENCIA'] }">
            <p class="text-xs text-gris">Registre diligencias y evidencias durante la ejecuci&oacute;n. Los actuados emitidos quedan en el historial del expediente.</p>
            <div class="border border-gris-claro rounded-lg overflow-hidden">
                <div class="bg-gris-claro/40 px-3 py-2 border-b border-gris-claro flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-grafito uppercase tracking-wide">Actuados registrados en ejecuci&oacute;n</p>
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-white text-verde-profundo border border-gris-claro"
                        x-text="((expediente.actuados || []).filter(a => codigosEjecucion.includes(a.tipo_actuado?.codigo)).length) + ' registro(s)'"></span>
                </div>
                <div class="p-3">
                    <template x-if="(expediente.actuados || []).filter(a => codigosEjecucion.includes(a.tipo_actuado?.codigo)).length > 0">
                        <ul class="space-y-2">
                            <template x-for="actuado in [...(expediente.actuados || [])].filter(a => codigosEjecucion.includes(a.tipo_actuado?.codigo)).sort((a,b)=>(b.id||0)-(a.id||0))" :key="actuado.id">
                                <li class="flex items-center justify-between gap-3 p-2.5 rounded-lg border border-gris-claro bg-white">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <span class="text-[11px] font-extrabold uppercase tracking-wide text-[#065F46] bg-[#065F46]/10 px-2 py-0.5 rounded"
                                                x-text="formatDate(actuado.fecha_hora || actuado.created_at)"></span>
                                            <span class="text-sm font-semibold text-grafito" x-text="actuado.tipo_actuado?.nombre || 'Actuado'"></span>
                                        </div>
                                        <p class="text-xs text-gris mt-0.5 break-words" x-show="actuado.descripcion" x-text="actuado.descripcion || ''"></p>
                                    </div>
                                    <button type="button" @click="abrirAdjuntoActuado(actuado)"
                                        :disabled="!(actuado.adjuntos || []).length"
                                        :title="(actuado.adjuntos || []).length ? 'Abre el PDF adjunto de este actuado' : 'Este actuado no tiene documento adjunto'"
                                        class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-medium hover:bg-blue-100 transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-blue-50">
                                        <i class="fa-solid fa-eye"></i> Ver actuado
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </template>
                    <template x-if="(expediente.actuados || []).filter(a => codigosEjecucion.includes(a.tipo_actuado?.codigo)).length === 0">
                        <p class="text-xs text-gris">A&uacute;n no se han registrado actuados de ejecuci&oacute;n.</p>
                    </template>
                </div>
            </div>
            <template x-if="estadoCodigo() === 'PENDIENTE_APROBACION_AMPLIACION'">
                <p class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                    <i class="fa-solid fa-hourglass-half mr-1"></i> Solicitud de ampliaci&oacute;n enviada. En espera de aprobaci&oacute;n de la Encargada.
                </p>
            </template>

            <template x-if="!esEncargada()">
                <div class="space-y-3 border-t border-gris-claro pt-4">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <template x-if="catalogoCargado && catalogoActuados.length > 0">
                            <button type="button" @click="abrirModalActuado()"
                                :disabled="!puedeEmitirActuado()"
                                @mouseenter="accionHover = 'actuado'" @mouseleave="accionHover = null"
                                @focus="accionHover = 'actuado'" @blur="accionHover = null"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-verde-profundo text-white text-xs font-semibold hover:bg-verde-institucional transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fa-solid fa-file-circle-plus"></i> Emitir actuado
                            </button>
                        </template>

                        <button type="button" @click="abrirModalIncompetencia()"
                            :disabled="!puedeSolicitarIncompetencia()"
                            @mouseenter="accionHover = 'incompetencia'" @mouseleave="accionHover = null"
                            @focus="accionHover = 'incompetencia'" @blur="accionHover = null"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gris-claro bg-white text-grafito text-xs font-semibold hover:bg-gris-claro/40 transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="fa-solid fa-share-from-square text-azul-petroleo"></i> Derivaci&oacute;n a Transparencia
                        </button>

                        <template x-if="fasePendiente() && !estadoFinal()">
                            <button type="button" @click="pasarDeFase()"
                                :disabled="submittingPasarFase"
                                @mouseenter="accionHover = 'fase'" @mouseleave="accionHover = null"
                                @focus="accionHover = 'fase'" @blur="accionHover = null"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fa-solid" :class="submittingPasarFase ? 'fa-spinner fa-spin' : 'fa-forward-step'"></i>
                                <span x-text="submittingPasarFase ? 'Pasando de fase...' : `Pasar de fase (${fasePendiente().estado_nuevo.nombre})`"></span>
                            </button>
                        </template>

                        <template x-if="pasoSiguiente()">
                            <button type="button" @click="irASiguientePaso()"
                                :disabled="!puedeAvanzarPaso()"
                                @mouseenter="accionHover = 'siguiente'" @mouseleave="accionHover = null"
                                @focus="accionHover = 'siguiente'" @blur="accionHover = null"
                                class="ml-auto inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-xs font-semibold hover:bg-verde-institucional transition shadow-sm disabled:cursor-not-allowed disabled:opacity-50">
                                <span x-text="etiquetaSiguientePaso()"></span>
                                <i class="fa-solid" :class="puedeAvanzarPaso() ? 'fa-arrow-right' : 'fa-lock'"></i>
                            </button>
                        </template>
                    </div>

                </div>
            </template>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden" x-show="descargosConfigurados()" x-cloak>
        <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro">
            <h3 class="text-sm font-bold text-grafito uppercase"><i class="fa-solid fa-scale-balanced text-verde-institucional mr-2"></i> Fase de descargos</h3>
        </div>
        <div class="p-4 space-y-4">
            <template x-if="!tieneActuado('ACT_COMUNICACION_HALLAZGOS')">
                <p class="text-xs text-gris">Comunique los hallazgos al auditado para iniciar el plazo de <span x-text="expediente?.descargos_dias_habiles"></span> d&iacute;as h&aacute;biles configurado.</p>
            </template>
            <template x-if="tieneActuado('ACT_COMUNICACION_HALLAZGOS') && !tieneActuado('ACT_RECEPCION_DESCARGOS_055')">
                <p class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                    <i class="fa-solid fa-hourglass-half mr-1"></i> Descargos en curso. El reloj principal de la auditor&iacute;a est&aacute; pausado.
                </p>
            </template>
            <template x-if="tieneActuado('ACT_RECEPCION_DESCARGOS_055')">
                <p class="text-xs font-semibold text-green-800"><i class="fa-solid fa-circle-check mr-1"></i> Descargos recibidos; la ejecuci&oacute;n se reanud&oacute;.</p>
            </template>

            <form @submit.prevent="submitDescargos('comunicar')" x-show="!esEncargada() && pasoEditable() && expediente?.descargos_puede_comunicar && !tieneActuado('ACT_COMUNICACION_HALLAZGOS')"
                x-cloak class="space-y-3 border-t border-gris-claro pt-3">
                <p class="text-sm font-semibold text-grafito">Comunicar hallazgos</p>
                <input type="file" accept=".pdf,application/pdf" @change="archivoComunicacion = $event.target.files[0] || null" required
                    class="archivo-pdf w-full text-xs text-grafito">
                <div class="flex justify-end">
                    <button type="submit" :disabled="submittingDescargos"
                        :title="`Inicia los ${expediente?.descargos_dias_habiles} d&iacute;as h&aacute;biles de descargos configurados`"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional disabled:opacity-50">
                        <i class="fa-solid fa-paper-plane"></i> Comunicar hallazgos
                    </button>
                </div>
            </form>

            <form @submit.prevent="submitDescargos('recibir')" x-show="!esEncargada() && pasoEditable() && expediente?.descargos_puede_recibir && tieneActuado('ACT_COMUNICACION_HALLAZGOS') && !tieneActuado('ACT_RECEPCION_DESCARGOS_055')"
                x-cloak class="space-y-3 border-t border-gris-claro pt-3">
                <p class="text-sm font-semibold text-grafito">Registrar recepci&oacute;n de descargos</p>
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
</div>
