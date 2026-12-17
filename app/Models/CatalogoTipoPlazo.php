<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class CatalogoTipoPlazo extends Model
{
    protected $table = 'catalogo_tipos_plazo';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
        'estado_id',
        'descripcion',
        'activo',
        'orden',
    ];

    protected $attributes = [
        'activo' => true,
        'orden' => 0,
    ];

    protected $casts = [
        'activo' => 'boolean',
        'orden' => 'integer',
    ];

    public function estado(): BelongsTo
    {
        return $this->belongsTo(CatalogoEstado::class, 'estado_id');
    }

    public function parametrosPlazo(): HasMany
    {
        return $this->hasMany(ParametroPlazo::class, 'tipo_plazo', 'codigo');
    }

    public function catalogoActuados(): HasMany
    {
        return $this->hasMany(CatalogoActuado::class, 'abre_tipo_plazo', 'codigo');
    }

    public function plazos(): HasMany
    {
        return $this->hasMany(Plazo::class, 'tipo_plazo', 'codigo');
    }

    public function esReferenciado(): bool
    {
        return $this->parametrosPlazo()->exists()
            || $this->catalogoActuados()->exists()
            || $this->plazos()->exists();
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public static function ruleActivo(): Exists
    {
        return Rule::exists('catalogo_tipos_plazo', 'codigo')->where(fn ($query) => $query->where('activo', true));
    }
}
