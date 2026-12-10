#!/bin/bash
# Accesorios (riñoneras): quita las fotos de tienda sin fondo blanco. Cada producto conserva sus fotos de fondo blanco.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$ids = [
 "d0691932-3461-4e5f-b1bf-60f87f223eb6",
 "16511e6a-e0bc-4a9f-a70e-980b133611f3",
 "074d95f6-4397-422a-90b9-2ef9abce5d50","912e6ef5-0a0d-4885-95ca-0168c3e9d9d3",
 "a0a623b4-5a14-43e2-b653-7723a87622ab","ad1eeaba-7078-4bce-a4d0-b4814e38a9af","f4560c1e-a0a4-4cb0-98d3-b154440f896c","519e6f0c-09d9-40b5-ae7e-c025141a1fd4",
];
$b = 0;
foreach ($ids as $id) {
  $i = App\Models\ProductImage::find($id);
  if (! $i) continue;
  $quedan = App\Models\ProductImage::where("product_id",$i->product_id)->where("id","!=",$id)->where("media_type","image")->count();
  if ($quedan < 1) { echo "SALTADA(sin otra foto) $id | "; continue; }
  $i->delete(); $b++;
}
echo "BORRADAS=$b";
'
echo
$PHP artisan cache:clear >/dev/null 2>&1
for s in rinonera-alpinestars-kanga-v2-waits-blackgold rinonera-alpienastars-kanga-v2-blanco rinonera-alpienastars-kanga-v2-verde-fluorecente rinonera-alpinestars-mm93-waist-bag-black-red-fluo; do
echo "$s: $(curl -s https://api.fathermotosport.com/api/v1/products/$s -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(len([i for i in p['images'] if i['type']=='image']),'fotos')")"
done
