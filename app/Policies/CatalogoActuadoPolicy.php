<?php

namespace App\Policies;

use App\Models\Rol;
use App\Models\Usuario;

class CatalogoActuadoPolicy
{
    public function gestionar(Usuario $usuario): bool
    {
        return $usuario->activo
            && ($usuario->rol?->codigo ?? null) === Rol::CODIGO_ADMIN;
    }
}
