#!/bin/bash
# Cupón 10 % hasta el 31-dic a los contactos del popup (desde ventas@). Modo: enviar
set -u
COMMIT="e776d99b2d0a53cb2f5536a2996e3117fb1732da"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
f() { mkdir -p "$(dirname "$1")"; curl -fsSL "$RAW/$1" -o "$1.tmp" && mv "$1.tmp" "$1" || { echo "FALLO descarga $1"; exit 1; }; }
f app/Mail/CorreoCuponPopup.php; f app/Mail/CorreoCuponLeads.php; f app/Mail/CorreoCuponLeads31.php
f app/Console/Commands/CuponLeads31Dic.php
f lang/es/marketing.php; f lang/pt/marketing.php; f lang/en/marketing.php
$PHP artisan config:clear >/dev/null 2>&1
{ export MARKETING_PER_DAY=400; $PHP artisan config:clear >/dev/null 2>&1; $PHP artisan leads:cupon-31dic; $PHP artisan leads:cupon-31dic --simular ; } 2>&1 | sed 's/^/N| /' | tail -60
