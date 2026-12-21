#!/bin/bash
# Oferta de recuperación (10 %, cupón de un uso, 7 días) desde ventas@ a 3 pedidos OXXO de México que vencieron sin pago.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan pedidos:ofrecer-descuento FMS-0159 FMS-0165 FMS-0166 --pct=10 --dias=7 2>&1 | tail -10
