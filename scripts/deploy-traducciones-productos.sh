#!/bin/bash
# Traducciones guardadas de productos (en/pt). Solo pisa si el servidor tiene la versión de main.
set -u
COMMIT="173fc3dfdfc185ff0b7bbf2780078f6fed92e0bb"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Product.php"]="ee66e19a330df4ff1350fff2a7ae0e8d"
  ["app/Http/Resources/ProductResource.php"]="a33d62b9df87c499102be93f3ea63d8b"
  ["app/Http/Middleware/IdiomaDeLaPeticion.php"]="f012fd13792d0bd1c88bcc21d132a3b1"
  ["app/Filament/Resources/ProductResource.php"]="03a1d9d9266777749ebddb6b03165cfe"
)
NUEVOS="database/migrations/2026_12_03_100001_add_translations_to_products.php"
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main."; exit 1; }; done
for f in $NUEVOS; do [ -e "$f" ] && { echo "ABORTO: $f ya existe."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-trad" ] && cp "$g.bak-trad" "$g"; done; for g in $NUEVOS; do rm -f "$g"; done; }
for f in "${!BASE[@]}" $NUEVOS; do
  [ -e "$f" ] && cp "$f" "$f.bak-trad"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR sintaxis $f"; restaurar; exit 1; }
done
$PHP artisan migrate --force --path=database/migrations/2026_12_03_100001_add_translations_to_products.php 2>&1 | tail -1
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
echo "API en: $(curl -s "https://api.fathermotosport.com/api/v1/products?per_page=1&locale=en&x=$RANDOM" | grep -o '"name":"[^"]*"' | head -1)"
echo "OK deploy traducciones"
