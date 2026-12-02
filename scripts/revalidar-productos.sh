#!/bin/bash
# Pide a la web que descarte la caché de productos (tras cambios de datos por script).
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='echo (app(App\Services\FrontendRevalidator::class)->revalidate("products") ? "revalidado" : "fallo").PHP_EOL;'
