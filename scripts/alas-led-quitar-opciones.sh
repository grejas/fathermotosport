#!/bin/bash
# ALAS LED DECORATIVO ILUMINADO: quita de la selección Dragón Azul, Fénix Amarillo y Lobo Lila (se desactivan, no se borran).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$p = App\Models\Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
$n = App\Models\ProductVariant::where("product_id",$p->id)->whereIn("id",["4533b332-e9f3-4a7f-a4af-0d36ea3dce81","e49f89ab-dc71-4e00-b4ad-27c7133dece2","602d7314-ff77-44e9-8e72-62fdfb1c8b06"])->update(["is_active"=>false]);
echo "DESACTIVADAS=$n";
'
echo
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/alas-led-decorativo-iluminado -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(p['price'],[v['size'] for v in p['variants']])")"
