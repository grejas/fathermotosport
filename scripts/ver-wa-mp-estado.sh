#!/bin/bash
# SOLO LECTURA: estado de credenciales (solo largos), plantillas de WhatsApp y simulación de recuperación.
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
P=/opt/alt/php82/usr/bin/php
$P artisan tinker --execute='
foreach(["whatsapp.token","whatsapp.phone_id","whatsapp.waba_id","whatsapp.manychat.api_key","services.mercadopago.access_token","services.mercadopago.public_key","services.mercadopago.webhook_secret"] as $k) echo "K| $k largo=".strlen((string)config($k)).PHP_EOL;
echo "K| wa_env_pendiente=".(file_exists(getenv("HOME")."/.wa_env")?"si":"no").PHP_EOL;' 2>&1 | grep '^K|' | sed 's/^/M| /'
$P artisan whatsapp:recuperar --simular 2>&1 | tail -15 | sed 's/^/M| W| /'
$P artisan schedule:list 2>&1 | grep -E 'whatsapp|avisar|recordar|carritos' | sed 's/^/M| S| /'
grep -h -i -E 'whatsapp|manychat' storage/logs/laravel*.log 2>/dev/null | tail -6 | cut -c1-220 | sed -E 's/\+?[0-9]{8,}/<num>/g; s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g; s/^/M| L| /'
