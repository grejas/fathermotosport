#!/bin/bash
# Vista previa (NO envía) de los correos de recuperación de FMS-0175 (EN) y FMS-0177 (ES).
# Muestra el nombre del cliente: borrar el log de la corrida después de leerlo.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan pedidos:recuperar-pago FMS-0175 --idioma=en --antes=Afterpay --ver
$PHP artisan pedidos:recuperar-pago FMS-0177 --idioma=es --antes=Scalapay --ver
