<?php

namespace App\Notifications;

use App\Models\Titulacion\Solicitud;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Un grupo pide desde su intranet la revisión de su Trabajo de Investigación por el asesor/a: campanita de
 * Secretaría e Investigación (sin correo); abre la bandeja con la solicitud resaltada. Sin ShouldQueue.
 */
class TitulacionRevisionTiSolicitada extends Notification
{
    public function __construct(
        public Solicitud $solicitud,
        public User $solicitante,
        public array $resultadoEnvio = []
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'solicitud_id' => $this->solicitud->id,
            'alumno_nombre' => $this->solicitante->apellidos.', '.$this->solicitante->name,
            'revision' => Solicitud::REVISIONES[$this->solicitud->datos['revision'] ?? ''] ?? '',
            'titulo' => \Illuminate\Support\Str::limit((string) $this->solicitud->titulo, 90),
            'persona_id' => $this->solicitante->id,
            'envio_estado' => $this->resultadoEnvio['estado'] ?? null,
            'envio_resumen' => $this->resultadoEnvio['resumen'] ?? null,
            'url' => route('titulacion.solicitudes-revision-ti.index', ['resaltar' => $this->solicitud->id]),
        ];
    }
}
