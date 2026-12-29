#!/bin/bash
# SOLO LECTURA: estado de recuperación de FMS-0179 (sin datos personales).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$o=App\Models\Order::where("order_number","FMS-0179")->first();
echo "M| step=".var_export($o->cart_recovery_step,true)." creado=".$o->created_at->timezone("America/La_Paz")." idioma=".$o->idioma()." items=".$o->items()->count().PHP_EOL;
echo "M| wa_err=".$o->whatsapp_recovery_error.PHP_EOL;' 2>&1 | grep -vE "^\s*$" | sed -E "s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g" | head -15 | sed "s/^/M| /"
grep -h "FMS-0179" storage/logs/laravel*.log 2>/dev/null | tail -5 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g; s/\+?[0-9]{9,15}/<num>/g' | cut -c1-250 | sed 's/^/M| L| /'
true
