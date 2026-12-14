<?php

namespace App\Notifications;

use App\Models\SeguimientoEgresado\Campana;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso a un egresado de que tiene pendiente el formulario de una campaña de seguimiento: «apertura» (primer
 * aviso) o «recordatorio» (antes del cierre). Va a su campanita y, si tiene correo válido, también por correo.
 * Sin ShouldQueue: no hay worker en producción (CampanaAvisosService envía por tandas).
 *
 * El primer campo de los datos es campana_id: CampanaAvisosService busca por ese prefijo los avisos ya enviados.
 */
class SeguimientoCampanaAviso extends Notification
{
    public function __construct(private Campana $campana, private string $tipo) {}

    public function via($notifiable): array
    {
        return self::correoValido($notifiable->email ?? null) ? ['database', 'mail'] : ['database'];
    }

    /** Correo al que vale la pena escribir (no las cuentas de prueba «.test» ni direcciones mal formadas). */
    public static function correoValido(?string $email): bool
    {
        return $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) && ! str_ends_with(strtolower($email), '.test');
    }

    public function toArray($notifiable): array
    {
        return [
            'campana_id' => $this->campana->id,
            'tipo' => $this->tipo,
            'campana' => $this->campana->nombre,
            'fecha_fin' => $this->campana->fecha_fin ? substr((string) $this->campana->fecha_fin, 0, 10) : null,
            'url' => route('seguimiento.mi-espacio', [], false),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $fin = $this->campana->fecha_fin ? \Carbon\Carbon::parse($this->campana->fecha_fin)->locale('es')->isoFormat('dddd D [de] MMMM') : null;

        return (new MailMessage)
            ->subject(($this->tipo === 'recordatorio' ? 'Recordatorio: ' : '') . 'Cuéntanos cómo te va — Seguimiento de egresados')
            ->markdown('mail.seguimiento-campana', [
                'nombre' => trim((string) $notifiable->name),
                'tipo' => $this->tipo,
                'fin' => $fin,
                'urlEncuesta' => route('seguimiento.encuesta'),
                'urlIntranet' => route('seguimiento.mi-espacio'),
            ]);
    }
}
