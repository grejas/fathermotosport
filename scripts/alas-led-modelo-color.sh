#!/bin/bash
# ALAS LED: opciones "Modelo - Color" con su foto. Renombra las 6 antiguas a "Alas de dragón largas - X" (y sus fotos),
# agrega "Alas de dragón con cadena - Azul claro" y publica las 7 fotos de dragón con cadena antes de la del proyector.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
for c in amarillo verde blanco azul-claro azul rosado naranja; do
  S="staging-alas-dragon-cadena-$c.jpg"
  D="storage/app/public/products/alas-de-dragon-con-cadena-$c.jpg"
  curl -fsSL "https://api.fathermotosport.com/$S" -o "$D.tmp" || { echo "ABORTO: no se pudo bajar $S"; rm -f "$D.tmp"; exit 1; }
  [ -s "$D.tmp" ] || { echo "ABORTO: $S vacío"; exit 1; }
  mv "$D.tmp" "$D"
done
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
// 1) Antiguas: Dorado, Verde, Azul, Blanco, Rojo, Rosado -> Alas de dragón largas
$viejas = ["Dorado"=>"7d690c15-cca0-4d81-8a55-03809c6bd6ce","Verde"=>"294b717d-a59a-4893-8cdc-20026642ec49","Azul"=>"0089148c-bb2a-4c1e-bb29-287923a9b362","Blanco"=>"44109efa-01d5-4721-8f2b-a2ec5e2a51ad","Rojo"=>"7c0e30b1-02d9-4602-b1e5-c53f0e8aeabb","Rosado"=>"dca754b2-1c4f-4c97-9027-4be77fc3d18c"];
$ren = 0;
foreach ($viejas as $color => $imgId) {
  $img = App\Models\ProductImage::where("product_id",$p->id)->where("id",$imgId)->first();
  $var = App\Models\ProductVariant::where("product_id",$p->id)->where("size",$color)->first();
  if (! $img || ! $var) { echo "OMITIDA $color | "; continue; }
  $origen = storage_path("app/public/".$img->url);
  $nuevoRel = "products/alas-de-dragon-largas-".strtolower($color).".jpg";
  if (! is_file($origen) || ! copy($origen, storage_path("app/public/".$nuevoRel))) { echo "SIN_ARCHIVO $color | "; continue; }
  $img->update(["url"=>$nuevoRel]);
  $var->update(["size"=>"Alas de dragón largas - $color"]);
  $ren++;
}
// 2) Variante nueva: Azul claro (dragón con cadena)
$o = "Alas de dragón con cadena - Azul claro";
$v = App\Models\ProductVariant::firstOrNew(["product_id"=>$p->id,"size"=>$o]);
if (! $v->exists) $v->sku = App\Models\ProductVariant::skuFor($p->sku,$o);
$v->stock = 20; $v->is_active = true; $v->save();
// 3) Fotos de dragón con cadena, antes de la del proyector
$proy = App\Models\ProductImage::where("product_id",$p->id)->where("url","products/alas-led-proyector.jpg")->first();
$base = $proy ? (int)$proy->sort_order : ((int) App\Models\ProductImage::where("product_id",$p->id)->max("sort_order") + 1);
$colores = ["amarillo","verde","blanco","azul-claro","azul","rosado","naranja"];
$n = 0;
foreach ($colores as $i => $c) {
  $url = "products/alas-de-dragon-con-cadena-$c.jpg";
  if (App\Models\ProductImage::where("product_id",$p->id)->where("url",$url)->exists()) continue;
  App\Models\ProductImage::create(["product_id"=>$p->id,"url"=>$url,"sort_order"=>$base+$i,"is_primary"=>false,"with_sound"=>false]);
  $n++;
}
if ($proy) $proy->update(["sort_order"=>$base+count($colores)]);
echo "RENOMBRADAS=$ren FOTOS_NUEVAS=$n";
'
echo
for c in amarillo verde blanco azul-claro azul rosado naranja; do rm -f "$(find -L /home/u206357267/domains -maxdepth 7 -name "staging-alas-dragon-cadena-$c.jpg" 2>/dev/null | head -1)"; done; echo "staging borrado"
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/alas-led-decorativo-iluminado -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(sorted(v['size'] for v in p['variants']));print([i['url'].rsplit('/',1)[-1] for i in p['images']])")"
