#!/bin/bash
# SOLO LECTURA: cuántos clientes compraron artículos de más de 100 USD, estado del cupón NAVIDAD20 y cupo de correos.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$c=App\Models\Coupon::where("code","NAVIDAD20")->first();
echo "M| cupon: ".($c? "tipo=".$c->type." valor=".$c->value." min=".$c->minimum_amount." min_item=".$c->min_item_price." activo=".(int)$c->is_active." fin=".optional($c->end_date)->timezone("America/La_Paz")." expira=".optional($c->expires_at)->timezone("America/La_Paz")." usos=".$c->used_count."/".($c->max_uses??"-")." user=".($c->user_id??"general") : "no existe").PHP_EOL;
$pagados=App\Models\Order::with(["items","user","address"])->where("payment_status","paid")->get();
$porItem=$pagados->filter(fn($o)=>$o->items->contains(fn($i)=>(float)$i->unit_price>100));
$porTotal=$pagados->filter(fn($o)=>(float)$o->total>100);
$mails=fn($col)=>$col->map(fn($o)=>mb_strtolower((string)$o->emailDelCliente()))->filter()->reject(fn($e)=>App\Support\CorreosDeVentas::esInterno($e))->unique();
echo "M| pedidos pagados=".$pagados->count()." | con articulo>100: pedidos=".$porItem->count()." clientes=".$mails($porItem)->count()." | total>100: clientes=".$mails($porTotal)->count().PHP_EOL;
$baja=$mails($porItem)->filter(fn($e)=>App\Support\CorreosDeVentas::dadoDeBaja($e,null))->count();
echo "M| dados de baja entre ellos=".$baja.PHP_EOL;
echo "M| paises: ".json_encode($porItem->groupBy(fn($o)=>$o->address?->country ?? $o->country)->map->count()).PHP_EOL;
echo "M| idiomas: ".json_encode($porItem->groupBy(fn($o)=>$o->locale ?? "es")->map->count()).PHP_EOL;
echo "M| promos hoy (La Paz)=".app(App\Services\EnvioPromocional::class)->enviadosHoy()." manana=".Cache::get("promos:enviados:2026-12-12",0).PHP_EOL;
foreach(App\Models\MailCampaign::orderByDesc("id")->take(3)->get() as $m) echo "M| campana #".$m->id." ".$m->name." estado=".$m->status." prog=".optional($m->scheduled_at)->toDateTimeString().PHP_EOL;' 2>&1 | grep '^M|'
