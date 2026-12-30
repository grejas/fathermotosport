#!/bin/bash
# Crea "Bear Divinity Pullover Hoodie" (M-XL) con foto y video. APPLY=0 por defecto (dry-run).
set -u
COMMIT="851e8aa8dad3b2376f766e59aab02a74ba25d202"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
mkdir -p database/seed-assets/videos database/seed-assets/bear-divinity
f() { curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
f app/Console/Commands/CrearBearDivinity.php
f database/seed-assets/bear-divinity/1.jpg
f database/seed-assets/videos/bear-divinity.mp4
f database/seed-assets/videos/bear-divinity-poster.jpg
if [ "${APPLY:-0}" = "1" ]; then $PHP artisan products:crear-bear-divinity --apply 2>&1; else $PHP artisan products:crear-bear-divinity 2>&1; fi
