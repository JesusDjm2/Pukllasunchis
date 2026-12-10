<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Aviso al Área de Investigación cuando los tesistas notifican desde su intranet
 * que ya levantaron las observaciones de Dictamen 1 o Dictamen 2.
 */
class TitulacionDictamenObservacionesLevantadas extends Notification
{
    public function __construct(
        public User $egresado,
        public string $etapaLabel,
        public string $tituloTesis,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'alumno_nombre' => trim($this->egresado->apellidos.', '.$this->egresado->name),
            'etapa' => $this->etapaLabel,
            'titulo' => \Illuminate\Support\Str::limit($this->tituloTesis, 90),
            'persona_id' => $this->egresado->id,
            'url' => route('titulacion.index', ['ver' => $this->egresado->id, 'tab' => 'proceso', 'paso' => 'tesis_dictaminantes']),
        ];
    }
}
