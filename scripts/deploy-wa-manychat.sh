#!/bin/bash
# WhatsApp de recuperación por ManyChat: despliega el código (sin clave no cambia nada).
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/d2c72c289b2cee0963d7f9014074ae965d27d7e2/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["config/whatsapp.php"]="ea9aa32269ad9fdcc9223cb71dffc5f1"
  ["app/Services/WhatsApp/RecuperacionWhatsapp.php"]="485b38d5fa2e2d041802ea2d3fcd5f88"
)
NUEVOS=(app/Services/WhatsApp/ManyChat.php)
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "M| ABORTO: $f no coincide con main."; exit 1; }; done
for f in "${NUEVOS[@]}"; do [ -e "$f" ] && { echo "M| ABORTO: $f ya existe."; exit 1; }; done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-mc" ] && cp "$g.bak-mc" "$g"; done; for g in "${NUEVOS[@]}"; do rm -f "$g"; done; $PHP artisan optimize:clear >/dev/null; }
for f in "${NUEVOS[@]}" "${!BASE[@]}"; do
  [ -e "$f" ] && cp "$f" "$f.bak-mc"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" && $PHP -l "$f" >/dev/null || { echo "M| FALLO en $f"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null || { echo "M| FALLO config:cache"; restaurar; exit 1; }; $PHP artisan route:cache >/dev/null
$PHP artisan whatsapp:recuperar --simular 2>&1 | sed 's/^/M| /' | tail -4
echo "M| OK"
