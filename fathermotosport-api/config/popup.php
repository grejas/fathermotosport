<?php

/*
|--------------------------------------------------------------------------
| Popup de captación (cupón a cambio del email)
|--------------------------------------------------------------------------
|
| La ruleta sortea según los pesos. El porcentaje 0 es "Gracias por participar": no hay
| cupón ni registro. Con los valores de abajo, de cada 100 giros ~60 no ganan, ~35 ganan
| 5 % y ~5 ganan 10 %. Quien gana recibe UN cupón de un solo uso, sin dueño (sirve
| también en compras sin cuenta).
|
| La ruleta de la web dibuja cada gajo del tamaño de su probabilidad real (PrizeWheel.tsx):
| si cambian los pesos, hay que cambiar también el dibujo y el texto de probabilidades.
|
| POPUP_WEIGHTS="0:60,5:35,10:5" en el .env del servidor permite ajustarlo
| sin tocar código (luego: php artisan config:clear).
|
*/

$pesos = [];
foreach (explode(',', (string) env('POPUP_WEIGHTS', '0:60,5:35,10:5')) as $par) {
    [$porcentaje, $peso] = array_pad(explode(':', trim($par)), 2, 0);
    if (is_numeric($porcentaje) && (int) $porcentaje >= 0 && (int) $peso > 0) {
        $pesos[(int) $porcentaje] = (int) $peso;
    }
}

return [
    // porcentaje => peso relativo
    'weights' => $pesos ?: [0 => 60, 5 => 35, 10 => 5],

    // Días de validez del cupón desde que se entrega.
    'valid_days' => (int) env('POPUP_VALID_DAYS', 7),

    // Compra mínima para usar el cupón (USD). 0 = sin mínimo.
    'minimum_amount' => (float) env('POPUP_MINIMUM_AMOUNT', 0),

    // Máximo de contactos nuevos por IP y por día (freno contra quien crea emails falsos).
    'max_per_ip_per_day' => (int) env('POPUP_MAX_PER_IP_PER_DAY', 3),

    // Correos automáticos al contacto: bienvenida con el cupón y recordatorio antes de vencer.
    'emails_enabled' => (bool) env('POPUP_EMAILS_ENABLED', true),
    'reminder_hours_before' => (int) env('POPUP_REMINDER_HOURS', 48),
];
