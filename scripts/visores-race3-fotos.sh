#!/bin/bash
# Fotos de los colores de visor AGV Race 3 (vista frontal, fondo blanco, 800x800).
set -u
COMMIT="2a32271a5e5e4f1d8071df5f94d45f12a9d57718"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/scripts/visores"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
DIR="$APP/storage/app/public/visors"
cd "$APP" || exit 1; mkdir -p "$DIR"
declare -A M=(
 ["race3-light-smoke"]="d6d961d1-c88f-4c8a-a206-4c0d6badcae0"
 ["race3-iridium-blue"]="cb14d4fe-5db4-49c2-beb8-991ce070375b"
 ["race3-iridium-light-blue"]="6a860e74-b45c-4eb7-b748-c911d134d74d"
 ["race3-iridium-rainbow"]="6ef53908-e30a-4b4b-89c3-a543e1bb6c57"
 ["race3-iridium-magenta"]="c949900d-3e5d-4756-98c0-c52de5517dbf"
 ["race3-iridium-turquoise"]="c59bdcac-4dca-47bd-ba72-05bf4c50bc94"
 ["race3-iridium-electric-blue"]="5fd911a4-92c1-4400-bd2d-459c797dddd6"
)
for n in "${!M[@]}"; do
  d="$DIR/$n-20261226.jpg"
  curl -fsSL "$RAW/$n.jpg" -o "$d.tmp" && mv "$d.tmp" "$d" || { echo "FALLO descarga $n"; exit 1; }
  echo "N|foto $n $(du -k "$d" | cut -f1) KB"
  $PHP artisan tinker --execute='$v=App\Models\VisorColor::find("'"${M[$n]}"'"); $a=$v->image_url; $v->update(["image_url"=>"visors/'"$n"'-20261226.jpg"]); echo "N|".$v->name.": ".$a." -> ".$v->fresh()->image_url.PHP_EOL;'
done
$PHP artisan cache:clear >/dev/null 2>&1 || true
