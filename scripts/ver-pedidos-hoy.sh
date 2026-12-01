#!/bin/bash
# Solo lectura: pedidos del lun 30-nov (hora La Paz) por estado y método, y fallos de pago. Sin datos personales.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
use App\Models\Order;
$d = Carbon\Carbon::parse("2026-11-30 00:00", "America/La_Paz")->utc();
$q = Order::where("created_at", ">=", $d)->whereNull("upsell_of_order_id");
echo "== Pedidos creados hoy: ".(clone $q)->count().PHP_EOL;
foreach ((clone $q)->selectRaw("payment_status, status, COALESCE(payment_method, \"-\") m, count(*) n, sum(total) t, sum(payment_failed_at is not null) f")->groupBy("payment_status","status","m")->get() as $r)
  echo "   ".$r->payment_status." · ".$r->status." · ".$r->m." · ".$r->n." pedidos · total ".$r->t." · con pago rechazado: ".$r->f.PHP_EOL;
echo "== Pagos stripe hoy por estado:".PHP_EOL;
foreach (App\Models\Payment::where("created_at", ">=", $d)->selectRaw("provider, status, count(*) n")->groupBy("provider","status")->get() as $r)
  echo "   ".$r->provider." · ".$r->status." · ".$r->n.PHP_EOL;
'
grep -h "Stripe\|stripe\|payment" storage/logs/laravel-2026-11-30.log storage/logs/laravel.log 2>/dev/null | grep -i "error\|fail\|declin" | sed -E "s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+//g" | cut -c1-200 | tail -15
