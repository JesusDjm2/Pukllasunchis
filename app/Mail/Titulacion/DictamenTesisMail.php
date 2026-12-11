<?php

namespace App\Mail\Titulacion;

use App\Services\Titulacion\InformeDictamenTesisDocx;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Envío de Tesis al Dictaminante 1 (Asesor/a) o Dictaminante 2 (Docente FID)
 * con el enlace de la Tesis del estudiante, el formato Word adjunto (Informe dictamen de revisión de tesis)
 * y plazo de 8 días hábiles.
 */
class DictamenTesisMail extends Mailable
{
    public function __construct(
        protected string $dictaminanteNombre,
        protected string $etapaLabel,
        protected string $tituloTesis,
        protected string $tesistas,
        protected string $programa,
        protected string $enlaceTesis,
        protected ?string $enlaceFormato,
        protected string $fechaLimite,
        protected int $ronda = 1,
        protected bool $esD2 = false,
        protected ?string $asesorNombre = null,
    ) {}

    public function envelope(): Envelope
    {
        $desde = Remitente::direccion('investigacion');
        $prefijo = $this->ronda > 1 ? "REVISIÓN N° {$this->ronda} — " : '';

        return new Envelope(
            from: new Address($desde, 'Coordinación de Unidad de Investigación — EESP Pukllasunchis'),
            replyTo: [new Address($desde, 'Coordinación de Unidad de Investigación')],
            subject: "{$prefijo}SOLICITUD DE {$this->etapaLabel} DE TESIS — EESP Pukllasunchis",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.titulacion.dictamen-tesis',
            with: [
                'dictaminanteNombre' => $this->dictaminanteNombre,
                'etapaLabel' => $this->etapaLabel,
                'tituloTesis' => $this->tituloTesis,
                'tesistas' => $this->tesistas,
                'programa' => $this->programa,
                'enlaceTesis' => $this->enlaceTesis,
                'enlaceFormato' => $this->enlaceFormato,
                'fechaLimite' => $this->fechaLimite,
                'ronda' => $this->ronda,
                'esD2' => $this->esD2,
                'asesorNombre' => $this->asesorNombre,
            ],
        );
    }

    public function attachments(): array
    {
        $ruta = InformeDictamenTesisDocx::generar(
            $this->dictaminanteNombre,
            $this->tituloTesis,
            $this->tesistas,
            $this->programa
        );

        return [
            Attachment::fromPath($ruta)
                ->as('Informe-Dictamen-Revision-Tesis.docx')
                ->withMime('application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ];
    }
}
