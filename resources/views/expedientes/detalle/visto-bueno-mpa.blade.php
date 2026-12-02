<template x-if="pasoEditable() && esEncargada() && estadoCodigo() === 'PENDIENTE_VISTO_BUENO'">
    <div class="space-y-3 border-t border-gris-claro pt-4">
        <p class="text-sm font-semibold text-grafito">Visto Bueno a la planificación</p>
        <textarea x-model="formVistoBuenoPlanificacion.descripcion" rows="2" minlength="5"
            class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 focus:border-verde-institucional focus:ring-verde-institucional"
            placeholder="Descripción de la aprobación"></textarea>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="submitVistoBuenoPlanificacion()" :disabled="submittingVistoBuenoPlanificacion"
                title="Autoriza el inicio de la investigación y activa el reloj de ejecución"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional disabled:opacity-50">
                <i class="fa-solid fa-check"></i> Aprobar planificación
            </button>
            <button type="button" @click="submitDevolverPlanificacion()" :disabled="submittingDevolverPlanificacion"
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
