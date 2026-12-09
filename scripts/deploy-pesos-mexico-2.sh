#!/bin/bash
# Despliega "México en pesos (2)": venta cruzada en MXN, recordatorio y confirmación con pesos.
# Reemplaza 5 archivos SOLO si el del servidor es idéntico al de main (md5); respaldo y restauración.
set -u
COMMIT="460372052c29bc05e07742196e5cbd377b8ff516"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A MD5_MAIN=(
  ["app/Services/Payments/StripeService.php"]="2f24bc21d8568d330d8be6a95936a3dd"
  ["app/Http/Controllers/Api/PaymentController.php"]="73664f0d9e0b70cdea69717eeed01e55"
  ["app/Mail/RecordarPagoMail.php"]="9d96d663bda01f3a91acf6d309ffd0f9"
  ["app/Mail/OrderConfirmedMail.php"]="51dbba15e2d47452cda0376565b8fc03"
  ["resources/views/emails/order-confirmed.blade.php"]="bc7b19f0746f81946ba352d7036b0759"
)
for f in "${!MD5_MAIN[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${MD5_MAIN[$f]}" ] || { echo "ABORTO: $f en el servidor no coincide con main. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!MD5_MAIN[@]}"; do [ -f "$g.bak-pesos2" ] && cp "$g.bak-pesos2" "$g"; done; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; echo "Restaurado."; }
for f in "${!MD5_MAIN[@]}"; do cp "$f" "$f.bak-pesos2"; done
for f in "${!MD5_MAIN[@]}"; do
  curl -fsSL "$RAW/$f" -o "$f.tmp" || { echo "FALLO descarga $f"; rm -f "$f.tmp"; restaurar; exit 1; }
  case "$f" in *.blade.php) ;; *) $PHP -l "$f.tmp" >/dev/null || { echo "FALLO sintaxis $f"; rm -f "$f.tmp"; restaurar; exit 1; } ;; esac
  mv "$f.tmp" "$f"
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan view:clear >/dev/null
$PHP artisan config:cache >/dev/null || { echo "FALLO config:cache"; restaurar; exit 1; }
$PHP artisan route:cache >/dev/null || { echo "FALLO route:cache"; restaurar; exit 1; }
API=$(curl -s -o /dev/null -w '%{http_code}' 'https://api.fathermotosport.com/api/v1/reviews?page=1')
FX=$(curl -s https://api.fathermotosport.com/api/v1/fx/mxn)
echo "API: $API · fx: $FX"
[ "$API" = "200" ] || { echo "Verificación falló"; restaurar; exit 1; }
$PHP artisan tinker --execute='$o = App\Models\Order::where("order_number","FMS-0148")->first(); $m = new App\Mail\RecordarPagoMail($o); echo "Recordatorio FMS-0148: ".(str_contains($m->render(), "MXN") ? "muestra pesos" : "sin pesos").PHP_EOL;' 2>/dev/null | tail -1
echo "OK deploy pesos-mexico-2"
