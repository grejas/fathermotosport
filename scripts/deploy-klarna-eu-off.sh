#!/bin/bash
# Despliega: Klarna Europa apagado por defecto (flag STRIPE_KLARNA_EU_ENABLED). md5-guardado.
set -u
COMMIT="69c01bb2f3c49936506de931a6f87eb37c8346bc"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Services/Payments/StripeService.php"]="25b6be77362f2a0d58511675b0d61e1f"
  ["config/services.php"]="02d58a327358bcf7fc0367cc7a97fe60"
)
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-keu" ] && cp "$g.bak-keu" "$g"; done; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-keu"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null || { echo "FALLO config:cache; restaurando"; restaurar; $PHP artisan config:cache >/dev/null; exit 1; }
$PHP artisan route:cache >/dev/null
echo "N| modos: $(curl -s https://api.fathermotosport.com/api/v1/payments/stripe/config | head -c 300)"
echo "N| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/products?per_page=1)"
