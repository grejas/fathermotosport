#!/bin/bash
# SOLO LECTURA: cuándo salieron los WhatsApp de recuperación y por qué no salieron a los pedidos recientes.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$w=app(App\Services\WhatsApp\RecuperacionWhatsapp::class);
foreach(App\Models\Order::whereNotNull("whatsapp_recovery_sent_at")->orderByDesc("whatsapp_recovery_sent_at")->take(18)->get() as $o) echo "H| ".$o->order_number." creado=".$o->created_at->timezone("America/Sao_Paulo")->format("d/m H:i")." wa=".$o->whatsapp_recovery_sent_at->timezone("America/Sao_Paulo")->format("d/m H:i")." pago=".$o->payment_status.PHP_EOL;
foreach(App\Models\Order::with(["address","items","user"])->where("created_at",">=",now()->subDays(3))->where("payment_status","!=","paid")->orderBy("created_at")->get() as $o){ $m=$o->whatsapp_recovery_sent_at?"enviado":($w->motivo($o)??"apto"); echo "R| ".$o->order_number." ".$o->created_at->timezone("America/Sao_Paulo")->format("d/m H:i")." st=".$o->status." pm=".$o->payment_method." att=".($o->attention_reason?"si":"no")." -> ".$m.PHP_EOL; }' 2>&1 | grep -E '^(H|R)\|' | sed 's/^/M| /'
grep -n -i 'whatsapp:recuperar\|recuperaci' storage/logs/laravel*.log 2>/dev/null | tail -5 | cut -c1-200 | sed -E 's/\+?[0-9]{9,}/<num>/g; s/^/M| L| /'
