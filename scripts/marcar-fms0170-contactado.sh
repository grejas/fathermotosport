#!/bin/bash
# FMS-0170 ya fue contactada a mano por WhatsApp el 11-dic: se marca para que la recuperación automática no le escriba de nuevo.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$o=App\Models\Order::where("order_number","FMS-0170")->first();
if(!$o){ echo "M| no existe".PHP_EOL; return; }
if(!$o->whatsapp_recovery_sent_at){ $o->forceFill(["whatsapp_recovery_sent_at"=>now(),"whatsapp_recovery_error"=>"contactado a mano 11-dic"])->saveQuietly(); }
echo "M| FMS-0170 marcado: ".($o->fresh()->whatsapp_recovery_sent_at?"si":"no").PHP_EOL;' 2>&1 | grep '^M|'
