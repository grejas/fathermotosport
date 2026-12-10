#!/bin/bash
# Solo lectura: avance de la campaña 12.12 y checkouts perdidos pendientes (sin correos).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/p1212_estado.php <<'PHPEOF'
<?php
$c = App\Models\MailCampaign::where("dedupe_key", "manual:promo-1212-2026")->first();
if ($c) { $c->recontar(); $c->refresh(); echo "CAMP #".$c->id." ".$c->status." total=".$c->total_count." enviados=".$c->sent_count." pend=".$c->pending_count." fallidos=".$c->failed_count." omitidos=".$c->skipped_count.PHP_EOL; }
echo "enviados_hoy_cupo=".app(App\Services\EnvioPromocional::class)->enviadosHoy().PHP_EOL;
echo "checkouts_promo_enviados=".App\Models\Order::where("cart_recovery_step",4)->count().PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/p1212_estado.php";' 2>&1 | head -8
rm -f /tmp/p1212_estado.php
$PHP artisan carritos:promo-1212 --dry-run 2>&1 | tail -2
