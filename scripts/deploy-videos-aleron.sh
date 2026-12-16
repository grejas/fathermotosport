#!/bin/bash
# Sube los videos de los 5 alerones de casco y los pone primeros en su galería.
set -u
COMMIT="97a57e1cf4e70735f2429a1fac35cee0cb0c4cce"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
mkdir -p database/seed-assets/videos
f() { curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
for b in aleron-winter-test aleron-soleluna-2022 aleron-misano-2-2021 aleron-gp-r-gp-rr-corsa-r aleron-joan-mir; do
  f database/seed-assets/videos/$b.mp4
  f database/seed-assets/videos/$b-poster.jpg
done
f database/migrations/2026_12_16_100001_videos_aleron_de_casco.php
$PHP artisan migrate --force 2>&1 | tail -3
$PHP artisan optimize:clear >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='foreach (App\Models\Product::where("slug","like","aleron-de-casco-agv-pista-gp-r-%")->get() as $p) { $v = $p->images()->where("media_type","video")->count(); echo "N| ".$p->slug." videos=".$v.PHP_EOL; }' 2>&1 | grep '^N|'
