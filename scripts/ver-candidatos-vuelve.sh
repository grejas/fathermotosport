#!/bin/bash
# SOLO LECTURA: pedidos sin pagar desde el 4-dic que podrían recibir la oferta VUELVE (video + 5 %).
# No crea ni envía nada. Sin nombres, correos ni teléfonos.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$ya = ["FMS-0125","FMS-0140","FMS-0151","FMS-0152","FMS-0161","FMS-0163","FMS-0171"];
$pagados = App\Models\Order::where("payment_status","paid")->get();
foreach (App\Models\Order::with(["address","user","items"])->where("created_at",">=","2026-12-04 04:00:00")->where("payment_status","!=","paid")->orderBy("created_at")->get() as $o) {
  $e = mb_strtolower(trim((string) $o->emailDelCliente()));
  $pagoOtro = $e !== "" && $pagados->contains(fn ($x) => $x->created_at > $o->created_at && mb_strtolower(trim((string) $x->emailDelCliente())) === $e);
  $dup = $e !== "" && App\Models\Order::where("created_at", ">", $o->created_at)->where("created_at",">=","2026-12-04 04:00:00")->get()->contains(fn ($x) => mb_strtolower(trim((string) $x->emailDelCliente())) === $e);
  $motivo = match (true) {
    in_array($o->order_number, $ya) => "ya-ofertado",
    $o->status === "refunded" => "reembolsado",
    filled($o->attention_reason) => "revision",
    $e === "" => "sin-correo",
    App\Support\CorreosDeVentas::esInterno($e) => "interno/prueba",
    App\Support\CorreosDeVentas::dadoDeBaja($e, $o->user) => "baja",
    $pagoOtro => "pago-otro",
    $dup => "tiene-pedido-posterior",
    default => "APTO",
  };
  echo $o->order_number." | ".$o->created_at->timezone("America/La_Paz")->format("m-d H:i")." | ".$o->status."/".$o->payment_status." | ".($o->payment_method ?? "-")." | ".$o->total." | ".($o->address?->country ?? "-")." | ".$o->items->count()." items | ".$motivo.PHP_EOL;
}
'
echo "== fin"
