#!/bin/bash
# Ruleta del popup (02-dic-2026): 60 % gracias por participar, 35 % 5 %, 5 % 10 %.
# Verifica md5 de cada archivo contra main antes de pisar nada; si uno no coincide, no toca ninguno.
set -u
COMMIT="0faed369d657c8b050249098821a8f8d37961083"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }

ARCHIVOS=(
  "app/Http/Controllers/Api/PopupLeadController.php c93912db463092cdfde8e2f8054f97ff"
  "app/Services/PopupLeadService.php 7628ef889d4e42cfa38418313602d147"
  "config/popup.php 38a71571e64420e28aec497eeeace7cd"
)

# Si el .env fija otros pesos, la web mostraría probabilidades que no son las reales: no seguir.
if grep -q '^POPUP_WEIGHTS=' .env 2>/dev/null; then
  echo "ABORTO: el .env define $(grep '^POPUP_WEIGHTS=' .env). Hay que quitar esa línea o ponerla en 0:60,5:35,10:5. No se tocó nada."
  exit 1
fi

for linea in "${ARCHIVOS[@]}"; do
  set -- $linea
  actual=$(md5sum "$1" | cut -d' ' -f1)
  [ "$actual" = "$2" ] || { echo "ABORTO: $1 no coincide con main ($actual). No se tocó nada."; exit 1; }
done

for linea in "${ARCHIVOS[@]}"; do
  set -- $linea
  curl -fsSL "$RAW/$1" -o "$1.nuevo" || { echo "FALLO descarga $1. No se tocó nada."; for l in "${ARCHIVOS[@]}"; do rm -f "${l%% *}.nuevo"; done; exit 1; }
done

for linea in "${ARCHIVOS[@]}"; do
  set -- $linea
  case "$1" in *.php) [[ "$1" == *.blade.php ]] || $PHP -l "$1.nuevo" >/dev/null || { echo "ERROR de sintaxis en $1. No se tocó nada."; exit 1; } ;; esac
done

for linea in "${ARCHIVOS[@]}"; do
  set -- $linea
  cp "$1" "$1.bak-ruleta"
  mv "$1.nuevo" "$1"
  echo "OK $1"
done

$PHP artisan optimize:clear
echo "Pesos activos: $($PHP artisan tinker --execute='echo json_encode(config(\"popup.weights\"));')"
echo "Listo."
