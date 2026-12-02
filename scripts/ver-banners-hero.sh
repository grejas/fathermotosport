#!/bin/bash
# Solo lectura: banners del hero en la base.
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute="foreach (App\\Models\\Banner::where('position','hero')->orderBy('id')->get() as \$b) echo \$b->id.' | act='.(int)\$b->is_active.' | ord='.\$b->sort_order.' | '.\$b->media_type.' | '.\$b->video_path.' | '.\$b->poster_path.PHP_EOL;"
