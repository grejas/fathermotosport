#!/bin/bash
# Despliega PR #209: WhatsApp de recuperación desde 30 min e incluye Mercado Pago pendiente.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/22a920c5405b318f0ac43bb855f39d0f3e42322d/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
F="app/Services/WhatsApp/RecuperacionWhatsapp.php"
cd "$APP" || exit 1
[ "$(md5sum "$F" | cut -d' ' -f1)" = "14c6422200c43b2e502dec9f644f5240" ] || { echo "M| ABORTO: $F no coincide con main."; exit 1; }
cp "$F" "$F.bak-pr209"
restaurar() { cp "$F.bak-pr209" "$F"; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; }
curl -fsSL "$RAW/$F" -o "$F.tmp" && mv "$F.tmp" "$F" || { echo "M| FALLO descarga"; restaurar; exit 1; }
$PHP -l "$F" >/dev/null || { echo "M| ERROR sintaxis"; restaurar; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null || { restaurar; exit 1; }; $PHP artisan route:cache >/dev/null
echo "M| desplegado"
$PHP artisan whatsapp:recuperar --simular 2>&1 | tail -20 | sed 's/^/M| /' | cut -c1-120
curl -s -o /dev/null -w "M| API %{http_code}\n" https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-r-gloss-black
