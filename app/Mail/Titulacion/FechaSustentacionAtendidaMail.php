<?php

namespace App\Mail\Titulacion;

use App\Models\Titulacion\Solicitud;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Storage;

/**
 * Respuesta a los tesistas cuando se asigna la fecha y hora de sustentación de Tesis
 * (o se observa su solicitud). Adjunta la carta de respuesta si fue subida.
 */
class FechaSustentacionAtendidaMail extends Mailable
{
    public function __construct(
        protected Solicitud $solicitud,
        protected User $persona,
    ) {}

    public function envelope(): Envelope
    {
        $desde = Remitente::direccion('investigacion');
        $esObservada = $this->solicitud->estado === 'observada';

        return new Envelope(
            from: new Address($desde, Remitente::nombre('investigacion')),
            replyTo: [new Address($desde, Remitente::nombre('investigacion'))],
            subject: $esObservada
                ? 'Tu solicitud de fecha de sustentación de Tesis fue observada'
                : 'Fecha y hora de sustentación de Tesis asignada — EESP Pukllasunchis',
        );
    }

    public function content(): Content
    {
        $fecha = $this->solicitud->datos['fecha_sustentacion'] ?? null;

        return new Content(
            markdown: 'mail.titulacion.fecha-sustentacion-atendida',
            with: [
                'saludo' => AvisoVencimientoPtiMail::saludo($this->persona),
                'solicitud' => $this->solicitud,
                'fechaTexto' => $fecha ? Carbon::parse($fecha)->format('d/m/Y') : null,
                'horaTexto' => $this->solicitud->datos['hora_sustentacion'] ?? null,
                'enlace' => route('mi-titulacion.fecha-sustentacion'),
            ],
        );
    }

    public function attachments(): array
    {
        if ($this->solicitud->estado !== 'atendida') {
            return [];
        }

        $locales = Solicitud::locales($this->solicitud->valorArchivo('carta_respuesta'));
        if (empty($locales)) {
            return [];
        }

        $ruta = Storage::disk('local')->path(Solicitud::CARPETA.'/'.$locales[0]);
        if (! is_file($ruta)) {
            return [];
        }

        $ext = pathinfo($ruta, PATHINFO_EXTENSION) ?: 'pdf';

        return [Attachment::fromPath($ruta)->as("Carta-Respuesta-Sustentacion.{$ext}")];
    }
}
