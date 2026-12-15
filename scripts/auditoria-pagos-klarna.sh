#!/bin/bash
# SOLO LECTURA: mensaje completo del último rechazo de Stripe por moneda (sin datos de clientes).
APP="/home/u206357267/domains/fathermotosport.com/api"
cd "$APP" || exit 1
F=$(ls -t storage/logs/*.log | head -2 | tr "\n" " ")
grep -h "currency provided" $F | tail -1 | sed -E 's/"order":"[^"]*"//; s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<email>/g' | cut -c1-900
echo "N| intentos con ese error (log actual):" $(grep -h "currency provided" $F | wc -l)
