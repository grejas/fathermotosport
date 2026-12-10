#!/bin/bash
# Lanza la campaña 12.12 (borrador -> enviando). Los envíos salen por tandas con campanas:enviar (cada minuto),
# desde ventas@, con el tope diario de envíos; lo que no cabe hoy sigue mañana.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/promo1212_go.php <<'PHPEOF'
<?php
$c = App\Models\MailCampaign::where("dedupe_key", "manual:promo-1212-2026")->first();
if (! $c) { echo "NO EXISTE la campaña".PHP_EOL; return; }
if ($c->status !== App\Models\MailCampaign::BORRADOR) { echo "Ya no es borrador: ".$c->status.PHP_EOL; return; }
$c = app(App\Services\CampanaManual::class)->programar($c);
echo "Campaña #".$c->id." · ".$c->status." · destinatarios=".$c->total_count." pendientes=".$c->pending_count.PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/promo1212_go.php";' 2>&1 | head -10
rm -f /tmp/promo1212_go.php
