<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use Illuminate\Notifications\Notification;

/**
 * Respuesta a la solicitud de R.D. de aprobación del TI (atendida u observada) para cada integrante:
 * campanita, abre su solicitud en la intranet.
 */
class TitulacionRdTiAtendida extends Notification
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
            'url' => route('mi-titulacion.rd-ti'),
        ];
    }
}
