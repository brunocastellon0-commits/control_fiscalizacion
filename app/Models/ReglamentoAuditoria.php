<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReglamentoAuditoria extends Model
{
    public const UPDATED_AT = null;

    public const ACCION_CREAR = 'CREAR';

    public const ACCION_EDITAR_BORRADOR = 'EDITAR_BORRADOR';

    public const ACCION_SUBIR_DOCUMENTO = 'SUBIR_DOCUMENTO';

    public const ACCION_PUBLICAR = 'PUBLICAR';

    public const ACCION_MARCAR_VIGENTE = 'MARCAR_VIGENTE';

    public const ACCION_MARCAR_HISTORICO = 'MARCAR_HISTORICO';

    public const ACCION_DESACTIVAR = 'DESACTIVAR';

    public const ACCION_NUEVA_VERSION = 'NUEVA_VERSION';

    protected $table = 'reglamento_auditorias';

    protected $fillable = [
        'reglamento_id',
        'usuario_id',
        'accion',
        'estado_anterior',
        'estado_nuevo',
        'datos_antes',
        'datos_despues',
        'documento_nombre_original',
        'documento_sha256',
        'ip_origen',
    ];

    protected $casts = [
        'datos_antes' => 'array',
        'datos_despues' => 'array',
        'created_at' => 'datetime',
    ];

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class, 'reglamento_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
