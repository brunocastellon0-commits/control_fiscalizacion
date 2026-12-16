<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reglamentos', function (Blueprint $table): void {
            if (! Schema::hasColumn('reglamentos', 'estado_publicacion')) {
                $table->string('estado_publicacion', 20)->default('BORRADOR')->after('activo');
            }
            if (! Schema::hasColumn('reglamentos', 'publicado_at')) {
                $table->timestamp('publicado_at')->nullable()->after('estado_publicacion');
            }
            if (! Schema::hasColumn('reglamentos', 'publicado_por')) {
                $table->foreignId('publicado_por')->nullable()->after('publicado_at')->constrained('usuarios')->restrictOnDelete();
            }
            if (! Schema::hasColumn('reglamentos', 'rol_sorteo_id')) {
                $table->unsignedSmallInteger('rol_sorteo_id')->nullable()->after('publicado_por');
            }
            if (! Schema::hasColumn('reglamentos', 'documento_path')) {
                $table->string('documento_path')->nullable()->after('rol_sorteo_id');
            }
            if (! Schema::hasColumn('reglamentos', 'documento_nombre_original')) {
                $table->string('documento_nombre_original')->nullable()->after('documento_path');
            }
            if (! Schema::hasColumn('reglamentos', 'documento_mime')) {
                $table->string('documento_mime', 100)->nullable()->after('documento_nombre_original');
            }
            if (! Schema::hasColumn('reglamentos', 'documento_tamano_bytes')) {
                $table->unsignedBigInteger('documento_tamano_bytes')->nullable()->after('documento_mime');
            }
            if (! Schema::hasColumn('reglamentos', 'documento_sha256')) {
                $table->char('documento_sha256', 64)->nullable()->after('documento_tamano_bytes');
            }
            if (! Schema::hasColumn('reglamentos', 'documento_subido_at')) {
                $table->timestamp('documento_subido_at')->nullable()->after('documento_sha256');
            }
            if (! Schema::hasColumn('reglamentos', 'documento_subido_por')) {
                $table->foreignId('documento_subido_por')->nullable()->after('documento_subido_at')->constrained('usuarios')->restrictOnDelete();
            }
        });

        if (Schema::hasColumn('reglamentos', 'rol_sorteo_id')) {
            try {
                Schema::table('reglamentos', function (Blueprint $table): void {
                    $table->foreign('rol_sorteo_id', 'reglamentos_rol_sorteo_id_foreign')->references('id')->on('roles')->restrictOnDelete();
                });
            } catch (Throwable $e) {
                // FK puede existir ya por reparacion manual local.
            }
        }

        if (Schema::hasColumn('reglamentos', 'estado_publicacion') && Schema::hasColumn('reglamentos', 'activo')) {
            DB::table('reglamentos')->where('activo', true)->where('estado_publicacion', 'BORRADOR')->update(['estado_publicacion' => 'VIGENTE']);
            DB::table('reglamentos')->where('activo', false)->where('estado_publicacion', 'BORRADOR')->update(['estado_publicacion' => 'HISTORICO']);
        }
    }

    public function down(): void
    {
        Schema::table('reglamentos', function (Blueprint $table): void {
            try {
                $table->dropForeign('reglamentos_rol_sorteo_id_foreign');
            } catch (Throwable $e) {
            }
            try {
                $table->dropConstrainedForeignId('publicado_por');
            } catch (Throwable $e) {
            }
            try {
                $table->dropConstrainedForeignId('documento_subido_por');
            } catch (Throwable $e) {
            }

            $cols = array_values(array_filter([
                Schema::hasColumn('reglamentos', 'estado_publicacion') ? 'estado_publicacion' : null,
                Schema::hasColumn('reglamentos', 'publicado_at') ? 'publicado_at' : null,
                Schema::hasColumn('reglamentos', 'publicado_por') ? 'publicado_por' : null,
                Schema::hasColumn('reglamentos', 'rol_sorteo_id') ? 'rol_sorteo_id' : null,
                Schema::hasColumn('reglamentos', 'documento_path') ? 'documento_path' : null,
                Schema::hasColumn('reglamentos', 'documento_nombre_original') ? 'documento_nombre_original' : null,
                Schema::hasColumn('reglamentos', 'documento_mime') ? 'documento_mime' : null,
                Schema::hasColumn('reglamentos', 'documento_tamano_bytes') ? 'documento_tamano_bytes' : null,
                Schema::hasColumn('reglamentos', 'documento_sha256') ? 'documento_sha256' : null,
                Schema::hasColumn('reglamentos', 'documento_subido_at') ? 'documento_subido_at' : null,
                Schema::hasColumn('reglamentos', 'documento_subido_por') ? 'documento_subido_por' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
