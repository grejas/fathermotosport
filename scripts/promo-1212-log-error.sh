#!/bin/bash
# Lee los últimos errores de envío de la promo 12.12 (solo mensajes de excepción, sin datos de clientes).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
cd "$APP" || exit 1
F=$(ls -t storage/logs/*.log 2>/dev/null | head -3 | tr "\n" " ")
grep -h "Promo 12.12" $F | tail -6 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<email>/g' | cut -c1-400
echo "--- ultimos ERROR"
grep -h "\.ERROR" $F | tail -5 | sed -E "s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<email>/g" | cut -c1-400
