#!/bin/bash
# Invalida la caché de productos de la web (tag "products") sin tocar datos.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='echo "N| REVALIDADO=".(app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "si" : "no");'
echo
