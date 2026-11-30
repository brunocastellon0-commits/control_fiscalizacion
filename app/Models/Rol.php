<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    use HasFactory;

    public const CODIGO_ENCARGADA = 'ENCARGADA';

    public const CODIGO_VENTANILLA = 'VENTANILLA';

    public const CODIGO_TECNICO = 'TECNICO';

    public const CODIGO_AUD_JURIDICO = 'AUD_JURIDICO';

    public const CODIGO_AUD_FINANCIERO = 'AUD_FINANCIERO';

    public const CODIGO_ADMIN = 'ADMIN';

    public const CODIGO_FUNCIONARIO_TRANSPARENCIA = 'FUNCIONARIO_TRANSPARENCIA';

    public const CODIGO_FUNCIONARIO_SUMARIANTE = 'FUNCIONARIO_SUMARIANTE';

    public const CODIGO_FUNCIONARIO_JUZGADO_DISCIPLINARIO = 'FUNCIONARIO_JUZGADO_DISCIPLINARIO';

    /**
     * Unidades organizacionales permitidas por rol (rol = capacidades,
     * unidad = pertenencia). Único lugar de verdad para validar
     * usuarios.unidad_id en altas/ediciones. La VENTANILLA es la única
     * excepción multi-unidad: Control y Fiscalización o Representación
     * Distrital.
     *
     * @var array<string, list<string>>
     */
    public const UNIDADES_PERMITIDAS = [
        self::CODIGO_ENCARGADA => [Unidad::CODIGO_CONTROL],
        self::CODIGO_VENTANILLA => [Unidad::CODIGO_CONTROL, 'REPRESENTACION_DISTRITAL'],
        self::CODIGO_TECNICO => [Unidad::CODIGO_CONTROL],
        self::CODIGO_AUD_JURIDICO => [Unidad::CODIGO_CONTROL],
        self::CODIGO_AUD_FINANCIERO => [Unidad::CODIGO_CONTROL],
        self::CODIGO_ADMIN => [Unidad::CODIGO_CONTROL],
        self::CODIGO_FUNCIONARIO_TRANSPARENCIA => ['TRANSPARENCIA'],
        self::CODIGO_FUNCIONARIO_SUMARIANTE => ['AUTORIDAD_SUMARIANTE'],
        self::CODIGO_FUNCIONARIO_JUZGADO_DISCIPLINARIO => ['JUZGADO_DISCIPLINARIO'],
    ];

    protected $table = 'roles';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
    ];

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'rol_id');
    }

    public function catalogoActuados(): HasMany
    {
        return $this->hasMany(CatalogoActuado::class, 'rol_id');
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'rol_id');
    }
}
