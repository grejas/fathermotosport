#!/bin/bash
# Agrega el video a Divinity Arcángel 08. APPLY=0 por defecto (dry-run).
set -u
COMMIT="06484c7481d3c60e433ff95048213f76feb7187b"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
mkdir -p database/seed-assets/videos
f() { curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
f app/Console/Commands/AgregarVideoProducto.php
f database/seed-assets/videos/divinity-arcangel-08.mp4
f database/seed-assets/videos/divinity-arcangel-08-poster.jpg
A=""; [ "${APPLY:-1}" = "1" ] && A="--apply"
$PHP artisan products:agregar-video sudadera-con-capucha-divinity-arcangel-08 divinity-arcangel-08.mp4 divinity-arcangel-08-poster.jpg $A --replace 2>&1
