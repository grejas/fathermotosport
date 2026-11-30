#!/bin/bash
# Black Week 2026 · checkouts sin pagar, segunda vuelta · SOLO LECTURA. Solo conteos, sin datos personales.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
use App\Models\Order;
$desde = Carbon\Carbon::parse("2026-11-23 00:00", "America/La_Paz")->utc();
$base = Order::where("created_at", ">=", $desde)->whereNull("upsell_of_order_id")->with("user");
$mail = fn ($o) => strtolower(trim((string) $o->emailDelCliente()));
$pagados = (clone $base)->where("payment_status", "paid")->get();
$sinPagar = (clone $base)->where("payment_status", "!=", "paid")->get();
$ePag = $pagados->map($mail)->filter()->unique();
$eSin = $sinPagar->map($mail)->filter()->unique();
$recuperables = $eSin->diff($ePag);
$internos = $recuperables->filter(fn ($e) => str_contains($e, "fathermotosport") || str_contains($e, "gersonrejas") || str_contains($e, "fathersonimport") || str_contains($e, "example") || str_contains($e, "test"));
echo "== Correos que pagaron: ".$ePag->count()." · correos con checkout sin pagar: ".$eSin->count()." · sin pagar y sin ninguna compra: ".$recuperables->count()." (de ellos internos/prueba: ".$internos->count().")".PHP_EOL;
$r = $sinPagar->filter(fn ($o) => $recuperables->contains($mail($o)) && ! $internos->contains($mail($o)));
echo "== Pedidos de esas personas reales: ".$r->count()." · valor: ".$r->sum("total")." · aviso automático ya enviado: ".$r->whereNotNull("recovery_email_sent_at")->count().PHP_EOL;
foreach ($r->groupBy(fn ($o) => $o->created_at->timezone("America/La_Paz")->format("m-d")) as $d => $g) { echo "   ".$d." · ".$g->count()." pedidos · ".$g->map($mail)->unique()->count()." personas".PHP_EOL; }
echo "== Moneda de los pedidos: ".Order::where("created_at", ">=", $desde)->distinct()->pluck("currency")->implode(", ").PHP_EOL;
'
