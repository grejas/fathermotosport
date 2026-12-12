#!/bin/bash
# ManyChat (API, con la clave del .env): prepara la automatización ROSSI de Instagram.
# Lista cuenta, flujos, campos y etiquetas; crea la etiqueta ig_rossi y los campos producto_nombre,
# producto_url y wa_link si faltan. No crea disparadores (la API no lo permite). No imprime la clave ni contactos.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
# La clave llega del secret MANYCHAT_API_KEY en ~/.wa_env (solo scripts wa-*); se usa en memoria y se borra.
MC_KEY=""
[ -f ~/.wa_env ] && MC_KEY=$(grep "^MANYCHAT_API_KEY=" ~/.wa_env | cut -d= -f2-)
rm -f ~/.wa_env
export MC_KEY
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$k = (string) (getenv("MC_KEY") ?: config("whatsapp.manychat.api_key"));
if ($k === "") { echo "M| sin clave de ManyChat".PHP_EOL; return; }
$h = fn () => Illuminate\Support\Facades\Http::withToken($k)->baseUrl("https://api.manychat.com")->acceptJson()->timeout(20);
$get = function ($u) use ($h) { $r = $h()->get($u); return [$r->status(), $r->json()]; };
[$s, $j] = $get("/fb/page/getInfo"); echo "M| cuenta ($s): ".json_encode(array_intersect_key((array) ($j["data"] ?? $j), array_flip(["name","category","is_pro","timezone"])), JSON_UNESCAPED_UNICODE).PHP_EOL;
[$s, $j] = $get("/fb/page/getFlows"); echo "M| flujos ($s): ".collect($j["data"]["flows"] ?? [])->pluck("name")->implode(" | ").PHP_EOL;
[$s, $j] = $get("/fb/page/getGrowthTools"); echo "M| growth tools ($s): ".collect($j["data"] ?? [])->map(fn ($g) => ($g["name"] ?? "?")."/".($g["type"] ?? "?"))->implode(" | ").PHP_EOL;
[$s, $j] = $get("/fb/page/getCustomFields"); $campos = collect($j["data"] ?? [])->pluck("name")->all(); echo "M| campos ($s): ".implode(", ", $campos).PHP_EOL;
foreach (["producto_nombre" => "Producto del reel/comentario", "producto_url" => "Página del producto o catálogo", "wa_link" => "WhatsApp con el producto escrito"] as $n => $d) {
  if (in_array($n, $campos, true)) { echo "M| campo $n: ya existe".PHP_EOL; continue; }
  $r = $h()->post("/fb/page/createCustomField", ["caption" => $n, "type" => "text", "description" => $d]);
  echo "M| campo $n: creado (".$r->status()." ".($r->json("status") ?? "").")".PHP_EOL;
}
[$s, $j] = $get("/fb/page/getTags"); $tags = collect($j["data"] ?? [])->pluck("name")->all(); echo "M| etiquetas ($s): ".implode(", ", $tags).PHP_EOL;
if (! in_array("ig_rossi", $tags, true)) { $r = $h()->post("/fb/page/createTag", ["name" => "ig_rossi"]); echo "M| etiqueta ig_rossi: creada (".$r->status()." ".($r->json("status") ?? "").")".PHP_EOL; } else { echo "M| etiqueta ig_rossi: ya existe".PHP_EOL; }
'
echo "== fin"
