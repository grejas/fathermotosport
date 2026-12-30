#!/bin/bash
# Agrega videos a 6 hoodies. APPLY=1 por defecto.
set -u
COMMIT="2c951c30d014fb9dc72382715669820a4ada2cbd"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1; mkdir -p database/seed-assets/videos
f() { curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
f app/Console/Commands/AgregarVideoProducto.php
A=""; [ "${APPLY:-1}" = "1" ] && A="--apply"
f database/seed-assets/videos/hoodie-prototype-x.mp4; f database/seed-assets/videos/hoodie-prototype-x-poster.jpg
$PHP artisan products:agregar-video sudadera-prototype-x-oversized-neon-green hoodie-prototype-x.mp4 hoodie-prototype-x-poster.jpg $A --replace 2>&1
f database/seed-assets/videos/hoodie-v5-purple.mp4; f database/seed-assets/videos/hoodie-v5-purple-poster.jpg
$PHP artisan products:agregar-video sudadera-v5-reflective-hoodie-purple hoodie-v5-purple.mp4 hoodie-v5-purple-poster.jpg $A --replace 2>&1
f database/seed-assets/videos/hoodie-leviathan-void-black.mp4; f database/seed-assets/videos/hoodie-leviathan-void-black-poster.jpg
$PHP artisan products:agregar-video sudadera-tarnished-leviathan-void-black hoodie-leviathan-void-black.mp4 hoodie-leviathan-void-black-poster.jpg $A --replace 2>&1
f database/seed-assets/videos/hoodie-arcangel-09.mp4; f database/seed-assets/videos/hoodie-arcangel-09-poster.jpg
$PHP artisan products:agregar-video sudadera-con-capucha-divinity-arcangel-09 hoodie-arcangel-09.mp4 hoodie-arcangel-09-poster.jpg $A --replace 2>&1
f database/seed-assets/videos/hoodie-arcangel-05.mp4; f database/seed-assets/videos/hoodie-arcangel-05-poster.jpg
$PHP artisan products:agregar-video sudadera-con-capucha-divinity-arcangel-05 hoodie-arcangel-05.mp4 hoodie-arcangel-05-poster.jpg $A --replace 2>&1
f database/seed-assets/videos/hoodie-dragon-soul.mp4; f database/seed-assets/videos/hoodie-dragon-soul-poster.jpg
$PHP artisan products:agregar-video sudadera-tarnished-dragon-soul hoodie-dragon-soul.mp4 hoodie-dragon-soul-poster.jpg $A --replace 2>&1
