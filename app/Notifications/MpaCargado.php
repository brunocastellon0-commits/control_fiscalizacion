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
            'titulo' => 'MPA cargado, pendiente de Visto Bueno',
            'detalle' => sprintf(
                'El expediente %s tiene un MPA cargado. Requiere su Visto Bueno para iniciar la investigación.',
                $this->expediente->nurej_code,
            ),
            'tipo' => 'MPA_CARGADO',
            'expediente_id' => $this->expediente->id,
            'actuado_id' => $this->actuado->id,
            'descripcion' => $this->descripcion,
            'adjunto_id' => $this->adjunto?->id,
            'requiere_accion' => true,
        ];
    }
}
