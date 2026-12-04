#!/bin/bash
# WhatsApp NAVIDAD20 · paso 1: instala el envío por WhatsApp Cloud API, guarda las credenciales
# (si llegaron por el workflow), crea las plantillas en Meta (es/en/pt) y simula a cuántos llegaría.
# No envía ningún mensaje. Salida solo con conteos.
set -u
COMMIT="main"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
NUEVOS=(
  "config/whatsapp.php"
  "app/Models/WhatsappEnvio.php"
  "app/Services/WhatsApp/CampanaWhatsapp.php"
  "app/Console/Commands/WhatsappCampana.php"
  "database/migrations/2026_12_04_120001_create_whatsapp_envios_table.php"
)
mkdir -p app/Services/WhatsApp
for f in "${NUEVOS[@]}"; do
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR sintaxis $f"; exit 1; }
done
$PHP artisan migrate --force --path="database/migrations/2026_12_04_120001_create_whatsapp_envios_table.php" 2>&1 | tail -1

# Credenciales: del archivo temporal que deja el workflow al .env (sin imprimirlas) y se borra.
if [ -f ~/.wa_env ]; then
  cp .env .env.bak-wa
  for k in WHATSAPP_TOKEN WHATSAPP_PHONE_ID WHATSAPP_WABA_ID; do
    v=$(grep "^$k=" ~/.wa_env | cut -d= -f2-)
    grep -v "^$k=" .env > .env.tmp && mv .env.tmp .env
    printf '%s=%s\n' "$k" "$v" >> .env
  done
  rm -f ~/.wa_env; chmod 600 .env.bak-wa
  echo "credenciales WhatsApp: guardadas en .env"
fi
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null
$PHP artisan whatsapp:campana navidad20 --plantillas
$PHP artisan whatsapp:campana navidad20 --simular --limite=1000
echo "OK wa-navidad20 (instalado, sin enviar)"
