#!/bin/bash
# Publica las reseñas de compras hechas en TikTok Live (confirmado por Gerson, 08-dic):
# despliega reviews.source, las marca como tiktok_live y las aprueba con sus fotos.
set -u
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/9e1a7cf43d0d1c7bd419815a4db46d2c8a2e4c8c/fathermotosport-api"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
MIG="database/migrations/2026_12_08_230001_add_source_to_reviews.php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Review.php"]="f17d2f1947e2fedff6525918060847da"
  ["app/Http/Resources/ReviewResource.php"]="1211226d19cba70c156ba177f039425f"
  ["app/Http/Controllers/Api/ReviewController.php"]="13dfff932d3e9b9c617d0fecc3f8d646"
)
for f in "${!BASE[@]}"; do [ "$(md5sum "$f" | cut -d' ' -f1)" = "${BASE[$f]}" ] || { echo "T| ABORTO: $f no coincide con main."; exit 1; }; done
[ -e "$MIG" ] && { echo "T| ABORTO: la migración ya existe."; exit 1; }
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-tt" ] && cp "$g.bak-tt" "$g"; done; rm -f "$MIG"; $PHP artisan optimize:clear >/dev/null; }
for f in "$MIG" "${!BASE[@]}"; do
  [ -e "$f" ] && cp "$f" "$f.bak-tt"
  curl -fsSL "$RAW/$f" -o "$f.tmp" && mv "$f.tmp" "$f" && $PHP -l "$f" >/dev/null || { echo "T| FALLO en $f; restaurando"; restaurar; exit 1; }
done
$PHP artisan migrate --force --path="$MIG" >/dev/null 2>&1 || { echo "T| FALLO migrate; restaurando"; restaurar; exit 1; }
$PHP artisan optimize:clear >/dev/null; $PHP artisan config:cache >/dev/null; $PHP artisan route:cache >/dev/null
$PHP artisan tinker --execute='
$rs = App\Models\Review::whereNull("order_id")->whereNull("review_invitation_id")->where("is_approved", false)->get();
$ok = 0; $fotos = 0; $fallidas = 0;
foreach ($rs as $r) {
  $r->forceFill(["source" => "tiktok_live"])->save();
  try { $h = $r->aprobarTodo(); $ok += (int) $h["resena"]; $fotos += (int) $h["fotos"]; $fallidas += (int) $h["fallidas"]; }
  catch (Throwable $e) { $fallidas++; echo "T| error en #".$r->id.": ".mb_substr($e->getMessage(),0,120).PHP_EOL; }
}
echo "T| candidatas ".$rs->count()." · aprobadas ".App\Models\Review::approved()->where("source","tiktok_live")->count()." · fotos aprobadas ".$fotos." · fallidas ".$fallidas.PHP_EOL;'
echo "T| summary: $(curl -s https://api.fathermotosport.com/api/v1/reviews/summary | head -c 160)"
echo "T| con fotos: $(curl -s 'https://api.fathermotosport.com/api/v1/reviews?with_images=1&per_page=3' | grep -o '"source":"[a-z_]*"' | head -3 | tr '\n' ' ') · total $(curl -s 'https://api.fathermotosport.com/api/v1/reviews?with_images=1&per_page=1' | grep -o '"total":[0-9]*')"
