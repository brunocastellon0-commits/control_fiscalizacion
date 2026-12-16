<?php

namespace App\Policies;

use App\Models\Rol;
use App\Models\Usuario;

class CatalogoEstadoPolicy
{
    public function gestionar(Usuario $usuario): bool
    {
        return $usuario->activo && ($usuario->rol?->codigo ?? null) === Rol::CODIGO_ADMIN;
    }
}
