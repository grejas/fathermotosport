#!/bin/bash
# SOLO LECTURA: motivo del fallo de envío de la oferta VUELVE (11-dic). Sin datos del cliente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
grep -h "$(date -u +%Y-%m-%d)" storage/logs/laravel*.log 2>/dev/null | grep -i "Oferta de recuperaci" | sed -E "s/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<email>/g" | cut -c1-260 | tail -6
echo "== fin"
