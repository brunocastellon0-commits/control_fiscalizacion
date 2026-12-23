<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogoActuado extends Model
{
    public const FASES = [
        'REGISTRO',
        'ADMISIBILIDAD',
        'PLANIFICACION',
        'INVESTIGACION',
    ];

    protected $table = 'catalogo_actuados';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
        'fase',
        'rol_id',
        'reglamento_id',
        'estado_origen_id',
        'estado_destino_id',
        'es_automatico',
        'requiere_adjunto',
        'descripcion',
        'activo',
        'orden',
        'abre_tipo_plazo',
        'cierra_tipos_plazo',
    ];

    protected $casts = [
        'es_automatico' => 'boolean',
        'requiere_adjunto' => 'boolean',
        'activo' => 'boolean',
        'orden' => 'integer',
        'cierra_tipos_plazo' => 'array',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function esProtegido(): bool
    {
        if ($this->es_automatico) {
            return true;
        }

        $protegidos = [
            'ACT_REGISTRO_DIGITALIZACION',
            'ACT_SORTEO_INICIAL',
            'ACT_OBSERVACION',
            'ACT_ADMISION',
            'ACT_RECHAZO',
            'ACT_VISTO_BUENO_PLANIFICACION',
            'ACT_CRONOGRAMA_TRABAJO',
            'ACT_MPA',
            'ACT_DEVOLUCION_OBSERVACION',
            'ACT_INFORME_FINAL',
            'ACT_SOLICITAR_AMPLIACION',
            'ACT_APROBAR_AMPLIACION',
            'ACT_ARCHIVO_POR_ABANDONO',
            'ACT_SUBSANACION_ACEPTADA',
            'ACT_SUBSANACION_PRESENTADA',
            'ACT_SUBSANACION_RECHAZADA',
            'ACT_REMITIR_IMPUGNACION',
            'ACT_RESOLUCION_RATIFICA_RECHAZO',
            'ACT_RESOLUCION_REVOCA_RECHAZO',
            'ACT_PASO_PLANIFICACION',
            'ACT_CREACION_NUREJ_HIJO',
            'ACT_VISTO_BUENO_FINAL',
            'ACT_REPARTO_INSTITUCIONAL',
            'ACT_SOLICITUD_INCOMPETENCIA',
            'ACT_VB_INCOMPETENCIA',
            'ACT_COMUNICACION_HALLAZGOS',
            'ACT_RECEPCION_DESCARGOS_055',
            'ACT_RECEPCION_DOCUMENTACION',
            'ACT_RECEPCION_CORRESPONDENCIA',
            'ACT_RECEPCION_DESCARGOS',
            'ACT_COMPLEMENTACION_DENUNCIA',
            'ACT_SOLICITUD_INFORMACION',
            'ACT_SOLICITUD_DESGLOSE',
            'ACT_SOLICITUD_INSPECCION_INSITU',
            'ACT_SOLICITUD_COPIAS_LEGALIZADAS',
            'ACT_ACTA_VEEDURIA',
            'ACT_ACTA_ENTREGA_DOCUMENTACION',
            'ACT_INFORME_TECNICO_CON_RESP_FORMALIZACION_TRANSP',
            'ACT_INFORME_TECNICO_SIN_RESP_FORMALIZACION_TRANSP',
            'ACT_INFORME_AUDITORIA_FINANCIERA_CON_RESPONSABILIDAD',
            'ACT_INFORME_AUDITORIA_FINANCIERA_SIN_RESPONSABILIDAD',
            'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD',
            'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD',
            'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD_RECOMENDACION',
            'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD_RECOMENDACION',
            'ACT_INFORME_AUDITORIA_JURIDICA_CON_RESPONSABILIDAD',
            'ACT_INFORME_AUDITORIA_JURIDICA_SIN_RESPONSABILIDAD',
            'ACT_ENMIENDA',
            'ACT_REMISION_UNIDAD',
            'ACT_RECEPCION_UNIDAD',
            'ACT_RECEPCION_BANDEJA',
        ];

        return in_array($this->codigo, $protegidos, true);
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /**
     * Roles habilitados para emitir este actuado (pivote multi-perfil).
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'catalogo_actuado_roles', 'catalogo_actuado_id', 'rol_id')
            ->withPivot('reglamento_id');
    }

    /**
     * Indica si el actuado est? habilitado para un rol y un reglamento.
     *
     * Cuando el cat?logo ya tiene filas en la tabla pivote, la pertenencia se
     * resuelve exclusivamente ah?? (reglamento expl??cito o NULL = cualquier
     * acuerdo). Si a?n no tiene filas pivote, cae al `rol_id` hist??rico para
     * no romper datos legacy.
     */
    public function perteneceAlRolConReglamento(int $rolId, ?int $reglamentoId = null): bool
    {
        if ($this->roles()->exists()) {
            return $this->roles()
                ->wherePivot('rol_id', $rolId)
                ->where(function ($query) use ($reglamentoId) {
                    $query->whereNull('catalogo_actuado_roles.reglamento_id');

                    if ($reglamentoId !== null) {
                        $query->orWhere('catalogo_actuado_roles.reglamento_id', $reglamentoId);
                    }
                })
                ->exists();
        }

        return $this->rol_id === $rolId;
    }

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class, 'reglamento_id');
    }

    public function estadoOrigen(): BelongsTo
    {
        return $this->belongsTo(CatalogoEstado::class, 'estado_origen_id');
    }

    public function estadoDestino(): BelongsTo
    {
        return $this->belongsTo(CatalogoEstado::class, 'estado_destino_id');
    }

    public function actuados(): HasMany
    {
        return $this->hasMany(Actuado::class, 'catalogo_actuado_id');
    }
}
