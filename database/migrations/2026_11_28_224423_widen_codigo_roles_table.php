<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * El código de rol FUNCIONARIO_JUZGADO_DISCIPLINARIO (33 chars)
     * excede el varchar(30) original. Ampliación aditiva sin pérdida de
     * datos. SQL directo: MODIFY conserva el índice unique existente
     * (re-declararlo con ->unique()->change() intenta añadirlo otra vez).
     *
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE roles MODIFY codigo VARCHAR(50) NOT NULL');
    }

    /**
     * Revierte a varchar(30). Fallará si persisten códigos de rol de más
     * de 30 caracteres (p. ej. los FUNCIONARIO_* del RolSeeder): en ese
     * caso desactivar primero esos roles.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE roles MODIFY codigo VARCHAR(30) NOT NULL');
    }
};
