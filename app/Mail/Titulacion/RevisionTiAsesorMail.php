<?php

namespace App\Mail\Titulacion;

use App\Models\Titulacion\Solicitud;
use App\Services\Titulacion\InformeDictaminanteDocx;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Envío automático al asesor/a (y copia a Investigación) cuando el/la estudiante envía
 * su solicitud de revisión del Trabajo de Investigación.
 */
class RevisionTiAsesorMail extends Mailable
{
    public function __construct(
        protected Solicitud $solicitud,
        protected string $asesorNombre,
    ) {}

    public function envelope(): Envelope
    {
        $desde = Remitente::direccion('investigacion');

        return new Envelope(
            from: new Address($desde, 'Coordinación de Unidad de Investigación — EESP Pukllasunchis'),
            replyTo: [new Address($desde, 'Coordinación de Unidad de Investigación')],
            subject: 'EMISIÓN DE INFORME DE TRABAJO DE INVESTIGACIÓN',
        );
    }

    public function content(): Content
    {
        $integrantes = collect($this->solicitud->integrantes ?? [])
            ->pluck('nombre')
            ->filter()
            ->implode(', ');

        $esSegunda = ($this->solicitud->datos['revision'] ?? 'primera') === 'segunda';

        return new Content(
            markdown: 'mail.titulacion.revision-ti-asesor',
            with: [
                'asesorNombre' => $this->asesorNombre,
                'revisionTexto' => $esSegunda ? 'segunda revisión' : 'primera revisión',
                'titulo' => $this->solicitud->titulo,
                'integrantes' => $integrantes ?: 'los/las tesistas',
                'programa' => $this->solicitud->programa_estudios ?: 'Educación',
                'enlaceTi' => $this->solicitud->archivo,
                'fechaMaxima' => $this->solicitud->fechaLimite()->format('d/m/Y'),
            ],
        );
    }

    public function attachments(): array
    {
        $ruta = InformeDictaminanteDocx::generar($this->solicitud, $this->asesorNombre);

        return [
            Attachment::fromPath($ruta)
                ->as('Formato-Evaluacion-Informe-Final-TI.docx')
                ->withMime('application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ];
    }
}
