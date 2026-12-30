<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columna = DB::selectOne(
            'SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['expedientes', 'naturaleza']
        );

        if ($columna !== null && $columna->DATA_TYPE === 'enum') {
            DB::statement('ALTER TABLE expedientes MODIFY naturaleza VARCHAR(40) COLLATE utf8mb4_unicode_ci NULL AFTER via');
        }

        $fk = DB::selectOne(
            'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            ['expedientes', 'naturaleza']
        );

        if ($fk === null) {
            Schema::table('expedientes', function (Blueprint $table): void {
                $table->foreign('naturaleza', 'expedientes_naturaleza_foreign')
                    ->references('codigo')->on('catalogo_subtipos_plazo')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        $fk = DB::selectOne(
            'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND CONSTRAINT_NAME = ?',
            ['expedientes', 'naturaleza', 'expedientes_naturaleza_foreign']
        );

        if ($fk !== null) {
            Schema::table('expedientes', function (Blueprint $table): void {
                $table->dropForeign('expedientes_naturaleza_foreign');
            });
        }

        DB::statement("UPDATE expedientes SET naturaleza = NULL WHERE naturaleza IS NOT NULL AND naturaleza NOT IN ('JURISDICCIONAL', 'ADMINISTRATIVA')");
        DB::statement("ALTER TABLE expedientes MODIFY naturaleza ENUM('JURISDICCIONAL', 'ADMINISTRATIVA') NULL AFTER via");
    }
};
