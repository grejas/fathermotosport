#!/bin/bash
# Black Week 2026 · último día: comando ventas:ultimo-dia-checkout (correo desde ventas@).
# Solo agrega archivos nuevos (no pisa nada existente) y corre el comando en MODO CUENTA:
# no envía ningún correo. Pasar ENVIAR=1 para enviar (solo con el sí de Gerson).
set -u
COMMIT="7d22bd1d9e37dd6a8f238b8b065dd6b4d363ddc0"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
NUEVOS=(
  app/Console/Commands/UltimoDiaCheckout.php
  app/Mail/UltimoDiaCheckoutMail.php
  resources/views/emails/ultimo-dia-checkout.blade.php
  lang/es/ultimo_dia_checkout.php
  lang/en/ultimo_dia_checkout.php
  lang/pt/ultimo_dia_checkout.php
)
for f in "${NUEVOS[@]}"; do
  mkdir -p "$(dirname "$f")"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f"; exit 1; }
  case "$f" in *.blade.php) ;; *) $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f"; exit 1; } ;; esac
done
$PHP artisan optimize:clear >/dev/null
echo "Remitente: $($PHP artisan tinker --execute='echo config("mail.ventas.name")." <".config("mail.ventas.address").">";')"
if [ "${ENVIAR:-0}" = "1" ]; then
  $PHP artisan ventas:ultimo-dia-checkout --enviar
else
  $PHP artisan ventas:ultimo-dia-checkout
fi
