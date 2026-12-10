#!/bin/bash
# Reporte SOLO LECTURA: estado de la recuperación automática de los pedidos sin pagar
# desde el 6-dic. No crea, cambia ni envía nada. No imprime nombres, correos,
# teléfonos ni direcciones (solo si existen y el país).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$q = App\Models\Order::with(["items.variant.product","address","user"])->where("created_at", ">=", "2026-12-06 00:00:00")->orderBy("created_at");
foreach ($q->get() as $o) {
  $prod = $o->items->map(fn($i) => $i->quantity."x ".mb_substr((string)($i->variant?->product?->name ?? $i->product_name ?? "?"), 0, 28))->implode(" + ");
  echo $o->order_number." | ".$o->created_at->timezone("America/La_Paz")->format("m-d H:i")." | ".$o->status."/".$o->payment_status." | ".($o->payment_method ?? "-")." | ".$o->total." | ".($o->address?->country ?? "-")." | ".$o->idioma()." | email:".($o->emailDelCliente() ? "si" : "no")." tel:".($o->address?->phone ? "si" : "no")." | aviso5m:".($o->recovery_email_sent_at ? $o->recovery_email_sent_at->timezone("America/La_Paz")->format("m-d H:i") : "no")." | paso:".($o->cart_recovery_step ?? 0)." ".($o->cart_recovery_sent_at ? $o->cart_recovery_sent_at->timezone("America/La_Paz")->format("m-d H:i") : "")." | att:".($o->attention_reason ? "si" : "no")." | ".$prod.PHP_EOL;
}
'
echo "== carritos:recuperar --dry-run"
$PHP artisan carritos:recuperar --dry-run 2>&1 | tail -30
echo "== Errores de correo en el log de hoy (sin datos personales)"
grep -h "$(date -u +%Y-%m-%d)" storage/logs/laravel*.log 2>/dev/null | grep -iE "Recuperaci|mail|resend|smtp" | grep -iE "error|fall" | sed -E "s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<email>/g" | cut -c1-220 | tail -15
echo "== fin"
