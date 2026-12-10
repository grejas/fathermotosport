#!/bin/bash
# SOLO LECTURA: contacto y detalle de UN pedido sin pagar (FMS-0160), para que Gerson le
# escriba a mano por WhatsApp. No crea, cambia ni envía nada. Imprime lo mínimo:
# nombre de pila, teléfono, país, productos, total y si ya recibió recordatorios.
# Borrar los logs de la corrida después de leerlos (regla de la tienda).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$o = App\Models\Order::with(["items.variant.product","address"])->where("order_number","FMS-0160")->first();
if (! $o) { echo "No existe FMS-0160".PHP_EOL; return; }
$nombre = trim(explode(" ", trim((string) $o->address?->full_name))[0] ?? "");
echo "PEDIDO ".$o->order_number." | ".$o->created_at->timezone("America/La_Paz")->format("Y-m-d H:i")." BO | ".$o->status."/".$o->payment_status." | ".$o->payment_method." | total USD ".$o->total.PHP_EOL;
echo "NOMBRE ".$nombre." | TEL ".($o->address?->phone ?? "-")." | PAIS ".($o->address?->country ?? "-")." | ".($o->address?->city ?? "-")." | idioma ".$o->idioma().PHP_EOL;
foreach ($o->items as $i) { echo "ITEM ".$i->quantity."x ".($i->variant?->product?->name ?? "?")." | talla ".($i->size ?? "-")." | color ".($i->color ?? "-")." | visor ".($i->visor_color ?? "-")." | USD ".$i->unit_price." | slug ".($i->variant?->product?->slug ?? "-").PHP_EOL; }
echo "CUPON ".($o->coupon_code ?? "-")." | descuento ".($o->discount ?? 0)." | envio ".($o->shipping_cost ?? "-").PHP_EOL;
echo "RECORDATORIOS aviso5m:".($o->recovery_email_sent_at ? $o->recovery_email_sent_at->timezone("America/La_Paz")->format("m-d H:i") : "no")." paso:".($o->cart_recovery_step ?? 0)." ".($o->cart_recovery_sent_at ? $o->cart_recovery_sent_at->timezone("America/La_Paz")->format("m-d H:i") : "").PHP_EOL;
'
