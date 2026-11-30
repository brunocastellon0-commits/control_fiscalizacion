<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolSeeder::class,
            CatalogoEstadoSeeder::class,
            ReglamentoSeeder::class,
            CatalogoRequisitoSeeder::class,
            ParametroPlazoSeeder::class,
            FeriadoSeeder::class,
            UsuarioSeeder::class,
            UsuariosExtraSeeder::class,
            CatalogoActuadoSeeder::class,
            UnidadSeeder::class,
            UsuariosUnidadesExternasSeeder::class,
            ExpedienteDemoSeeder::class,
            ExpedienteDemoSorteoSeeder::class,
            ExpedienteMasaSorteoSeeder::class,
        ]);
    }
}
