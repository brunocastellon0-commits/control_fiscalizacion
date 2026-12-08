<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renombra las columnas internas al nuevo dominio NURED.
     *
     * Esta migración es parte del corte limpio: no convierte datos históricos
     * porque el proyecto se reconstruye con `migrate:fresh`. El guard evita
     * aplicarla por accidente sobre una base con expedientes existentes.
     */
    public function up(): void
    {
        $this->abortIfDataExists('expedientes');
        $this->abortIfDataExists('nurej_sequences');

        Schema::table('expedientes', function (Blueprint $table): void {
            $table->dropForeign(['nurej_padre_id']);
        });

        Schema::table('expedientes', function (Blueprint $table): void {
            $table->dropIndex('idx_expedientes_padre');
        });

        Schema::table('expedientes', function (Blueprint $table): void {
            $table->renameColumn('nurej_code', 'nured_code');
            $table->renameColumn('nurej_padre_id', 'expediente_padre_id');
        });

        Schema::table('expedientes', function (Blueprint $table): void {
            $table->index('expediente_padre_id', 'idx_expedientes_padre');
            $table->foreign('expediente_padre_id')->references('id')->on('expedientes');
        });
    }

    /**
     * Revierte el renombre sin tocar datos. Si la base ya tiene expedientes,
     * se detiene para no mezclar códigos NURED con columnas antiguas.
     */
    public function down(): void
    {
        $this->abortIfDataExists('expedientes');
        $this->abortIfDataExists('nured_sequences');

        Schema::table('expedientes', function (Blueprint $table): void {
            $table->dropForeign(['expediente_padre_id']);
        });

        Schema::table('expedientes', function (Blueprint $table): void {
            $table->dropIndex('idx_expedientes_padre');
        });

        Schema::table('expedientes', function (Blueprint $table): void {
            $table->renameColumn('nured_code', 'nurej_code');
            $table->renameColumn('expediente_padre_id', 'nurej_padre_id');
        });

        Schema::table('expedientes', function (Blueprint $table): void {
            $table->index('nurej_padre_id', 'idx_expedientes_padre');
            $table->foreign('nurej_padre_id')->references('id')->on('expedientes');
        });
    }

    private function abortIfDataExists(string $tabla): void
    {
        if (Schema::hasTable($tabla) && DB::table($tabla)->exists()) {
            throw new RuntimeException(
                "La tabla {$tabla} contiene datos. Este cambio requiere un corte limpio con `php artisan migrate:fresh --seed`; no se migran códigos históricos."
            );
        }
    }
};
