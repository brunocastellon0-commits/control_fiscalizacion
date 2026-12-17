<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reglamento extends Model
{
    use HasFactory;

    public const CODIGO_AC_022 = 'AC_022_2018';

    public const CODIGO_AC_054 = 'AC_054_2018';

    public const CODIGO_AC_055 = 'AC_055_2018';

    public const CODIGOS = [
        self::CODIGO_AC_022,
        self::CODIGO_AC_054,
        self::CODIGO_AC_055,
    ];

    public const ESTADO_BORRADOR = 'BORRADOR';

    public const ESTADO_PUBLICADO = 'PUBLICADO';

    public const ESTADO_VIGENTE = 'VIGENTE';

    public const ESTADO_HISTORICO = 'HISTORICO';

    public const ESTADOS_PUBLICACION = [
        self::ESTADO_BORRADOR,
        self::ESTADO_PUBLICADO,
        self::ESTADO_VIGENTE,
        self::ESTADO_HISTORICO,
    ];

    protected $table = 'reglamentos';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
        'version',
        'vigente_desde',
        'vigente_hasta',
        'activo',
        'estado_publicacion',
        'publicado_at',
        'publicado_por',
        'rol_sorteo_id',
        'documento_path',
        'documento_nombre_original',
        'documento_mime',
        'documento_tamano_bytes',
        'documento_sha256',
        'documento_subido_at',
        'documento_subido_por',
    ];

    protected $casts = [
        'vigente_desde' => 'date',
        'vigente_hasta' => 'date',
        'activo' => 'boolean',
        'publicado_at' => 'datetime',
        'documento_tamano_bytes' => 'integer',
        'documento_subido_at' => 'datetime',
    ];

    public function expedientes(): HasMany
    {
        return $this->hasMany(Expediente::class, 'reglamento_id');
    }

    public function catalogoActuados(): HasMany
    {
        return $this->hasMany(CatalogoActuado::class, 'reglamento_id')
            ->orWhereNull((new CatalogoActuado)->qualifyColumn('reglamento_id'));
    }

    public function catalogoRequisitos(): HasMany
    {
        return $this->hasMany(CatalogoRequisito::class, 'reglamento_id');
    }

    public function parametrosPlazo(): HasMany
    {
        return $this->hasMany(ParametroPlazo::class, 'reglamento_id');
    }

    public function rolSorteo(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_sorteo_id');
    }

    public function publicadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'publicado_por');
    }

    public function documentoSubidoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'documento_subido_por');
    }

    public function auditorias(): HasMany
    {
        return $this->hasMany(ReglamentoAuditoria::class, 'reglamento_id');
    }

    public function esBorrador(): bool
    {
        return $this->estado_publicacion === self::ESTADO_BORRADOR;
    }

    public function esPublicado(): bool
    {
        return $this->estado_publicacion === self::ESTADO_PUBLICADO;
    }

    public function esVigente(): bool
    {
        return $this->estado_publicacion === self::ESTADO_VIGENTE;
    }

    public function esHistorico(): bool
    {
        return $this->estado_publicacion === self::ESTADO_HISTORICO;
    }

    public function estaCongelado(): bool
    {
        return ! $this->esBorrador();
    }

    public function ventanaVigenciaActiva(?string $fecha = null): bool
    {
        $hoy = $fecha ?: now()->toDateString();
        $desde = $this->vigente_desde?->toDateString();
        $hasta = $this->vigente_hasta?->toDateString();

        return $desde !== null && $desde <= $hoy && ($hasta === null || $hasta >= $hoy);
    }

    public function esElegibleParaApertura(?string $fecha = null): bool
    {
        return $this->activo
            && in_array($this->estado_publicacion, [self::ESTADO_PUBLICADO, self::ESTADO_VIGENTE], true)
            && $this->ventanaVigenciaActiva($fecha);
    }

    public function scopeElegiblesApertura($query, ?string $fecha = null)
    {
        $hoy = $fecha ?: now()->toDateString();

        return $query
            ->where('activo', true)
            ->whereIn('estado_publicacion', [self::ESTADO_PUBLICADO, self::ESTADO_VIGENTE])
            ->whereDate('vigente_desde', '<=', $hoy)
            ->where(function ($q) use ($hoy): void {
                $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $hoy);
            });
    }
}
