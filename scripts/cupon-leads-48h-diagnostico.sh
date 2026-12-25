#!/bin/bash
# Solo lectura: por qué fallaron 80 envíos del cupón a leads (sin datos de clientes).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
cd "$APP" || exit 1
L=storage/logs/laravel.log
echo "N| fallos_en_log=$(grep -c 'Cupón leads 48h: falló' $L)"
grep -a "Cupón leads 48h: falló" $L | grep -o '"error":"[^"]*"' | sort | uniq -c | sed 's/^/N| /'
grep -a -i "resend\|rate limit\|daily\|quota\|429" $L | tail -3 | cut -c1-260 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g; s/^/N| /'
