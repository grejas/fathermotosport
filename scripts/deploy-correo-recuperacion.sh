#!/bin/bash
# Correo de pago pendiente sin PayPal y con respuesta a ventas@ (PR #101).
# Solo pisa archivos que coinciden con la versión anterior de main.
set -u
COMMIT="e392b131fd51d94ca0119a7b330c6ffae44d6555"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Mail/PaymentRecoveryMail.php"]="9efd30a1e12b68a3ac45dc552a08ed79"
  ["lang/es/payment_recovery.php"]="7cb27ad60adb3aab14169bca66deaebe"
  ["lang/en/payment_recovery.php"]="3d77910bfb47dc7acf5d3d034e5e1d49"
  ["lang/pt/payment_recovery.php"]="ba4539571a1a69a98d70a7fb8170f8c3"
)
for F in "${!BASE[@]}"; do
  [ "$(md5sum "$F" | cut -d' ' -f1)" = "${BASE[$F]}" ] || { echo "ABORTO: $F no coincide con main. No se tocó nada."; exit 1; }
done
for F in "${!BASE[@]}"; do
  cp "$F" "$F.bak-recup"
  curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F.tmp" && mv "$F.tmp" "$F" || { echo "FALLO descarga $F"; for G in "${!BASE[@]}"; do [ -f "$G.bak-recup" ] && cp "$G.bak-recup" "$G"; done; exit 1; }
  $PHP -l "$F" >/dev/null || { echo "ERROR de sintaxis en $F; restaurando"; for G in "${!BASE[@]}"; do [ -f "$G.bak-recup" ] && cp "$G.bak-recup" "$G"; done; exit 1; }
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
echo "Texto ES: $($PHP artisan tinker --execute='echo str_contains(__("payment_recovery.message",[],"es"),"PayPal") ? "con PayPal" : "sin PayPal";' 2>/dev/null)"
echo "OK deploy correo recuperacion"
