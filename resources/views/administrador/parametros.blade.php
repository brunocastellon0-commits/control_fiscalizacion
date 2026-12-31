@extends('layouts.app')

@section('titulo', 'Parámetros de plazo')
@section('subtitulo', 'Gestione plazos reglamentarios (días hábiles) y fechas límite derivadas de MPA aprobado, por versión de reglamento.')

@section('contenido')
<div class="p-6" x-data="parametrosPlazoFactory({})">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Parámetros de plazo</h2>
                <p class="text-sm text-slate-500 mt-0.5">Seleccione un reglamento. La edición se bloquea automáticamente en versiones publicadas/vigentes/históricas.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <select x-model="reglamentoId" @change="cargar()" class="border border-gray-300 rounded-lg px-3 py-2 text-sm min-w-[280px]">
                    <option value="">Seleccione reglamento...</option>
                    <template x-for="r in reglamentos" :key="r.id"><option :value="String(r.id)" x-text="`${r.codigo} · v${r.version} (${r.estado_publicacion})`"></option></template>
                </select>
                <button @click="abrirCrear()" :disabled="!reglamentoId || reglamentoCongelado" class="bg-[#0F4C3A] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#0B3A2C] disabled:opacity-50"><i class="fa-solid fa-plus mr-1"></i> Nuevo</button>
            </div>
        </div>

        @include('partials.parametros-plazo-tabla')
    </div>
</div>
@endsection
