<?php

namespace App\Rules;

use App\Models\Rol;
use App\Models\Unidad;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valora que la unidad elegida esté permitida para el rol indicado
 * (Rol::UNIDADES_PERMITIDAS, único lugar de verdad). Rechaza también
 * unidades inactivas (catálogo legado desactivado).
 */
class UnidadCompatibleConRol implements ValidationRule
{
    public function __construct(private mixed $rolId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $rol = Rol::find($this->rolId);

        if ($rol === null) {
            return;
        }

        $unidad = Unidad::find($value);

        if ($unidad === null) {
            return;
        }

        if (! $unidad->activa) {
            $fail('La unidad seleccionada no está activa.');

            return;
        }

        $permitidas = Rol::UNIDADES_PERMITIDAS[$rol->codigo] ?? [];

        if (! in_array($unidad->codigo, $permitidas, true)) {
            $fail('La unidad seleccionada no corresponde al rol.');
        }
    }
}
