<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class CatalogoSubtipoPlazo extends Model
{
    protected $table = 'catalogo_subtipos_plazo';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'tipo_plazo',
        'nombre',
        'descripcion',
        'activo',
        'es_naturaleza_expediente',
        'orden',
    ];

    protected $attributes = [
        'activo' => true,
        'es_naturaleza_expediente' => false,
        'orden' => 0,
    ];

    protected $casts = [
        'activo' => 'boolean',
        'es_naturaleza_expediente' => 'boolean',
        'orden' => 'integer',
    ];

    public function tipoPlazo(): BelongsTo
    {
        return $this->belongsTo(CatalogoTipoPlazo::class, 'tipo_plazo', 'codigo');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeNaturalezasExpediente(Builder $query): Builder
    {
        return $query->where('activo', true)->where('es_naturaleza_expediente', true);
    }

    public function esReferenciado(): bool
    {
        return DB::table('parametros_plazo')
            ->where('tipo_plazo', $this->tipo_plazo)
            ->where('subtipo', $this->codigo)
            ->exists()
            || DB::table('expedientes')->where('naturaleza', $this->codigo)->exists();
    }

    public static function opcionesPorTipo(): array
    {
        return self::query()
            ->activos()
            ->orderBy('orden')
            ->orderBy('codigo')
            ->get(['tipo_plazo', 'codigo', 'nombre'])
            ->groupBy('tipo_plazo')
            ->map(fn ($grupo): array => $grupo->map(fn (self $subtipo): array => [
                'codigo' => $subtipo->codigo,
                'nombre' => $subtipo->nombre,
            ])->values()->all())
            ->all();
    }

    public static function optionsNaturalezaExpediente(): array
    {
        return self::query()
            ->naturalezasExpediente()
            ->orderBy('orden')
            ->orderBy('codigo')
            ->get(['codigo', 'nombre'])
            ->map(fn (self $subtipo): array => [
                'codigo' => $subtipo->codigo,
                'nombre' => $subtipo->nombre,
            ])
            ->values()
            ->all();
    }
}
