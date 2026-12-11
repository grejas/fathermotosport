#!/bin/bash
# Oferta de recuperación con NAVIDAD15 desde ventas@ para FMS-0163 (su teléfono está incompleto, solo hay correo).
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan pedidos:ofrecer-descuento FMS-0163 --cupon=NAVIDAD15 2>&1 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/[email]/g; s/^/M| /' | cut -c1-200
