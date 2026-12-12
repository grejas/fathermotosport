#!/bin/bash
# Despliega "Origen del tráfico": tabla visits + POST /api/v1/visits + página del panel + campos nuevos de origen en pedidos. md5-guardado.
set -u
COMMIT="6a2f863bdb38000926f3985a9e064b613d325723"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Http/Requests/Order/StoreOrderRequest.php"]="7e5c5184d9888ff92fc6ba4887c96c8b"
  ["app/Models/Order.php"]="0743d496d312a5baad7a2f260cc64c0c"
  ["app/Providers/AppServiceProvider.php"]="cedd963a0a74a0cde42bea484b6f98e6"
  ["routes/api.php"]="2ebe0371b14ea6b61ece0da9384feb0d"
)
NUEVOS=(
  "app/Models/Visit.php"
  "app/Http/Controllers/Api/VisitController.php"
  "app/Filament/Pages/OrigenTraficoPage.php"
  "resources/views/filament/pages/origen-trafico.blade.php"
  "database/migrations/2026_12_11_200001_create_visits_table.php"
)
for f in "${!BASE[@]}"; do
  [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con main. No se tocó nada."; exit 1; }
done
for f in "${NUEVOS[@]}"; do [ -e "$f" ] && { echo "ABORTO: $f ya existe. No se tocó nada."; exit 1; }; done
restaurar() {
  for g in "${!BASE[@]}"; do [ -e "$g.bak-ot" ] && cp "$g.bak-ot" "$g"; done
  for g in "${NUEVOS[@]}"; do rm -f "$g"; done
  $PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
}
for f in "${NUEVOS[@]}"; do
  mkdir -p "$(dirname "$f")"
  curl -fsSL "$RAW/$f" -o "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
done
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-ot"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
done
for f in "${!BASE[@]}" "${NUEVOS[@]}"; do
  case "$f" in *.blade.php) continue;; esac
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
$PHP artisan migrate --force 2>&1 | tail -3
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null; $PHP artisan view:cache >/dev/null
H='-H Accept:application/json -H Content-Type:application/json'
echo "N| visita de prueba -> $(curl -s -o /dev/null -w '%{http_code}' -X POST https://api.fathermotosport.com/api/v1/visits $H -A 'deploy-check' -d '{"channel":"directo","source":"prueba-deploy","device":"desktop"}')"
$PHP artisan tinker --execute='echo "N| visitas en tabla: ".App\Models\Visit::count().PHP_EOL; App\Models\Visit::where("source","prueba-deploy")->delete();' 2>&1 | grep '^N|'
echo "N| panel /admin/origen-trafico -> $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/admin/origen-trafico)"
echo "N| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/products?per_page=1)"
