<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use Illuminate\Notifications\Notification;

/**
 * Respuesta a la solicitud de registro en el Repositorio Institucional Digital (URL Handle u observación)
 * para cada integrante: campanita, abre su solicitud en la intranet.
 */
class TitulacionRepositorioTiAtendida extends Notification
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
            'url_repositorio' => $this->solicitud->datos['url_repositorio'] ?? null,
            'url' => route('mi-titulacion.repositorio-ti'),
        ];
    }
}
