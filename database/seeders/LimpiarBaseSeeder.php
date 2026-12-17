<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Unidad;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class LimpiarBaseSeeder extends Seeder
{
    /**
     * Limpieza destructiva: deja solo roles + unidades + usuarios mínimos (01, Control y Fiscalización).
     * Resetea contadores (TRUNCATE reinicia AUTO_INCREMENT; nured_sequences se vacía).
     */
    public function run(): void
    {
        $conservar = ['migrations', 'roles', 'unidades'];

        $tablas = collect(Schema::getTableListing())
            ->reject(fn (string $tabla) => in_array($tabla, $conservar, true))
            ->values();

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($tablas as $tabla) {
                DB::table($tabla)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->call([
            RolSeeder::class,
            UnidadSeeder::class,
        ]);

        $this->sembrarUsuariosMinimos();
    }

    private function sembrarUsuariosMinimos(): void
    {
        $control = Unidad::where('codigo', Unidad::CODIGO_CONTROL)->firstOrFail();

        $usuarios = [
            ['ci' => '1000001', 'nombres' => 'Ana', 'apellidos' => 'Encargada', 'cargo' => 'Encargada', 'username' => 'encargada01', 'rol' => Rol::CODIGO_ENCARGADA],
            ['ci' => '1000002', 'nombres' => 'Ventura', 'apellidos' => 'Ventanilla', 'cargo' => 'Ventanilla', 'username' => 'ventanilla01', 'rol' => Rol::CODIGO_VENTANILLA],
            ['ci' => '1000003', 'nombres' => 'Luis', 'apellidos' => 'Tecnico', 'cargo' => 'Técnico', 'username' => 'tecnico01', 'rol' => Rol::CODIGO_TECNICO],
            ['ci' => '1000004', 'nombres' => 'Maria', 'apellidos' => 'Auditor Juridico', 'cargo' => 'Auditor Jurídico', 'username' => 'aud_juridico01', 'rol' => Rol::CODIGO_AUD_JURIDICO],
            ['ci' => '1000005', 'nombres' => 'Carlos', 'apellidos' => 'Auditor Financiero', 'cargo' => 'Auditor Financiero', 'username' => 'aud_financiero01', 'rol' => Rol::CODIGO_AUD_FINANCIERO],
            ['ci' => '1000006', 'nombres' => 'Admin', 'apellidos' => 'Sistema', 'cargo' => 'Administrador', 'username' => 'admin01', 'rol' => Rol::CODIGO_ADMIN],
            ['ci' => '1000007', 'nombres' => 'Teresa', 'apellidos' => 'Transparencia', 'cargo' => 'Funcionario', 'username' => 'transparencia01', 'rol' => Rol::CODIGO_FUNCIONARIO_TRANSPARENCIA],
            ['ci' => '1000008', 'nombres' => 'Samuel', 'apellidos' => 'Sumariante', 'cargo' => 'Funcionario', 'username' => 'sumariante01', 'rol' => Rol::CODIGO_FUNCIONARIO_SUMARIANTE],
            ['ci' => '1000009', 'nombres' => 'Jorge', 'apellidos' => 'Juzgado Disciplinario', 'cargo' => 'Funcionario', 'username' => 'juzgado01', 'rol' => Rol::CODIGO_FUNCIONARIO_JUZGADO_DISCIPLINARIO],
        ];

        foreach ($usuarios as $u) {
            $rol = Rol::where('codigo', $u['rol'])->firstOrFail();
            $unidad = $this->unidadParaRol($u['rol'], $control);

            Usuario::unguarded(function () use ($u, $rol, $unidad): void {
                Usuario::updateOrCreate(
                    ['username' => $u['username']],
                    [
                        'ci' => $u['ci'],
                        'nombres' => $u['nombres'],
                        'apellidos' => $u['apellidos'],
                        'cargo' => $u['cargo'],
                        'password_hash' => Hash::make('password123'),
                        'rol_id' => $rol->id,
                        'unidad_id' => $unidad->id,
                        'activo' => true,
                    ]
                );
            });
        }

        Usuario::whereNotIn('username', collect($usuarios)->pluck('username'))->delete();
    }

    private function unidadParaRol(string $codigoRol, Unidad $control): Unidad
    {
        return match ($codigoRol) {
            Rol::CODIGO_FUNCIONARIO_TRANSPARENCIA => Unidad::where('codigo', 'TRANSPARENCIA')->firstOrFail(),
            Rol::CODIGO_FUNCIONARIO_SUMARIANTE => Unidad::where('codigo', 'AUTORIDAD_SUMARIANTE')->firstOrFail(),
            Rol::CODIGO_FUNCIONARIO_JUZGADO_DISCIPLINARIO => Unidad::where('codigo', 'JUZGADO_DISCIPLINARIO')->firstOrFail(),
            default => $control,
        };
    }
}
