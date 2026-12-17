<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Un grupo solicita desde su intranet la revisión de Tesis por dictaminantes (cód. 32):
 * campanita de Secretaría e Investigación; abre la bandeja con la solicitud resaltada.
 */
class TitulacionRevisionTesisSolicitada extends Notification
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
            'dictaminante' => Solicitud::DICTAMINANTES_SOLICITADOS[$this->solicitud->datos['dictaminante_solicitado'] ?? ''] ?? null,
            'persona_id' => $this->solicitante->id,
            'url' => route('titulacion.solicitudes-revision-tesis.index', ['resaltar' => $this->solicitud->id]),
        ];
    }
}
