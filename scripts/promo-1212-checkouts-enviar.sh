#!/bin/bash
# Envía la promo 12.12 a los checkouts perdidos (desde ventas@, respetando el tope diario; el resto sale en la próxima corrida).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
[ -f app/Console/Commands/PromoCheckoutsPerdidos1212.php ] || { echo "ABORTO: falta el comando."; exit 1; }
$PHP artisan carritos:promo-1212 2>&1 | tail -5
