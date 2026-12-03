<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Un grupo solicita desde su intranet la asignación de fecha de exposición pública de su TI:
 * campanita de Secretaría e Investigación (sin correo); abre la bandeja con la solicitud resaltada.
 */
class TitulacionFechaExposicionSolicitada extends Notification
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
            'idioma' => Solicitud::IDIOMAS_SUSTENTACION[$this->solicitud->datos['idioma'] ?? ''] ?? '',
            'persona_id' => $this->solicitante->id,
            'url' => route('titulacion.solicitudes-fecha-exposicion.index', ['resaltar' => $this->solicitud->id]),
        ];
    }
}
