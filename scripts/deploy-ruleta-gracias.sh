#!/bin/bash
# Ruleta con «Gracias por tu participación» (pedido de Gerson, 10-dic): premio 0 sin cupón,
# pesos 0:45 · 5:50 · 10:5. Sube config/popup.php y PopupLeadController (canje de un giro sin
# premio → 422 no_prize). Verifica md5 contra main antes de pisar; si algo falla, restaura.
# Correr DESPUÉS de publicar la web nueva (la web vieja no sabe mostrar el 0).
set -u
COMMIT="c4a459cd27f78c1d9fba571c4bf84bc85445226f"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["config/popup.php"]="91dd47de8f2fe81ba580f4fa3ea8c4e0"
  ["app/Http/Controllers/Api/PopupLeadController.php"]="c93912db463092cdfde8e2f8054f97ff"
)
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "R| ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
restaurar() {
  for g in "${!BASE[@]}"; do [ -e "$g.bak-gracias" ] && cp "$g.bak-gracias" "$g"; done
  [ -e .env.bak-gracias ] && cp .env.bak-gracias .env
  $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
}
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-gracias"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "R| FALLO descarga $f"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "R| ERROR de sintaxis en $f"; restaurar; exit 1; }
done
# Si el .env fija otros pesos, se pasan a los nuevos (si no hay, rige el valor por defecto del código).
if grep -q '^POPUP_WEIGHTS=' .env; then
  echo "R| .env antes: $(grep '^POPUP_WEIGHTS=' .env)"
  cp .env .env.bak-gracias && sed -i 's/^POPUP_WEIGHTS=.*/POPUP_WEIGHTS="0:45,5:50,10:5"/' .env
else echo "R| .env: sin POPUP_WEIGHTS (rige el valor del código)"; fi
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null || { echo "R| FALLO config:cache; restaurando"; restaurar; exit 1; }
$PHP artisan route:cache >/dev/null || { echo "R| FALLO route:cache; restaurando"; restaurar; exit 1; }
echo "R| pesos: $($PHP artisan tinker --execute='echo json_encode(config("popup.weights"));' 2>/dev/null)"
echo "R| spin: $(curl -s -X POST -H 'Content-Type: application/json' -d '{"device":"prueba-deploy-gracias"}' https://api.fathermotosport.com/api/v1/popup/spin | head -c 20)…"
echo "R| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
