#!/bin/bash
# Métodos de pago según el país de envío (PR #76). Solo pisa si el servidor tiene la versión de main anterior.
set -u
COMMIT="c5c7042919fd69bda1d312b1cf61085170fd5f41"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Services/OrderService.php"]="798dc632d161e61b4b1418d28698ad97"
  ["app/Services/Payments/ManualPaymentService.php"]="858f2af62df7ed355305198e12c74f73"
)
NUEVOS=("lang/es/pagos.php" "lang/en/pagos.php" "lang/pt/pagos.php")
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado. No se tocó nada."; exit 1; }
done
for f in "${NUEVOS[@]}"; do
  [ -e "$f" ] && { echo "ABORTO: $f ya existe. No se tocó nada."; exit 1; }
done
# Primero las traducciones (archivos nuevos, no afectan nada hasta que el código las use).
for f in "${NUEVOS[@]}"; do
  curl -fsSL "$RAW/$f" -o "$f" && $PHP -l "$f" >/dev/null || { echo "FALLO $f"; rm -f "${NUEVOS[@]}"; exit 1; }
done
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-pagospais"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; for g in "${!BASE[@]}"; do [ -e "$g.bak-pagospais" ] && cp "$g.bak-pagospais" "$g"; done; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; for g in "${!BASE[@]}"; do [ -e "$g.bak-pagospais" ] && cp "$g.bak-pagospais" "$g"; done; exit 1; }
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan view:clear >/dev/null
echo "Traducción: $($PHP artisan tinker --execute="echo __('pagos.no_disponible_en_pais', [], 'en');" 2>/dev/null)"
echo "Regla: $($PHP artisan tinker --execute="echo json_encode([App\Services\Payments\ManualPaymentService::disponibleEnPais('us_bank','GB'), App\Services\Payments\ManualPaymentService::disponibleEnPais('us_bank','US'), App\Services\Payments\ManualPaymentService::disponibleEnPais('mercadopago_mx','MX')]);" 2>/dev/null)"
echo "Settings: $(curl -s https://api.fathermotosport.com/api/v1/store/settings | grep -o '"us_bank":[a-z]*\|"mercadopago_mx":[a-z]*' | tr '\n' ' ')"
echo "OK deploy pagos por país"
