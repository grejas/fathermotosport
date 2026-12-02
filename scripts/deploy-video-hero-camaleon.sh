#!/bin/bash
# Video del hero: camaleón y cascos (escritorio 16:9, móvil 18:25) en lugar del de Black Friday.
# Solo agrega archivos nuevos (migración + 3 recursos) y actualiza el banner del hero.
set -u
COMMIT="ef3bf1a11b02ac69dc402a2e11fc1c312c1cf4f3"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
MIG="database/migrations/2026_12_02_100001_banner_hero_video_camaleon.php"
cd "$APP" || exit 1
[ -e "$MIG" ] && { echo "ABORTO: la migración ya existe"; exit 1; }
mkdir -p database/seed-assets/banners
for f in camaleon-hero-720.mp4 camaleon-hero-m.mp4 camaleon-hero-poster.jpg; do
  curl -fsSL "$RAW/database/seed-assets/banners/$f" -o "database/seed-assets/banners/$f.tmp" && mv "database/seed-assets/banners/$f.tmp" "database/seed-assets/banners/$f" || { echo "FALLO descarga $f"; exit 1; }
done
[ "$(stat -c%s database/seed-assets/banners/camaleon-hero-720.mp4)" = "4544643" ] || { echo "ABORTO: tamaño del video no coincide"; exit 1; }
curl -fsSL "$RAW/$MIG" -o "$MIG" || { echo "FALLO descarga migración"; exit 1; }
$PHP artisan migrate --path="$MIG" --force || { echo "FALLO migración"; rm -f "$MIG"; exit 1; }
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
echo "Banners hero:"
curl -s https://api.fathermotosport.com/api/v1/banners | python3 -c "import sys,json;[print(b['id'],b['video_url'],b['video_mobile_url'],b['poster_url'],b['video_with_sound']) for b in json.load(sys.stdin)['data'] if b['position']=='hero']" 2>/dev/null || curl -s https://api.fathermotosport.com/api/v1/banners | grep -o 'camaleon[^"\\]*' | sort -u
