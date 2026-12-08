#!/bin/bash
# Recuperación de FMS-0140 (pedido de Gerson 8-dic): video del casco del catálogo + 5 % de descuento,
# cupón de un uso por 7 días, desde ventas@. No imprime datos del cliente.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
echo "Video del producto (espera 200): $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/storage/products/videos/6afcc86013540_pink.mp4)"
$PHP artisan pedidos:ofrecer-descuento FMS-0140 --pct=5 --dias=7
