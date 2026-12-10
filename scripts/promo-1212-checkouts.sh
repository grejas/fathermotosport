#!/bin/bash
# Promo 12.12 a los checkouts perdidos que no están en la campaña general. Primero cuenta (dry-run) y manda
# UNA prueba (con un carrito perdido real) a ventas@. No envía a clientes: eso lo hace promo-1212-checkouts-enviar.sh.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
[ -f app/Console/Commands/PromoCheckoutsPerdidos1212.php ] || { echo "ABORTO: falta el comando."; exit 1; }
$PHP artisan carritos:promo-1212 --dry-run 2>&1 | tail -5
cat > /tmp/p1212_test.php <<'PHPEOF'
<?php
$o = App\Models\Order::where("status","cancelled")->where("payment_status","!=","paid")->whereHas("items")->latest()->first();
if (! $o) { echo "Sin pedido de prueba".PHP_EOL; return; }
Illuminate\Support\Facades\Mail::to(config("mail.ventas.address"))->send(new App\Mail\CheckoutPerdido1212Mail($o));
echo "Prueba enviada a ".config("mail.ventas.address")." (pedido ".$o->order_number.")".PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/p1212_test.php";' 2>&1 | tail -3
rm -f /tmp/p1212_test.php
