#!/bin/bash
# Reproduce el envío fallido de la promo 12.12 en un pedido y muestra solo el mensaje de la excepción (sin correos).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/diag12.php <<'PHPEOF'
<?php
foreach (['FMS-0056','FMS-0069'] as $n) {
    $o = \App\Models\Order::where('order_number', $n)->first();
    if (! $o) { echo "$n: no existe\n"; continue; }
    $to = $o->emailDelCliente();
    echo "$n: email_vacio=".(trim((string)$to)===''?'si':'no')." formato_ok=".(filter_var($to, FILTER_VALIDATE_EMAIL)?'si':'no')."\n";
    try { \Illuminate\Support\Facades\Mail::to($to)->send(new \App\Mail\CheckoutPerdido1212Mail($o)); echo "$n: ENVIADO\n"; }
    catch (\Throwable $e) { echo "$n: ".preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/', '<email>', substr($e->getMessage(), 0, 350))."\n"; }
}
PHPEOF
$PHP artisan tinker --execute='require "/tmp/diag12.php";' 2>&1 | tail -8
rm -f /tmp/diag12.php
