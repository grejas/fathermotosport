#!/bin/bash
# Campos "Cómo se ve en Google" del blog (seo_title / seo_description por idioma):
# modelo Post, su API y el formulario del panel. Verifica md5 contra main antes de reemplazar;
# luego carga los textos de las guías de certificación y de tallas (seo-guias-01ene.sh).
set -u
REF="${REF:-main}"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A MD5=(
  ["app/Models/Post.php"]="0c63ee79816080f5009b12d9325b01a4"
  ["app/Http/Resources/PostResource.php"]="cc7006006d775f36b75cf735e6395e30"
  ["app/Filament/Resources/PostResource.php"]="fad64e0f3d97fb2e0eb11b2e3d9b4f1b"
)
for F in "${!MD5[@]}"; do
  [ "$(md5sum "$F" | cut -d' ' -f1)" = "${MD5[$F]}" ] || { echo "ABORTO: $F no coincide con main. No se tocó nada."; exit 1; }
done
for F in "${!MD5[@]}"; do
  curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/fathermotosport-api/$F" -o "$F.nuevo" || { echo "FALLO descarga $F"; rm -f "$F.nuevo"; exit 1; }
  $PHP -l "$F.nuevo" >/dev/null || { echo "ERROR de sintaxis en $F. No se tocó nada."; rm -f ./*.nuevo; exit 1; }
done
for F in "${!MD5[@]}"; do cp "$F" "$F.bak-seo-guias" && mv "$F.nuevo" "$F" && echo "OK $F"; done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan filament:optimize-clear >/dev/null 2>&1 || true
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$REF/scripts/seo-guias-01ene.sh" -o /tmp/seo-guias.sh && REF="$REF" bash /tmp/seo-guias.sh; rm -f /tmp/seo-guias.sh
