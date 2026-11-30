#!/bin/bash
# Solo lectura: videos del producto AGV Pista GP R Rossi Misano 2019 y su duración.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
foreach (App\Models\Product::where("name","like","%Misano%")->get() as $p) {
  echo $p->id." · ".$p->slug.PHP_EOL;
  foreach ($p->images()->get() as $i) { $r = $i->getAttributes(); echo "   ".json_encode(array_intersect_key($r, array_flip(["type","path","url","video_path","is_primary","poster_path"]))).PHP_EOL; }
}'
for f in $(ls -t storage/app/public/products/videos/ 2>/dev/null | head -40); do
  d=$("$HOME/bin/ffprobe" -v error -show_entries format=duration -of csv=p=0 "storage/app/public/products/videos/$f" 2>/dev/null)
  s=$("$HOME/bin/ffprobe" -v error -select_streams v:0 -show_entries stream=width,height -of csv=p=0 "storage/app/public/products/videos/$f" 2>/dev/null)
  echo "$f · ${d%.*}s · $s"
done | awk -F' · ' '$2+0>=70 && $2+0<=85'
