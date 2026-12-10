#!/bin/bash
# Primero los checkouts perdidos que quedaron por el tope diario; luego devuelve a pendiente los envíos que fallaron
# por el límite de velocidad de Resend y reanuda la campaña 12.12.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan carritos:promo-1212 2>&1 | tail -3
cat > /tmp/p1212_r.php <<'PHPEOF'
<?php
$c = App\Models\MailCampaign::where("dedupe_key", "manual:promo-1212-2026")->first();
$n = App\Models\MailCampaignRecipient::where("mail_campaign_id", $c->id)->where("status", "fallido")->update(["status" => "pendiente", "attempts" => 0, "reason" => null]);
echo "fallidos devueltos a pendiente: $n".PHP_EOL;
try { app(App\Services\CampanaManual::class)->reanudar($c); echo "REANUDADA".PHP_EOL; } catch (Throwable $e) { echo "no se pudo reanudar: ".$e->getMessage().PHP_EOL; }
$c->recontar(); $c->refresh();
echo "CAMP ".$c->status." total=".$c->total_count." enviados=".$c->sent_count." pend=".$c->pending_count." fallidos=".$c->failed_count.PHP_EOL;
echo "cupo_hoy=".app(App\Services\EnvioPromocional::class)->enviadosHoy().PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/p1212_r.php";' 2>&1 | head -8
rm -f /tmp/p1212_r.php
