#!/bin/bash
# SOLO LECTURA: errores guardados del WhatsApp de recuperación (sin teléfonos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
foreach(App\Models\Order::whereNotNull("whatsapp_recovery_error")->orderByDesc("updated_at")->take(12)->get() as $o) echo "E| ".$o->order_number." ".$o->updated_at->timezone("America/Sao_Paulo")->format("d/m H:i")." ".mb_substr(preg_replace("/\+?\d{9,}/","<num>",$o->whatsapp_recovery_error),0,200).PHP_EOL;' 2>&1 | tail -15 | sed 's/^/M| /'
grep -h -i 'WhatsApp recuperaci' storage/logs/laravel*.log 2>/dev/null | tail -5 | cut -c1-260 | sed -E 's/\+?[0-9]{9,}/<num>/g; s/^/M| L| /'
true
