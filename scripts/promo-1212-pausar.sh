#!/bin/bash
# Pausa la campaña 12.12 y muestra los motivos de los fallidos (sin correos).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/p1212_p.php <<'PHPEOF'
<?php
$c = App\Models\MailCampaign::where("dedupe_key", "manual:promo-1212-2026")->first();
try { app(App\Services\CampanaManual::class)->pausar($c); echo "PAUSADA".PHP_EOL; } catch (Throwable $e) { echo "no se pudo pausar: ".$e->getMessage().PHP_EOL; }
foreach (App\Models\MailCampaignRecipient::where("mail_campaign_id", $c->id)->whereIn("status", ["fallido"])->get(["reason","attempts"]) as $r) echo "FALLIDO|".$r->reason."|intentos=".$r->attempts.PHP_EOL;
echo "pospuestos con motivo: ".App\Models\MailCampaignRecipient::where("mail_campaign_id", $c->id)->where("status","pendiente")->whereNotNull("reason")->count().PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/p1212_p.php";' 2>&1 | head -10
rm -f /tmp/p1212_p.php
tail -n 400 storage/logs/laravel.log 2>/dev/null | grep -i "promocional" | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g' | tail -4 | cut -c1-260
