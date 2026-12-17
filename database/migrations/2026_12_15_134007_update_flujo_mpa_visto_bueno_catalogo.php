<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $ejecucionId = $this->estadoId('EN_EJECUCION');

        DB::table('catalogo_actuados')
            ->where('codigo', 'ACT_MPA')
            ->update([
                'estado_destino_id' => $ejecucionId,
                'descripcion' => 'Carga del MPA con fecha límite propuesta; el auditor conserva la bandeja y arranca la ejecución (AC054/AC055)',
            ]);

        DB::table('catalogo_actuados')
            ->where('codigo', 'ACT_VISTO_BUENO_PLANIFICACION')
            ->update([
                'estado_origen_id' => null,
                'estado_destino_id' => null,
                'descripcion' => 'La Encargada registra la revisión del Cronograma/MPA sin cambiar estado, bandeja ni plazos',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $pendienteVistoBuenoId = $this->estadoId('PENDIENTE_VISTO_BUENO');
        $ejecucionId = $this->estadoId('EN_EJECUCION');

        DB::table('catalogo_actuados')
            ->where('codigo', 'ACT_MPA')
            ->update([
                'estado_destino_id' => $pendienteVistoBuenoId,
                'descripcion' => 'Carga del MPA con fecha límite propuesta (AC054/AC055)',
            ]);

        DB::table('catalogo_actuados')
            ->where('codigo', 'ACT_VISTO_BUENO_PLANIFICACION')
            ->update([
                'estado_origen_id' => $pendienteVistoBuenoId,
                'estado_destino_id' => $ejecucionId,
                'descripcion' => 'Aprueba el Cronograma/MPA; inicia la investigación y su plazo (RN-04/RN-05)',
            ]);
    }

    private function estadoId(string $codigo): ?int
    {
        $id = DB::table('catalogo_estados')->where('codigo', $codigo)->value('id');

        return $id === null ? null : (int) $id;
    }
};
