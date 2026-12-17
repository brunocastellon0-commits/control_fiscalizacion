<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->assertCompatibleColumns('parametros_plazo', 'tipo_plazo', 'catalogo_tipos_plazo', 'codigo');
        $this->assertCompatibleColumns('catalogo_actuados', 'abre_tipo_plazo', 'catalogo_tipos_plazo', 'codigo');
        $this->assertCompatibleColumns('catalogo_tipos_plazo', 'estado_id', 'catalogo_estados', 'id');
        $this->assertWithoutOrphanCodes();

        Schema::table('parametros_plazo', function (Blueprint $table) {
            $table->foreign('tipo_plazo', 'parametros_plazo_tipo_plazo_foreign')
                ->references('codigo')->on('catalogo_tipos_plazo')->restrictOnDelete();
        });

        Schema::table('catalogo_actuados', function (Blueprint $table) {
            $table->foreign('abre_tipo_plazo', 'catalogo_actuados_abre_tipo_plazo_foreign')
                ->references('codigo')->on('catalogo_tipos_plazo')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('parametros_plazo', function (Blueprint $table) {
            $table->dropForeign('parametros_plazo_tipo_plazo_foreign');
        });

        Schema::table('catalogo_actuados', function (Blueprint $table) {
            $table->dropForeign('catalogo_actuados_abre_tipo_plazo_foreign');
        });
    }

    private function assertCompatibleColumns(string $table, string $column, string $referenceTable, string $referenceColumn): void
    {
        $columns = collect(DB::select(
            'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH, COLLATION_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND ((TABLE_NAME = ? AND COLUMN_NAME = ?) OR (TABLE_NAME = ? AND COLUMN_NAME = ?))',
            [$table, $column, $referenceTable, $referenceColumn]
        ))->keyBy(fn (object $item): string => $item->TABLE_NAME.'.'.$item->COLUMN_NAME);

        $child = $columns->get($table.'.'.$column);
        $parent = $columns->get($referenceTable.'.'.$referenceColumn);

        if ($child === null || $parent === null) {
            throw new RuntimeException("No se pueden verificar las columnas {$table}.{$column} y {$referenceTable}.{$referenceColumn}.");
        }

        foreach (['DATA_TYPE', 'COLUMN_TYPE', 'CHARACTER_MAXIMUM_LENGTH', 'COLLATION_NAME'] as $attribute) {
            if ($child->{$attribute} !== $parent->{$attribute}) {
                throw new RuntimeException("Incompatibilidad de {$attribute} entre {$table}.{$column} y {$referenceTable}.{$referenceColumn}.");
            }
        }
    }

    private function assertWithoutOrphanCodes(): void
    {
        $codigos = DB::table('catalogo_tipos_plazo')->pluck('codigo')->all();

        $usados = DB::table('parametros_plazo')->pluck('tipo_plazo')
            ->merge(DB::table('catalogo_actuados')->whereNotNull('abre_tipo_plazo')->pluck('abre_tipo_plazo'))
            ->merge(DB::table('catalogo_actuados')->whereNotNull('cierra_tipos_plazo')->pluck('cierra_tipos_plazo')
                ->map(fn ($valor): array => is_string($valor) ? (json_decode($valor, true) ?: []) : (array) $valor)
                ->flatten());

        $orphanCodes = $usados->filter(fn ($codigo): bool => $codigo !== null && ! in_array($codigo, $codigos, true))
            ->unique()->sort()->values()->all();

        if ($orphanCodes !== []) {
            throw new RuntimeException('Códigos de plazo sin catálogo: '.implode(', ', $orphanCodes).'.');
        }
    }
};
