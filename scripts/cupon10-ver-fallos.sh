#!/bin/bash
# Muestra el motivo de los envíos fallidos del cupón USD 10 (sin correos de clientes).
APP="/home/u206357267/domains/fathermotosport.com/api"
grep -h "cupon10: fallo envio" "$APP"/storage/logs/laravel*.log 2>/dev/null | tail -6 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g' | cut -c1-400
