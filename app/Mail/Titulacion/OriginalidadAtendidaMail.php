<?php

namespace App\Mail\Titulacion;

use App\Models\Titulacion\Solicitud;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Storage;

/**
 * Respuesta del Área de Investigación (Turnitin) a los tesistas cuando se atiende u observa
 * su solicitud de Revisión de Originalidad. Adjunta el reporte PDF cuando fue atendida.
 */
class OriginalidadAtendidaMail extends Mailable
{
    public function __construct(
        protected Solicitud $solicitud,
        protected User $persona,
    ) {}

    public function envelope(): Envelope
    {
        $desde = Remitente::direccion('investigacion');
        $sim = $this->solicitud->similitud();
        $apto = $this->solicitud->esApto();

        $asunto = match (true) {
            $this->solicitud->estado === 'observada' => 'Tu solicitud de revisión de originalidad (Turnitin) fue observada',
            $apto === true => 'Reporte Turnitin APTO ('.$this->formatoPct($sim).' %) — Revisión de Originalidad',
            $apto === false => 'Reporte Turnitin NO APTO ('.$this->formatoPct($sim).' %) — Repetir revisión',
            default => 'Resultado de tu revisión de originalidad (Turnitin)',
        };

        return new Envelope(
            from: new Address($desde, Remitente::nombre('investigacion')),
            replyTo: [new Address($desde, Remitente::nombre('investigacion'))],
            subject: $asunto,
        );
    }

    public function content(): Content
    {
        $sim = $this->solicitud->similitud();

        return new Content(
            markdown: 'mail.titulacion.originalidad-atendida',
            with: [
                'saludo' => AvisoVencimientoPtiMail::saludo($this->persona),
                'solicitud' => $this->solicitud,
                'etapaNombre' => Solicitud::ETAPAS[$this->solicitud->etapa()] ?? 'Documento',
                'similitud' => $sim !== null ? $this->formatoPct($sim) : null,
                'apto' => $this->solicitud->esApto(),
                'maximo' => Solicitud::SIMILITUD_MAXIMA,
                'enlace' => route('mi-titulacion.originalidad'),
            ],
        );
    }

    public function attachments(): array
    {
        if ($this->solicitud->estado !== 'atendida') {
            return [];
        }

        $locales = Solicitud::locales($this->solicitud->valorArchivo('reporte'));
        if (empty($locales)) {
            return [];
        }

        $ruta = Storage::disk('local')->path(Solicitud::CARPETA.'/'.$locales[0]);
        if (! is_file($ruta)) {
            return [];
        }

        return [Attachment::fromPath($ruta)->as('Reporte-Originalidad-Turnitin.pdf')];
    }

    private function formatoPct(?float $n): string
    {
        return $n === null ? '—' : rtrim(rtrim(number_format($n, 2), '0'), '.');
    }
}
