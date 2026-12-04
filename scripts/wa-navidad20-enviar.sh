#!/bin/bash
# WhatsApp NAVIDAD20 · paso 2: envía la plantilla aprobada a los contactos del popup con consentimiento.
# Tanda de hasta 200; los ya enviados no se repiten. Salida solo con conteos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
$PHP artisan whatsapp:campana navidad20 --plantillas
$PHP artisan whatsapp:campana navidad20 --limite=200
