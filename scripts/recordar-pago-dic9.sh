#!/bin/bash
# Recordatorio de pago desde ventas@ a los dos checkouts perdidos del 8-dic (pedido de Gerson):
#   FMS-0144 (Mercado Pago México): con 48 h más de reserva, igual que el 8-dic.
#   FMS-0143 (tarjeta): solo si Stripe confirma que el pago NO está en curso.
# El comando salta pagados, cancelados y en revisión. No imprime datos del cliente.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1

ST=$($PHP artisan tinker --execute='
$o = App\Models\Order::with("payments")->where("order_number", "FMS-0143")->first();
$p = $o?->payments->where("provider", "stripe")->sortByDesc("id")->first();
if (! $o) { echo "no-existe"; return; }
if (! $p || ! $p->transaction_id) { echo "sin-intent"; return; }
try { echo app(App\Services\Payments\StripeService::class)->confirmPayment($p->transaction_id)["status"] ?? "desconocido"; }
catch (Throwable $e) { echo "error-consulta"; }
' 2>/dev/null | tail -1)
echo "FMS-0143: estado en Stripe = $ST"
case "$ST" in
  requires_payment_method|requires_confirmation|canceled|sin-intent)
    $PHP artisan pedidos:recordar-pago FMS-0143 ;;
  *)
    echo "FMS-0143: no se envía (pago en curso, ya cobrado o estado desconocido)." ;;
esac

$PHP artisan pedidos:recordar-pago FMS-0144 --extender=48
echo "== estado final"
$PHP artisan tinker --execute='foreach (App\Models\Order::whereIn("order_number", ["FMS-0143","FMS-0144"])->get() as $o) echo $o->order_number." | ".$o->status."/".$o->payment_status." | paso:".($o->cart_recovery_step ?? 0)." | vence:".($o->payment_expires_at?->timezone("America/La_Paz")->format("d/m H:i") ?? "-").PHP_EOL;' 2>/dev/null
