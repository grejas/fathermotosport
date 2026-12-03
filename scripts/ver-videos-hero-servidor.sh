#!/bin/bash
# Solo lectura: banners del hero y archivos de video/póster en el disco.
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute="foreach (App\\Models\\Banner::where('position','hero')->orderBy('id')->get() as \$b) echo \$b->id.' | act='.(int)\$b->is_active.' | '.\$b->media_type.' | '.\$b->title.' | v='.\$b->video_path.' | m='.\$b->video_mobile_path.' | p='.\$b->poster_path.' | img='.\$b->image_path.' | '.\$b->link_url.' | upd='.\$b->updated_at.' | cre='.\$b->created_at.PHP_EOL;"
echo "--- archivos"
ls -la --time-style=long-iso storage/app/public/banners/videos storage/app/public/banners/posters storage/app/public/banners 2>/dev/null
echo "--- otros mp4"
find storage/app public -iname "*.mp4" -newermt 2026-09-01 2>/dev/null | grep -v seed-assets | head -40
find / -maxdepth 6 -path /proc -prune -o -iname "*hero*.mp4" -print 2>/dev/null | head
