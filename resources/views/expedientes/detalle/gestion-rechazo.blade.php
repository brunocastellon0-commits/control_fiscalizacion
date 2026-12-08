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
            <span x-show="estadoCodigo() === 'EN_IMPUGNACION'">— pendiente de resolución por la Encargada.</span>
        </p>

        <div x-show="!esEncargada()" class="rounded-lg border border-green-200 bg-green-50/60 p-3 text-xs text-grafito">
            <p class="font-semibold">
                <i class="fa-solid fa-paper-plane mr-1.5 text-verde-institucional"></i>
                Rechazo enviado automáticamente a la Encargada.
            </p>
            <p class="mt-1 text-gris leading-snug">
                El PDF del rechazo quedó remitido junto con el expediente. La Encargada de la unidad deberá ratificar o revocar el rechazo; no se requiere una segunda subida.
            </p>
        </div>

        <div class="space-y-3" x-show="esImpugnacionPendiente() && pasoEditable() && esEncargada()">
            <div>
                <label for="resolucion-archivo" class="block text-xs font-semibold text-grafito uppercase mb-1">
                    PDF de la resolución <span class="normal-case font-normal">(obligatorio, máx. 10 MB)</span>
                </label>
                <input id="resolucion-archivo" type="file" accept="application/pdf,.pdf"
                    @change="archivoResolucion = $event.target.files[0] || null"
                    class="archivo-pdf block w-full text-xs text-grafito">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                    @click="ratificarRechazo()" :disabled="submittingEvaluacion || !archivoResolucion"
                    class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-red-300 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 disabled:opacity-50">
                    <i class="fa-solid fa-gavel"></i> Ratificar rechazo
                </button>
                <button type="button"
                    @click="revocarRechazo()" :disabled="submittingEvaluacion || !archivoResolucion"
                    class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-green-300 bg-green-50 text-xs font-semibold text-green-700 hover:bg-green-100 disabled:opacity-50">
                    <i class="fa-solid fa-rotate-left"></i> Revocar rechazo
                </button>
            </div>
        </div>
    </div>
</div>
