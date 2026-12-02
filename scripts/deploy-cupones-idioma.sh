#!/bin/bash
# PR #75: mensajes de cupón en el idioma de la página (es/en/pt).
# Solo pisa si CouponService.php coincide con main antes del merge y los lang/*/cupones.php no existen.
set -u
COMMIT="ab70a58e2be45d9a42d04ebd1413fb3239335c47"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
BASE_F="app/Services/CouponService.php"
BASE_MD5="96b7f9e1a6129cffbce249e03f9ed50f"
NUEVOS=("lang/en/cupones.php" "lang/es/cupones.php" "lang/pt/cupones.php")
[ "$(md5sum "$BASE_F" | cut -d' ' -f1)" = "$BASE_MD5" ] || { echo "ABORTO: $BASE_F no coincide con lo desplegado. No se tocó nada."; exit 1; }
for n in "${NUEVOS[@]}"; do [ -e "$n" ] && { echo "ABORTO: $n ya existe. No se tocó nada."; exit 1; }; done
restaurar() { cp "$BASE_F.bak-cupones" "$BASE_F"; for n in "${NUEVOS[@]}"; do rm -f "$n"; done; }
cp "$BASE_F" "$BASE_F.bak-cupones"
for f in "$BASE_F" "${NUEVOS[@]}"; do
  mkdir -p "$(dirname "$f")"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
for l in en es pt; do
  echo "$l: $(curl -s -X POST https://api.fathermotosport.com/api/v1/coupons/validate -H 'Accept: application/json' -H 'Content-Type: application/json' -H "Accept-Language: $l" -d '{"code":"PRUEBA123","amount":430}')"
done
echo "OK deploy cupones-idioma"
