<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use Illuminate\Notifications\Notification;

/**
 * Respuesta a la solicitud de R.D. de aprobación de sustentación de Tesis (atendida u observada).
 */
class TitulacionRdTesisAtendida extends Notification
{
    public function __construct(public Solicitud $solicitud)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'solicitud_id' => $this->solicitud->id,
            'estado' => $this->solicitud->estado,
            'numero_rd' => $this->solicitud->datos['numero_rd'] ?? null,
            'url' => route('mi-titulacion.rd-tesis'),
        ];
    }
}
