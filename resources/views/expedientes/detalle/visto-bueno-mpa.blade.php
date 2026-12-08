<template x-if="pasoEditable() && esEncargada() && estadoCodigo() === 'PENDIENTE_VISTO_BUENO'">
    <div class="space-y-3 border-t border-gris-claro pt-4">
        <p class="text-sm font-semibold text-grafito">Visto Bueno a la planificación</p>
        <div>
            <label class="block text-xs font-semibold text-grafito uppercase mb-1">PDF de aprobación <span class="text-[#F15A24]">*</span></label>
            <input type="file" accept="application/pdf,.pdf"
                @change="archivoVistoBuenoPlanificacion = $event.target.files[0] || null"
                class="archivo-pdf w-full text-xs text-grafito">
        </div>
        <div>
            <label class="block text-xs font-semibold text-grafito uppercase mb-1">PDF de devolución <span class="text-[#F15A24]">*</span></label>
            <input type="file" accept="application/pdf,.pdf"
                @change="archivoDevolverPlanificacion = $event.target.files[0] || null"
                class="archivo-pdf w-full text-xs text-grafito">
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="submitVistoBuenoPlanificacion()"
                :disabled="submittingVistoBuenoPlanificacion || !archivoVistoBuenoPlanificacion"
                title="Autoriza el inicio de la investigación y activa el reloj de ejecución"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional disabled:opacity-50">
                <i class="fa-solid fa-check"></i> Aprobar planificación
            </button>
            <button type="button" @click="submitDevolverPlanificacion()"
                :disabled="submittingDevolverPlanificacion || !archivoDevolverPlanificacion"
                title="Observa el plan y lo devuelve al operador sin activar el reloj"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-amber-300 bg-amber-50 text-amber-900 text-sm font-semibold hover:bg-amber-100 disabled:opacity-50">
                <i class="fa-solid fa-rotate-left"></i> Devolver con observaciones
            </button>
        </div>
    </div>
</template>

<template x-if="pasoActivo === 'planificacion' && esEncargada() && estadoCodigo() !== 'PENDIENTE_VISTO_BUENO'">
    <p class="border-t border-gris-claro pt-4 text-xs text-gris">
        La planificación es registrada por el operador asignado. Usted interviene únicamente al otorgar el Visto Bueno.
    </p>
</template>
