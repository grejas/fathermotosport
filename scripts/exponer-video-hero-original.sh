#!/bin/bash
# Copia temporal del primer video del hero (respaldo en originales) para revisarlo.
APP="/home/u206357267/domains/fathermotosport.com/api"
cd "$APP" || exit 1
mkdir -p storage/app/public/tmp-revision
for f in 01M4RKV8DHBNED9XWYJMZ2NHJX.mp4 vsl-bf2-720.mp4; do
  cp -p "storage/app/originales/banners/videos/$f" storage/app/public/tmp-revision/ && echo "copiado $f"
  ls -la --time-style=long-iso "storage/app/originales/banners/videos/$f"
  "$HOME/bin/ffprobe" -v error -show_entries stream=codec_type,width,height,duration -of csv=p=0 "storage/app/originales/banners/videos/$f"
done
grep -o '"banners/videos/[^"]*"' storage/app/videos-optimizados.json 2>/dev/null
