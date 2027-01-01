#!/bin/bash
# Catálogo WhatsApp · SOLO LECTURA: unidades vendidas por producto (pedidos pagados).
# No cambia nada. No imprime clientes, correos ni direcciones: solo SKU y cantidades.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$filas = Illuminate\Support\Facades\DB::table("order_items as i")
  ->join("orders as o","o.id","=","i.order_id")
  ->join("product_variants as v","v.id","=","i.product_variant_id")
  ->join("products as p","p.id","=","v.product_id")
  ->where("o.payment_status","paid")
  ->groupBy("p.sku")
  ->selectRaw("p.sku, SUM(i.quantity) as u, COUNT(DISTINCT o.id) as pedidos, MAX(o.created_at) as ultima")
  ->orderByDesc("u")->get();
echo "== Pedidos pagados: ".App\Models\Order::where("payment_status","paid")->count().PHP_EOL;
foreach ($filas as $f) echo "VENTA|".$f->sku."|".$f->u."|".$f->pedidos."|".substr($f->ultima,0,10).PHP_EOL;
'
