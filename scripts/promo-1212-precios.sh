#!/bin/bash
# Promo 12.12 (pedido de Gerson, 10-dic-2026): fin 13-dic 00:00 hora de Bolivia (= 04:00 UTC).
#   cascos de 430 -> 399 (ya estaban; solo se mueve la fecha de fin)
#   hoodies (categoría 9) -15% · guantes (categoría 2) -10% · repuestos AGV Pista GP R -10%
# Solo productos activos y sin otro precio de oferta ya puesto. Después del fin, el precio de lista vuelve solo.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
grep -q "on_sale" app/Models/Product.php || { echo "ABORTO: falta el código de la API (filtro on_sale)."; exit 1; }
cat > /tmp/promo1212_precios.php <<'PHPEOF'
<?php
use Illuminate\Support\Facades\DB;
$FIN = "2026-12-13 04:00:00";
$n399 = DB::table("products")->where("price", 430)->where("sale_price", 399)->update(["sale_ends_at" => $FIN]);
echo "cascos 399 con nuevo fin: $n399".PHP_EOL;
$slugsParts = ["visor-pista-agv-gp-rgp-rrcorsa-r","aleron-de-casco-agv-pista-gp-r-missano-2-2021","aleron-de-casco-agv-pista-gp-r-soleluna-2019","kit-de-pivote-visor-pista-gp-rgp-rrcorsa-r","aleron-de-casco-agv-pista-gp-r-winter-test","aleron-de-casco-agv-pista-gp-r-gp-rr-corsa-r-transparente","almuadilla-agv-crown-pad-pista-gp-rgp-rr-corsa-r","kit-de-boton-de-cierre-de-pantalla-de-visera-pista-gp-rgp-rrcorsa-r","aleron-de-casco-agv-pista-gp-r-soleluna-2022","bolts-agv-pista-gp-r-rr-corsa-corsa-r-pista-gp-rrs","aleron-de-casco-agv-pista-gp-r-joan-mir","lente-pinlock-120-max-vision-agv-pista-gp-r-gp-rr-corsa-r","mecanismo-de-bloqueo-de-visera-pista-gp-rgp-rrcorsa-r","aleron-de-casco-agv-pista-gp-r-yamaha-r1m","aleron-de-casco-agv-pista-gp-r-gp-rr-corsa-r"];
$grupos = [
  "hoodies -15%"  => [DB::table("products")->where("category_id", 9), 0.85],
  "guantes -10%"  => [DB::table("products")->where("category_id", 2), 0.90],
  "repuestos -10%" => [DB::table("products")->whereIn("slug", $slugsParts), 0.90],
];
foreach ($grupos as $nombre => [$q, $f]) {
  $filas = (clone $q)->where("is_active", 1)->whereNull("sale_price")->get(["id", "price"]);
  foreach ($filas as $r) {
    DB::table("products")->where("id", $r->id)->update(["sale_price" => round($r->price * $f, 2), "sale_ends_at" => $FIN]);
  }
  $saltados = (clone $q)->where("is_active", 1)->whereNotNull("sale_price")->count();
  echo "$nombre: ".$filas->count()." actualizados, $saltados ya tenían oferta".PHP_EOL;
}
foreach (["sudadera-v2-reflective-hoodie-negroblanco","guantes-dainese-bmw-m-sport","aleron-de-casco-agv-pista-gp-r-soleluna-2022","casco-agv-pista-gp-r-soleluna-2022"] as $s) {
  $p = App\Models\Product::where("slug", $s)->first();
  if ($p) { $pf = app(App\Services\PrecioFinal::class)->de($p); echo "CHECK $s lista=".$p->price." final=".$pf["final_price"]." -".$pf["discount_percent"]."% fin=".$p->sale_ends_at.PHP_EOL; }
}
echo "en oferta ahora: ".App\Models\Product::active()->filter(["on_sale" => 1])->count().PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/promo1212_precios.php";' 2>&1 | head -30
rm -f /tmp/promo1212_precios.php
$PHP artisan cache:clear >/dev/null
echo "OK precios 12.12"
