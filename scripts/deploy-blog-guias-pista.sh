#!/bin/bash
# Blog con traducciones escritas a mano (posts.translations) + 3 guías de repuestos
# AGV Pista GP R en es/en/pt. Solo pisa archivos si el servidor tiene la versión de main.
set -u
COMMIT="0cf09cfa15b197ad8f6314e2f869a86ab178e078"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT"
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
declare -A BASE=(
  ["app/Models/Post.php"]="a2205294e661c44a50835643f2e86d5b"
  ["app/Http/Resources/PostResource.php"]="37dd33e7471c05110b528d5556b77459"
)
for f in "${!BASE[@]}"; do
  actual=$(md5sum "$f" | cut -d' ' -f1)
  [ "$actual" = "${BASE[$f]}" ] || { echo "ABORTO: $f no coincide con lo desplegado. No se tocó nada."; exit 1; }
done
restaurar() { for g in "${!BASE[@]}"; do [ -e "$g.bak-blog" ] && cp "$g.bak-blog" "$g"; done; }
MIG=database/migrations/2026_12_07_100001_add_translations_to_posts.php
curl -fsSL "$RAW/fathermotosport-api/$MIG" -o "$MIG" || { echo "FALLO descarga migración"; exit 1; }
for f in "${!BASE[@]}"; do
  cp "$f" "$f.bak-blog"
  curl -fsSL "$RAW/fathermotosport-api/$f" -o "$f.tmp" && mv "$f.tmp" "$f" || { echo "FALLO descarga $f; restaurando"; restaurar; exit 1; }
  $PHP -l "$f" >/dev/null || { echo "ERROR de sintaxis en $f; restaurando"; restaurar; exit 1; }
done
$PHP artisan migrate --force || { echo "FALLO migración; restaurando"; restaurar; exit 1; }
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null

curl -fsSL "$RAW/scripts/data/guias-pista-gp-r-2026-12-07.json" -o storage/app/guias-pista.json || { echo "FALLO descarga guías"; exit 1; }
$PHP artisan tinker --execute='
$guias = json_decode(file_get_contents(storage_path("app/guias-pista.json")), true);
$autor = App\Models\Post::query()->orderBy("created_at")->value("author_id");
foreach ($guias as $i => $g) {
    $post = App\Models\Post::withTrashed()->where("slug", $g["slug"])->first() ?? new App\Models\Post(["slug" => $g["slug"]]);
    $post->fill([
        "title" => $g["title"], "excerpt" => $g["excerpt"], "content" => $g["content"],
        "translations" => $g["translations"], "cover_image" => $g["cover_image"],
        "status" => "published",
    ]);
    $post->author_id = $post->author_id ?: $autor;
    $post->published_at = $post->published_at ?: now()->subMinutes(10 - $i);
    $post->save();
    echo "guía: ".$post->slug." | en: ".($post->tieneTraduccion("en") ? "sí" : "no").PHP_EOL;
}
'
rm -f storage/app/guias-pista.json
for f in "${!BASE[@]}"; do rm -f "$f.bak-blog"; done
echo "API en inglés: $(curl -s 'https://api.fathermotosport.com/api/v1/posts/como-cambiar-el-aleron-del-agv-pista-gp-r?locale=en' -H 'Accept: application/json' | head -c 160)"
echo "OK deploy blog"
