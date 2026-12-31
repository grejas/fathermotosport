<?php

namespace App\Mail;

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
 * Saludo de Año Nuevo para quien pagó un pedido en los últimos meses (clientes:ano-nuevo).
 * Sale de ventas@ (las respuestas llegan ahí). Sin cupón ni precios: solo el saludo y un
 * botón a la tienda. Textos en es/en/pt según el idioma de su último pedido pagado.
 */
class AnoNuevoClienteMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TEXTOS = [
        'es' => [
            'subject' => '¡Feliz Año Nuevo, :name! 🎆',
            'preheader' => 'Gracias por rodar con nosotros en 2026. Que 2027 venga con muchos kilómetros.',
            'badge' => 'Feliz 2027',
            'greeting' => 'Hola',
            'title' => '¡Feliz Año Nuevo! Gracias por rodar con nosotros.',
            'body' => 'Todo el equipo de FatherMotoSport te desea un 2027 lleno de kilómetros, buenas rodadas y cero sustos. Gracias por confiar en nosotros este año.',
            'body2' => 'Que el año nuevo te encuentre siempre con el casco bien puesto. 🏍️',
            'button' => 'Visitar la tienda',
            'help' => '¿Necesitas algo para tu moto este año? Responde este correo o escríbenos por WhatsApp y te ayudamos.',
            'footer' => 'Te escribimos porque compraste en fathermotosport.com.',
            'unsubscribe' => 'No quiero recibir más correos',
        ],
        'en' => [
            'subject' => 'Happy New Year, :name! 🎆',
            'preheader' => 'Thanks for riding with us in 2026. May 2027 bring you many miles.',
            'badge' => 'Happy 2027',
            'greeting' => 'Hi',
            'title' => 'Happy New Year! Thanks for riding with us.',
            'body' => 'The whole FatherMotoSport team wishes you a 2027 full of miles, great rides and no scares. Thank you for trusting us this year.',
            'body2' => 'May the new year always find you with your helmet on. 🏍️',
            'button' => 'Visit the store',
            'help' => 'Need anything for your bike this year? Reply to this email or message us on WhatsApp and we will help you.',
            'footer' => 'You are receiving this because you ordered from fathermotosport.com.',
            'unsubscribe' => 'Stop receiving emails',
        ],
        'pt' => [
            'subject' => 'Feliz Ano Novo, :name! 🎆',
            'preheader' => 'Obrigado por rodar com a gente em 2026. Que 2027 venha com muitos quilômetros.',
            'badge' => 'Feliz 2027',
            'greeting' => 'Olá',
            'title' => 'Feliz Ano Novo! Obrigado por rodar com a gente.',
            'body' => 'Toda a equipe da FatherMotoSport deseja a você um 2027 cheio de quilômetros, boas rodadas e nenhum susto. Obrigado pela confiança este ano.',
            'body2' => 'Que o ano novo sempre te encontre de capacete bem colocado. 🏍️',
            'button' => 'Visitar a loja',
            'help' => 'Precisa de algo para a sua moto este ano? Responda este e-mail ou fale conosco no WhatsApp.',
            'footer' => 'Você recebe este e-mail porque comprou em fathermotosport.com.',
            'unsubscribe' => 'Não quero mais receber e-mails',
        ],
    ];

    public function __construct(public Order $order)
    {
        $this->locale($this->idioma());
    }

    public function idioma(): string
    {
        $l = $this->order->idioma();

        return array_key_exists($l, self::TEXTOS) ? $l : 'es';
    }

    public function t(string $clave): string
    {
        $texto = self::TEXTOS[$this->idioma()][$clave] ?? self::TEXTOS['es'][$clave];
        $nombre = CorreosDeVentas::nombre($this->order);

        return $nombre ? str_replace(':name', $nombre, $texto) : str_replace(', :name', '', $texto);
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
            'Resend-Idempotency-Key' => "ano-nuevo-2027:{$this->order->getKey()}",
        ]);
    }

    public function content(): Content
    {
        $contacto = PieDeCorreo::contacto();

        return new Content(
            html: 'emails.ano-nuevo-cliente',
            with: [
                'tx' => collect(array_keys(self::TEXTOS['es']))->mapWithKeys(fn ($k) => [$k => $this->t($k)])->all(),
                'l' => $this->idioma(),
                'nombre' => CorreosDeVentas::nombre($this->order),
                'urlTienda' => CorreosDeVentas::urlWeb($this->order, ''),
                'urlBoton' => CorreosDeVentas::urlWeb($this->order, '', [
                    'utm_source' => 'email', 'utm_medium' => 'clientes', 'utm_campaign' => 'ano_nuevo_2027',
                ]),
                'urlBaja' => CorreosDeVentas::urlBaja($this->order),
                'whatsapp' => $contacto['whatsapp'] !== null ? 'https://wa.me/'.$contacto['whatsapp'] : null,
            ],
        );
    }
}
