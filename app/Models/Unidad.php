<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unidad extends Model
{
    /**
     * La pluralización en español no la infiere Laravel (unidad -> unidades).
     *
     * @var string
     */
    protected $table = 'unidades';

    public const CODIGO_CONTROL = 'CONTROL_Y_FISCALIZACION';

    public const TIPO_CONTROL_Y_FISCALIZACION = 'CONTROL_Y_FISCALIZACION';

    public const TIPO_TRANSPARENCIA = 'TRANSPARENCIA';

    public const TIPO_AUTORIDAD_SUMARIANTE = 'AUTORIDAD_SUMARIANTE';

    public const TIPO_JUZGADO_DISCIPLINARIO = 'JUZGADO_DISCIPLINARIO';

    public const TIPO_REPRESENTACION_DISTRITAL = 'REPRESENTACION_DISTRITAL';

    /**
     * Catálogo maestro de unidades organizacionales (RF-05): incluye la
     * unidad interna CONTROL_Y_FISCALIZACION a la que pertenecen todos
     * los usuarios de Control, y las unidades externas receptoras de
     * transferencias.
     *
     * @var list<string>
     */
    protected $fillable = [
        'codigo',
        'nombre',
        'tipo',
        'activa',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'activa' => 'boolean',
    ];

    /**
     * Transferencias inter-unidad (remisión/recepción) con esta unidad como
     * destino (REMISION) u origen (RECEPCION).
     *
     * @return HasMany<TransferenciaUnidad, $this>
     */
    public function transferencias(): HasMany
    {
        return $this->hasMany(TransferenciaUnidad::class, 'unidad_id');
    }
}
