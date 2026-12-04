<?php

/*
 * WhatsApp Cloud API (Meta) para campañas a contactos que dieron su consentimiento.
 * Las credenciales viven solo en el .env del servidor (nunca en el repo):
 *   WHATSAPP_TOKEN     token de usuario del sistema con whatsapp_business_messaging y _management
 *   WHATSAPP_PHONE_ID  Phone number ID del número de ventas
 *   WHATSAPP_WABA_ID   WhatsApp Business Account ID (para crear/leer plantillas)
 */

$url = 'https://www.fathermotosport.com/catalog?cupon=NAVIDAD20&utm_source=whatsapp&utm_medium=mensaje&utm_campaign=navidad20';

return [
    'token' => env('WHATSAPP_TOKEN'),
    'phone_id' => env('WHATSAPP_PHONE_ID'),
    'waba_id' => env('WHATSAPP_WABA_ID'),
    'version' => env('WHATSAPP_GRAPH_VERSION', 'v21.0'),

    // Campañas: plantilla de marketing por idioma (es/en/pt). Sin variables: el cupón es el mismo para todos.
    'campanas' => [
        'navidad20' => [
            'plantilla' => 'fms_navidad20_cupon',
            'vence' => '2026-12-10 23:59:00',
            'idiomas' => [
                'es' => [
                    'body' => "¡Hola! 👋 Somos FatherMotoSport. Por suscribirte en nuestra web tienes USD 20 de regalo para tu compra de Navidad 🎄\n\nCupón: *NAVIDAD20*\n• Compras desde USD 150\n• Válido hasta el 10 de diciembre\n• Envío gratis a toda América y Europa\n\n¿Te ayudamos a elegir tu casco o tu talla? Responde a este mensaje.",
                    'boton_url' => 'Ver cascos',
                    'boton_baja' => 'No recibir más',
                    'url' => $url,
                ],
                'en' => [
                    'body' => "Hi! 👋 This is FatherMotoSport. Thanks for subscribing on our website: here are USD 20 off your Christmas purchase 🎄\n\nCoupon: *NAVIDAD20*\n• Orders from USD 150\n• Valid until December 10\n• Free shipping to the Americas and Europe\n\nNeed help choosing your helmet or size? Just reply to this message.",
                    'boton_url' => 'Shop helmets',
                    'boton_baja' => 'Stop promotions',
                    'url' => str_replace('/catalog', '/en/catalog', $url),
                ],
                'pt' => [
                    'body' => "Olá! 👋 Aqui é a FatherMotoSport. Por se inscrever no nosso site, você ganhou USD 20 de presente para a sua compra de Natal 🎄\n\nCupom: *NAVIDAD20*\n• Compras a partir de USD 150\n• Válido até 10 de dezembro\n• Frete grátis para toda a América e a Europa\n\nQuer ajuda para escolher o seu capacete ou tamanho? Responda esta mensagem.",
                    'boton_url' => 'Ver capacetes',
                    'boton_baja' => 'Não receber mais',
                    'url' => str_replace('/catalog', '/pt/catalog', $url),
                ],
            ],
        ],
    ],
];
