#!/bin/bash
# SOLO LECTURA: por qué falló la oferta a 5 pedidos (error del log, sin correos) y estado de esos pedidos.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
grep -h "Oferta de recuperación: falló" storage/logs/laravel*.log 2>/dev/null | tail -12 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g' | cut -c1-400 | sed 's/^/M| L| /'
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (["FMS-0074","FMS-0073","FMS-0072","FMS-0069","FMS-0056"] as $n) { $o=App\Models\Order::where("order_number",$n)->first(); $e=(string)$o?->emailDelCliente();
 echo "P| ".$n." pago=".$o?->payment_status." estado=".$o?->status." pais=".($o?->address?->country ?? "?")." correo_dominio=".(str_contains($e,"@")?substr($e,strpos($e,"@")):"(sin correo)")." largo=".strlen($e).PHP_EOL; }' 2>&1 | grep -E "^P\| |Error" | sed 's/^/M| /'
