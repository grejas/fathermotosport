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

    // Recuperación de pedidos sin pagar (whatsapp:recuperar): un mensaje por pedido, entre
    // 1 h y 24 h después de creado. {{1}} = nombre, {{2}} = número de pedido; el botón
    // lleva a /r/{código} (API), que reconstruye el carrito. Sin plantilla APPROVED no sale nada.
    // ManyChat: el número trabaja en coexistencia y Meta solo deja enviar a la app que lo
    // conectó (ManyChat). La recuperación dispara un flujo de ManyChat con la plantilla.
    'manychat' => [
        'api_key' => env('MANYCHAT_API_KEY'),
        'flujo_recuperacion' => env('MANYCHAT_FLOW_RECUPERACION_NOMBRE', 'FMS Recuperar checkout'),
    ],

    'recuperacion' => [
        'plantilla' => 'fms_pedido_pendiente',
        'url_base' => 'https://api.fathermotosport.com/r/',
        'idiomas' => [
            'es' => [
                'body' => "Hola {{1}} 👋 Somos FatherMotoSport. Tu pedido {{2}} quedó pendiente de pago y lo tenemos guardado para ti.\n\n¿Tuviste algún problema al pagar? Puedes retomarlo en un toque con el botón de abajo.\n\nSi quieres, antes de pagar te enviamos fotos reales de tu pedido, sin edición, o hacemos una videollamada. Solo responde este mensaje.",
                'boton_url' => 'Retomar mi pedido',
                'boton_baja' => 'No recibir más',
            ],
            'en' => [
                'body' => "Hi {{1}} 👋 This is FatherMotoSport. Your order {{2}} is still awaiting payment and we are holding it for you.\n\nHad any trouble paying? You can pick it up in one tap with the button below.\n\nIf you like, before paying we can send you real, unedited photos of your order or set up a video call. Just reply to this message.",
                'boton_url' => 'Resume my order',
                'boton_baja' => 'Stop messages',
            ],
            'pt' => [
                'body' => "Olá {{1}} 👋 Aqui é a FatherMotoSport. Seu pedido {{2}} ficou pendente de pagamento e está guardado para você.\n\nTeve algum problema para pagar? Você pode retomá-lo com um toque no botão abaixo.\n\nSe quiser, antes de pagar enviamos fotos reais do seu pedido, sem edição, ou fazemos uma videochamada. É só responder esta mensagem.",
                'boton_url' => 'Retomar meu pedido',
                'boton_baja' => 'Não receber mais',
            ],
        ],
    ],

    // Campañas: plantilla de marketing por idioma (es/en/pt). Sin variables: el cupón es el mismo para todos.
    'campanas' => [
        'navidad20' => [
            'plantilla' => 'fms_navidad20_12dic', // texto con la fecha nueva (antes fms_navidad20_cupon, hasta el 10-dic)
            'vence' => '2026-12-12 23:59:00',
            'idiomas' => [
                'es' => [
                    'body' => "¡Hola! 👋 Somos FatherMotoSport. Por suscribirte en nuestra web tienes USD 20 de regalo para tu compra de Navidad 🎄\n\nCupón: *NAVIDAD20*\n• Compras desde USD 150\n• Válido hasta el 12 de diciembre\n• Envío gratis a toda América y Europa\n\n¿Te ayudamos a elegir tu casco o tu talla? Responde a este mensaje.",
                    'boton_url' => 'Ver cascos',
                    'boton_baja' => 'No recibir más',
                    'url' => $url,
                ],
                'en' => [
                    'body' => "Hi! 👋 This is FatherMotoSport. Thanks for subscribing on our website: here are USD 20 off your Christmas purchase 🎄\n\nCoupon: *NAVIDAD20*\n• Orders from USD 150\n• Valid until December 12\n• Free shipping to the Americas and Europe\n\nNeed help choosing your helmet or size? Just reply to this message.",
                    'boton_url' => 'Shop helmets',
                    'boton_baja' => 'Stop promotions',
                    'url' => str_replace('/catalog', '/en/catalog', $url),
                ],
                'pt' => [
                    'body' => "Olá! 👋 Aqui é a FatherMotoSport. Por se inscrever no nosso site, você ganhou USD 20 de presente para a sua compra de Natal 🎄\n\nCupom: *NAVIDAD20*\n• Compras a partir de USD 150\n• Válido até 12 de dezembro\n• Frete grátis para toda a América e a Europa\n\nQuer ajuda para escolher o seu capacete ou tamanho? Responda esta mensagem.",
                    'boton_url' => 'Ver capacetes',
                    'boton_baja' => 'Não receber mais',
                    'url' => str_replace('/catalog', '/pt/catalog', $url),
                ],
            ],
        ],
    ],
];
