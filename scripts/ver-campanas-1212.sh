#!/bin/bash
# SOLO LECTURA: campañas de correo recientes, cupones de 12.12/NAVIDAD y tamaño de la audiencia. Sin correos.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach (App\Models\MailCampaign::orderByDesc("id")->limit(8)->get() as $c) { $p=$c->payload??[]; echo "C| #".$c->id." ".$c->type." | ".$c->name." | ".$c->status." | prog ".($c->scheduled_at?->setTimezone("America/La_Paz")??"-")." | total ".$c->total_count." env ".$c->sent_count." pend ".$c->pending_count." fall ".$c->failed_count." omit ".$c->skipped_count." | cupon ".($p["coupon_code"]??$p["cupon"]??"-")." | asunto ".mb_substr((string)($p["subject"]??$p["asunto"]??""),0,70).PHP_EOL; }
foreach (App\Models\Coupon::where(fn($q)=>$q->where("code","like","%12%")->orWhere("code","like","NAVIDAD%"))->orderByDesc("id")->limit(8)->get() as $k) echo "K| ".$k->code." ".$k->type." ".$k->value." min ".$k->minimum_amount." | ".$k->start_date." -> ".($k->expires_at??$k->end_date)." | activo ".($k->is_active?1:0)." | usos ".$k->used_count.PHP_EOL;
$s = app(App\Services\CampanaManual::class);
try { echo "A| popup consentidos: ".$s->destinatariosPopup()->count().PHP_EOL; } catch (Throwable $e) { echo "A| popup err ".$e->getMessage().PHP_EOL; }
echo "A| usuarios con correo verificado: ".App\Models\User::whereNotNull("email_verified_at")->count()." · usuarios totales: ".App\Models\User::count().PHP_EOL;
echo "A| cupo hoy (EnvioPromocional): ".json_encode(method_exists(App\Services\EnvioPromocional::class,"restantesHoy") ? app(App\Services\EnvioPromocional::class)->restantesHoy() : "n/d").PHP_EOL;'
