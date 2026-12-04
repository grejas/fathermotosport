#!/bin/bash
# OXXO, Klarna Europa, Bizum y cripto. Solo pisa si el servidor tiene la versión anterior de main (9cc411b).
set -u
COMMIT="3b85334facc73b51dbfd00bd04da0bcf8950da6f"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Services/Payments/StripeService.php"]="0cca2a115c31f295b7a5c40f9888798c"
  ["app/Http/Controllers/Api/PaymentController.php"]="65b3af6241425b1166c53af3af41394f"
  ["config/services.php"]="ca2359f425bfd4095b162dbb9d662e4b"
)
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado ($actual). No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-locales" ] && cp "$g.bak-locales" "$g"; done; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-locales"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
echo "Modos habilitados: $(curl -s https://api.fathermotosport.com/api/v1/payments/stripe/config)"
echo "Rechazo de oxxo con pedido inexistente (espera 4xx): $(curl -s -o /dev/null -w '%{http_code}' -X POST https://api.fathermotosport.com/api/v1/payments/stripe/intent -H 'Accept: application/json' -d 'order_id=0&mode=oxxo')"
echo "OK deploy metodos-pago-locales"
