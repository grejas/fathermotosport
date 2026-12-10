#!/bin/bash
# SOLO LECTURA: huella del servicio de campañas de WhatsApp en el servidor. No cambia nada.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
F="app/Services/WhatsApp/CampanaWhatsapp.php"
echo "md5: $(md5sum "$F" | cut -d' ' -f1) · lineas: $(wc -l < "$F") · CRLF: $(grep -c $'\r' "$F") · pt_BR: $(grep -c pt_BR "$F") · mod: $(date -r "$F" '+%F %T')"
ls -la app/Services/WhatsApp/ | awk '{print $6,$7,$8,$9}'
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/main/fathermotosport-api/$F" | diff - "$F" | head -30
