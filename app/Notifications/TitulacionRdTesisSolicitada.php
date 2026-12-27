<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Un estudiante/grupo solicita desde su intranet la R.D. de aprobación de sustentación de Tesis (cód. 33):
 * campanita de Secretaría e Investigación; abre la bandeja con la solicitud resaltada.
 */
class TitulacionRdTesisSolicitada extends Notification
{
    public function __construct(public Solicitud $solicitud, public User $solicitante)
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
            'alumno_nombre' => $this->solicitante->apellidos.', '.$this->solicitante->name,
            'titulo' => \Illuminate\Support\Str::limit((string) $this->solicitud->titulo, 90),
            'persona_id' => $this->solicitante->id,
            'url' => route('titulacion.solicitudes-rd-tesis.index', ['resaltar' => $this->solicitud->id]),
        ];
    }
}
