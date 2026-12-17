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
        $desde = Remitente::direccion('titulacion');
        $sim = $this->solicitud->similitud();
        $apto = $this->solicitud->esApto();

        $asunto = match (true) {
            $this->solicitud->estado === 'observada' => 'Tu solicitud de revisión de originalidad (Turnitin) fue observada',
            $apto === true => 'Reporte Turnitin APTO ('.$this->formatoPct($sim).' %) — Revisión de Originalidad',
            $apto === false => 'Reporte Turnitin NO APTO ('.$this->formatoPct($sim).' %) — Repetir revisión',
            default => 'Resultado de tu revisión de originalidad (Turnitin)',
        };

        return new Envelope(
            from: new Address($desde, Remitente::nombre('titulacion')),
            replyTo: [new Address($desde, Remitente::nombre('titulacion'))],
            subject: $asunto,
        );
    }

    public function content(): Content
    {
        $sim = $this->solicitud->similitud();
        $simIa = $this->solicitud->similitudIa();
        $intento = \App\Http\Controllers\Titulacion\SolicitudOriginalidadController::numeroIntento($this->solicitud);
        $ordinal = match ($intento) {
            1 => 'primera',
            2 => 'segunda',
            3 => 'tercera',
            4 => 'cuarta',
            default => $intento.'.ª',
        };
        $boletas = $this->solicitud->numero_boleta
            ?: collect($this->solicitud->datos['boletas'] ?? [])->filter()->unique()->implode(' - ')
            ?: '—';

        return new Content(
            markdown: 'mail.titulacion.originalidad-atendida',
            with: [
                'saludo' => AvisoVencimientoPtiMail::saludo($this->persona),
                'solicitud' => $this->solicitud,
                'etapa' => $this->solicitud->etapa() ?: 'ti',
                'etapaNombre' => $this->solicitud->etapa() === 'tesis' ? 'Tesis' : 'Trabajo de Investigación',
                'similitud' => $sim !== null ? $this->formatoPct($sim) : null,
                'similitudIa' => $simIa !== null ? $this->formatoPct($simIa) : null,
                'iaMenosDe' => (bool) ($this->solicitud->datos['ia_menos_de'] ?? false),
                'boletas' => $boletas,
                'intento' => $intento,
                'ordinal' => $ordinal,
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

        $adjuntos = [];
        foreach ([
            'reporte' => 'Reporte-Originalidad-Turnitin.pdf',
            'reporte_ia' => 'Reporte-Escritura-IA-Turnitin.pdf',
        ] as $campo => $nombreDescarga) {
            $locales = Solicitud::locales($this->solicitud->valorArchivo($campo));
            if (empty($locales)) {
                continue;
            }
            $ruta = Storage::disk('local')->path(Solicitud::CARPETA.'/'.$locales[0]);
            if (is_file($ruta)) {
                $adjuntos[] = Attachment::fromPath($ruta)->as($nombreDescarga);
            }
        }

        return $adjuntos;
    }

    private function formatoPct(?float $n): string
    {
        return $n === null ? '—' : rtrim(rtrim(number_format($n, 2), '0'), '.');
    }
}
