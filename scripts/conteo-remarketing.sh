#!/bin/bash
# Solo lectura: cuenta audiencias para el remarketing con cupón (sin datos personales).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$u = App\Models\User::destinatariosDePromociones();
echo "A clientes_fiables: ".$u->count().PHP_EOL;
echo "A por_idioma: ".json_encode($u->groupBy(fn($x)=>$x->locale ?? "null")->map->count()).PHP_EOL;
echo "A por_pais: ".json_encode($u->groupBy(fn($x)=>$x->country ?? "null")->map->count()->sortDesc()->take(8)).PHP_EOL;
$compradores = App\Models\Order::where("payment_status","paid")->get()->map(fn($o)=>mb_strtolower(trim($o->guest_email ?: optional($o->user)->email ?: "")))->filter()->unique();
$pl = App\Models\PopupLead::query();
echo "B popup_total: ".(clone $pl)->count().PHP_EOL;
$plok = (clone $pl)->where("consent",true)->whereNull("unsubscribed_at")->get();
echo "B popup_consent_sin_baja: ".$plok->count()." · con_email: ".$plok->filter(fn($l)=>filled($l->email))->count()." · con_whatsapp: ".$plok->filter(fn($l)=>filled($l->whatsapp))->count().PHP_EOL;
echo "B popup_por_idioma: ".json_encode($plok->groupBy(fn($x)=>$x->locale ?? "null")->map->count()).PHP_EOL;
echo "B popup_ya_compraron: ".$plok->filter(fn($l)=>$compradores->contains(mb_strtolower(trim((string)$l->email))))->count().PHP_EOL;
$ab = App\Models\Order::where("payment_status","!=","paid")->where("created_at",">=",now()->subDays(45))->get()
  ->map(fn($o)=>mb_strtolower(trim($o->guest_email ?: optional($o->user)->email ?: "")))->filter()->unique()
  ->reject(fn($e)=>$compradores->contains($e) || str_ends_with($e,"@fathermotosport.com"));
echo "C pedidos_sin_pagar_45d_emails_unicos (sin compradores): ".$ab->count().PHP_EOL;
echo "Campanas manuales: ".json_encode(App\Models\MailCampaign::where("type",App\Models\MailCampaign::TIPO_MANUAL)->get(["name","status","sent_count","created_at"])->map(fn($c)=>[$c->name,$c->status,$c->sent_count,(string)$c->created_at])).PHP_EOL;
echo "Cupo diario: ".config("marketing.limits.per_day").PHP_EOL;
'
