<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renombra la tabla de secuencias al nuevo dominio NURED.
     *
     * Al igual que el renombre de columnas, se aplica únicamente durante un
     * corte limpio; una base con correlativos existentes debe reconstruirse.
     */
    public function up(): void
    {
        $this->abortIfDataExists('nurej_sequences');

        Schema::rename('nurej_sequences', 'nured_sequences');
    }

    public function down(): void
    {
        $this->abortIfDataExists('nured_sequences');

        Schema::rename('nured_sequences', 'nurej_sequences');
    }

    private function abortIfDataExists(string $tabla): void
    {
        if (Schema::hasTable($tabla) && DB::table($tabla)->exists()) {
            throw new RuntimeException(
                "La tabla {$tabla} contiene datos. Este cambio requiere un corte limpio con `php artisan migrate:fresh --seed`; no se migran secuencias históricas."
            );
        }
    }
};
