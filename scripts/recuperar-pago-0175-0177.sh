#!/bin/bash
# Envía desde ventas@ (aprobado por Gerson el 15-dic-2026) el correo "completa tu pago con
# tarjeta" a FMS-0175 (Afterpay, EE. UU., en inglés) y FMS-0177 (Scalapay, España, en
# español). El comando salta pagados, reembolsados, en revisión, internos y dados de baja.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan pedidos:recuperar-pago FMS-0175 --idioma=en --antes=Afterpay
$PHP artisan pedidos:recuperar-pago FMS-0177 --idioma=es --antes=Scalapay
