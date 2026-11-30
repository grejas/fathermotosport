#!/bin/bash
# Black Week 2026 · carritos y checkouts abandonados · SOLO LECTURA.
# No crea, cambia ni envía nada. Imprime solo conteos: ningún correo, nombre ni teléfono.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
use App\Models\Order; use App\Models\Cart; use App\Models\User;
$desde = Carbon\Carbon::parse("2026-11-23 00:00", "America/La_Paz")->utc();
echo "== Hora del servidor (La Paz): ".now("America/La_Paz")->format("Y-m-d H:i").PHP_EOL;
echo "== Pedidos desde 23-nov (La Paz), por estado de pago / estado / método:".PHP_EOL;
foreach (Order::where("created_at", ">=", $desde)->whereNull("upsell_of_order_id")
    ->selectRaw("payment_status, status, COALESCE(payment_method, \"-\") m, count(*) n, sum(total) t")
    ->groupBy("payment_status", "status", "m")->orderBy("payment_status")->get() as $r) {
  echo "   ".$r->payment_status." · ".$r->status." · ".$r->m." · ".$r->n." pedidos · total ".$r->t.PHP_EOL;
}
$noPagados = Order::where("created_at", ">=", $desde)->whereNull("upsell_of_order_id")->where("payment_status", "!=", "paid")->with("user")->get();
$conEmail = $noPagados->filter(fn ($o) => $o->emailDelCliente());
$emails = $conEmail->map(fn ($o) => strtolower($o->emailDelCliente()))->unique();
$pagaronDespues = $emails->filter(fn ($e) => Order::where("created_at", ">=", $desde)->where("payment_status", "paid")
    ->where(fn ($q) => $q->where("guest_email", $e)->orWhere("notification_email", $e)->orWhereHas("user", fn ($u) => $u->where("email", $e))))->count();
echo "== Checkouts sin pagar: ".$noPagados->count()." pedidos · con correo: ".$conEmail->count()." · personas distintas: ".$emails->count()." · de ellas pagaron otro pedido: ".$pagaronDespues.PHP_EOL;
echo "   ya recibieron el aviso automático de pago: ".$noPagados->whereNotNull("recovery_email_sent_at")->count().PHP_EOL;
echo "   valor sin pagar (suma de totales): ".$noPagados->sum("total").PHP_EOL;
$carritos = Cart::where("updated_at", ">=", $desde)->whereHas("items")->get();
$conUsuario = $carritos->whereNotNull("user_id");
$sinPedido = $conUsuario->filter(fn ($c) => ! Order::where("user_id", $c->user_id)->where("created_at", ">=", $c->updated_at->copy()->subDay())->exists());
echo "== Carritos con productos tocados desde 23-nov: ".$carritos->count()." · de usuarios con cuenta: ".$conUsuario->count()." · de ellos sin pedido: ".$sinPedido->count().PHP_EOL;
$contactables = User::whereIn("id", $sinPedido->pluck("user_id"))->whereNull("promo_unsubscribed_at")->whereNull("email_bounced_at")->count();
echo "   usuarios sin baja ni rebote (contactables): ".$contactables.PHP_EOL;
echo "== Pagados desde 23-nov: ".Order::where("created_at", ">=", $desde)->where("payment_status", "paid")->count().PHP_EOL;
'
