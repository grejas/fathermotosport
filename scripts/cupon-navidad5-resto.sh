#!/bin/bash
# Envía NAVIDAD5 a los clientes que quedaron fuera por el cupo diario (los ya enviados se saltan solos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
PHP=/opt/alt/php82/usr/bin/php
$PHP artisan clientes:cupon-navidad --cupon=NAVIDAD5 2>&1 | grep -vE "enviado desde" | sed 's/^/M| E| /'
true
