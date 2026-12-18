<?php

use App\Models\Rol;
use App\Models\Usuario;

function expedienteBandejaUsuario(string $codigoRol): Usuario
{
    $rol = Rol::factory()->create(['codigo' => $codigoRol]);

    return Usuario::factory()->create([
        'rol_id' => $rol->id,
        'activo' => true,
    ]);
}

it('renders the operator inbox for technical and audit roles', function (string $codigoRol) {
    $usuario = expedienteBandejaUsuario($codigoRol);

    $this->actingAs($usuario)
        ->get('/expedientes')
        ->assertOk()
        ->assertViewIs('expedientes.bandeja-operador');
})->with([
    'technical' => Rol::CODIGO_TECNICO,
    'legal auditor' => Rol::CODIGO_AUD_JURIDICO,
    'financial auditor' => Rol::CODIGO_AUD_FINANCIERO,
]);

it('forbids direct access to the operator inbox for administrator and encargada roles', function (string $codigoRol) {
    $usuario = expedienteBandejaUsuario($codigoRol);

    $this->actingAs($usuario)
        ->get('/expedientes')
        ->assertForbidden();
})->with([
    'administrator' => Rol::CODIGO_ADMIN,
    'encargada' => Rol::CODIGO_ENCARGADA,
]);
