<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RF-05 / bandeja de unidades: TODOS los usuarios pertenecen
     * obligatoriamente a una unidad (rol = capacidades, unidad =
     * pertenencia y bandeja). La unidad interna CONTROL_Y_FISCALIZACION
     * se asegura aquí (no depende de seeders) y los usuarios existentes
     * se retroalizan a ella antes de volver NOT NULL la columna.
     *
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('unidades')->insertOrIgnore([
            'codigo' => 'CONTROL_Y_FISCALIZACION',
            'nombre' => 'Control y Fiscalización',
            'tipo' => 'CONTROL_Y_FISCALIZACION',
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('usuarios', function (Blueprint $table) {
            $table->unsignedBigInteger('unidad_id')->nullable()->after('rol_id');
        });

        $controlId = DB::table('unidades')
            ->where('codigo', 'CONTROL_Y_FISCALIZACION')
            ->value('id');

        DB::table('usuarios')
            ->whereNull('unidad_id')
            ->update(['unidad_id' => $controlId]);

        Schema::table('usuarios', function (Blueprint $table) {
            $table->unsignedBigInteger('unidad_id')->nullable(false)->change();
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->foreign('unidad_id')->references('id')->on('unidades')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations. La fila CONTROL_Y_FISCALIZACION creada aquí
     * se conserva (también la genera UnidadSeeder; eliminarla rompería la
     * FK de usuarios en entornos que aún no re-ejecuten el seeder).
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropForeign(['unidad_id']);
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('unidad_id');
        });
    }
};
