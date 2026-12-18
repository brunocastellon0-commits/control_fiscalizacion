<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'ci',
        'nombres',
        'apellidos',
        'cargo',
        'username',
        'rol_id',
        'unidad_id',
        'activo',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    /**
     * Resuelve el nombre de la ruta inicial según la unidad y el rol del usuario.
     */
    public function homeRouteName(): string
    {
        $this->loadMissing(['rol', 'unidad']);

        if ($this->unidad !== null && $this->unidad->codigo !== Unidad::CODIGO_CONTROL) {
            return 'unidad.bandeja';
        }

        return match ($this->rol?->codigo) {
            Rol::CODIGO_ADMIN => 'administrador.dashboard',
            Rol::CODIGO_ENCARGADA => 'encargada.dashboard',
            Rol::CODIGO_VENTANILLA => 'ventanilla.aperturas',
            default => 'expedientes.bandeja',
        };
    }

    /**
     * URL de inicio correspondiente al usuario autenticado.
     */
    public function homeUrl(): string
    {
        return route($this->homeRouteName());
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /**
     * Unidad organizacional a la que pertenece el usuario (obligatoria):
     * determina su bandeja de entrada de unidad, no sus capacidades.
     */
    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class, 'unidad_id');
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionAcceso::class, 'usuario_id');
    }

    public function expedientesCreados(): HasMany
    {
        return $this->hasMany(Expediente::class, 'creado_por');
    }

    public function actuados(): HasMany
    {
        return $this->hasMany(Actuado::class, 'usuario_id');
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'usuario_id');
    }

    public function adjuntoSubidos(): HasMany
    {
        return $this->hasMany(Adjunto::class, 'subido_por');
    }
}
