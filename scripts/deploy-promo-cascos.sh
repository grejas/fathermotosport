#!/bin/bash
# Promo 2 o más cascos (15%). Solo pisa si el servidor tiene la versión de main.
set -u
COMMIT="a19bb761670d6b2c8682cc1238cccd7cbb6b923f"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
declare -A BASE=(
  ["app/Filament/Pages/StoreSettingsPage.php"]="1e112d35eb9b0a50ddf0714c4c7f3eaa"
  ["app/Http/Controllers/Api/CartController.php"]="0f98e2b801d4c88678f5bd7bb8075371"
  ["app/Models/StoreConfig.php"]="58925e14d46879f92da764d48b2345cf"
  ["app/Services/OrderService.php"]="d4af5221df2673c1fb7ce118c5feb385"
  ["app/Http/Resources/ProductResource.php"]="3fa62d198bc2d4bfd646edaad6a6cf7d"
)
NUEVOS="app/Services/PromoCascos.php database/migrations/2026_12_02_210001_add_promo_cascos_to_store_config.php"
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main."; exit 1; }; done
for f in $NUEVOS; do [ -e "$f" ] && { echo "ABORTO: $f ya existe."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-promo" ] && cp "$g.bak-promo" "$g"; done; for g in $NUEVOS; do rm -f "$g"; done; }
for f in "${!BASE[@]}" $NUEVOS; do
  [ -e "$f" ] && cp "$f" "$f.bak-promo"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR sintaxis $f"; restaurar; exit 1; }
done
$PHP artisan migrate --force --path=database/migrations/2026_12_02_210001_add_promo_cascos_to_store_config.php 2>&1 | tail -1
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='App\Models\StoreConfig::current()->touch(); echo "Promo: ".json_encode(App\Services\PromoCascos::config())."\n";' 2>&1 | grep Promo
echo "Settings: $(curl -s "https://api.fathermotosport.com/api/v1/store/settings?x=$RANDOM" | grep -o '"promos":{[^}]*}}')"
echo "OK deploy promo"
