#!/bin/bash
# SOLO LECTURA: embudo de los últimos 14 días (hora La Paz) — carritos, pedidos creados, pagados, por método y país, e intentos de pago fallidos.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$tz="America/La_Paz"; $desde=now($tz)->subDays(13)->startOfDay();
$dias=[]; for($d=0;$d<14;$d++){ $k=$desde->copy()->addDays($d)->format("m-d"); $dias[$k]=["carr"=>0,"carr_items"=>0,"ped"=>0,"pag"=>0,"usd"=>0,"pfail"=>0]; }
foreach (App\Models\Cart::where("created_at",">=",$desde)->withCount("items")->get() as $c){ $k=$c->created_at->timezone($tz)->format("m-d"); if(isset($dias[$k])){$dias[$k]["carr"]++; if($c->items_count>0)$dias[$k]["carr_items"]++;} }
foreach (App\Models\Order::where("created_at",">=",$desde)->get() as $o){ $k=$o->created_at->timezone($tz)->format("m-d"); if(!isset($dias[$k])) continue; $dias[$k]["ped"]++; if($o->payment_status==="paid"){$dias[$k]["pag"]++; $dias[$k]["usd"]+= (float)$o->total;} }
foreach (App\Models\Payment::where("created_at",">=",$desde)->get() as $p){ $k=$p->created_at->timezone($tz)->format("m-d"); if(isset($dias[$k]) && !in_array($p->status,["paid","succeeded","approved","completed"])) $dias[$k]["pfail"]++; }
if(false) foreach($dias as $k=>$v) echo "D| ".$k." carritos=".$v["carr"]." con_items=".$v["carr_items"]." pedidos=".$v["ped"]." pagados=".$v["pag"]." usd=".round($v["usd"])." pagos_no_ok=".$v["pfail"].PHP_EOL;

$m = App\Models\Order::where("created_at",">=",now()->subDays(7))->selectRaw("payment_method, payment_status, count(*) n")->groupBy("payment_method","payment_status")->get(); foreach($m as $r) echo "M| 7d ".$r->payment_method." ".$r->payment_status." ".$r->n.PHP_EOL;
foreach (App\Models\Payment::where("created_at",">=",now()->subDays(7))->whereNotIn("status",["paid","succeeded","approved","completed"])->latest()->take(25)->get() as $p) { $g=is_array($p->gateway_response)?$p->gateway_response:json_decode((string)$p->gateway_response,true); echo "P| ".$p->created_at->timezone($tz)->format("d/m H:i")." ".$p->provider." ".$p->status." ".substr(json_encode(array_intersect_key((array)$g,array_flip(["status","status_detail","error","message","code","decline_code","last_payment_error"]))),0,160).PHP_EOL; }
$pais = App\Models\Order::where("created_at",">=",now()->subDays(14))->with("address")->get()->groupBy(fn($o)=>$o->address?->country ?? "?")->map->count(); echo "C| paises 14d: ".json_encode($pais, JSON_UNESCAPED_UNICODE).PHP_EOL;' 2>&1 | grep -E "^[DUMPC]\| |Error|Exception" | sed 's/^/M| /' | cut -c1-300
