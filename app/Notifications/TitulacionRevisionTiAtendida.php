<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use Illuminate\Notifications\Notification;

/**
 * Resultado de la revisión del TI por el asesor/a (Informe de TI apto u observaciones), o la observación de la
 * solicitud, para cada integrante: campanita, abre su solicitud en la intranet. Sin ShouldQueue: no hay worker.
 */
class TitulacionRevisionTiAtendida extends Notification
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
            'resultado' => $this->solicitud->resultadoTi(),
            'url' => route('mi-titulacion.revision-ti'),
        ];
    }
}
