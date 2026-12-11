#!/bin/bash
# SOLO LECTURA: contenido (payload) de la campaña #10 del 12.12 y límites de envío. Sin correos.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$c = App\Models\MailCampaign::find(10);
echo "P| ".json_encode($c->payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
echo "P| creada ".$c->created_at." fin ".$c->finished_at.PHP_EOL;
echo "L| per_day ".config("marketing.limits.per_day")." · enviados hoy ".app(App\Services\EnvioPromocional::class)->enviadosHoy().PHP_EOL;
echo "L| recipients por dia: ".json_encode(App\Models\MailCampaignRecipient::where("mail_campaign_id",10)->whereNotNull("sent_at")->selectRaw("DATE(sent_at) d, count(*) n")->groupBy("d")->pluck("n","d")).PHP_EOL;' 2>&1 | grep -E "^[PL]\| |Error|Exception" | cut -c1-6000
