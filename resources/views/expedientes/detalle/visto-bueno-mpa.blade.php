<template x-if="tieneActuado('ACT_VISTO_BUENO_PLANIFICACION')">
    <div class="space-y-2 border-t border-gris-claro pt-4">
        <p class="text-sm font-semibold text-green-800">
            <i class="fa-solid fa-circle-check mr-1.5"></i> Visto Bueno registrado por la Encargada.
        </p>
        <p class="text-xs text-gris">
            El registro no modificó el estado procesal, la bandeja ni los plazos del expediente.
        </p>
    </div>
</template>

<template x-if="tieneActuado('ACT_MPA') && !tieneActuado('ACT_VISTO_BUENO_PLANIFICACION')">
    <p class="border-t border-gris-claro pt-4 text-xs text-gris">
        MPA registrado. La Encargada revisa y da el Visto Bueno desde su bandeja de supervisión; el auditor continúa trabajando.
    </p>
</template>
