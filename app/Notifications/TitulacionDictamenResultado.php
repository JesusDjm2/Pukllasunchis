<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Aviso en la campanita del estudiante cuando el Dictaminante 1 o 2 emite
 * resultado (Apto o Con observaciones con plazo de 4 días hábiles).
 */
class TitulacionDictamenResultado extends Notification
{
    public function __construct(
        public string $etapaLabel,
        public string $resultado, // 'aprobado' | 'observado'
        public ?string $fechaLimiteLevantar = null,
        public ?string $observacion = null,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'etapa' => $this->etapaLabel,
            'resultado' => $this->resultado,
            'fecha_limite' => $this->fechaLimiteLevantar,
            'observacion' => $this->observacion,
            'url' => route('alumnos.index').'#titulacion',
        ];
    }
}
