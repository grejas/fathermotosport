#!/bin/bash
# SOLO LECTURA: informe agregado de ayer (vs anteayer). Sin datos personales.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
use App\Models\{Visit,Order,PopupLead,User};
$tz="America/La_Paz";
$per=["ayer"=>[now($tz)->subDay()->startOfDay(),now($tz)->subDay()->endOfDay()],"anteayer"=>[now($tz)->subDays(2)->startOfDay(),now($tz)->subDays(2)->endOfDay()]];
$interno=fn($o)=>App\Support\CorreosDeVentas::esInterno((string)$o->emailDelCliente());
foreach($per as $n=>[$a,$b]){
 $v=Visit::whereBetween("created_at",[$a,$b]);
 echo "R|$n visitas=".(clone $v)->count()." visitantes=".(clone $v)->distinct("visitor_id")->count("visitor_id")." nuevos=".(clone $v)->where("new_visitor",1)->count().PHP_EOL;
 echo "R|$n canal ".json_encode((clone $v)->selectRaw("channel,count(*) c,count(distinct visitor_id) u")->groupBy("channel")->orderByDesc("c")->get()->map(fn($r)=>$r->channel.":".$r->c."/".$r->u)).PHP_EOL;
 echo "R|$n fuente ".json_encode((clone $v)->selectRaw("source,count(*) c")->groupBy("source")->orderByDesc("c")->limit(12)->pluck("c","source")).PHP_EOL;
 echo "R|$n pais ".json_encode((clone $v)->selectRaw("country,count(*) c")->groupBy("country")->orderByDesc("c")->limit(10)->pluck("c","country")).PHP_EOL;
 echo "R|$n device ".json_encode((clone $v)->selectRaw("device,count(*) c")->groupBy("device")->pluck("c","device")).PHP_EOL;
 $o=Order::whereBetween("created_at",[$a,$b])->whereNull("upsell_of_order_id")->get()->reject($interno);
 $paid=$o->where("payment_status","paid");
 echo "R|$n pedidos=".$o->count()." pagados=".$paid->count()." ingreso_usd=".round($paid->sum("total"),2)." pendientes=".$o->where("payment_status","!=","paid")->where("status","!=","cancelled")->count()." cancelados=".$o->where("status","cancelled")->count().PHP_EOL;
 echo "R|$n pedidos_fuente ".json_encode($o->groupBy(fn($x)=>($x->utm_source?:"sin_utm")."/".($x->utm_medium?:"-"))->map->count()).PHP_EOL;
 echo "R|$n pedidos_pais ".json_encode($o->groupBy(fn($x)=>$x->country?:"?")->map->count()).PHP_EOL;
 echo "R|$n pedidos_metodo ".json_encode($o->groupBy(fn($x)=>$x->payment_method?:"?")->map->count()).PHP_EOL;
 echo "R|$n pagados_detalle ".json_encode($paid->map(fn($x)=>$x->order_number." ".$x->country." ".$x->total." ".$x->payment_method." ".($x->utm_source?:"sin_utm"))->values()).PHP_EOL;
 $pl=PopupLead::whereBetween("created_at",[$a,$b]);
 echo "R|$n popup_leads=".(clone $pl)->count()." con_whatsapp=".(clone $pl)->whereNotNull("whatsapp")->count()." pais ".json_encode((clone $pl)->selectRaw("country,count(*) c")->groupBy("country")->pluck("c","country")).PHP_EOL;
 echo "R|$n registros=".User::whereBetween("created_at",[$a,$b])->count().PHP_EOL;
}
echo "R| wa_recuperacion_ayer=".Order::whereBetween("whatsapp_recovery_sent_at",[now($tz)->subDay()->startOfDay(),now($tz)->subDay()->endOfDay()])->count()." errores=".Order::whereBetween("updated_at",[now($tz)->subDay()->startOfDay(),now($tz)->subDay()->endOfDay()])->whereNotNull("whatsapp_recovery_error")->count().PHP_EOL;
' 2>&1 | grep -E "^R\|" | sed 's/^/M| /'
true
