<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalogo_subtipos_plazo', function (Blueprint $table): void {
            $table->smallIncrements('id');
            $table->string('codigo', 40)->unique();
            $table->string('tipo_plazo', 30);
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->boolean('es_naturaleza_expediente')->default(false);
            $table->unsignedSmallInteger('orden')->default(0)->index();

            $table->unique(['tipo_plazo', 'codigo'], 'uk_subtipo_tipo');
            $table->foreign('tipo_plazo', 'catalogo_subtipos_plazo_tipo_plazo_foreign')
                ->references('codigo')->on('catalogo_tipos_plazo')->restrictOnDelete();
        });

        DB::table('catalogo_subtipos_plazo')->insertOrIgnore([
            [
                'tipo_plazo' => 'EJECUCION',
                'codigo' => 'JURISDICCIONAL',
                'nombre' => 'Jurisdiccional',
                'descripcion' => 'Naturaleza jurisdiccional del expediente.',
                'activo' => true,
                'es_naturaleza_expediente' => true,
                'orden' => 1,
            ],
            [
                'tipo_plazo' => 'EJECUCION',
                'codigo' => 'ADMINISTRATIVA',
                'nombre' => 'Administrativa',
                'descripcion' => 'Naturaleza administrativa del expediente.',
                'activo' => true,
                'es_naturaleza_expediente' => true,
                'orden' => 2,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('catalogo_subtipos_plazo');
    }
};
