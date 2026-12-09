<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // API de Conversiones de Meta (compras desde el servidor). Ver App\Services\MetaConversions.
    'meta' => [
        'pixel_id' => env('META_PIXEL_ID', '3627895500705570'),
        'capi_token' => env('META_CAPI_TOKEN'),
        'test_event_code' => env('META_CAPI_TEST_CODE'),
    ],

    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'), // sandbox | live
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'secret' => env('PAYPAL_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
        'currency' => env('PAYPAL_CURRENCY', 'USD'),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'usd'),
        // Sales tax de EE. UU. con Stripe Tax (solo cobra donde la LLC está registrada).
        'tax_enabled' => env('STRIPE_TAX_ENABLED', true),
        // Métodos que Stripe debe aprobar antes: se encienden cuando llega la aprobación.
        'habilitar_bizum' => env('STRIPE_BIZUM_ENABLED', false),
        'habilitar_crypto' => env('STRIPE_CRYPTO_ENABLED', false),
    ],

    'mercadopago' => [
        'public_key' => env('MERCADOPAGO_PUBLIC_KEY'),
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET'),
        // La cuenta es de México: siempre cobra en MXN (ver MercadoPagoService::MONEDA).
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URL'),
    ],

    'recaptcha' => [
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    // Notificaciones push del panel (Web Push / VAPID). Las genera `php artisan push:vapid --write`.
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:ventas@fathermotosport.com'),
    ],

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    // Revalidación on-demand de la caché de Next.js (POST {app.frontend_url}/api/revalidate).
    'revalidate' => [
        'secret' => env('REVALIDATE_SECRET'),
    ],

    // ffmpeg para comprimir los videos (media:optimizar-videos). En Hostinger, el binario
    // estático que instala scripts/deploy-web-rapida.sh.
    'ffmpeg' => [
        'path' => env('FFMPEG_PATH', env('HOME') ? env('HOME').'/bin/ffmpeg' : ''),
    ],

    // Lista de productos para Meta Commerce Manager (GET /api/v1/feeds/meta.csv).
    'meta_catalogo' => [
        // Marcas que no se publican en el catálogo de Meta, separadas por coma (ej. "Compatible").
        'excluir_marcas' => array_filter(array_map('trim', explode(',', (string) env('META_CATALOGO_EXCLUIR_MARCAS', '')))),
        // Marcas que no son una marca real: esos productos salen con marca_generica.
        'marcas_genericas' => ['Compatible'],
        'marca_generica' => env('META_CATALOGO_MARCA_GENERICA', 'Genérico'),
    ],

];
