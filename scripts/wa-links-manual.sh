#!/bin/bash
# Enlaces wa.me con el mensaje ya escrito para que Gerson escriba a mano a los checkouts del 8-9 dic
# (la API de WhatsApp sigue sin permiso de envío). Imprime número y nombre: el log se borra al leerlo.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$cupones = ["FMS-0143"=>"VUELVE5-2RA5J","FMS-0144"=>"VUELVE5-C2Q5R","FMS-0145"=>"VUELVE5-1LTZZ","FMS-0146"=>"VUELVE5-LPQUM","FMS-0147"=>"VUELVE5-7OMN7","FMS-0148"=>"VUELVE5-ZGZPJ","FMS-0142"=>"VUELVE5-TQGNA"];
foreach ($cupones as $n => $cup) {
  $o = App\Models\Order::with(["items.variant.product","address","user"])->where("order_number",$n)->first();
  if (! $o || $o->payment_status === "paid") { echo "$n: pagado o no existe".PHP_EOL; continue; }
  $num = App\Services\WhatsApp\RecuperacionWhatsapp::numero($o->address?->phone, $o->address?->country ?? $o->country);
  if (! $num) { echo "$n: sin número válido".PHP_EOL; continue; }
  $nombre = App\Support\CorreosDeVentas::nombre($o);
  $prod = $o->items->map(fn($i) => mb_strtolower(mb_substr((string)($i->variant?->product?->name ?? ""), 0, 45)))->implode(", ");
  $url = App\Support\CorreosDeVentas::urlRetomar($o, "whatsapp-manual", ["cupon" => $cup]);
  $msg = "Hola".($nombre ? " $nombre" : "").", te escribe el equipo de FatherMotoSport. Vimos que tu pedido $n ($prod) quedó sin completar. ¿Tuviste algún problema con el pago? Te dejamos 5 % de descuento con el código $cup; con este enlace se te carga el carrito con el código ya aplicado: $url . Si prefieres, te ayudamos a terminarlo por aquí.";
  echo "LINK $n | USD ".$o->total." | https://wa.me/$num?text=".rawurlencode($msg).PHP_EOL;
}
'
echo "== fin"
