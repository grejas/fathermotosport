#!/bin/bash
# SOLO LECTURA: motivo de los fallos de NAVIDAD5 (sin correos).
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
grep -h "Cupón de Navidad" storage/logs/laravel*.log 2>/dev/null | tail -3 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g' | cut -c1-300 | sed 's/^/M| L| /'
grep -hiE "resend|rate|429|quota|daily" storage/logs/laravel-$(date +%Y-%m-%d).log 2>/dev/null | tail -5 | sed -E 's/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/<correo>/g' | cut -c1-300 | sed 's/^/M| R| /'
/opt/alt/php82/usr/bin/php artisan tinker --execute='
try { Illuminate\Support\Facades\Mail::raw("prueba", fn($m)=>$m->to(config("mail.ventas.address"))->from(config("mail.ventas.address"))->subject("prueba envio")); echo "M| prueba OK".PHP_EOL; } catch (Throwable $e) { echo "M| prueba ERROR ".get_class($e)." ".substr(preg_replace("/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/","<correo>",$e->getMessage()),0,250).PHP_EOL; }' 2>&1 | grep '^M|'
true
