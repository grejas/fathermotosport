#!/bin/bash
# WhatsApp de recuperación: despliega, migra (aditivo), crea la plantilla en Meta y simula.
set -u
COMMIT="06063a5bdc78bf1508353e74ce044bb26160b8c3"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
MIG="database/migrations/2026_12_08_220001_add_whatsapp_recovery_to_orders.php"
cd "$APP" || exit 1
declare -A BASE=(
  ["config/whatsapp.php"]="a49a2406951d0bf67e6d00e04dc54a51"
  ["routes/console.php"]="4768ae056339e082846b09720d0ca80a"
  ["routes/web.php"]="4d60855f0f7113d523bbf2b3b6f85832"
)
NUEVOS=(
  "app/Services/WhatsApp/RecuperacionWhatsapp.php"
  "app/Console/Commands/WhatsappRecuperar.php"
)
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "W| ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
for f in "${NUEVOS[@]}" "$MIG"; do [ -e "$f" ] && { echo "W| ABORTO: $f ya existe."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-wa" ] && cp "$g.bak-wa" "$g"; done; for g in "${NUEVOS[@]}" "$MIG"; do rm -f "$g"; done; $PHP artisan optimize:clear >/dev/null; }
for f in "$MIG" "${NUEVOS[@]}" "${!BASE[@]}"; do
  [ -e "$f" ] && cp "$f" "$f.bak-wa"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "W| FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "W| ERROR de sintaxis en $f"; restaurar; exit 1; }
done
$PHP artisan migrate --force --path="$MIG" >/dev/null 2>&1 || { echo "W| FALLO migrate; restaurando"; restaurar; exit 1; }
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null || { echo "W| FALLO route:cache; restaurando"; restaurar; exit 1; }
echo "W| columna: $($PHP artisan tinker --execute="echo Schema::hasColumn('orders','whatsapp_recovery_sent_at') ? 'sí' : 'NO';" 2>/dev/null)"
echo "W| /r inválido -> $(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' https://api.fathermotosport.com/r/00000000-0000-0000-0000-000000000000-000000000000)"
$PHP artisan schedule:list 2>/dev/null | grep -E "whatsapp:recuperar" | sed 's/  */ /g;s/^/W| /'
echo "W| == Plantillas en Meta:"
$PHP artisan whatsapp:recuperar --plantillas 2>&1 | sed 's/^/W| /'
echo "W| == Simulación:"
$PHP artisan whatsapp:recuperar --simular 2>&1 | sed 's/^/W| /' | tail -12
echo "W| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
