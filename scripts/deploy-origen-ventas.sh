#!/bin/bash
# Origen de ventas (UTM en pedidos). Solo pisa si el servidor tiene la versión de main.
set -u
COMMIT="87497cbc3c993a859d513674006961c5fc4ddc91"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Order.php"]="8f11a692cd3b537697d8516b120bd314"
  ["app/Http/Requests/Order/StoreOrderRequest.php"]="587da1a3c9cc117d04d2853507f381ed"
  ["app/Services/OrderService.php"]="a63770f132f5a7819e6e05e4b8b886c6"
  ["app/Filament/Resources/OrderResource.php"]="0d3947c15d0ac7c9d665a6d16587a4fb"
)
MIG="database/migrations/2026_12_03_210001_add_attribution_to_orders.php"
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main."; exit 1; }; done
[ -e "$MIG" ] && { echo "ABORTO: la migración ya existe"; exit 1; }
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-origen" ] && cp "$g.bak-origen" "$g"; done; rm -f "$MIG"; $PHP artisan optimize:clear >/dev/null 2>&1; }
for f in "${!BASE[@]}" "$MIG"; do
  [ -e "$f" ] && cp "$f" "$f.bak-origen"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR sintaxis $f"; restaurar; exit 1; }
done
$PHP artisan migrate --force --path="$MIG" 2>&1 | tail -1
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute 'echo "columna: ".(Schema::hasColumn("orders","attribution") ? "ok" : "falta")."\n";'
echo "Panel pedidos: $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/admin/orders) (302 = pide login)"
echo "OK deploy origen ventas"
