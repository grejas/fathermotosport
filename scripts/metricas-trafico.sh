#!/bin/bash
# Solo lectura: totales de visitas (tabla visits) y de pedidos. Sin datos de clientes.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
use App\Models\Visit; use App\Models\Order; use Illuminate\Support\Facades\DB;
$d = "2026-12-11 00:00:00";
$v = Visit::where("created_at", ">=", $d)->where("source", "!=", "prueba-deploy");
echo "N|VISITAS total=".(clone $v)->count()." visitantes=".(clone $v)->whereNotNull("visitor_id")->distinct()->count("visitor_id").PHP_EOL;
foreach ((clone $v)->selectRaw("date(created_at) k, count(*) n")->groupBy("k")->orderBy("k")->get() as $r) echo "N|DIA ".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $v)->selectRaw("channel k, count(*) n")->groupBy("k")->orderByDesc("n")->get() as $r) echo "N|CANAL ".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $v)->selectRaw("channel c, source k, count(*) n")->groupBy("c","k")->orderByDesc("n")->limit(25)->get() as $r) echo "N|FUENTE ".$r->c."/".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $v)->whereNotNull("campaign")->selectRaw("source s, campaign k, count(*) n")->groupBy("s","k")->orderByDesc("n")->limit(20)->get() as $r) echo "N|CAMPANA ".$r->s."/".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $v)->selectRaw("landing_path k, count(*) n")->groupBy("k")->orderByDesc("n")->limit(20)->get() as $r) echo "N|LANDING ".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $v)->selectRaw("country k, count(*) n")->groupBy("k")->orderByDesc("n")->limit(15)->get() as $r) echo "N|PAIS ".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $v)->selectRaw("device k, count(*) n")->groupBy("k")->get() as $r) echo "N|DISP ".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $v)->selectRaw("locale k, count(*) n")->groupBy("k")->get() as $r) echo "N|IDIOMA ".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $v)->whereNotNull("referrer_host")->where("channel","referencia")->selectRaw("referrer_host k, count(*) n")->groupBy("k")->orderByDesc("n")->limit(10)->get() as $r) echo "N|REF ".$r->k." ".$r->n.PHP_EOL;
foreach (["2026-11-11","2026-12-01","2026-12-11"] as $desde) {
  $o = Order::where("created_at", ">=", $desde);
  echo "N|PEDIDOS desde ".$desde." creados=".(clone $o)->count()." pagados=".(clone $o)->where("payment_status","paid")->count()." usd_pagado=".round((clone $o)->where("payment_status","paid")->sum("total"),2).PHP_EOL;
}
$o = Order::where("created_at", ">=", "2026-12-01");
foreach ((clone $o)->selectRaw("payment_status k, count(*) n")->groupBy("k")->get() as $r) echo "N|ESTADO_PAGO ".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $o)->selectRaw("status k, count(*) n")->groupBy("k")->get() as $r) echo "N|ESTADO ".$r->k." ".$r->n.PHP_EOL;
foreach ((clone $o)->selectRaw("payment_method k, payment_status p, count(*) n")->groupBy("k","p")->get() as $r) echo "N|METODO ".$r->k." ".$r->p." ".$r->n.PHP_EOL;
foreach ((clone $o)->selectRaw("country k, count(*) n, sum(case when payment_status=\"paid\" then 1 else 0 end) p")->groupBy("k")->orderByDesc("n")->get() as $r) echo "N|PAISPED ".$r->k." creados=".$r->n." pagados=".$r->p.PHP_EOL;
foreach ((clone $o)->where("payment_status","paid")->get(["total","attribution","created_at"]) as $p) { $a = $p->attribution ?? []; echo "N|PAGADO ".$p->created_at->format("m-d")." usd=".$p->total." origen=".($a["source"] ?? $a["utm_source"] ?? (isset($a["gclid"])?"gclid":(isset($a["fbclid"])?"fbclid":(isset($a["ttclid"])?"ttclid":"directo"))))." canal=".($a["channel"] ?? "-")." camp=".($a["utm_campaign"] ?? "-").PHP_EOL; }
foreach ((clone $o)->where("payment_status","!=","paid")->get(["attribution"]) ->map(fn($p)=>($p->attribution["source"] ?? $p->attribution["utm_source"] ?? "directo"))->countBy() as $k=>$n) echo "N|NOPAGADO_ORIGEN ".$k." ".$n.PHP_EOL;
echo "N|CARRITOS_ABANDONADOS ".(class_exists("App\\Models\\Cart") ? "si" : "no").PHP_EOL;
' 2>&1 | grep -E '^N\||Error|Exception' | head -150
