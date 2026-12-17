<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use Illuminate\Notifications\Notification;

/**
 * Respuesta a la solicitud de revisión de Tesis por dictaminantes (atendida u observada) para cada integrante.
 */
class TitulacionRevisionTesisAtendida extends Notification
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
            'resultado' => $this->solicitud->datos['resultado'] ?? null,
            'url' => route('mi-titulacion.revision-tesis'),
        ];
    }
}
