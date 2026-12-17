<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reglamento_auditorias')) {
            return;
        }

        Schema::create('reglamento_auditorias', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('reglamento_id');
            $table->foreign('reglamento_id', 'reglamento_auditorias_reglamento_id_foreign')
                ->references('id')->on('reglamentos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('accion', 60);
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20)->nullable();
            $table->string('documento_nombre_original')->nullable();
            $table->char('documento_sha256', 64)->nullable();
            $table->json('detalle')->nullable();
            $table->timestamps();

            $table->index(['reglamento_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglamento_auditorias');
    }
};
