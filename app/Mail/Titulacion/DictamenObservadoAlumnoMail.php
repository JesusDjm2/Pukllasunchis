<?php

namespace App\Mail\Titulacion;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo que envía la Unidad de Investigación a los/las bachilleres cuando
 * el Dictamen 1 o 2 resulta con observaciones, adjuntando el informe (Word/PDF)
 * y el enlace de la Tesis con indicaciones para levantarlas.
 */
class DictamenObservadoAlumnoMail extends Mailable
{
    public function __construct(
        protected string $etapaLabel,
        protected string $dictaminanteNombre,
        protected string $tituloTesis,
        protected ?string $enlaceTesis,
        protected string $fechaLimiteLevantar,
        protected ?string $observacion = null,
        protected ?string $adjuntoRuta = null,
        protected ?string $adjuntoNombre = null,
        protected ?string $adjuntoMime = null,
    ) {}

    public function envelope(): Envelope
    {
        $desde = Remitente::direccion('investigacion');

        return new Envelope(
            from: new Address($desde, 'Unidad de Investigación — EESP Pukllasunchis'),
            replyTo: [new Address($desde, 'Unidad de Investigación')],
            subject: "Observaciones de {$this->etapaLabel} de Tesis — EESP Pukllasunchis",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.titulacion.dictamen-observado-alumno',
            with: [
                'etapaLabel' => $this->etapaLabel,
                'dictaminanteNombre' => $this->dictaminanteNombre,
                'tituloTesis' => $this->tituloTesis,
                'enlaceTesis' => $this->enlaceTesis,
                'fechaLimiteLevantar' => $this->fechaLimiteLevantar,
                'observacion' => $this->observacion,
                'tieneAdjunto' => filled($this->adjuntoRuta),
                'adjuntoNombre' => $this->adjuntoNombre,
            ],
        );
    }

    public function attachments(): array
    {
        if (empty($this->adjuntoRuta) || ! is_file($this->adjuntoRuta)) {
            return [];
        }

        $att = Attachment::fromPath($this->adjuntoRuta);
        if (filled($this->adjuntoNombre)) {
            $att = $att->as($this->adjuntoNombre);
        }
        if (filled($this->adjuntoMime)) {
            $att = $att->withMime($this->adjuntoMime);
        }

        return [$att];
    }
}
