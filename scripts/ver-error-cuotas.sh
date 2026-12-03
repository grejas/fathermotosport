#!/bin/bash
# Muestra solo el mensaje y el lugar del último error de PHP (sin datos de clientes).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
L=$(ls -t storage/logs/laravel*.log | head -1)
grep -n "production.ERROR" "$L" | tail -3 | cut -c1-400
N=$(grep -n "production.ERROR" "$L" | tail -1 | cut -d: -f1)
sed -n "$((N+1)),$((N+8))p" "$L" | cut -c1-250
