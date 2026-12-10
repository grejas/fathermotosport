#!/bin/bash
# Envía desde ventas@ el cupón NAVIDAD15 (USD 15, vence hoy) a los checkouts perdidos ya contactados por WhatsApp.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan pedidos:ofrecer-descuento FMS-0123 FMS-0125 FMS-0126 FMS-0127 FMS-0128 FMS-0130 FMS-0131 FMS-0132 FMS-0133 FMS-0134 FMS-0135 FMS-0136 FMS-0137 FMS-0138 FMS-0139 FMS-0140 FMS-0141 FMS-0142 FMS-0144 FMS-0145 FMS-0146 FMS-0147 FMS-0149 FMS-0150 FMS-0154 FMS-0155 --cupon=NAVIDAD15 2>&1 | sed -E 's/^/M| /' | cut -c1-200
grep -h "Oferta de recuperación" storage/logs/laravel.log 2>/dev/null | tail -3 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/[email]/g' | cut -c1-300 | sed 's/^/L| /'
