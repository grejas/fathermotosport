#!/bin/bash
# Despliega el código de la promo 12.12 de la API (filtro on_sale, campañas sin compradores, correo y comando de checkouts perdidos).
# Solo pisa los archivos si el servidor tiene la versión de main (md5); si algo falla, restaura los .bak.
set -u
COMMIT="cfafd5e4f82ba13c958e180c9579247c9e599a67"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Product.php"]="687b9de41651aa8d7b5898d94443b489"
  ["app/Http/Controllers/Api/ProductController.php"]="a037131210b6f5f65a8986d1bac47caa"
  ["app/Services/CampanaManual.php"]="0eab44814a609a8c721f607641507edd"
  ["app/Console/Commands/RecuperarCarritos.php"]="6746ef4b8515408e557608da44533493"
  ["app/Services/EnvioPromocional.php"]="ee9dff5a479a9bb58c8e4e9d807886d8"
)
NUEVOS=(
  "app/Console/Commands/PromoCheckoutsPerdidos1212.php"
  "app/Mail/CheckoutPerdido1212Mail.php"
  "resources/views/emails/checkout-perdido-1212.blade.php"
  "lang/es/promo_1212.php" "lang/en/promo_1212.php" "lang/pt/promo_1212.php"
)
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-1212" ] && cp "$g.bak-1212" "$g"; done; for n in "${NUEVOS[@]}"; do rm -f "$n"; done; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-1212"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
for n in "${NUEVOS[@]}"; do
  mkdir -p "$(dirname "$n")"
  curl -fsSL "$RAW/$n" -o "$n" || { echo "FALLO descarga $n; restaurando"; restaurar; exit 1; }
  case "$n" in *.php) $PHP -l "$n" >/dev/null || { echo "ERROR de sintaxis en $n; restaurando"; restaurar; exit 1; };; esac
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
$PHP artisan list 2>/dev/null | grep -c "carritos:promo-1212" | sed 's/^/comando registrado: /'
curl -s "https://api.fathermotosport.com/api/v1/products?on_sale=1&per_page=1" -H 'Accept: application/json' | python3 -c "
import sys,json;d=json.load(sys.stdin);print('API on_sale total (aún sin precios 12.12):',d['meta']['total'])"
echo "OK código 12.12 desplegado"
