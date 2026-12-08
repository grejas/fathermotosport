#!/bin/bash
# WhatsApp NAVIDAD20: corrige el portugués (Meta pide pt_BR) y crea esa plantilla. No envía mensajes.
# Pisa CampanaWhatsapp.php solo si el del servidor es el mismo de main (md5); si no, aborta.
set -u
COMMIT="7e60321afe9173e8c28b50ee5e61d34fadb91df3"
F="app/Services/WhatsApp/CampanaWhatsapp.php"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
[ "$(md5sum "$F" | cut -d' ' -f1)" = "5cd4b74ce1b28b324e9ffb5d18d86ee9" ] || { echo "ABORTO: $F en el servidor no coincide con main. No se tocó nada."; exit 1; }
cp "$F" "$F.bak-pt"
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F.tmp" && $PHP -l "$F.tmp" >/dev/null && mv "$F.tmp" "$F" || { echo "FALLO; se deja el original"; rm -f "$F.tmp"; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null
$PHP artisan whatsapp:campana navidad20 --plantillas
$PHP artisan whatsapp:campana navidad20 --simular --limite=1000
echo "OK wa-navidad20-pt (sin enviar)"
