<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    /**
     * Catálogo base de roles del sistema.
     */
    public function run(): void
    {
        $roles = [
            ['codigo' => Rol::CODIGO_ENCARGADA, 'nombre' => 'Encargada', 'descripcion' => 'Responsable de la unidad de fiscalización'],
            ['codigo' => Rol::CODIGO_VENTANILLA, 'nombre' => 'Ventanilla', 'descripcion' => 'Registra la apertura de causas y consulta su historial'],
            ['codigo' => Rol::CODIGO_TECNICO, 'nombre' => 'Técnico', 'descripcion' => 'Técnico de fiscalización'],
            ['codigo' => Rol::CODIGO_AUD_JURIDICO, 'nombre' => 'Auditor Jurídico', 'descripcion' => 'Auditoría jurídica'],
            ['codigo' => Rol::CODIGO_AUD_FINANCIERO, 'nombre' => 'Auditor Financiero', 'descripcion' => 'Auditoría financiera'],
            ['codigo' => Rol::CODIGO_ADMIN, 'nombre' => 'Administrador', 'descripcion' => 'Administración del sistema'],
            ['codigo' => Rol::CODIGO_FUNCIONARIO_TRANSPARENCIA, 'nombre' => 'Funcionario de Transparencia', 'descripcion' => 'Recibe y consulta expedientes remitidos a la Unidad de Transparencia'],
            ['codigo' => Rol::CODIGO_FUNCIONARIO_SUMARIANTE, 'nombre' => 'Funcionario de la Autoridad Sumariante', 'descripcion' => 'Recibe y consulta expedientes remitidos a la Autoridad Sumariante'],
            ['codigo' => Rol::CODIGO_FUNCIONARIO_JUZGADO_DISCIPLINARIO, 'nombre' => 'Funcionario del Juzgado Disciplinario', 'descripcion' => 'Recibe y consulta expedientes remitidos al Juzgado Disciplinario'],
        ];

        foreach ($roles as $rol) {
            Rol::updateOrCreate(['codigo' => $rol['codigo']], $rol);
        }
    }
}
