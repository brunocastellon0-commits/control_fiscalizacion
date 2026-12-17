<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plazos', function (Blueprint $table): void {
            if (! Schema::hasColumn('plazos', 'reglamento_version_id')) {
                $table->unsignedSmallInteger('reglamento_version_id')->nullable()->after('parametro_plazo_id');
                $table->foreign('reglamento_version_id', 'plazos_reglamento_version_id_foreign')
                    ->references('id')->on('reglamentos')->nullOnDelete();
            }
            if (! Schema::hasColumn('plazos', 'fecha_limite_origen')) {
                $table->string('fecha_limite_origen', 30)->nullable()->after('fecha_limite');
            }
            if (! Schema::hasColumn('plazos', 'config_snapshot')) {
                $table->json('config_snapshot')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('plazos', function (Blueprint $table): void {
            if (Schema::hasColumn('plazos', 'reglamento_version_id')) {
                try {
                    $table->dropConstrainedForeignId('reglamento_version_id');
                } catch (Throwable $e) {
                }
            }
            $cols = [];
            if (Schema::hasColumn('plazos', 'fecha_limite_origen')) {
                $cols[] = 'fecha_limite_origen';
            }
            if (Schema::hasColumn('plazos', 'config_snapshot')) {
                $cols[] = 'config_snapshot';
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
