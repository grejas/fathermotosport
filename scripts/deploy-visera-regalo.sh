#!/bin/bash
# Visera extra de regalo en el correo de 72 h (PR #104). Restaura todo si algo falla.
set -u
COMMIT="0bc0e3a342ec5c51db5233c0c91c3c2e079c579a"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Filament/Resources/OrderResource.php"]="2ad0f53c5bb818e5327c927f55bc6acb"
  ["app/Http/Requests/Order/StoreOrderRequest.php"]="b2d55177867063d918084d16af3f9494"
  ["app/Http/Resources/OrderResource.php"]="80e2e34d9baf69be713cd8002cbf78df"
  ["app/Mail/CarritoAbandonadoMail.php"]="13bcb8c130541ca53e5161b4fd8a8ebf"
  ["app/Models/Order.php"]="752fb44827f38a6d360fc8091de4baa3"
  ["app/Services/OrderService.php"]="4fe7699970005e266862b6b63c70e10e"
  ["app/Support/CorreosDeVentas.php"]="377b63110e824031125750a8fcd4242c"
  ["lang/en/carrito_abandonado.php"]="713caaf21eb926e29d6afbea43840106"
  ["lang/es/carrito_abandonado.php"]="25c6c3b591028f9c3423b529f535dee7"
  ["lang/pt/carrito_abandonado.php"]="f684e0db76dacbc7c122dc18f5e05955"
  ["resources/views/emails/carrito-abandonado.blade.php"]="6a89aa6359cc97ef2e4ca682fcf67f74"
  ["resources/views/emails/order-confirmed.blade.php"]="947ccae2ef49ec9763a8a5bf58898b68"
  ["resources/views/emails/order-received.blade.php"]="1542ae42fc9165f4d307f52f5f3deab6"
)
NUEVOS=(
  app/Support/RegaloVisera.php
  database/migrations/2026_12_02_240001_add_gift_visor_to_orders.php
  lang/en/regalo_visera.php lang/es/regalo_visera.php lang/pt/regalo_visera.php
)
for F in "${!BASE[@]}"; do
  [ "$(md5sum "$F" | cut -d' ' -f1)" = "${BASE[$F]}" ] || { echo "ABORTO: $F no coincide con main. No se tocó nada."; exit 1; }
done
for F in "${NUEVOS[@]}"; do [ -e "$F" ] && { echo "ABORTO: $F ya existe. No se tocó nada."; exit 1; }; done
restaurar() {
  for F in "${!BASE[@]}"; do [ -f "$F.bak-vr" ] && cp "$F.bak-vr" "$F"; done
  for F in "${NUEVOS[@]}"; do rm -f "$F"; done
  $PHP artisan optimize:clear >/dev/null 2>&1
}
for F in "${!BASE[@]}"; do cp "$F" "$F.bak-vr"; done
for F in "${!BASE[@]}" "${NUEVOS[@]}"; do
  curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F.tmp" && mv "$F.tmp" "$F" || { echo "FALLO descarga $F"; restaurar; exit 1; }
  case "$F" in *.php) $PHP -l "$F" >/dev/null || { echo "ERROR de sintaxis en $F"; restaurar; exit 1; } ;; esac
done
$PHP artisan migrate --force 2>&1 | tail -2
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
echo "Columna: $($PHP artisan tinker --execute='echo Illuminate\Support\Facades\Schema::hasColumn("orders","gift_visor_color") ? "ok" : "falta";' 2>/dev/null)"
echo "OK deploy visera-regalo"
