#!/bin/bash
# Vuelve a poner en el hero el primer video de la web (presentación de FatherMotoSport,
# 2:34, con sonido: modo VSL). Recomprimido desde el original guardado en originales/:
# 1280x720 para escritorio y 720x1000 (18:25) para celular, más el póster.
# El video del camaleón queda guardado en el banner inactivo (id 5) por si se vuelve a usar.
set -u
REF="${REF:-hero-video-original}"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
BASE="https://raw.githubusercontent.com/grejas/fathermotosport/$REF/fathermotosport-api/database/seed-assets/banners"
cd "$APP" || exit 1
mkdir -p storage/app/public/banners/videos storage/app/public/banners/posters
curl -fsSL "$BASE/fms-hero-720.mp4" -o storage/app/public/banners/videos/fms-hero-720.mp4 || { echo "FALLO descarga"; exit 1; }
curl -fsSL "$BASE/fms-hero-m.mp4" -o storage/app/public/banners/videos/fms-hero-m.mp4 || { echo "FALLO descarga"; exit 1; }
curl -fsSL "$BASE/fms-hero-poster.jpg" -o storage/app/public/banners/posters/fms-hero-poster.jpg || { echo "FALLO descarga"; exit 1; }
md5sum storage/app/public/banners/videos/fms-hero-720.mp4 storage/app/public/banners/videos/fms-hero-m.mp4 storage/app/public/banners/posters/fms-hero-poster.jpg
$PHP artisan tinker --execute='
$b = App\Models\Banner::find(6);
if (! $b || ! $b->is_active || $b->position !== "hero") { echo "banner 6 no es el hero activo".PHP_EOL; return; }
$b->update([
    "video_path" => "banners/videos/fms-hero-720.mp4",
    "video_mobile_path" => "banners/videos/fms-hero-m.mp4",
    "poster_path" => "banners/posters/fms-hero-poster.jpg",
    "video_with_sound" => true,
    "link_url" => "/catalog?utm_source=web&utm_medium=hero_video&utm_campaign=presentacion_fms",
]);
echo "hero: ".$b->video_path." | sonido=".(int) $b->video_with_sound.PHP_EOL;
'
rm -rf storage/app/public/tmp-revision
echo "OK hero original"
