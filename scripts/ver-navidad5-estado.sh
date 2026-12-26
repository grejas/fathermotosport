#!/bin/bash
# SOLO LECTURA: qué pedidos tienen marca de NAVIDAD5 enviado (sin correos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$c=App\Models\Coupon::where("code","NAVIDAD5")->first();
$ords=App\Models\Order::whereIn("order_number",["FMS-0004","FMS-0005","FMS-0012","FMS-0013","FMS-0014","FMS-0015","FMS-0017","FMS-0019","FMS-0020","FMS-0021","FMS-0024","FMS-0025","FMS-0026","FMS-0027"])->get();
foreach($ords as $o){ $e=mb_strtolower(trim((string)$o->emailDelCliente())); echo "M| ".$o->order_number." marcado=".(Illuminate\Support\Facades\Cache::has("cupon-cliente:NAVIDAD5:".sha1($e))?"si":"no").PHP_EOL; }
echo "M| promos_hoy=".app(App\Services\EnvioPromocional::class)->enviadosHoy().PHP_EOL;
echo "M| cache_driver=".config("cache.default").PHP_EOL;' 2>&1 | grep '^M|'
grep -h "optimize:clear\|cache:clear" ~/.bash_history 2>/dev/null | tail -2 | sed 's/^/M| H| /'
true
