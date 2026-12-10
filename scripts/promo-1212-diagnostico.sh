#!/bin/bash
# Solo lectura: categorías/productos de hoodies, guantes y repuestos Pista GP R, y tamaños de audiencia (sin imprimir correos).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/promo1212_diag.php <<'PHPEOF'
<?php
use Illuminate\Support\Facades\DB;
use App\Models\{Product,Category,User,PopupLead,Order,StockAlert,Favorite};
foreach (Category::orderBy("id")->get(["id","slug","parent_id"]) as $c) echo "C|".$c->id."|".$c->slug."|p=".$c->parent_id."|n=".Product::where("category_id",$c->id)->count().PHP_EOL;
$pats = ["hoodie","sudadera","guante","repuesto","pista gp","pista-gp","visera","visor"];
foreach (Product::where("is_active",true)->get(["id","slug","name","category_id","price","sale_price","sale_ends_at"]) as $p) {
  $s = mb_strtolower($p->slug." ".$p->name);
  foreach (["hoodie","sudadera","guante","repuest"] as $k) if (str_contains($s,$k)) { echo "P|$k|".$p->id."|".$p->slug."|cat=".$p->category_id."|".$p->price."|sale=".($p->sale_price??"-")."|".$p->sale_ends_at.PHP_EOL; break; }
}
echo "--- Pista GP R que no son cascos (cat != 1)".PHP_EOL;
foreach (Product::where("is_active",true)->where("category_id","!=",1)->where(fn($q)=>$q->where("slug","like","%pista-gp%")->orWhere("name","like","%Pista GP%"))->get(["id","slug","category_id","price"]) as $p) echo "G|".$p->id."|".$p->slug."|cat=".$p->category_id."|".$p->price.PHP_EOL;
echo "--- AUDIENCIA".PHP_EOL;
echo "A|users_promos=".User::destinatariosDePromociones()->count().PHP_EOL;
echo "A|users_cliente=".User::whereHas("role",fn($q)=>$q->where("slug","cliente"))->count().PHP_EOL;
$pagaron = Order::query()->paid()->get(["user_id","guest_email","notification_email"]);
$ids = $pagaron->pluck("user_id")->filter()->unique();
$mails = $pagaron->flatMap(fn($o)=>[$o->guest_email,$o->notification_email])->filter()->map(fn($e)=>mb_strtolower(trim($e)))->unique();
echo "A|pagaron_users=".$ids->count()." pagaron_correos=".$mails->count().PHP_EOL;
$dest = User::destinatariosDePromociones();
echo "A|users_promos_sin_pago=".$dest->reject(fn($u)=>$ids->contains($u->id)||$mails->contains(mb_strtolower($u->email)))->count().PHP_EOL;
$pop = PopupLead::where("consent",true)->whereNull("unsubscribed_at")->whereNotNull("email")->get();
echo "A|popup_total=".PopupLead::count()." popup_consent_vigente=".$pop->count()." popup_sin_cuenta=".$pop->filter(fn($l)=>!User::whereRaw("LOWER(email)=?",[mb_strtolower($l->email)])->exists())->count()." popup_ya_pagaron=".$pop->filter(fn($l)=>$mails->contains(mb_strtolower($l->email)))->count().PHP_EOL;
$ab = Order::where("payment_status","!=","paid")->where("status","cancelled")->get(["user_id","guest_email","notification_email","created_at"]);
echo "A|checkouts_perdidos_pedidos=".$ab->count().PHP_EOL;
$ab30 = Order::where("payment_status","!=","paid")->where("status","cancelled")->where("created_at",">=",now()->subDays(45))->count();
echo "A|checkouts_perdidos_45d=".$ab30.PHP_EOL;
echo "A|stock_alerts=".StockAlert::count()." favoritos_users=".Favorite::distinct("user_id")->count("user_id").PHP_EOL;
echo "A|unsub_tabla=".DB::table("mail_unsubscribes")->count().PHP_EOL;
foreach (App\Models\MailCampaign::latest()->take(5)->get(["id","type","name","status","total_count","sent_count","created_at"]) as $m) echo "M|".$m->id."|".$m->type."|".$m->name."|".$m->status."|tot=".$m->total_count."|env=".$m->sent_count."|".$m->created_at.PHP_EOL;
echo "cupo_dia=".config("marketing.limits.per_day").PHP_EOL;
PHPEOF
$PHP artisan tinker --execute='require "/tmp/promo1212_diag.php";' 2>&1 | head -150
rm -f /tmp/promo1212_diag.php
