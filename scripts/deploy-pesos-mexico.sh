#!/bin/bash
# Despliega "México en pesos" (PR #186): tarjeta y billeteras de México en MXN, cobro en pesos
# reutilizable, ficha OXXO y GET /api/v1/fx/mxn. Reemplaza 5 archivos SOLO si el del servidor es
# idéntico al de main (md5); guarda respaldo y restaura todo si algo falla.
set -u
COMMIT="73d568a3ba5f6c6708f2b4f5e0ad67d8ec37cc76"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A MD5_MAIN=(
  ["app/Http/Controllers/Api/PaymentController.php"]="7a9980ba24592c25edabce0c4de8678a"
  ["app/Services/Payments/StripeService.php"]="f906c8fa079eb97ce08cd022c4b6f9df"
  ["app/Support/FichaOxxo.php"]="47c6f5ded52ed914581e5c99b156e89e"
  ["config/services.php"]="1c63a3df464dee7b924f7fe5804d2b25"
  ["routes/api.php"]="de74bf88a13b2e972234fcfe169aab2c"
)
for f in "${!MD5_MAIN[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${MD5_MAIN[$f]}" ] || { echo "ABORTO: $f en el servidor no coincide con main. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!MD5_MAIN[@]}"; do [ -f "$g.bak-pesos" ] && cp "$g.bak-pesos" "$g"; done; $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; echo "Restaurado."; }
for f in "${!MD5_MAIN[@]}"; do cp "$f" "$f.bak-pesos"; done
for f in "${!MD5_MAIN[@]}"; do
  curl -fsSL "$RAW/$f" -o "$f.tmp" && $PHP -l "$f.tmp" >/dev/null && mv "$f.tmp" "$f" || { echo "FALLO en $f"; rm -f "$f.tmp"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null || { echo "FALLO config:cache"; restaurar; exit 1; }
$PHP artisan route:cache >/dev/null || { echo "FALLO route:cache"; restaurar; exit 1; }
FX=$(curl -s https://api.fathermotosport.com/api/v1/fx/mxn)
API=$(curl -s -o /dev/null -w '%{http_code}' 'https://api.fathermotosport.com/api/v1/reviews?page=1')
echo "fx/mxn: $FX · API: $API"
echo "$FX" | grep -q '"mxn_por_usd":[0-9]' && [ "$API" = "200" ] || { echo "Verificación falló"; restaurar; exit 1; }
echo "Cobro en pesos para México: $($PHP artisan tinker --execute='echo json_encode(config("services.stripe.mxn_mexico"));' 2>/dev/null | tail -1)"
echo "OK deploy pesos-mexico"
