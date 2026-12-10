#!/bin/bash
# 12.12 (sí de Gerson, 9-dic 23:xx BO): descuento por categoría desde ahora hasta el
# 12-dic 23:59:59 hora de Bolivia (= 13-dic 03:59:59 UTC, la app está en UTC).
#   Chaquetas (id 5) 10 % · Guantes (id 2) 15 %.
# Solo toca esas 2 categorías (porcentaje, interruptor y fechas). No envía correos ni avisos.
# Los productos con sale_price más bajo conservan el suyo (PrecioFinal: no se suman).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$fin = Illuminate\Support\Carbon::parse("2026-12-13 03:59:59", "UTC");
$plan = [5 => ["chaquetas", 10], 2 => ["guantes", 15]];
$cats = App\Models\Category::whereIn("id", array_keys($plan))->get()->keyBy("id");
foreach ($plan as $id => [$slug, $pct]) {
  $c = $cats[$id] ?? null;
  if (!$c || $c->slug !== $slug) { echo "D| ABORTO: la categoría $id no es $slug (".($c?->slug ?? "no existe")."). No se tocó nada.".PHP_EOL; return; }
}
$f = fn($v) => $v ? $v->format("Y-m-d H:i") : "—";
foreach ($plan as $id => [$slug, $pct]) {
  $c = $cats[$id];
  echo "D| antes  $c->name: ".($c->discount_active?"activo":"apagado")." ".($c->discount_percent ?? "—")."% desde ".$f($c->discount_starts_at)." hasta ".$f($c->discount_ends_at)." · excluidos ".$c->productosExcluidos()->count().PHP_EOL;
  $c->update(["discount_percent" => $pct, "discount_active" => true, "discount_starts_at" => now(), "discount_ends_at" => $fin]);
  $c->refresh();
  echo "D| después $c->name: ".($c->discount_active?"activo":"apagado")." ".$c->discount_percent."% desde ".$f($c->discount_starts_at)." hasta ".$f($c->discount_ends_at)." UTC · vigente=".($c->descuentoVigente()?"sí":"no").PHP_EOL;
}
$pf = app(App\Services\PrecioFinal::class);
foreach ($plan as $id => [$slug, $pct]) {
  $ids = App\Models\Category::idsConDescendientes($id);
  $ps = App\Models\Product::whereIn("category_id", $ids)->where("is_active", true)->get();
  $con = $ps->filter(fn($p) => $pf->de($p)["discount_source"] === "category")->count();
  $ej = $ps->first();
  echo "D| $slug: ".$ps->count()." productos activos, $con con el descuento de categoría".($ej ? " · ej. ".$ej->name.": ".$ej->price." → ".$pf->de($ej)["final_price"] : "").PHP_EOL;
}
' 2>&1 | grep '^D|'
$PHP artisan optimize:clear >/dev/null 2>&1
echo "D| API $(curl -s -o /dev/null -w '%{http_code}' 'https://api.fathermotosport.com/api/v1/products?category=2')"
