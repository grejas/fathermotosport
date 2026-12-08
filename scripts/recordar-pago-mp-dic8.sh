#!/bin/bash
# Recordatorio de pago desde ventas@ a los pedidos de Mercado Pago México pendientes
# (6-8 dic), con 48 h más de reserva. El comando salta pagados, cancelados y en revisión.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan pedidos:recordar-pago FMS-0126 FMS-0127 FMS-0128 FMS-0135 FMS-0136 --extender=48
