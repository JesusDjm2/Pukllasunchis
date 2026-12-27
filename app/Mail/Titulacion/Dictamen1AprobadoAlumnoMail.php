<?php

namespace App\Mail\Titulacion;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo que envía la Unidad de Investigación a los/las bachilleres cuando
 * su Dictamen 1 (Asesor/a) es calificado como Apto.
 */
class Dictamen1AprobadoAlumnoMail extends Mailable
{
    public function __construct(
        protected string $asesorNombre,
        protected string $tituloTesis = '',
    ) {}

    public function envelope(): Envelope
    {
        $desde = Remitente::direccion('investigacion');

        return new Envelope(
            from: new Address($desde, 'Unidad de Investigación — EESP Pukllasunchis'),
            replyTo: [new Address($desde, 'Unidad de Investigación')],
            subject: 'Primer Dictamen de Tesis aprobado (Apto) — EESP Pukllasunchis',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.titulacion.dictamen1-aprobado-alumno',
            with: [
                'asesorNombre' => $this->asesorNombre,
                'tituloTesis' => $this->tituloTesis,
            ],
        );
    }
}
