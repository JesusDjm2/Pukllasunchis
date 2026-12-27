<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Un grupo pide desde su intranet la asignación de fecha y hora de sustentación de Tesis (cód. 21):
 * campanita de Secretaría e Investigación; abre la bandeja con la solicitud resaltada.
 */
class TitulacionFechaSustentacionSolicitada extends Notification
{
    public function __construct(public Solicitud $solicitud, public User $solicitante) {}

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
            'url' => route('titulacion.solicitudes-fecha-sustentacion.index', ['resaltar' => $this->solicitud->id]),
        ];
    }
}
