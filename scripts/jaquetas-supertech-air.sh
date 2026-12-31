#!/bin/bash
# Chaquetas Supertech Air (negro, blanco, rojo): nombre nuevo (es/en/pt) y precio 329.99 USD.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$m = [
 "chaqueta-alpinestars-t-supertech-air-negro" => ["Negro","Black","Preto"],
 "chaqueta-alpinestars-t-supertech-air-blanco" => ["Blanco","White","Branco"],
 "chaqueta-alpinestars-t-gp-air-rojonegronaranja" => ["Rojo","Red","Vermelho"],
];
foreach ($m as $slug => [$es,$en,$pt]) {
  $p = App\Models\Product::where("slug",$slug)->firstOrFail();
  $t = is_array($p->translations) ? $p->translations : [];
  $t["en"]["name"] = "Alpinestars Supertech Air Textile Motorcycle Jacket Rider - $en";
  $t["pt"]["name"] = "Jaqueta Alpinestars Supertech Air Textil Motociclista Rider - $pt";
  $antes = $p->price;
  $p->name = "Chaqueta Alpinestars Supertech Air Textil Moto Rider - $es";
  $p->translations = $t;
  $p->price = 329.99;
  $p->sale_price = null;
  $p->save();
  echo "N| $slug ANTES=$antes AHORA=".$p->fresh()->price."\n";
}
Illuminate\Support\Facades\Cache::flush();
'
for s in chaqueta-alpinestars-t-supertech-air-negro chaqueta-alpinestars-t-supertech-air-blanco chaqueta-alpinestars-t-gp-air-rojonegronaranja; do
 for l in es en pt; do
  echo "N| $l: $(curl -s "https://api.fathermotosport.com/api/v1/products/$s?locale=$l" -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(p['name'],'|',p['price'],p.get('final_price'))")"
 done
done
