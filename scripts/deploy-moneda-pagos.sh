#!/bin/bash
# Migración aditiva: payments.currency de enum a texto (EUR, MXN). Y lista los pedidos de prueba de cuotas.
set -u
COMMIT="fae10a9457a135d1cdf24829c1e6c51133a4d6df"
F="database/migrations/2026_12_03_200001_widen_payments_currency.php"
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"; cd "$APP" || exit 1
[ -e "$F" ] && { echo "ABORTO: la migración ya existe"; exit 1; }
curl -fsSL "https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/fathermotosport-api/$F" -o "$F" && $PHP -l "$F" >/dev/null || { rm -f "$F"; echo FALLO; exit 1; }
$PHP artisan migrate --force --path="$F" 2>&1 | tail -2
$PHP artisan tinker --execute 'echo "columna: ".collect(DB::select("SHOW COLUMNS FROM payments LIKE \"currency\""))->first()->Type."\n";
foreach (App\Models\Order::where("guest_email","ventas@fathermotosport.com")->where("created_at",">=",now()->subHours(3))->orderBy("created_at")->get() as $o) echo $o->order_number." ".$o->status."/".$o->payment_status."\n";'
echo "OK moneda pagos"
