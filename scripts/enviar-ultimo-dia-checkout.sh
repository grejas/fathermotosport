#!/bin/bash
# Black Week 2026 · ENVÍA el correo de último día desde ventas@ (aprobado por Gerson 29-nov para lun 30 09:00 BO).
# Una sola vez por correo (marca en caché). Solo imprime conteos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || { echo "No existe $APP"; exit 1; }
$PHP artisan ventas:ultimo-dia-checkout --enviar
