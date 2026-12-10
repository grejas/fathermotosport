#!/bin/bash
# Reintenta lo que falló por el tope diario de Resend: devuelve a pendiente los fallidos de la campaña 12.12,
# la reabre y manda los checkouts perdidos que faltan. Correrlo solo cuando la cuota de Resend ya se reinició.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/p1212_t.php <<'PHPEOF'
<?php
use Illuminate\Support\Facades\Mail;
try { Mail::raw("prueba de cuota", fn ($m) => $m->to(config("mail.ventas.address"))->from(config("mail.ventas.address"), "FMS")->subject("Prueba técnica (ignorar)")); echo "CUOTA OK".PHP_EOL; }
catch (Throwable $e) { echo "CUOTA AGOTADA: ".substr($e->getMessage(), 0, 120).PHP_EOL; return; }
$c = App\Models\MailCampaign::where("dedupe_key", "manual:promo-1212-2026")->first();
$n = App\Models\MailCampaignRecipient::where("mail_campaign_id", $c->id)->where("status", "fallido")->update(["status" => "pendiente", "attempts" => 0, "reason" => null]);
$c->update(["status" => "enviando", "finished_at" => null]);
$c->recontar(); $c->refresh();
echo "reabierta: devueltos=$n · ".$c->status." enviados=".$c->sent_count." pend=".$c->pending_count." fallidos=".$c->failed_count.PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/p1212_t.php";' 2>&1 | head -6
rm -f /tmp/p1212_t.php
$PHP artisan carritos:promo-1212 2>&1 | tail -2
