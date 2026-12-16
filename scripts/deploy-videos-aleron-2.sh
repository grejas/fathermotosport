#!/bin/bash
# Sube los videos de los alerones Yamaha R1M, Ducati V4S y Soleluna 2019.
set -u
COMMIT="65ab2712691b6d7be86747f4ee988501456168dc"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
mkdir -p database/seed-assets/videos
f() { curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
for b in aleron-yamaha-r1m aleron-ducati-v4s aleron-soleluna-2019; do
  f database/seed-assets/videos/$b.mp4
  f database/seed-assets/videos/$b-poster.jpg
done
f database/migrations/2026_12_16_100002_videos_aleron_de_casco_2.php
$PHP artisan migrate --force 2>&1 | tail -3
$PHP artisan optimize:clear >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='foreach (App\Models\Product::where("slug","like","aleron-de-casco-%")->get() as $p) { echo "N| ".$p->slug." videos=".$p->images()->where("media_type","video")->count().PHP_EOL; }' 2>&1 | grep '^N|'
