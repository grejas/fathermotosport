#!/bin/bash
# SOLO LECTURA: teléfono de contacto de un pedido (para que ventas le escriba por WhatsApp).
# Imprime solo el teléfono y el país. El log de la corrida se borra después de leerlo.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='$o = App\Models\Order::with("address")->where("order_number","FMS-0135")->first(); echo "TEL: ".($o?->address?->phone ?? "-")." | ".($o?->address?->country ?? "-")." | ".$o?->payment_status.PHP_EOL;'
