<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $estados = [
            'EN_EVALUACION' => 'En Evaluación',
            'EN_SUBSANACION' => 'En Subsanación',
            'EN_PLANIFICACION' => 'En Planificación',
            'EN_EJECUCION' => 'En Ejecución',
            'RECHAZADO' => 'Rechazado',
            'EN_IMPUGNACION' => 'En Impugnación',
        ];

        foreach ($estados as $codigo => $nombre) {
            if (! DB::table('catalogo_estados')->where('codigo', $codigo)->exists()) {
                DB::table('catalogo_estados')->insert([
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'estado_padre_id' => null,
                    'es_final' => false,
                    'activo' => true,
                    'es_critico' => false,
                ]);
            }
        }

        $tipos = [
            'EVALUACION' => 'EN_EVALUACION',
            'SUBSANACION' => 'EN_SUBSANACION',
            'PLANIFICACION' => 'EN_PLANIFICACION',
            'EJECUCION' => 'EN_EJECUCION',
            'EJECUCION_AMPLIADA' => 'EN_EJECUCION',
            'IMPUGNACION_REMITIR' => 'RECHAZADO',
            'IMPUGNACION_RESOLVER' => 'EN_IMPUGNACION',
        ];

        foreach ($tipos as $codigo => $estadoCodigo) {
            $estadoId = DB::table('catalogo_estados')->where('codigo', $estadoCodigo)->value('id');
            DB::table('catalogo_tipos_plazo')->where('codigo', $codigo)->whereNull('estado_id')->update(['estado_id' => $estadoId]);
        }
    }

    public function down(): void {}
};
