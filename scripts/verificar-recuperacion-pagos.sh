#!/bin/bash
# SOLO LECTURA: confirma el despliegue de la recuperación de pagos. No envía ni cambia nada.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
echo "V| md5 FichaOxxo: $(md5sum app/Support/FichaOxxo.php 2>/dev/null | cut -c1-8) · cancel: $(grep -c FichaOxxo app/Console/Commands/CancelAbandonedOrders.php)"
$PHP artisan list pagos 2>&1 | grep recordar | sed 's/^/V| /'
$PHP artisan schedule:list 2>/dev/null | grep -E "recordar-pendientes|cancel-abandoned" | sed 's/  */ /g;s/^/V| /'
$PHP artisan tinker --execute='foreach(App\Models\Order::whereIn("order_number",["FMS-0126","FMS-0127","FMS-0128","FMS-0135","FMS-0136"])->get() as $o) echo "V| ".$o->order_number." paso ".$o->cart_recovery_step." ".$o->status."/".$o->payment_status.PHP_EOL;'
$PHP artisan pagos:recordar-pendientes --dry-run 2>&1 | sed 's/^/V| /' | tail -15
$PHP artisan orders:cancel-abandoned --minutes=30 2>&1 | sed 's/^/V| /' | tail -8
echo "V| API $(curl -s -o /dev/null -w '%{http_code}' https://api.fathermotosport.com/api/v1/reviews?page=1)"
