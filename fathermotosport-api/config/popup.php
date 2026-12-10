<?php

/*
|--------------------------------------------------------------------------
| Popup de captación (cupón a cambio del email)
|--------------------------------------------------------------------------
|
| La ruleta sortea un premio según los pesos. 0 = «Gracias por tu participación»
| (sin cupón). Con los valores de abajo, de cada 100 giros ~45 no ganan, ~50 ganan
| 5 % y ~5 ganan 10 % (pedido de Gerson, 10-dic-2026). Las probabilidades no se
| muestran en la web: allí todos los gajos miden lo mismo.
| Quien gana recibe UN cupón de porcentaje, de un solo uso, sin dueño (sirve
| también en compras sin cuenta).
|
| POPUP_WEIGHTS="0:45,5:50,10:5" en el .env del servidor permite ajustarlo
| sin tocar código (luego: php artisan config:clear).
|
*/

$pesos = [];
foreach (explode(',', (string) env('POPUP_WEIGHTS', '0:45,5:50,10:5')) as $par) {
    [$porcentaje, $peso] = array_pad(explode(':', trim($par)), 2, 0);
    // 0 es un premio válido («Gracias por tu participación»); solo se descartan pesos vacíos.
    if (is_numeric($porcentaje) && (int) $porcentaje >= 0 && (int) $peso > 0) {
        $pesos[(int) $porcentaje] = (int) $peso;
    }
}

return [
    // Texto del botón «WhatsApp» del panel (Contactos del popup): se abre el chat con este
    // mensaje ya escrito y la persona del equipo lo envía a mano desde el WhatsApp de ventas.
    // {nombre} no existe en el popup: el texto va sin nombre. Vacío = sin texto.
    'whatsapp_texto' => (string) env('POPUP_WHATSAPP_TEXTO', "¡Hola! 👋 Te escribimos de FatherMotoSport. Por haberte suscrito en nuestra web tienes un cupón de USD 20 para tu compra de Navidad 🎄: NAVIDAD20 (compras desde USD 150, válido hasta el 12 de diciembre). Envío gratis a toda América y Europa. Elige aquí 👉 https://www.fathermotosport.com/catalog?cupon=NAVIDAD20 ¿Te ayudo con la talla?"),

    // porcentaje => peso relativo (0 = sin premio)
    'weights' => $pesos ?: [0 => 45, 5 => 50, 10 => 5],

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
