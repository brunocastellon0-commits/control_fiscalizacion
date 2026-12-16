<?php

namespace App\Notifications;

use App\Models\Actuado;
use App\Models\Adjunto;
use App\Models\Expediente;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MpaCargado extends Notification
{
    use Queueable;

    public function __construct(
        public Expediente $expediente,
        public Actuado $actuado,
        public ?string $descripcion = null,
        public ?Adjunto $adjunto = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'titulo' => 'MPA cargado',
            'detalle' => sprintf(
                'El expediente %s tiene un MPA cargado. El auditor continúa trabajando; puede revisarlo y dar el Visto Bueno desde la bandeja de supervisión.',
                $this->expediente->nured_code,
            ),
            'tipo' => 'MPA_CARGADO',
            'expediente_id' => $this->expediente->id,
            'actuado_id' => $this->actuado->id,
            'descripcion' => $this->descripcion,
            'adjunto_id' => $this->adjunto?->id,
            'requiere_accion' => false,
        ];
    }
}
