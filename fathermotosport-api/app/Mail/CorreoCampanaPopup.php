<?php

namespace App\Mail;

use App\Models\PopupLead;
use App\Services\CampanaManual;
use App\Support\BajaDelPopup;
use App\Support\HtmlDeCorreo;
use App\Support\ImagenDeCampana;
use App\Support\PieDeCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * La misma campaña manual (CorreoCampana) para un contacto del popup, que no tiene cuenta:
 * mismo contenido y plantilla (emails.campana), sale y se responde en ventas@, y la baja
 * es la del popup (BajaDelPopup) con List-Unsubscribe de un clic.
 */
class CorreoCampanaPopup extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PopupLead $lead, public array $campana, public string $referencia)
    {
        $this->locale($this->idioma());
    }

    public function idioma(): string
    {
        return CampanaManual::idiomaDeEnvio($this->lead->idioma());
    }

    public function contenido(): array
    {
        return CampanaManual::contenidoPara($this->campana, $this->idioma());
    }

    public function envelope(): Envelope
    {
        $ventas = (string) config('mail.ventas.address');

        return new Envelope(
            from: new Address($ventas, 'FatherMotoSport'),
            replyTo: [new Address($ventas, (string) config('mail.ventas.name'))],
            subject: (string) ($this->contenido()['asunto'] ?? 'FatherMotoSport'),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.BajaDelPopup::url($this->lead).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            'Resend-Idempotency-Key' => mb_substr($this->referencia.':popup:'.$this->lead->getKey(), 0, 256),
        ]);
    }

    public function content(): Content
    {
        $c = $this->contenido();
        $contacto = PieDeCorreo::contacto();
        $prefijo = $this->idioma() === 'es' ? '' : '/'.$this->idioma();
        $botonUrl = HtmlDeCorreo::hrefSeguro($c['boton_url'] ?? null);

        return new Content(
            view: 'emails.campana',
            with: [
                'idiomaCorreo' => $this->idioma(),
                'urlBaja' => BajaDelPopup::url($this->lead),
                'asunto' => $this->envelope()->subject,
                'preheader' => (string) ($c['preheader'] ?? ''),
                'titular' => (string) ($c['titular'] ?? ''),
                'cuerpoHtml' => HtmlDeCorreo::conEstilos(HtmlDeCorreo::limpiar($c['cuerpo'] ?? '')),
                'imagen' => ImagenDeCampana::url($this->campana['imagen'] ?? null),
                'imagenAlt' => (string) ($c['imagen_alt'] ?? ''),
                'botonTexto' => $botonUrl ? (string) ($c['boton_texto'] ?? '') : '',
                'botonUrl' => $botonUrl,
                'urlTienda' => rtrim((string) config('app.frontend_url'), '/').$prefijo,
                'textoTienda' => __('marketing.visit_store', [], $this->idioma()),
                'emailContacto' => $contacto['email'],
                'textoContacto' => __('marketing.category_discount.contact', ['email' => $contacto['email']], $this->idioma()),
                'whatsapp' => $contacto['whatsapp'] !== null ? "https://wa.me/{$contacto['whatsapp']}" : null,
            ],
        );
    }
}
