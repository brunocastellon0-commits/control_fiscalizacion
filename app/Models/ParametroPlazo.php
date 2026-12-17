<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParametroPlazo extends Model
{
    public const MODO_DIAS_HABILES = 'DIAS_HABILES';

    public const MODO_FECHA_MPA = 'FECHA_MPA';

    public const MODOS = [
        self::MODO_DIAS_HABILES,
        self::MODO_FECHA_MPA,
    ];

    protected $table = 'parametros_plazo';

    public $timestamps = false;

    protected $fillable = [
        'reglamento_id',
        'tipo_plazo',
        'subtipo',
        'modo_calculo',
        'dias_habiles',
        'base_legal',
        'config',
        'activo',
    ];

    protected $casts = [
        'dias_habiles' => 'integer',
        'activo' => 'boolean',
        'config' => 'array',
    ];

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class, 'reglamento_id');
    }

    public function plazos(): HasMany
    {
        return $this->hasMany(Plazo::class, 'parametro_plazo_id');
    }

    public function catalogoTipoPlazo(): BelongsTo
    {
        return $this->belongsTo(CatalogoTipoPlazo::class, 'tipo_plazo', 'codigo');
    }
}
