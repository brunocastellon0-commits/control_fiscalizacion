<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalogo_tipos_plazo', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 120);
            $table->unsignedSmallInteger('estado_id')->nullable();
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedSmallInteger('orden')->default(0)->index();

            $table->foreign('estado_id')->references('id')->on('catalogo_estados')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalogo_tipos_plazo');
    }
};
