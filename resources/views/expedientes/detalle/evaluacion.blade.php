<div class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden">
    <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro flex items-center justify-between gap-2">
        <h3 class="text-sm font-bold text-grafito uppercase"><i class="fa-solid fa-clipboard-check text-verde-institucional mr-2"></i> Evaluación de admisibilidad</h3>
        <button type="button" @click="cargarRequisitos()" class="text-xs text-verde-profundo hover:underline"
            x-show="!cargandoRequisitos && pasoEditable()">
            <i class="fa-solid fa-rotate-right mr-1"></i>Actualizar
        </button>
    </div>

    <div class="border-b border-gris-claro bg-gris-claro/50 px-4 py-2 text-[11px] leading-snug text-gris">
        <i class="fa-solid fa-circle-info mr-1.5 text-verde-institucional"></i>Revise los requisitos según el reglamento de la causa. El sistema determina admisión, observación o rechazo y el actuado documenta la decisión con un único PDF.
    </div>

    <div class="p-4 space-y-4">
        <template x-if="resultadoEvaluacionGuardado() || pasoCompletado('admisibilidad')">
            <p class="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs font-semibold text-green-800">
                <i class="fa-solid fa-lock mr-1"></i> Evaluación registrada. Los requisitos se muestran tal como se guardaron y no pueden modificarse.
            </p>
        </template>

        <template x-if="cargandoRequisitos">
            <p class="text-sm text-gris"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Cargando requisitos del reglamento...</p>
        </template>

        <template x-if="!cargandoRequisitos && errorRequisitos">
            <div class="text-sm text-[#B53F12] bg-[#F15A24]/10 border border-[#F15A24]/20 rounded-lg p-3">
                <i class="fa-solid fa-circle-exclamation mr-1"></i><span x-text="errorRequisitos"></span>
            </div>
        </template>

        <template x-if="!cargandoRequisitos && requisitos.length === 0">
            <p class="text-sm text-gris">No hay requisitos configurados para evaluar este expediente o no tiene permisos para verlos.</p>
        </template>

        <template x-if="!cargandoRequisitos && requisitos.length > 0">
            <form @submit.prevent="submitEvaluacion()" class="space-y-4">
                <template x-if="esEvaluacionEditable() && resultadoEvaluacionVista()">
                    <div class="rounded-lg border p-3"
                        :class="{
                            'bg-green-50 border-green-200 text-green-800': resultadoEvaluacionVista().resultado === 'ACT_ADMISION',
                            'bg-amber-50 border-amber-200 text-amber-800': resultadoEvaluacionVista().resultado === 'ACT_OBSERVACION',
                            'bg-red-50 border-red-200 text-red-800': resultadoEvaluacionVista().resultado === 'ACT_RECHAZO',
                        }">
                        <p class="text-xs font-bold uppercase tracking-wide">
                            <i class="fa-solid mr-1"
                                :class="resultadoEvaluacionVista().resultado === 'ACT_ADMISION'
                                    ? 'fa-circle-check'
                                    : (resultadoEvaluacionVista().resultado === 'ACT_OBSERVACION' ? 'fa-triangle-exclamation' : 'fa-circle-xmark')"></i>
                            Resultado previsto: <span x-text="etiquetaResultadoEvaluacion(resultadoEvaluacionVista().resultado)"></span>
                        </p>
                        <p class="text-xs mt-1" x-show="resultadoEvaluacionVista().resultado === 'ACT_ADMISION'">
                            Todos los requisitos están marcados como cumplidos. No se requiere documento de actuado.
                        </p>
                        <p class="text-xs mt-1" x-show="resultadoEvaluacionVista().resultado === 'ACT_OBSERVACION'">
                            Requisitos faltantes:
                            <span class="font-semibold" x-text="requisitosFaltantes().map(r => r.nombre || r.codigo || ('#' + r.id)).join(', ')"></span>.
                            Se emitirá el actuado de observación con un PDF y el detalle.
                        </p>
                        <p class="text-xs mt-1" x-show="resultadoEvaluacionVista().resultado === 'ACT_RECHAZO'">
                            Requisitos críticos faltantes:
                            <span class="font-semibold" x-text="requisitosFaltantesCriticos().map(r => r.nombre || r.codigo || ('#' + r.id)).join(', ')"></span>.
                            Se emitirá el actuado de rechazo con un PDF.
                        </p>
                    </div>
                </template>

                <div class="space-y-2">
                    <template x-for="req in requisitos" :key="req.id">
                        <div class="border border-gris-claro rounded-lg p-3"
                            :class="esEvaluacionEditable() ? 'bg-gris-claro/30' : 'bg-gris-claro/50'">
                            <label class="flex items-start gap-3" :class="esEvaluacionEditable() ? 'cursor-pointer' : 'cursor-default'">
                                <input type="checkbox"
                                    class="mt-1 rounded border-gris-claro text-verde-institucional focus:ring-verde-institucional disabled:opacity-70 disabled:cursor-not-allowed"
                                    x-model="req._cumplido"
                                    :disabled="!esEvaluacionEditable()">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-medium text-grafito" x-text="req.nombre || req.codigo || ('Requisito #' + req.id)"></span>
                                        <span x-show="req.es_critico" class="text-[10px] uppercase tracking-wide px-2 py-0.5 rounded bg-red-100 text-red-700 font-semibold">Crítico</span>
                                        <span x-show="!esEvaluacionEditable() && resultadoEvaluacionGuardado()"
                                            class="text-[10px] uppercase tracking-wide px-2 py-0.5 rounded bg-gris-claro text-gris font-semibold">Solo consulta</span>
                                    </div>
                                    <p class="text-xs text-gris mt-0.5" x-show="req.descripcion" x-text="req.descripcion"></p>
                                </div>
                            </label>
                        </div>
                    </template>
                </div>

                <template x-if="esEvaluacionEditable()">
                    <div class="rounded-lg border border-gris-claro bg-gris-claro/30 p-3 space-y-2">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" x-model="forzarRechazo"
                                class="mt-1 rounded border-gris-claro text-[#B53F12] focus:ring-[#B53F12]">
                            <div class="flex-1">
                                <span class="text-sm font-semibold text-grafito">Rechazar con motivo</span>
                                <p class="text-[11px] text-gris mt-0.5">
                                    Fuerza el actuado de rechazo aunque el motor sugiera admisión u observación.
                                    Requiere motivo (mín. 10 caracteres) y el PDF del actuado.
                                </p>
                            </div>
                        </label>
                        <template x-if="forzarRechazo">
                            <div>
                                <label for="motivo-rechazo" class="block text-xs font-semibold text-grafito uppercase mb-1">
                                    Motivo del rechazo
                                </label>
                                <textarea id="motivo-rechazo" x-model="motivoRechazo" rows="3" maxlength="5000"
                                    placeholder="Explique el fundamento del rechazo; se imprime en el formato."
                                    class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 text-grafito focus:border-verde-institucional focus:ring-verde-institucional focus:outline-none"></textarea>
                                <p class="text-[11px] text-gris mt-1">
                                    Obligatorio (mínimo 10 caracteres). Se usa como motivo en el formato de rechazo.
                                </p>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="esEvaluacionEditable() && actuadoPrevisto()">
                    <div class="rounded-lg border p-3 space-y-3"
                        :class="actuadoPrevisto() === 'ACT_RECHAZO'
                            ? 'border-red-200 bg-red-50/50'
                            : 'border-amber-200 bg-amber-50/50'">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide"
                                :class="actuadoPrevisto() === 'ACT_RECHAZO' ? 'text-red-800' : 'text-amber-800'">
                                <i class="fa-solid fa-file-signature mr-1"></i>
                                <span x-text="'Actuado de ' + (actuadoPrevisto() === 'ACT_RECHAZO' ? 'rechazo' : 'observación')"></span>
                            </p>
                            <p class="text-[11px] mt-0.5"
                                :class="actuadoPrevisto() === 'ACT_RECHAZO' ? 'text-red-700' : 'text-amber-700'">
                                Adjunte el PDF que documenta formalmente la decisión. El expediente no puede guardarse sin él.
                            </p>
                        </div>

                        <template x-if="actuadoPrevisto() === 'ACT_OBSERVACION'">
                            <div>
                                <label for="detalle-observacion" class="block text-xs font-semibold text-grafito uppercase mb-1">
                                    Detalle de la observación
                                </label>
                                <textarea id="detalle-observacion" x-model="detalleObservacion" rows="3" maxlength="5000"
                                    placeholder="Explique detalladamente lo observado: requisitos faltantes, instrucciones al interesado y el plazo para subsanar."
                                    class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 text-grafito focus:border-verde-institucional focus:ring-verde-institucional focus:outline-none"></textarea>
                                <p class="text-[11px] text-gris mt-1">
                                    Obligatorio (mínimo 10 caracteres). Se imprime en el formato de observación.
                                </p>
                            </div>
                        </template>

                        <div>
                            <label for="doc-actuado-evaluacion" class="block text-xs font-semibold text-grafito uppercase mb-1">
                                PDF del actuado <span class="normal-case font-normal">(único, máx. 10 MB)</span>
                            </label>
                            <input id="doc-actuado-evaluacion" type="file" accept="application/pdf,.pdf"
                                @change="seleccionarActuadoPdf($event)"
                                class="block w-full text-xs text-grafito file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-verde-profundo file:text-white file:text-xs file:font-semibold hover:file:bg-verde-institucional">

                            <template x-if="archivoActuado">
                                <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-green-200 bg-green-50 px-2 py-0.5 text-[11px] font-semibold text-green-800">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span class="font-semibold">PDF cargado:</span>
                                    <span class="max-w-[14rem] truncate" x-text="archivoActuado.name"></span>
                                    <span class="font-normal text-green-700/80" x-text="tamanoActuadoPdf()"></span>
                                    <button type="button" @click="quitarActuadoPdf()"
                                        class="ml-0.5 text-green-800 hover:text-green-950"
                                        title="Quitar archivo" aria-label="Quitar archivo">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </span>
                            </template>
                        </div>
                    </div>
                </template>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-2 border-t border-gris-claro">
                    <p class="text-xs text-gris" x-text="!puedeGuardarEvaluacion()
                        ? motivoGuardadoEvaluacion()
                        : (esEvaluacionEditable()
                            ? 'Marque los requisitos que se cumplen. El sistema determinará el resultado según la configuración.'
                            : 'Evaluación conservada para la trazabilidad del expediente.')"></p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" x-show="esEvaluacionEditable()" :disabled="!puedeGuardarEvaluacion()"
                            :title="motivoGuardadoEvaluacion() || 'Registrar la evaluación'"
                            class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional transition disabled:cursor-not-allowed disabled:opacity-50">
                            <i class="fa-solid mr-2" :class="submittingEvaluacion ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
                            <span x-text="submittingEvaluacion ? 'Guardando...' : 'Guardar evaluación'"></span>
                        </button>
                    </div>
                </div>

                <template x-if="resultadoEvaluacion || resultadoEvaluacionGuardado()">
                    <div class="rounded-lg border p-3 text-sm"
                        :class="(resultadoEvaluacion || resultadoEvaluacionGuardado()).resultado === 'ACT_ADMISION'
                            ? 'bg-green-50 border-green-200 text-green-800'
                            : ((resultadoEvaluacion || resultadoEvaluacionGuardado()).resultado === 'ACT_OBSERVACION'
                                ? 'bg-amber-50 border-amber-200 text-amber-800'
                                : 'bg-red-50 border-red-200 text-red-800')">
                        <p class="font-semibold">Resultado: <span x-text="etiquetaResultadoEvaluacion((resultadoEvaluacion || resultadoEvaluacionGuardado()).resultado)"></span></p>
                        <p class="text-xs mt-1" x-text="detalleResultadoEvaluacion(resultadoEvaluacion || resultadoEvaluacionGuardado())"></p>
                    </div>
                </template>
            </form>
        </template>
    </div>
</div>
