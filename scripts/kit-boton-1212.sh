#!/bin/bash
# 12.12: 10 % de descuento (cupón personal, 24 h) a quienes dejaron SOLO el kit de botón de visera
# (sin casco) en un pedido sin pagar. MODO=listar solo muestra los pedidos.
MODO="${MODO:-enviar}"
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
PHP=/opt/alt/php82/usr/bin/php
$PHP artisan tinker --execute='
[, $compradores] = App\Services\CampanaManual::compradores();
$ped = App\Models\Order::query()->where("payment_status","!=","paid")->where("created_at",">=",now()->subDays(45))
  ->whereHas("items.variant.product", fn($q)=>$q->where("name","like","Kit de Bot%Visera%"))
  ->whereDoesntHave("items.variant.product", fn($q)=>$q->where("name","like","Casco%"))
  ->orderByDesc("created_at")->get();
$vistos=[]; $sel=[];
foreach ($ped as $o) { $e=mb_strtolower(trim((string)$o->emailDelCliente())); if(!$e||isset($vistos[$e])) continue; $vistos[$e]=1;
  if (in_array($e,$compradores,true)) { echo "K| ".$o->order_number." omitido: ya compró".PHP_EOL; continue; }
  $sel[]=$o->order_number; }
echo "K| kit botón: ".count($sel)." -> ".implode(" ",$sel).PHP_EOL;
file_put_contents("/tmp/kit1212.txt", implode(" ",$sel));' 2>&1 | grep -E "^K\| |Error|Exception" | sed 's/^/M| /' | cut -c1-400
SEL=$(cat /tmp/kit1212.txt 2>/dev/null); rm -f /tmp/kit1212.txt
[ "$MODO" = "enviar" ] || exit 0
for o in $SEL; do
  $PHP artisan pedidos:ofrecer-descuento $o --pct=10 --dias=1 --nota="Por el 12.12 te dejamos 10% de descuento en tu pedido, solo por 24 horas." 2>&1 | sed 's/^/M| /' | cut -c1-140
  sleep 4
done
