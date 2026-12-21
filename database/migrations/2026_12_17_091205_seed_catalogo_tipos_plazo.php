<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tipos = [
            ['codigo' => 'EVALUACION', 'nombre' => 'Evaluación / Admisibilidad', 'estado_codigo' => 'EN_EVALUACION', 'descripcion' => 'Reloj de evaluación de admisibilidad.', 'orden' => 1],
            ['codigo' => 'SUBSANACION', 'nombre' => 'Subsanación', 'estado_codigo' => 'EN_SUBSANACION', 'descripcion' => 'Reloj para presentación de subsanación.', 'orden' => 2],
            ['codigo' => 'PLANIFICACION', 'nombre' => 'Planificación', 'estado_codigo' => 'EN_PLANIFICACION', 'descripcion' => 'Reloj para carga de cronograma o MPA.', 'orden' => 3],
            ['codigo' => 'EJECUCION', 'nombre' => 'Ejecución', 'estado_codigo' => 'EN_EJECUCION', 'descripcion' => 'Reloj principal de ejecución.', 'orden' => 4],
            ['codigo' => 'EJECUCION_AMPLIADA', 'nombre' => 'Ejecución ampliada', 'estado_codigo' => 'EN_EJECUCION', 'descripcion' => 'Segundo reloj de ejecución sobre el mismo estado.', 'orden' => 5],
            ['codigo' => 'IMPUGNACION_REMITIR', 'nombre' => 'Impugnación (remitir)', 'estado_codigo' => 'RECHAZADO', 'descripcion' => 'Reloj para remitir la impugnación del rechazo.', 'orden' => 6],
            ['codigo' => 'IMPUGNACION_RESOLVER', 'nombre' => 'Impugnación (resolver)', 'estado_codigo' => 'EN_IMPUGNACION', 'descripcion' => 'Reloj de resolución de la impugnación.', 'orden' => 7],
            ['codigo' => 'DESCARGOS', 'nombre' => 'Descargos', 'estado_codigo' => null, 'descripcion' => 'Sub-reloj de descargos dentro de ejecución; no cambia el estado.', 'orden' => 8],
        ];

        foreach ($tipos as $tipo) {
            $estadoId = $tipo['estado_codigo'] === null
                ? null
                : DB::table('catalogo_estados')->where('codigo', $tipo['estado_codigo'])->value('id');

            DB::table('catalogo_tipos_plazo')->updateOrInsert(
                ['codigo' => $tipo['codigo']],
                [
                    'nombre' => $tipo['nombre'],
                    'estado_id' => $estadoId,
                    'descripcion' => $tipo['descripcion'],
                    'activo' => true,
                    'orden' => $tipo['orden'],
                ]
            );
        }
    }

    public function down(): void {}
};
