#!/bin/bash
# Despliega PR #215: WhatsApp de recuperación a los 15 min con chequeo de pago en curso.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/acb8fd031f33cb5ef9835c83510075b2fd96d942/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
A="app/Services/WhatsApp/RecuperacionWhatsapp.php"; B="app/Console/Commands/WhatsappRecuperar.php"; C="app/Services/Payments/PagoEnCurso.php"
[ "$(md5sum $A | cut -d' ' -f1)" = "d300bace743203065b4cab85c204f778" ] || { echo "M| ABORTO: $A distinto de main"; exit 1; }
[ "$(md5sum $B | cut -d' ' -f1)" = "40c2aeb1e0c39cafbbe55719ca0af329" ] || { echo "M| ABORTO: $B distinto de main"; exit 1; }
[ -e "$C" ] && { echo "M| ABORTO: $C ya existe"; exit 1; }
cp $A $A.bak-wa15; cp $B $B.bak-wa15
restaurar() { cp $A.bak-wa15 $A; cp $B.bak-wa15 $B; rm -f $C; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; }
for f in $A $B $C; do curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "M| FALLO descarga $f"; restaurar; exit 1; }; $PHP -l "$f" >/dev/null || { echo "M| ERROR sintaxis $f"; restaurar; exit 1; }; done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null || { restaurar; exit 1; }; $PHP artisan route:cache >/dev/null
echo "M| desplegado"
$PHP artisan tinker --execute='echo "M| desde_minutos=".App\Services\WhatsApp\RecuperacionWhatsapp::DESDE_MINUTOS.PHP_EOL;' 2>&1 | grep '^M|'
$PHP artisan whatsapp:recuperar --simular 2>&1 | tail -12 | cut -c1-120 | sed 's/^/M| /'
$PHP artisan schedule:list 2>&1 | grep whatsapp | sed 's/^/M| /'
curl -s -o /dev/null -w "M| API %{http_code}\n" https://api.fathermotosport.com/api/v1/products/casco-agv-pista-gp-r-gloss-black
