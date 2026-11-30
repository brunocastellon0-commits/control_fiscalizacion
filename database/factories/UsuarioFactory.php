<?php

namespace Database\Factories;

use App\Models\Rol;
use App\Models\Unidad;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ci' => fake()->unique()->numerify('########'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'cargo' => fake()->jobTitle(),
            'username' => fake()->unique()->userName(),
            'password_hash' => Hash::make('password'),
            'rol_id' => Rol::factory(),
            // unidad_id es NOT NULL: por defecto pertenece a Control y
            // Fiscalización (los tests que necesiten otra unidad usan la
            // state() deUnidad() o crean la unidad con su seeder).
            'unidad_id' => Unidad::firstOrCreate(
                ['codigo' => Unidad::CODIGO_CONTROL],
                ['nombre' => 'Control y Fiscalización', 'tipo' => Unidad::TIPO_CONTROL_Y_FISCALIZACION],
            )->id,
            'activo' => true,
        ];
    }

    /**
     * Asigna una unidad organizacional distinta a la interna por defecto.
     */
    public function deUnidad(string $codigoUnidad): static
    {
        return $this->state(fn (): array => [
            'unidad_id' => Unidad::firstOrCreate(
                ['codigo' => $codigoUnidad],
                ['nombre' => $codigoUnidad, 'tipo' => $codigoUnidad],
            )->id,
        ]);
    }
}
