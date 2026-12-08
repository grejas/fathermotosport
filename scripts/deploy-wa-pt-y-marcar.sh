#!/bin/bash
# Portugués pt_BR en la plantilla + marca como ya contactados por WhatsApp (a mano, 8-dic)
# los checkouts perdidos para que el envío automático no les repita el mensaje.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/6437b8811d9ee23b1d1275b766f7148791586f55/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
F="app/Services/WhatsApp/RecuperacionWhatsapp.php"
cd "$APP" || exit 1
[ "$(md5sum "$F" | cut -d' ' -f1)" = "a0cf5971cedc455469b521cf465c49da" ] || { echo "W| ABORTO: $F no coincide con main."; exit 1; }
cp "$F" "$F.bak-pt"
curl -fsSL "$RAW/$F" -o "$F.tmp" && mv "$F.tmp" "$F" && $PHP -l "$F" >/dev/null || { cp "$F.bak-pt" "$F"; echo "W| FALLO; restaurado"; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='echo "W| marcados: ".App\Models\Order::whereIn("order_number",["FMS-0123","FMS-0125","FMS-0129","FMS-0130","FMS-0131","FMS-0132","FMS-0133","FMS-0134","FMS-0137","FMS-0138","FMS-0139","FMS-0140","FMS-0141","FMS-0126","FMS-0127","FMS-0128","FMS-0135","FMS-0136"])->whereNull("whatsapp_recovery_sent_at")->update(["whatsapp_recovery_sent_at"=>now(),"whatsapp_recovery_error"=>"contactado a mano 08-dic"]).PHP_EOL;'
$PHP artisan whatsapp:recuperar --plantillas 2>&1 | sed 's/^/W| /'
$PHP artisan whatsapp:recuperar --simular 2>&1 | sed 's/^/W| /' | tail -6
