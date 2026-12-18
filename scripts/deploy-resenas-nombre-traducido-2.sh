#!/bin/bash
# Reseñas: el nombre del producto sale traducido (en/pt). md5-guardado.
set -u
COMMIT="3b9f50360f4c2f7516cf046785baddcd97366add"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
f="app/Http/Controllers/Api/ReviewController.php"
[ "$(md5sum "$f" | cut -d' ' -f1)" = "ba101a7b122ab9e59b45bb39b5b39dcc" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
cp "$f" "$f.bak-rnt2"
curl -fsSL "$RAW/$f" -o "$f.tmp" || { echo "FALLO descarga"; cp "$f.bak-rnt2" "$f"; exit 1; }
mv "$f.tmp" "$f"
$PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis; restaurando"; cp "$f.bak-rnt2" "$f"; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan route:cache >/dev/null
echo "N| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/products?per_page=1)"
