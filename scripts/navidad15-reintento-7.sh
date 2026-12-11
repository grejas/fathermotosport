#!/bin/bash
# Reintenta los 7 correos NAVIDAD15 que Resend rechazó por límite de 10 por segundo (uno cada 2 s).
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
for p in FMS-0139 FMS-0140 FMS-0141 FMS-0142 FMS-0144 FMS-0145 FMS-0146; do
  /opt/alt/php82/usr/bin/php artisan pedidos:ofrecer-descuento $p --cupon=NAVIDAD15 2>&1 | sed 's/^/M| /' | cut -c1-160
  sleep 2
done
