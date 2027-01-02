#!/bin/bash
# Reintento del saludo con cupón para quien falló (una vez por cliente: los que ya lo recibieron se saltan).
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
grep -h "Año Nuevo a cliente" storage/logs/laravel*.log 2>/dev/null | tail -3 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g' | cut -c1-300
/opt/alt/php82/usr/bin/php artisan clientes:ano-nuevo --cupon=ANONUEVO5 2>&1 | grep -E "enviado|no se pudo|Clientes:|Cupo" | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g'
