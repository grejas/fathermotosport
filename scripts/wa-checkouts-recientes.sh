#!/bin/bash
# SOLO LECTURA: checkouts de las últimas 3 h, estado de su WhatsApp de recuperación, plantilla y
# simulación. No envía nada. Sin nombres, correos, teléfonos ni direcciones.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
PHP="/opt/alt/php82/usr/bin/php"
$PHP artisan tinker --execute='
$wa = app(App\Services\WhatsApp\RecuperacionWhatsapp::class);
foreach (App\Models\Order::with(["items.variant.product","address","user"])->where("created_at", ">=", now()->subHours(3))->orderBy("created_at")->get() as $o) {
  $prod = $o->items->map(fn($i) => $i->quantity."x ".mb_substr((string)($i->variant?->product?->name ?? "?"), 0, 34))->implode(" + ");
  echo $o->order_number." | ".$o->created_at->timezone("America/La_Paz")->format("m-d H:i")." | ".$o->status."/".$o->payment_status." | ".($o->payment_method ?? "-")." | USD ".$o->total." | ".($o->address?->country ?? $o->country ?? "-")." | tel:".($o->address?->phone ? "si" : "no")." | wa:".($o->whatsapp_recovery_sent_at ? $o->whatsapp_recovery_sent_at->timezone("America/La_Paz")->format("H:i")." ".mb_substr((string)$o->whatsapp_recovery_error,0,70) : "no")." | motivo:".($wa->motivo($o) ?? "ok")." | ".$prod.PHP_EOL;
}
'
$PHP artisan whatsapp:recuperar --plantillas 2>&1 | tail -4
$PHP artisan whatsapp:recuperar --simular 2>&1 | tail -6
echo "== Últimos errores de WhatsApp en el log (sin números)"
grep -h "$(date -u +%Y-%m-%d)" storage/logs/laravel*.log 2>/dev/null | grep -i whatsapp | sed -E "s/[0-9]{8,}/<num>/g" | cut -c1-220 | tail -5
echo "== fin"
