#!/bin/bash
# Reintenta la oferta NAVIDAD20 (casco GP) a los 5 que fallaron por el límite de Resend.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
for o in FMS-0074 FMS-0073 FMS-0072 FMS-0069 FMS-0056; do
  /opt/alt/php82/usr/bin/php artisan pedidos:ofrecer-descuento $o --cupon=NAVIDAD20 --nota="Y por el 12.12: después de comprar tu casco con el cupón, tu visera extra va con 50% de descuento. Escríbenos por WhatsApp al +591 68736384 con tu número de pedido y te la cobramos a mitad de precio." 2>&1 | sed 's/^/M| /' | cut -c1-120
  sleep 4
done
