#!/bin/bash
# Ruleta del popup (5 % al 95 %, 10 % al 5 %) + campo released_at y orden de cascos por lanzamiento.
# Solo pisa si el servidor tiene la versión de main anterior (verifica md5).
set -u
COMMIT="0b8431e90a2b4473c84f4fb3de644761f3504083"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
MIG="database/migrations/2026_12_01_100001_add_released_at_to_products.php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Filament/Resources/ProductResource.php"]="a28309f0557de145b0e4d5b3cec6a8fe"
  ["app/Http/Controllers/Api/ProductController.php"]="7caa906842f7d5ac996497b3dcdf6fc5"
  ["app/Models/Product.php"]="0e87aaab69bae82bacb5ec739ea978bc"
  ["app/Http/Controllers/Api/PopupLeadController.php"]="cf8477c8df627a0910586dd6e700cdc2"
  ["app/Services/PopupLeadService.php"]="6b0f16326074c0a4d071038ca4eed35e"
  ["config/popup.php"]="e0f0a829049ce51fe8eeab05f2e3e5cd"
  ["routes/api.php"]="f93f5115e1acd072245057d643f1f86b"
)
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado. No se tocó nada."; exit 1; }
done
[ -e "$MIG" ] && { echo "ABORTO: la migración ya existe"; exit 1; }
curl -fsSL "$RAW/$MIG" -o "$MIG" || { echo "FALLO descarga migración"; exit 1; }
$PHP artisan migrate --path="$MIG" --force || { echo "FALLO migración"; rm -f "$MIG"; exit 1; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-ruleta"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; exit 1; }
  case "$f" in *.php) $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; cp "$f.bak-ruleta" "$f"; exit 1; };; esac
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan view:clear >/dev/null
echo "POPUP_WEIGHTS en .env: $(grep -c '^POPUP_WEIGHTS' .env)"
echo "Ruta spin: $($PHP artisan route:list --path=popup 2>/dev/null | grep -c spin)"
echo "Spin HTTP: $(curl -s -o /dev/null -w '%{http_code}' -X POST https://api.fathermotosport.com/api/v1/popup/spin -H 'Content-Type: application/json' -d '{"device":"deploy-check"}')"
