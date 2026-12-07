#!/bin/bash
# Solo lectura: lista las reglas de upsell activas.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (App\Models\UpsellRule::with(["triggerProduct:id,name","triggerCategory:id,name","offerProduct:id,name","offerCategory:id,name"])->orderBy("priority","desc")->get() as $r) {
  echo ($r->is_active?"ON ":"off")." #".$r->id." p".$r->priority." ".$r->discount_percent."% g=".($r->upsell_group??"-")." | ".($r->triggerProduct->name??("CAT:".($r->triggerCategory->name??"?")))." => ".($r->offerProduct->name??("CAT:".($r->offerCategory->name??"?"))).PHP_EOL;
}
'
