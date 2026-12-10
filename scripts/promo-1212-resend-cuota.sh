#!/bin/bash
# Solo lectura: cabeceras de cuota/límite de Resend (no imprime la clave ni datos).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
cd "$APP" || exit 1
KEY=$(grep -E '^RESEND_API_KEY=' .env | head -1 | cut -d= -f2- | tr -d '"' | tr -d "'")
[ -n "$KEY" ] || { echo "sin clave"; exit 1; }
curl -s -D - -o /dev/null https://api.resend.com/domains -H "Authorization: Bearer $KEY" | grep -iE "^(HTTP|x-resend|ratelimit|retry-after)" | tr -d '\r'
