<?php

namespace App\Mail\Titulacion;

use App\Models\Titulacion\CartaAceptacion;
use App\Models\User;
use App\Services\Titulacion\CartaPresentacion;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Al estudiante: su carta de aceptación ya está lista (va adjunta) o fue observada (con el motivo).
 * Propiedades protected: si fueran public, irían solas a la vista.
 */
class CartaAtendidaMail extends Mailable
{
    public function __construct(protected CartaAceptacion $carta, protected User $persona) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(Remitente::direccion('secretaria'), Remitente::nombre('secretaria')),
            replyTo: [Remitente::direccion('secretaria')],
            subject: $this->carta->estado === 'emitida'
                ? 'Tu carta de presentación fue aprobada'
                : 'Tu solicitud de carta de presentación fue observada',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.titulacion.carta-atendida',
            with: [
                'saludo' => AvisoVencimientoPtiMail::saludo($this->persona),
                'carta' => $this->carta,
                'enlace' => route('mi-titulacion.carta'),
            ],
        );
    }

    /** Aprobada: la Carta de Presentación y el modelo de Carta de Aceptación, ambos en PDF. */
    public function attachments(): array
    {
        if ($this->carta->estado !== 'emitida') {
            return [];
        }
        $adjuntos = [];
        if ($ruta = CartaAceptacion::ruta($this->carta->carta)) {
            $esWord = str_ends_with($ruta, '.docx'); // cartas anteriores al 10/12
            $adjuntos[] = Attachment::fromPath($ruta)
                ->as(CartaPresentacion::nombreArchivo($this->carta->numero_carta, $this->carta->atendido_en, $esWord ? 'docx' : 'pdf'))
                ->withMime($esWord ? CartaPresentacion::TIPO_DOCX : CartaPresentacion::TIPO_PDF);
        }
        $carta = $this->carta;
        $adjuntos[] = Attachment::fromData(fn () => CartaPresentacion::modelo($carta), 'Modelo de Carta de Aceptación.pdf')
            ->withMime(CartaPresentacion::TIPO_PDF);

        return $adjuntos;
    }
}
