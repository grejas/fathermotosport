#!/bin/bash
# Reseñas: el nombre del producto sale traducido (en/pt). md5-guardado.
set -u
COMMIT="458ae6888f263e4666996d12561e6eaff7bcf7c0"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
f="app/Http/Resources/ReviewResource.php"
[ "$(md5sum "$f" | cut -d' ' -f1)" = "6da1d4bc9602ae61bc170b6d22f0fdaa" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
cp "$f" "$f.bak-rnt"
curl -fsSL "$RAW/$f" -o "$f.tmp" || { echo "FALLO descarga"; cp "$f.bak-rnt" "$f"; exit 1; }
mv "$f.tmp" "$f"
$PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis; restaurando"; cp "$f.bak-rnt" "$f"; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan route:cache >/dev/null
echo "N| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/products?per_page=1)"
