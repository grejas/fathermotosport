#!/bin/bash
# Cupón 10% / 48 h a los contactos del popup (desde ventas@). Modo: enviar
set -u
COMMIT="25eae394a44193e0d75e26ce87c09541f4e0bb62"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
f() { mkdir -p "$(dirname "$1")"; curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
f app/Mail/CorreoCuponLeads.php
f app/Console/Commands/CuponLeads48h.php
f lang/es/marketing.php; f lang/pt/marketing.php; f lang/en/marketing.php
$PHP artisan config:clear >/dev/null 2>&1
export MARKETING_PER_DAY=400
$PHP artisan leads:cupon-48h  2>&1 | sed 's/^/N| /' | tail -15
