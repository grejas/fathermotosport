#!/bin/bash
# Despliega el texto neutro del correo de cupón y reintenta los 22 correos NAVIDAD15 (Resend).
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/04572feb2e8bcc9e26a7801fa8d9091209a067d9/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["lang/es/oferta_recuperacion.php"]="6ba39c6ced0315f520d5e1004b6663c3"
  ["lang/en/oferta_recuperacion.php"]="e481ca5a3cea23f7906c4ad103cf61ae"
  ["lang/pt/oferta_recuperacion.php"]="3bbf5c72cdd926bff08c8a441a3680a2"
)
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "M| ABORTO: $f no coincide con main."; exit 1; }; done
for f in "${!BASE[@]}"; do cp "$f" "$f.bak-tn"; curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" && $PHP -l "$f" >/dev/null || { echo "M| FALLO $f"; for g in "${!BASE[@]}"; do [ -e "$g.bak-tn" ] && cp "$g.bak-tn" "$g"; done; exit 1; }; done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan pedidos:ofrecer-descuento FMS-0146 --cupon=NAVIDAD15 --ver 2>&1 | grep -E "Asunto|USD 15 de desc" | sed 's/^/M| /' | cut -c1-220
$PHP artisan pedidos:ofrecer-descuento FMS-0128 FMS-0130 FMS-0131 FMS-0132 FMS-0133 FMS-0134 FMS-0135 FMS-0136 FMS-0137 FMS-0138 FMS-0139 FMS-0140 FMS-0141 FMS-0142 FMS-0144 FMS-0145 FMS-0146 FMS-0147 FMS-0149 FMS-0150 FMS-0154 FMS-0155 --cupon=NAVIDAD15 2>&1 | sed 's/^/M| /' | cut -c1-160
grep -h "Oferta de recuperación" storage/logs/laravel.log 2>/dev/null | tail -1 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/[email]/g' | cut -c1-250 | sed 's/^/L| /'
