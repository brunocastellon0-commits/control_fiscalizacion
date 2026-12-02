<div class="bg-white rounded-xl border border-gris-claro shadow-sm overflow-hidden"
    x-show="estadoCodigo() === 'EN_SUBSANACION' && catalogoActuados.some(c => c.codigo === 'ACT_SUBSANACION_ACEPTADA')"
    x-cloak>
    <div class="bg-gris-claro px-4 py-3 border-b border-gris-claro flex items-center justify-between gap-2">
        <h3 class="text-sm font-bold text-grafito uppercase">
            <i class="fa-solid fa-file-pen text-verde-institucional mr-2"></i> Subsanación
        </h3>
        <button type="button" x-show="observacionActuada()" @click="imprimirFormatoObservacion(observacionActuada())"
            title="Imprime el formato de observación entregado al interesado"
            class="text-xs text-verde-profundo hover:underline">
            <i class="fa-solid fa-print mr-1"></i>Imprimir formato
        </button>
    </div>

    <div class="p-4 space-y-4">
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
            <i class="fa-solid fa-clock mr-1"></i>
            El expediente espera la subsanación presentada por el interesado.
            <span x-show="plazoVigenteFase()">Plazo vigente hasta el
                <strong x-text="formatDate(plazoVigenteFase()?.fecha_limite)"></strong>
                (<span x-text="plazoVigenteFase()?.dias_habiles_otorgados"></span> días hábiles).</span>
            <span x-show="!plazoVigenteFase()">Sin plazo de subsanación vigente.</span>
        </p>

        {{-- Documentos compartidos: PDF por requisito observado (cumple === false) --}}
        <div class="space-y-2">
            <p class="text-xs font-semibold text-grafito uppercase">
                Documentos de subsanación <span class="normal-case font-normal text-gris">(PDF por requisito observado, máx. 10 MB c/u)</span>
            </p>

            <template x-if="requisitosObservados().length === 0">
                <p class="text-xs text-gris rounded-lg border border-gris-claro bg-gris-claro/30 px-3 py-2">
                    No hay requisitos observados pendientes de subsanar.
                </p>
            </template>

            <template x-for="req in requisitosObservados()" :key="req.id">
                <div class="rounded-lg border border-gris-claro bg-gris-claro/20 px-3 py-2">
                    <label class="block text-xs font-semibold text-grafito mb-1" x-text="req.descripcion"></label>
                    <input type="file" accept="application/pdf,.pdf" :id="'subs-archivo-' + req.id"
                        @change="setArchivoSubsanacion(req.id, $event)"
                        class="block w-full text-xs text-grafito file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-verde-profundo file:text-white file:text-xs file:font-semibold hover:file:bg-verde-institucional">

                    <template x-if="archivosSubsanacion[req.id]">
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-green-200 bg-green-50 px-2 py-0.5 text-[11px] font-semibold text-green-800">
                            <i class="fa-solid fa-circle-check"></i>
                            <span class="max-w-[14rem] truncate" x-text="archivosSubsanacion[req.id].name"></span>
                            <button type="button" @click="quitarArchivoSubsanacion(req.id)"
                                class="ml-0.5 text-green-800 hover:text-green-950"
                                title="Quitar archivo" aria-label="Quitar archivo">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </span>
                    </template>
                </div>
            </template>
        </div>

        <template x-if="errorSubsanacion">
            <p class="text-xs text-[#B53F12] bg-[#F15A24]/10 border border-[#F15A24]/20 rounded-lg px-3 py-2">
                <i class="fa-solid fa-circle-exclamation mr-1"></i><span x-text="errorSubsanacion"></span>
            </p>
        </template>

        {{-- Bloque 1: registrar la presentación del interesado (permanece en EN_SUBSANACION) --}}
        <form @submit.prevent="presentarSubsanacion()" class="space-y-3 rounded-lg border border-gris-claro bg-gris-claro/30 p-3">
            <div>
                <p class="text-xs font-semibold text-grafito uppercase">1. Registrar presentación</p>
                <p class="text-[11px] text-gris mt-0.5">Deja constancia de los PDF entregados por el interesado. El expediente permanece en EN_SUBSANACION.</p>
            </div>

            <div>
                <label for="subs-presentar-descripcion" class="block text-xs font-semibold text-grafito uppercase mb-1">
                    Descripción (opcional)
                </label>
                <textarea id="subs-presentar-descripcion" x-model="formSubsanacion.descripcion" rows="2" maxlength="5000"
                    class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 text-grafito focus:border-verde-institucional focus:ring-verde-institucional focus:outline-none"
                    placeholder="Detalle lo presentado por el interesado."></textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                    :disabled="submittingSubsanacion || !hayArchivosSubsanacion()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gris-claro bg-white text-xs font-medium text-grafito hover:bg-gris-claro/40 disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fa-solid" :class="submittingSubsanacion ? 'fa-spinner fa-spin' : 'fa-upload'"></i>
                    <span x-text="submittingSubsanacion ? 'Registrando...' : 'Registrar presentación'"></span>
                </button>
            </div>
        </form>

        {{-- Bloque 2: aceptar (→ EN_PLANIFICACION) o rechazar (→ RECHAZADO + impugnación) --}}
        <div class="grid gap-3 md:grid-cols-2">
            <form @submit.prevent="aceptarSubsanacion()" class="space-y-3 rounded-lg border border-green-200 bg-green-50/40 p-3">
                <div>
                    <p class="text-xs font-semibold text-grafito uppercase">2. Aceptar subsanación</p>
                    <p class="text-[11px] text-gris mt-0.5">Cierra el reloj de subsanación y pasa el expediente a EN_PLANIFICACION.</p>
                </div>

                <div>
                    <label for="subs-aceptar-descripcion" class="block text-xs font-semibold text-grafito uppercase mb-1">
                        Descripción de la aceptación
                    </label>
                    <textarea id="subs-aceptar-descripcion" x-model="formSubsanacion.aceptarDescripcion" rows="2" maxlength="5000"
                        class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 text-grafito focus:border-verde-institucional focus:ring-verde-institucional focus:outline-none"
                        placeholder="Describa la subsanación presentada y su verificación."></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        :disabled="submittingSubsanacion || !hayArchivosSubsanacion() || !(formSubsanacion.aceptarDescripcion || '').trim()"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-verde-profundo text-white text-sm font-semibold hover:bg-verde-institucional transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fa-solid" :class="submittingSubsanacion ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                        <span x-text="submittingSubsanacion ? 'Procesando...' : 'Aceptar subsanación'"></span>
                    </button>
                </div>
            </form>

            <form @submit.prevent="rechazarSubsanacion()" class="space-y-3 rounded-lg border border-red-200 bg-red-50/40 p-3">
                <div>
                    <p class="text-xs font-semibold text-grafito uppercase">2. Rechazar subsanación</p>
                    <p class="text-[11px] text-gris mt-0.5">Pasa el expediente a RECHAZADO y abre 1 día hábil para remitir la impugnación.</p>
                </div>

                <div>
                    <label for="subs-rechazar-motivo" class="block text-xs font-semibold text-grafito uppercase mb-1">
                        Motivo del rechazo <span class="normal-case font-normal">(mín. 10 caracteres)</span>
                    </label>
                    <textarea id="subs-rechazar-motivo" x-model="motivoRechazoSubsanacion" rows="2" maxlength="5000"
                        class="w-full border border-gris-claro rounded-lg text-sm px-3 py-2 text-grafito focus:border-verde-institucional focus:ring-verde-institucional focus:outline-none"
                        placeholder="Fundamente el rechazo de la subsanación presentada."></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        :disabled="submittingSubsanacion || !hayArchivosSubsanacion() || (motivoRechazoSubsanacion || '').trim().length < 10"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-red-300 bg-red-50 text-sm font-semibold text-red-700 hover:bg-red-100 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fa-solid" :class="submittingSubsanacion ? 'fa-spinner fa-spin' : 'fa-xmark'"></i>
                        <span x-text="submittingSubsanacion ? 'Procesando...' : 'Rechazar subsanación'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
