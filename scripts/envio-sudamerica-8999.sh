#!/bin/bash
# Envío a Sudamérica con costo (pedido de Gerson, 1-ene-2027): USD 89.99 en todas las opciones
# de envío activas de Argentina, Chile, Colombia, Perú, Uruguay y Venezuela. Muestra antes/después.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$paises=["AR","CL","CO","PE","UY","VE"];
$q=fn()=>App\Models\ShippingOption::whereIn("country_code",$paises)->orderBy("country_code")->get();
foreach($q() as $o) echo "M| ANTES ".$o->country_code." ".$o->method_name." ".$o->price." ".$o->currency." activo=".($o->is_active?"si":"no").PHP_EOL;
$n=App\Models\ShippingOption::whereIn("country_code",$paises)->where("is_active",true)->update(["price"=>89.99,"currency"=>"USD","updated_at"=>now()]);
echo "M| filas actualizadas=".$n.PHP_EOL;
foreach($q() as $o) echo "M| DESPUES ".$o->country_code." ".$o->method_name." ".$o->price." ".$o->currency." activo=".($o->is_active?"si":"no").PHP_EOL;
Illuminate\Support\Facades\Cache::flush();' 2>&1 | grep '^M|'
