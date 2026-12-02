#!/bin/bash
# Corrección: pone el video del camaleón en el banner ACTIVO del hero (la primera migración tocó uno inactivo).
set -u
COMMIT="9eeff07a9699e2e3fa41384e1ed05199f1345655"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
MIG="database/migrations/2026_12_02_100002_banner_hero_video_camaleon_activo.php"
cd "$APP" || exit 1
[ -e "$MIG" ] && { echo "ABORTO: la migración ya existe"; exit 1; }
[ -s database/seed-assets/banners/camaleon-hero-720.mp4 ] || { echo "ABORTO: faltan los recursos"; exit 1; }
curl -fsSL "$RAW/$MIG" -o "$MIG" || { echo "FALLO descarga migración"; exit 1; }
$PHP artisan migrate --path="$MIG" --force || { echo "FALLO migración"; rm -f "$MIG"; exit 1; }
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
curl -s "https://api.fathermotosport.com/api/v1/banners?x=$RANDOM" | grep -o 'camaleon[^"\\]*' | sort -u
