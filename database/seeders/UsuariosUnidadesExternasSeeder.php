<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Unidad;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuariosUnidadesExternasSeeder extends Seeder
{
    /**
     * Usuarios de prueba de las unidades externas (RF-05 / bandeja de
     * unidad): 1 FUNCIONARIO_* por unidad externa + 1 VENTANILLA en
     * Representación Distrital (único rol que admite 2 unidades según
     * Rol::UNIDADES_PERMITIDAS). Idempotente: re-ejecutar no duplica
     * (updateOrCreate por username). Contraseña compartida con
     * UsuarioSeeder: password123.
     */
    public function run(): void
    {
        $usuarios = [
            ['ci' => '3000001', 'nombres' => 'Laura', 'apellidos' => 'Quispe Mamani', 'cargo' => 'Funcionario - Unidad de Transparencia', 'username' => 'transparencia', 'rol' => Rol::CODIGO_FUNCIONARIO_TRANSPARENCIA, 'unidad' => 'TRANSPARENCIA'],
            ['ci' => '3000002', 'nombres' => 'Hugo', 'apellidos' => 'Rivera Condori', 'cargo' => 'Funcionario - Juzgado Disciplinario', 'username' => 'juzgadoDisciplinario', 'rol' => Rol::CODIGO_FUNCIONARIO_JUZGADO_DISCIPLINARIO, 'unidad' => 'JUZGADO_DISCIPLINARIO'],
            ['ci' => '3000003', 'nombres' => 'Elena', 'apellidos' => 'Mamani Flores', 'cargo' => 'Funcionario - Autoridad Sumariante', 'username' => 'unidadSumariante', 'rol' => Rol::CODIGO_FUNCIONARIO_SUMARIANTE, 'unidad' => 'AUTORIDAD_SUMARIANTE'],
            ['ci' => '3000004', 'nombres' => 'Diego', 'apellidos' => 'Vargas Ledesma', 'cargo' => 'Ventanilla - Representación Distrital', 'username' => 'ventanillaDistrital', 'rol' => Rol::CODIGO_VENTANILLA, 'unidad' => 'REPRESENTACION_DISTRITAL'],
        ];

        foreach ($usuarios as $u) {
            $rol = Rol::where('codigo', $u['rol'])->firstOrFail();
            $unidad = Unidad::where('codigo', $u['unidad'])->firstOrFail();

            // password_hash no es mass-assignable ($fillable): se persiste en
            // un ámbito unguarded propio de este seeder.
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
    }
}
