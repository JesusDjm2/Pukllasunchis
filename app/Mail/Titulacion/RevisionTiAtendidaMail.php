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
 * Respuesta del Área de Investigación a los tesistas cuando se atiende u observa
 * su solicitud de revisión del Trabajo de Investigación.
 */
class RevisionTiAtendidaMail extends Mailable
{
    public function __construct(
        protected Solicitud $solicitud,
        protected User $persona,
    ) {}

    public function envelope(): Envelope
    {
        $desde = Remitente::direccion('investigacion');
        $resultado = $this->solicitud->resultadoTi();

        $asunto = match (true) {
            $this->solicitud->estado === 'observada' => 'Tu solicitud de revisión del TI fue observada',
            $resultado === 'apto' => 'Informe de TI APTO para exposición — EESP Pukllasunchis',
            default => 'Observaciones a tu Trabajo de Investigación — Revisión de TI',
        };

        return new Envelope(
            from: new Address($desde, Remitente::nombre('investigacion')),
            replyTo: [new Address($desde, Remitente::nombre('investigacion'))],
            subject: $asunto,
        );
    }

    public function content(): Content
    {
        $resultado = $this->solicitud->resultadoTi();
        $esApto = $this->solicitud->estado === 'atendida' && $resultado === 'apto';

        return new Content(
            markdown: 'mail.titulacion.revision-ti-atendida',
            with: [
                'saludo' => AvisoVencimientoPtiMail::saludo($this->persona),
                'solicitud' => $this->solicitud,
                'esApto' => $esApto,
                'resultado' => $resultado,
                'enlace' => $esApto && \Illuminate\Support\Facades\Route::has('mi-titulacion.fecha-exposicion')
                    ? route('mi-titulacion.fecha-exposicion')
                    : route('mi-titulacion.revision-ti'),
            ],
        );
    }

    public function attachments(): array
    {
        if ($this->solicitud->estado !== 'atendida') {
            return [];
        }

        $locales = Solicitud::locales($this->solicitud->valorArchivo('informe'));
        if (empty($locales)) {
            return [];
        }

        $ruta = Storage::disk('local')->path(Solicitud::CARPETA.'/'.$locales[0]);
        if (! is_file($ruta)) {
            return [];
        }

        $ext = pathinfo($ruta, PATHINFO_EXTENSION) ?: 'pdf';
        $nombre = $this->solicitud->resultadoTi() === 'apto'
            ? "Informe-TI-Apto.{$ext}"
            : "Observaciones-TI.{$ext}";

        return [Attachment::fromPath($ruta)->as($nombre)];
    }
}
