#!/bin/bash
# Estado de las plantillas NAVIDAD20 (crea solo las que falten) y simulación. No envía mensajes.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
PHP="/opt/alt/php82/usr/bin/php"
$PHP artisan whatsapp:campana navidad20 --plantillas
$PHP artisan whatsapp:campana navidad20 --simular --limite=1000
echo "OK estado"
