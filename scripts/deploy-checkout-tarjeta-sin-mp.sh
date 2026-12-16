#!/bin/bash
# API: Mercado Pago México (link) fuera del checkout, intent viejo que guardaba la tarjeta
# no se reutiliza y comando pedidos:recuperar-pago. Solo pisa si el servidor tiene la
# versión de main anterior (md5); los archivos nuevos solo si no existen. No envía correos.
set -u
COMMIT="8ae8c763ee7334dc4ddfff3141c7d2fd59b09504"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
declare -A BASE=(
  ["app/Services/Payments/ManualPaymentService.php"]="77190155b3847b4097bf46be01199434"
  ["app/Http/Controllers/Api/PaymentController.php"]="6ee56da1dd1f487f61d6ab714148f534"
  ["app/Filament/Pages/StoreSettingsPage.php"]="536a35c00396f79e6ebcac7ec28a47f9"
  ["config/services.php"]="dd8c7115bf3b006c7c791f357f4831dc"
)
NUEVOS=(
  "app/Console/Commands/RecuperarPago.php"
  "app/Mail/RecuperarPagoMail.php"
  "resources/views/emails/recuperar-pago.blade.php"
  "lang/es/recuperar_pago.php"
  "lang/en/recuperar_pago.php"
  "lang/pt/recuperar_pago.php"
)
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado. No se tocó nada."; exit 1; }
done
for f in "${NUEVOS[@]}"; do [ -e "$f" ] && { echo "ABORTO: $f ya existe en el servidor. No se tocó nada."; exit 1; }; done

restaurar() {
  for g in "${!BASE[@]}"; do [ -f "$g.bak-sinmp" ] && cp "$g.bak-sinmp" "$g"; done
  for g in "${NUEVOS[@]}"; do rm -f "$g"; done
  $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
}
for f in "${!BASE[@]}"; do cp "$f" "$f.bak-sinmp"; done
for f in "${!BASE[@]}" "${NUEVOS[@]}"; do
  mkdir -p "$(dirname "$f")"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; rm -f "$f.tmp"; restaurar; exit 1; }
  case "$f" in *.blade.php) ;; *.php) $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; } ;; esac
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan list pedidos | grep -q "pedidos:recuperar-pago" && echo "Comando registrado: sí" || { echo "Comando NO registrado; restaurando"; restaurar; exit 1; }
echo "API (espera 200): $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
echo "Mercado Pago México en el checkout (espera false): $(curl -s https://api.fathermotosport.com/api/v1/store/settings | grep -o '"mercadopago_mx":[a-z]*')"
echo "OK deploy checkout-tarjeta-sin-mp"
