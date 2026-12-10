#!/bin/bash
# Recuperación de FMS-0125 (pedido de Gerson 8-dic): misma oferta que FMS-0140, 5 % con cupón
# de un uso por 7 días, desde ventas@. No imprime datos del cliente.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan pedidos:ofrecer-descuento FMS-0125 --pct=5 --dias=7
