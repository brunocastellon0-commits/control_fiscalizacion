<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parametros_plazo', function (Blueprint $table): void {
            if (! Schema::hasColumn('parametros_plazo', 'modo_calculo')) {
                $table->string('modo_calculo', 30)->default('DIAS_HABILES')->after('subtipo');
            }
            if (! Schema::hasColumn('parametros_plazo', 'config')) {
                $table->json('config')->nullable()->after('base_legal');
            }
        });

        try {
            DB::statement('ALTER TABLE parametros_plazo MODIFY dias_habiles SMALLINT UNSIGNED NULL');
        } catch (Throwable $e) {
            // Ya nullable o motor no-MySQL.
        }
    }

    public function down(): void
    {
        try {
            DB::statement('UPDATE parametros_plazo SET dias_habiles = 0 WHERE dias_habiles IS NULL');
            DB::statement('ALTER TABLE parametros_plazo MODIFY dias_habiles SMALLINT UNSIGNED NOT NULL');
        } catch (Throwable $e) {
        }

        Schema::table('parametros_plazo', function (Blueprint $table): void {
            $cols = [];
            if (Schema::hasColumn('parametros_plazo', 'config')) {
                $cols[] = 'config';
            }
            if (Schema::hasColumn('parametros_plazo', 'modo_calculo')) {
                $cols[] = 'modo_calculo';
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
