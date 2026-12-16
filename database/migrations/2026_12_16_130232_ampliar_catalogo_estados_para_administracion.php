<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalogo_estados', function (Blueprint $table): void {
            if (! Schema::hasColumn('catalogo_estados', 'activo')) {
                $table->boolean('activo')->default(true)->after('es_final');
            }
            if (! Schema::hasColumn('catalogo_estados', 'es_critico')) {
                $table->boolean('es_critico')->default(false)->after('activo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('catalogo_estados', function (Blueprint $table): void {
            $cols = [];
            if (Schema::hasColumn('catalogo_estados', 'es_critico')) {
                $cols[] = 'es_critico';
            }
            if (Schema::hasColumn('catalogo_estados', 'activo')) {
                $cols[] = 'activo';
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
