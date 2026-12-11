#!/bin/bash
# SOLO LECTURA: ¿salió la oferta a FMS-0171? Estado del pedido y cupones VUELVE de hoy. Sin datos del cliente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$o = App\Models\Order::where("order_number", "FMS-0171")->first();
echo "FMS-0171: ".($o ? $o->status."/".$o->payment_status." | ".($o->payment_method ?? "-")." | ".$o->total." | ".($o->address?->country ?? "-") : "no existe").PHP_EOL;
foreach (App\Models\Coupon::where("code", "like", "VUELVE%")->where("created_at", ">=", "2026-12-11 22:00:00")->get() as $c) { echo "cupón ".$c->code." creado ".$c->created_at." vence ".($c->expires_at ?? "-").PHP_EOL; }
'
echo "== Correos de hoy en el log (sin datos personales)"
grep -h "$(date -u +%Y-%m-%d)" storage/logs/laravel*.log 2>/dev/null | grep -iE "FMS-0171|ofrecer|descuento" | sed -E "s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<email>/g" | cut -c1-200 | tail -8
echo "== fin"
