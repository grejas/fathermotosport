#!/bin/bash
# Reseñas incentivadas (cupón $5) + arreglo del cupón de bienvenida.
# Solo pisa si el servidor tiene la versión de main (6a34fd8). Migración aditiva.
set -u
COMMIT="a4ad65049803a4459aac84fbd709d7c6fd8ddfcb"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
MIG="database/migrations/2026_12_04_150001_add_incentivized_to_reviews.php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Filament/Resources/ReviewInvitationResource.php"]="1788d2ceccf7ae8d422ec8c1447eb4a1"
  ["app/Filament/Resources/ReviewResource.php"]="acfa305082b0710ee890d8ce156f89f8"
  ["app/Http/Controllers/Api/InvitacionResenaController.php"]="0f6c42147b07637422798127d9d30028"
  ["app/Http/Resources/ReviewResource.php"]="78d7aab90f34a69c7aefa2e7aaaed05f"
  ["app/Models/Review.php"]="a81598b401bbc5ca33f71139f9581eef"
  ["app/Models/ReviewInvitation.php"]="a28129c0c6b6460d63c179de408ffbc0"
  ["app/Services/CouponService.php"]="f305a65646981cc5cbe49f403c62b26e"
)
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-incentivadas" ] && cp "$g.bak-incentivadas" "$g"; done; rm -f "$MIG"; }
curl -fsSL "$RAW/$MIG" -o "$MIG" && $PHP -l "$MIG" >/dev/null || { echo "FALLO migración; no se tocó nada"; rm -f "$MIG"; exit 1; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-incentivadas"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
$PHP artisan migrate --force --path="$MIG" || { echo "FALLO migrate; restaurando"; restaurar; exit 1; }
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
echo "Columna en reviews: $($PHP artisan tinker --execute="echo Schema::hasColumn('reviews','incentivized') ? 'sí' : 'NO';" 2>/dev/null)"
echo "Columna en invitaciones: $($PHP artisan tinker --execute="echo Schema::hasColumn('review_invitations','incentivized') ? 'sí' : 'NO';" 2>/dev/null)"
echo "API reseñas (espera 200): $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
echo "OK deploy reseñas incentivadas"
