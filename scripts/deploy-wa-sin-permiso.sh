#!/bin/bash
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/29d60cc21c77579e2ece53e687fba3655f48fb37/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
F="app/Console/Commands/WhatsappRecuperar.php"
cd "$APP" || exit 1
[ "$(md5sum "$F" | cut -d' ' -f1)" = "f54218c14d9b8db643709a83a698b17b" ] || { echo "W| ABORTO: $F no coincide con main."; exit 1; }
cp "$F" "$F.bak-perm"
curl -fsSL "$RAW/$F" -o "$F.tmp" && mv "$F.tmp" "$F" && $PHP -l "$F" >/dev/null || { cp "$F.bak-perm" "$F"; echo "W| FALLO; restaurado"; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='echo "W| desmarcados por permiso: ".App\Models\Order::whereNotNull("whatsapp_recovery_sent_at")->where("whatsapp_recovery_error","like","%permission%")->update(["whatsapp_recovery_sent_at"=>null]).PHP_EOL;'
echo "W| OK"
