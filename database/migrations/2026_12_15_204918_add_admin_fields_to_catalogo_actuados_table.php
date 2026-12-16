<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('catalogo_actuados', function (Blueprint $table): void {
            $table->boolean('activo')->default(true)->after('descripcion');
            $table->unsignedSmallInteger('orden')->default(0)->after('activo');
            $table->string('abre_tipo_plazo', 30)->nullable()->after('orden');
            $table->json('cierra_tipos_plazo')->nullable()->after('abre_tipo_plazo');
            $table->index('activo', 'idx_catalogo_actuados_activo');
        });

        $this->backfillConfiguracionPlazos();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalogo_actuados', function (Blueprint $table): void {
            $table->dropIndex('idx_catalogo_actuados_activo');
            $table->dropColumn(['activo', 'orden', 'abre_tipo_plazo', 'cierra_tipos_plazo']);
        });
    }

    private function backfillConfiguracionPlazos(): void
    {
        $mapaTipoPlazo = [
            'ACT_SORTEO_INICIAL' => 'EVALUACION',
            'ACT_OBSERVACION' => 'SUBSANACION',
            'ACT_ADMISION' => 'PLANIFICACION',
            'ACT_CRONOGRAMA_TRABAJO' => 'EJECUCION',
            'ACT_MPA' => 'EJECUCION',
            'ACT_RECHAZO' => 'IMPUGNACION_REMITIR',
            'ACT_SUBSANACION_RECHAZADA' => 'IMPUGNACION_REMITIR',
            'ACT_SUBSANACION_ACEPTADA' => 'PLANIFICACION',
            'ACT_REMITIR_IMPUGNACION' => 'IMPUGNACION_RESOLVER',
            'ACT_RESOLUCION_REVOCA_RECHAZO' => 'PLANIFICACION',
            'ACT_DEVOLUCION_OBSERVACION' => 'PLANIFICACION',
        ];

        $mapaCierraPlazo = [
            'ACT_ADMISION' => ['EVALUACION'],
            'ACT_OBSERVACION' => ['EVALUACION'],
            'ACT_SUBSANACION_ACEPTADA' => ['SUBSANACION'],
            'ACT_SUBSANACION_RECHAZADA' => ['SUBSANACION'],
            'ACT_INFORME_FINAL' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_INFORME_AUDITORIA_FINANCIERA_CON_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_INFORME_AUDITORIA_FINANCIERA_SIN_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD_RECOMENDACION' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD_RECOMENDACION' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_INFORME_AUDITORIA_JURIDICA_CON_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_INFORME_AUDITORIA_JURIDICA_SIN_RESPONSABILIDAD' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_VISTO_BUENO_FINAL' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
            'ACT_REPARTO_INSTITUCIONAL' => ['EJECUCION', 'EJECUCION_AMPLIADA'],
        ];

        $codigos = array_values(array_unique(array_merge(array_keys($mapaTipoPlazo), array_keys($mapaCierraPlazo))));

        foreach ($codigos as $codigo) {
            DB::table('catalogo_actuados')
                ->where('codigo', $codigo)
                ->update([
                    'abre_tipo_plazo' => $mapaTipoPlazo[$codigo] ?? null,
                    'cierra_tipos_plazo' => array_key_exists($codigo, $mapaCierraPlazo)
                        ? json_encode(array_values($mapaCierraPlazo[$codigo]))
                        : null,
                ]);
        }
    }
};
