<div class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden"
    x-show="resultadoEvaluacionGuardado()?.resultado === 'ACT_RECHAZO' || estadoCodigo() === 'RECHAZADO' || estadoCodigo() === 'EN_IMPUGNACION'"
    x-cloak>
    <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro">
        <h3 class="text-sm font-bold text-grafito uppercase"><i class="fa-solid fa-gavel text-[#B53F12] mr-2"></i> Gestión del rechazo</h3>
    </div>

    <div class="border-b border-gris-claro bg-gris-claro/50 px-4 py-2 text-[11px] leading-snug text-gris">
        <i class="fa-solid fa-circle-info mr-1.5 text-verde-institucional"></i>
        La evaluación original permanece inmutable. Esta sección gestiona la impugnación, la ratificación o la revocación del rechazo sin modificar el checklist.
    </div>

    <div class="p-4 space-y-4">
        <p class="text-xs text-gris">
            Resultado de la evaluación:
            <span class="font-semibold text-[#B53F12]">Rechazo</span>
            <span x-show="estadoCodigo() === 'RECHAZADO'">— pendiente de decisión sobre la impugnación.</span>
            <span x-show="estadoCodigo() === 'EN_IMPUGNACION'">— impugnación en trámite.</span>
        </p>

        <form x-show="estadoCodigo() === 'RECHAZADO' && pasoEditable()"
            @submit.prevent="remitirImpugnacion()" class="space-y-3 rounded-lg border border-gris-claro bg-gris-claro/30 p-3">
            <div>
                <label for="impug-descripcion" class="block text-xs font-semibold text-grafito uppercase mb-1">
                    Descripción de la remisión
                </label>
                <textarea id="impug-descripcion" x-model="formImpugnacion.descripcion" rows="2" maxlength="5000" required
                    class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 text-grafito focus:border-verde-institucional focus:ring-verde-institucional focus:outline-none"
                    placeholder="Detalle la remisión de la impugnación presentada por el ciudadano."></textarea>
            </div>

            <div>
                <label for="impug-archivo" class="block text-xs font-semibold text-grafito uppercase mb-1">
                    PDF de la impugnación <span class="normal-case font-normal">(obligatorio, máx. 10 MB)</span>
                </label>
                <input id="impug-archivo" type="file" accept="application/pdf,.pdf" required
                    @change="seleccionarImpugnacionPdf($event)"
                    class="block w-full text-xs text-grafito file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-verde-profundo file:text-white file:text-xs file:font-semibold hover:file:bg-verde-institucional">

                <template x-if="archivoImpugnacion">
                    <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-green-200 bg-green-50 px-2 py-0.5 text-[11px] font-semibold text-green-800">
                        <i class="fa-solid fa-circle-check"></i>
                        <span class="max-w-[14rem] truncate" x-text="archivoImpugnacion.name"></span>
                        <button type="button" @click="quitarImpugnacionPdf()"
                            class="ml-0.5 text-green-800 hover:text-green-950"
                            title="Quitar archivo" aria-label="Quitar archivo">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </span>
                </template>
            </div>

            <div class="flex justify-end">
                <button type="submit" :disabled="submittingEvaluacion || !formImpugnacion.descripcion || !archivoImpugnacion"
                    class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-gris-claro bg-white text-xs font-medium text-grafito hover:bg-gris-claro/40 disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-paper-plane"></i> Remitir impugnación
                </button>
            </div>
        </form>

        <div class="space-y-3" x-show="esImpugnacionPendiente() && pasoEditable()">
            <div>
                <label for="resolucion-justificacion" class="block text-xs font-semibold text-grafito uppercase mb-1">
                    Justificación de la resolución
                </label>
                <textarea id="resolucion-justificacion" x-model="formResolucion.justificacion" rows="2" maxlength="5000"
                    class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 text-grafito focus:border-verde-institucional focus:ring-verde-institucional focus:outline-none"
                    placeholder="Fundamente la ratificación o la revocación del rechazo (mínimo 10 caracteres)."></textarea>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                    @click="ratificarRechazo()" :disabled="submittingEvaluacion || (formResolucion.justificacion || '').trim().length < 10"
                    class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-red-300 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 disabled:opacity-50">
                    <i class="fa-solid fa-gavel"></i> Ratificar rechazo
                </button>
                <button type="button"
                    @click="revocarRechazo()" :disabled="submittingEvaluacion || (formResolucion.justificacion || '').trim().length < 10"
                    class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-green-300 bg-green-50 text-xs font-semibold text-green-700 hover:bg-green-100 disabled:opacity-50">
                    <i class="fa-solid fa-rotate-left"></i> Revocar rechazo
                </button>
            </div>
        </div>
    </div>
</div>
