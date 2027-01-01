<?php

namespace App\Mail;

use App\Models\Coupon;
use App\Models\Order;
use App\Support\CorreosDeVentas;
use App\Support\PieDeCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * Cupón de agradecimiento para quien ya compró (sale de ventas@, las respuestas llegan ahí).
 * Textos en es/en/pt; el pedido de referencia es el último pagado del cliente.
 */
class CuponClienteMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TEXTOS = [
        'es' => [
            'subject' => ':name, gracias por elegirnos: USD :amount para tu próxima compra',
            'preheader' => 'Tu cupón :code vale hasta el :until. Envío gratis, excepto Sudamérica.',
            'badge' => 'Cliente FatherMotoSport',
            'greeting' => 'Hola',
            'title' => 'Gracias por confiar en nosotros. Te regalamos USD :amount.',
            'body' => 'Como ya compraste en FatherMotoSport, queremos agradecértelo con un cupón para tu próxima compra: cascos, chaquetas, guantes, repuestos o un regalo de Navidad.',
            'code_label' => 'Tu cupón',
            'conditions' => 'USD :amount de descuento en compras desde USD :min. Válido hasta el :until (hora de Bolivia). Envío gratis, excepto Sudamérica.',
            'button' => 'Usar mi cupón',
            'help' => '¿Quieres que te ayudemos a elegir o a confirmar la talla? Responde este correo o escríbenos por WhatsApp.',
            'footer' => 'Te escribimos porque compraste en fathermotosport.com.',
            'unsubscribe' => 'No quiero recibir más ofertas',
            'until' => '13 de diciembre a las 23:59',
        ],
        'en' => [
            'subject' => ':name, thank you for choosing us: USD :amount off your next order',
            'preheader' => 'Your code :code is valid until :until. Free shipping, except South America.',
            'badge' => 'FatherMotoSport customer',
            'greeting' => 'Hi',
            'title' => 'Thanks for trusting us. Here is USD :amount for you.',
            'body' => 'You already ordered from FatherMotoSport, so we want to thank you with a coupon for your next order: helmets, jackets, gloves, parts or a Christmas gift.',
            'code_label' => 'Your code',
            'conditions' => 'USD :amount off orders from USD :min. Valid until :until (Bolivia time). Free shipping, except South America.',
            'button' => 'Use my coupon',
            'help' => 'Need help choosing or checking your size? Reply to this email or message us on WhatsApp.',
            'footer' => 'You are receiving this because you ordered from fathermotosport.com.',
            'unsubscribe' => 'Stop receiving offers',
            'until' => 'December 13 at 11:59 p.m.',
        ],
        'pt' => [
            'subject' => ':name, obrigado por nos escolher: USD :amount para sua próxima compra',
            'preheader' => 'Seu cupom :code vale até :until. Frete grátis, exceto América do Sul.',
            'badge' => 'Cliente FatherMotoSport',
            'greeting' => 'Olá',
            'title' => 'Obrigado pela confiança. Você ganhou USD :amount.',
            'body' => 'Você já comprou na FatherMotoSport e queremos agradecer com um cupom para sua próxima compra: capacetes, jaquetas, luvas, peças ou um presente de Natal.',
            'code_label' => 'Seu cupom',
            'conditions' => 'USD :amount de desconto em compras a partir de USD :min. Válido até :until (horário da Bolívia). Frete grátis, exceto América do Sul.',
            'button' => 'Usar meu cupom',
            'help' => 'Quer ajuda para escolher ou confirmar o tamanho? Responda este e-mail ou fale conosco no WhatsApp.',
            'footer' => 'Você recebe este e-mail porque comprou em fathermotosport.com.',
            'unsubscribe' => 'Não quero mais receber ofertas',
            'until' => '13 de dezembro às 23h59',
        ],
    ];

    /** Textos de la felicitación de Navidad (clientes:cupon-navidad): sirven a quien compró y a quien solo hizo un pedido. */
    public const TEXTOS_NAVIDAD = [
        'es' => [
            'subject' => '¡Feliz Navidad, :name! 🎄 USD :amount de regalo por 48 horas',
            'preheader' => 'Tu cupón :code vale hasta el :until. Envío gratis, excepto Sudamérica.',
            'badge' => 'Feliz Navidad',
            'title' => '¡Feliz Navidad! Te regalamos USD :amount.',
            'body' => 'Todo el equipo de FatherMotoSport te desea una feliz Navidad. Gracias por estar con nosotros este año: para celebrarlo, tienes USD :amount de descuento en cascos, chaquetas, guantes y repuestos, solo por 48 horas.',
            'conditions' => 'USD :amount de descuento en compras desde USD :min. Válido hasta el :until (hora de Bolivia). Envío gratis, excepto Sudamérica.',
            'footer' => 'Te escribimos porque hiciste un pedido en fathermotosport.com.',
        ],
        'en' => [
            'subject' => 'Merry Christmas, :name! 🎄 USD :amount gift for 48 hours',
            'preheader' => 'Your code :code is valid until :until. Free shipping, except South America.',
            'badge' => 'Merry Christmas',
            'title' => 'Merry Christmas! Here is USD :amount for you.',
            'body' => 'The whole FatherMotoSport team wishes you a merry Christmas. Thank you for being with us this year: to celebrate, you get USD :amount off helmets, jackets, gloves and parts, for 48 hours only.',
            'conditions' => 'USD :amount off orders from USD :min. Valid until :until (Bolivia time). Free shipping, except South America.',
            'footer' => 'You are receiving this because you placed an order at fathermotosport.com.',
        ],
        'pt' => [
            'subject' => 'Feliz Natal, :name! 🎄 USD :amount de presente por 48 horas',
            'preheader' => 'Seu cupom :code vale até :until. Frete grátis, exceto América do Sul.',
            'badge' => 'Feliz Natal',
            'title' => 'Feliz Natal! Você ganhou USD :amount.',
            'body' => 'Toda a equipe da FatherMotoSport deseja a você um feliz Natal. Obrigado por estar com a gente este ano: para comemorar, você tem USD :amount de desconto em capacetes, jaquetas, luvas e peças, só por 48 horas.',
            'conditions' => 'USD :amount de desconto em compras a partir de USD :min. Válido até :until (horário da Bolívia). Frete grátis, exceto América do Sul.',
            'footer' => 'Você recebe este e-mail porque fez um pedido em fathermotosport.com.',
        ],
    ];

    public function __construct(public Order $order, public Coupon $coupon, public string $variante = 'gracias')
    {
        $this->locale($this->idioma());
    }

    public function idioma(): string
    {
        $l = $this->order->idioma();

        return array_key_exists($l, self::TEXTOS) ? $l : 'es';
    }

    /** @param array<string, string|int|float> $datos */
    public function t(string $clave, array $datos = []): string
    {
        $texto = ($this->variante === 'navidad' ? (self::TEXTOS_NAVIDAD[$this->idioma()][$clave] ?? null) : null)
            ?? self::TEXTOS[$this->idioma()][$clave] ?? self::TEXTOS['es'][$clave];
        $base = [
            'amount' => rtrim(rtrim(number_format((float) $this->coupon->value, 2), '0'), '.'),
            'min' => rtrim(rtrim(number_format((float) $this->coupon->minimum_amount, 2), '0'), '.'),
            'code' => $this->coupon->code,
            'until' => $this->vence(),
            'name' => CorreosDeVentas::nombre($this->order) ?: 'FatherMotoSport',
        ];
        if ($this->variante === 'navidad' && ! CorreosDeVentas::nombre($this->order)) {
            $texto = str_replace(', :name', '', $texto);
        }
        foreach (array_merge($base, $datos) as $k => $v) {
            $texto = str_replace(':'.$k, (string) $v, $texto);
        }

        return $texto;
    }

    /** Hasta cuándo vale el cupón, en hora de Bolivia (la felicitación toma la fecha del cupón). */
    private function vence(): string
    {
        $fin = $this->coupon->expires_at ?? $this->coupon->end_date;
        if ($this->variante !== 'navidad' || ! $fin) {
            return self::TEXTOS[$this->idioma()]['until'];
        }
        $f = $fin->copy()->timezone('America/La_Paz');

        return match ($this->idioma()) {
            'en' => $f->locale('en')->translatedFormat('F j \\a\\t g:i a'),
            'pt' => $f->locale('pt_BR')->translatedFormat('j \\d\\e F \\à\\s H\\hi'),
            default => $f->locale('es')->translatedFormat('j \\d\\e F \\a \\l\\a\\s H:i'),
        };
    }

    public function envelope(): Envelope
    {
        $ventas = new Address(config('mail.ventas.address'), config('mail.ventas.name'));

        return new Envelope(from: $ventas, replyTo: [$ventas], subject: $this->t('subject'));
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.CorreosDeVentas::urlBaja($this->order).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            'Resend-Idempotency-Key' => "cupon-cliente:{$this->order->getKey()}:{$this->coupon->code}:{$this->variante}",
        ]);
    }

    public function content(): Content
    {
        $contacto = PieDeCorreo::contacto();

        return new Content(
            html: 'emails.cupon-cliente',
            with: [
                'tx' => collect(array_keys(self::TEXTOS['es']))->mapWithKeys(fn ($k) => [$k => $this->t($k)])->all(),
                'codigo' => $this->coupon->code,
                'l' => $this->idioma(),
                'nombre' => CorreosDeVentas::nombre($this->order),
                'urlTienda' => CorreosDeVentas::urlWeb($this->order, ''),
                'urlCupon' => CorreosDeVentas::urlWeb($this->order, '/catalog', [
                    'cupon' => $this->coupon->code, 'utm_source' => 'email', 'utm_medium' => 'clientes', 'utm_campaign' => 'cupon_'.strtolower($this->coupon->code),
                ]),
                'urlBaja' => CorreosDeVentas::urlBaja($this->order),
                'whatsapp' => $contacto['whatsapp'] !== null ? 'https://wa.me/'.$contacto['whatsapp'] : null,
            ],
        );
    }
}
