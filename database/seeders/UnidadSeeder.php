<?php

namespace Database\Seeders;

use App\Models\Unidad;
use Illuminate\Database\Seeder;

class UnidadSeeder extends Seeder
{
    /**
     * Catálogo maestro de unidades (RF-05 / enmienda AM-02 + bandeja de
     * unidades): sin usuarios ni sesiones ligadas a la unidad; reutilizable
     * por la remisión inter-unidad y por el Reparto Institucional final.
     * Idempotente: alta/actualización por código, no altera `activa` de las
     * vigentes. Los códigos legados (MINISTERIO_PUBLICO,
     * REGIMEN_DISCIPLINARIO) se desactivan —no se borran— para no romper
     * filas históricas de transferencias.
     */
    public function run(): void
    {
        $unidades = [
            ['codigo' => Unidad::CODIGO_CONTROL, 'nombre' => 'Control y Fiscalización', 'tipo' => Unidad::TIPO_CONTROL_Y_FISCALIZACION],
            ['codigo' => 'TRANSPARENCIA', 'nombre' => 'Unidad de Transparencia (Ley N° 974)', 'tipo' => Unidad::TIPO_TRANSPARENCIA],
            ['codigo' => 'AUTORIDAD_SUMARIANTE', 'nombre' => 'Autoridad Sumariante', 'tipo' => Unidad::TIPO_AUTORIDAD_SUMARIANTE],
            ['codigo' => 'JUZGADO_DISCIPLINARIO', 'nombre' => 'Juzgado Disciplinario', 'tipo' => Unidad::TIPO_JUZGADO_DISCIPLINARIO],
            ['codigo' => 'REPRESENTACION_DISTRITAL', 'nombre' => 'Representación Distrital', 'tipo' => Unidad::TIPO_REPRESENTACION_DISTRITAL],
        ];

        foreach ($unidades as $unidad) {
            Unidad::updateOrCreate(['codigo' => $unidad['codigo']], $unidad);
        }

        Unidad::whereIn('codigo', ['MINISTERIO_PUBLICO', 'REGIMEN_DISCIPLINARIO'])
            ->update(['activa' => false]);
    }
}
