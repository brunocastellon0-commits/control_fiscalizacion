<?php

namespace Database\Factories;

use App\Models\CatalogoEstado;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<CatalogoEstado>
 */
class CatalogoEstadoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => 'EST_'.fake()->unique()->numerify('####'),
            'nombre' => fake()->words(2, true),
            'estado_padre_id' => null,
            'es_final' => false,
        ];
    }

    /**
     * Evita colisión con estados sembrados por migraciones de backfill.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        $attributes = is_array($attributes) ? $attributes : iterator_to_array($attributes);
        $codigo = $attributes['codigo'] ?? null;

        if (is_string($codigo) && $codigo !== '') {
            $existing = CatalogoEstado::query()->where('codigo', $codigo)->first();

            if ($existing instanceof CatalogoEstado) {
                $updates = collect($attributes)->except('codigo')->all();
                if ($updates !== []) {
                    $existing->fill($updates);
                    if ($existing->isDirty()) {
                        $existing->save();
                    }
                }

                return $existing;
            }
        }

        return parent::create($attributes, $parent);
    }
}
