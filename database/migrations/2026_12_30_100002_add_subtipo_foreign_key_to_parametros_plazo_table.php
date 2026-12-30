<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->assertCompatibleColumns('parametros_plazo', 'tipo_plazo', 'catalogo_subtipos_plazo', 'tipo_plazo');
        $this->assertCompatibleColumns('parametros_plazo', 'subtipo', 'catalogo_subtipos_plazo', 'codigo');
        $this->assertWithoutOrphans();

        Schema::table('parametros_plazo', function (Blueprint $table): void {
            $table->foreign(['tipo_plazo', 'subtipo'], 'parametros_plazo_subtipo_compound_foreign')
                ->references(['tipo_plazo', 'codigo'])
                ->on('catalogo_subtipos_plazo')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('parametros_plazo', function (Blueprint $table): void {
            $table->dropForeign('parametros_plazo_subtipo_compound_foreign');
        });
    }

    private function assertCompatibleColumns(string $tablaHija, string $columnaHija, string $tablaPadre, string $columnaPadre): void
    {
        $columnas = collect(DB::select(
            'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH, COLLATION_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND ((TABLE_NAME = ? AND COLUMN_NAME = ?) OR (TABLE_NAME = ? AND COLUMN_NAME = ?))',
            [$tablaHija, $columnaHija, $tablaPadre, $columnaPadre]
        ))->keyBy(fn (object $fila): string => $fila->TABLE_NAME.'.'.$fila->COLUMN_NAME);

        $hija = $columnas->get($tablaHija.'.'.$columnaHija);
        $padre = $columnas->get($tablaPadre.'.'.$columnaPadre);

        foreach (['DATA_TYPE', 'COLUMN_TYPE', 'CHARACTER_MAXIMUM_LENGTH', 'COLLATION_NAME'] as $atributo) {
            if ($hija === null || $padre === null || $hija->{$atributo} !== $padre->{$atributo}) {
                throw new RuntimeException("Columnas incompatibles para la clave foránea: {$tablaHija}.{$columnaHija} vs {$tablaPadre}.{$columnaPadre} ({$atributo}).");
            }
        }
    }

    private function assertWithoutOrphans(): void
    {
        $parametros = DB::table('parametros_plazo')
            ->whereNotNull('subtipo')
            ->where('subtipo', '!=', '')
            ->get(['tipo_plazo', 'subtipo']);

        foreach ($parametros as $parametro) {
            $existe = DB::table('catalogo_subtipos_plazo')
                ->where('tipo_plazo', $parametro->tipo_plazo)
                ->where('codigo', $parametro->subtipo)
                ->exists();

            if (! $existe) {
                throw new RuntimeException("Subtipo sin catálogo: {$parametro->tipo_plazo} / {$parametro->subtipo}.");
            }
        }
    }
};
