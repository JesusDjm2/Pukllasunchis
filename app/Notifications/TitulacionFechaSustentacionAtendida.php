<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use Illuminate\Notifications\Notification;

/**
 * Aviso en la campanita de cada integrante cuando se asigna la fecha y hora
 * de sustentación de Tesis (o se observa su solicitud).
 */
class TitulacionFechaSustentacionAtendida extends Notification
{
    public function __construct(public Solicitud $solicitud) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'solicitud_id' => $this->solicitud->id,
            'estado' => $this->solicitud->estado,
            'fecha' => $this->solicitud->datos['fecha_sustentacion'] ?? null,
            'hora' => $this->solicitud->datos['hora_sustentacion'] ?? null,
            'url' => route('mi-titulacion.fecha-sustentacion'),
        ];
    }
}
