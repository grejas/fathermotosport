#!/bin/bash
# SOLO LECTURA: cuántos clientes pagaron en los últimos 3 meses (para el saludo de Año Nuevo). No imprime correos.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$desde=now()->subMonths(3);
$pedidos=App\Models\Order::with(["user","payments"])->where("payment_status","paid")->where("status","!=","refunded")->get()
  ->filter(fn($o)=>($o->payments->where("status","succeeded")->max("paid_at") ?? $o->payments->max("paid_at") ?? $o->updated_at) >= $desde);
$porCliente=$pedidos->groupBy(fn($o)=>mb_strtolower(trim((string)$o->emailDelCliente())))->reject(fn($g,$e)=>$e==="");
$internos=$porCliente->filter(fn($g,$e)=>App\Support\CorreosDeVentas::esInterno($e))->count();
$baja=$porCliente->filter(fn($g,$e)=>!App\Support\CorreosDeVentas::esInterno($e) && App\Support\CorreosDeVentas::dadoDeBaja($e,$g->first()->user))->count();
echo "M| pedidos pagados ult 3 meses=".$pedidos->count()." clientes=".$porCliente->count()." internos/prueba=".$internos." de_baja=".$baja." saldrian=".($porCliente->count()-$internos-$baja).PHP_EOL;
echo "M| idiomas: ".json_encode($porCliente->map(fn($g)=>$g->first()->idioma())->countBy()).PHP_EOL;
echo "M| sin cuenta (invitados)=".$porCliente->filter(fn($g)=>!$g->first()->user_id)->count().PHP_EOL;
echo "M| pagos con paid_at=".App\Models\Payment::whereNotNull("paid_at")->count()." cupo_dia=".config("marketing.limits.per_day")." enviados_hoy=".app(App\Services\EnvioPromocional::class)->enviadosHoy().PHP_EOL;
' 2>&1 | grep -E '^M\||rror' | head -20
