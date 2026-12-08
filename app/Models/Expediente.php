<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Expediente extends Model
{
    /**
     * B3.2 (RN-05 / AUD-0024): naturaleza del trámite. Determina el subtipo
     * del reloj de ejecución (10 vs 15 días hábiles en AC022).
     */
    public const NATURALEZA_JURISDICCIONAL = 'JURISDICCIONAL';

    public const NATURALEZA_ADMINISTRATIVA = 'ADMINISTRATIVA';

    /**
     * Origen del ingreso del trámite. La especialidad se deriva del
     * reglamento, no de este campo.
     */
    public const VIA_INGRESO_VERBAL = 'INGRESO_VERBAL';

    public const VIA_INGRESO_DISTRITAL = 'INGRESO_DISTRITAL';

    public const VIAS_INGRESO = [
        self::VIA_INGRESO_VERBAL,
        self::VIA_INGRESO_DISTRITAL,
    ];

    public static function etiquetaVia(?string $via): string
    {
        return match ($via) {
            self::VIA_INGRESO_VERBAL => 'Ingreso verbal',
            self::VIA_INGRESO_DISTRITAL => 'Ingreso desde distrital',
            default => 'Sin origen registrado',
        };
    }

    protected $table = 'expedientes';

    public $timestamps = false;

    protected $fillable = [
        'nured_code',
        'expediente_padre_id',
        'via',
        'numero_hoja_ruta',
        'naturaleza',
        'reglamento_id',
        'estado_actual_id',
        'resumen_hechos',
        'fecha_ingreso',
        'creado_por',
        'boleta_apertura_path',
        'ficha_sorteo_path',
    ];

    protected $casts = [
        'fecha_ingreso' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * RN-06 (inmutabilidad normativa): el reglamento se fija al crear la
     * causa y no puede modificarse durante su vida. Bloquea cualquier
     * actualización de `reglamento_id` (update(), forceFill()->save(),
     * asignación directa + save()) sin afectar la creación de expedientes
     * ni la de hijos mediante Expediente::create().
     *
     * El NURED también es inmutable una vez asignado: identifica la causa
     * durante toda su vida administrativa y no puede regenerarse.
     */
    protected static function booted(): void
    {
        static::updating(function (Expediente $expediente): void {
            if ($expediente->isDirty('reglamento_id')) {
                throw new DomainException(
                    'RN-06: el reglamento de una causa no puede modificarse después de su creación (inmutabilidad normativa).'
                );
            }

            if ($expediente->isDirty('nured_code')) {
                throw new DomainException(
                    'El código NURED de una causa no puede modificarse después de su creación.'
                );
            }
        });
    }

    /**
     * Alias de lectura para las vistas y documentos existentes que aún
     * usan el nombre anterior. El valor devuelto siempre es el NURED.
     *
     * @deprecated Usar `nured_code`.
     */
    public function getNurejCodeAttribute(): ?string
    {
        return $this->nured_code;
    }

    /**
     * @deprecated Usar `expediente_padre_id`.
     */
    public function getNurejPadreIdAttribute(): ?int
    {
        return $this->expediente_padre_id;
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(Expediente::class, 'expediente_padre_id');
    }

    public function hijos(): HasMany
    {
        return $this->hasMany(Expediente::class, 'expediente_padre_id');
    }

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class, 'reglamento_id');
    }

    public function estadoActual(): BelongsTo
    {
        return $this->belongsTo(CatalogoEstado::class, 'estado_actual_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function partes(): HasMany
    {
        return $this->hasMany(Parte::class, 'expediente_id');
    }

    public function partesVigentes(): HasMany
    {
        return $this->hasMany(Parte::class, 'expediente_id')->where('es_version_actual', true);
    }

    public function actuados(): HasMany
    {
        return $this->hasMany(Actuado::class, 'expediente_id')->orderBy('fecha_hora', 'asc');
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'expediente_id');
    }

    public function asignacionActiva(): HasOne
    {
        return $this->hasOne(Asignacion::class, 'expediente_id')->where('activa', true);
    }

    /**
     * Unidad del perfil operativo que tiene o tuvo la causa (asignación activa
     * o la más reciente). Se usa para scopear la resolución de impugnaciones
     * por unidad. Fallback: unidad del usuario creador.
     */
    public function unidadOperativaId(): ?int
    {
        $asignacion = $this->asignaciones()
            ->with('usuario.rol')
            ->whereHas('usuario.rol', fn ($query) => $query->whereIn('codigo', [
                Rol::CODIGO_TECNICO,
                Rol::CODIGO_AUD_JURIDICO,
                Rol::CODIGO_AUD_FINANCIERO,
            ]))
            ->orderByDesc('activa')
            ->orderByDesc('fecha_asignacion')
            ->orderByDesc('id')
            ->first();

        return $asignacion?->usuario?->unidad_id ?? $this->creador?->unidad_id;
    }

    public function plazos(): HasMany
    {
        return $this->hasMany(Plazo::class, 'expediente_id');
    }

    public function evaluacionesAdmisibilidad(): HasMany
    {
        return $this->hasMany(EvaluacionAdmisibilidad::class, 'expediente_id');
    }

    public function impugnaciones(): HasMany
    {
        return $this->hasMany(Impugnacion::class, 'expediente_id');
    }

    public function transferencias(): HasMany
    {
        return $this->hasMany(Transferencia::class, 'expediente_id');
    }

    /**
     * Transferencias inter-unidad Remisión/Recepción (RF-05, tabla
     * `transferencias_unidad`). No confundir con `transferencias()`, que
     * corresponde al reparto institucional.
     *
     * @return HasMany<TransferenciaUnidad, $this>
     */
    public function transferenciasUnidad(): HasMany
    {
        return $this->hasMany(TransferenciaUnidad::class, 'expediente_id');
    }
}
