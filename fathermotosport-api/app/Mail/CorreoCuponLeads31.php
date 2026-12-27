<?php

namespace App\Mail;

use App\Models\PopupLead;
use App\Support\BajaDelPopup;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * Cupón personal del 10 % válido hasta el 31-dic para los contactos del popup, desde ventas@.
 * A quien ya tenía su L48 se le avisa que ahora vale hasta el 31; los demás reciben uno nuevo.
 */
class CorreoCuponLeads31 extends CorreoCuponPopup
{
    public const TIPO = 'leads31dic';

    public function __construct(PopupLead $lead)
    {
        parent::__construct($lead, self::TIPO);
    }

    public function envelope(): Envelope
    {
        $ventas = new Address(config('mail.ventas.address'), config('mail.ventas.name'));

        return new Envelope(from: $ventas, replyTo: [$ventas], subject: parent::envelope()->subject);
    }

    public function urlTienda(): string
    {
        $idioma = $this->lead->idioma();
        $prefijo = $idioma === 'es' ? '' : '/'.$idioma;

        return rtrim((string) config('app.frontend_url'), '/').$prefijo.'/catalog?'.http_build_query([
            'cupon' => $this->lead->coupon?->code,
            'utm_source' => 'email',
            'utm_medium' => 'popup',
            'utm_campaign' => 'cupon_leads_31dic',
        ]);
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.BajaDelPopup::url($this->lead).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            'Resend-Idempotency-Key' => 'popup-leads31dic:'.$this->lead->getKey(),
        ]);
    }
}
