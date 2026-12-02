#!/bin/bash
# Diagnóstico agregado (sin datos personales): pedidos desde el 1 nov por estado, método de pago y país.
cd ~/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$q = \App\Models\Order::where("created_at", ">=", "2026-11-01");
echo "TOTAL ".$q->count().PHP_EOL;
foreach (\App\Models\Order::where("created_at", ">=", "2026-11-01")->selectRaw("status, payment_method, count(*) c, round(sum(total),0) t")->groupBy("status","payment_method")->orderByDesc("c")->get() as $r) echo "SM {$r->status} | {$r->payment_method} | {$r->c} | {$r->t}".PHP_EOL;
$col = \Illuminate\Support\Facades\Schema::hasColumn("orders","shipping_country") ? "shipping_country" : null;
if ($col) foreach (\App\Models\Order::where("created_at", ">=", "2026-11-01")->selectRaw("$col pais, status, count(*) c")->groupBy("pais","status")->orderByDesc("c")->get() as $r) echo "PA {$r->pais} | {$r->status} | {$r->c}".PHP_EOL;
'
