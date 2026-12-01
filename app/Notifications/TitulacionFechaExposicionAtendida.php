<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use Illuminate\Notifications\Notification;

/**
 * Respuesta a la solicitud de fecha de exposición del TI (fecha asignada u observación) para cada integrante:
 * campanita, abre su solicitud en la intranet.
 */
class TitulacionFechaExposicionAtendida extends Notification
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
            'fecha_exposicion' => $this->solicitud->datos['fecha_exposicion'] ?? null,
            'hora_exposicion' => $this->solicitud->datos['hora_exposicion'] ?? null,
            'url' => route('mi-titulacion.fecha-exposicion'),
        ];
    }
}
