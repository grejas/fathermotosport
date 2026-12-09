#!/bin/bash
# FMS-0143: el pago quedó en 3-D Secure sin terminar (requires_action) desde hace más de 1,5 h;
# el cobro no puede entrar sin el cliente, así que se le envía el recordatorio desde ventas@.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan pedidos:recordar-pago FMS-0143
