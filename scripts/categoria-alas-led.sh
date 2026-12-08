#!/bin/bash
# Crea la categoría "Alas LED" y mueve ahí el producto ALAS LED DECORATIVO ILUMINADO.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
$PHP artisan tinker --execute='
$c = App\Models\Category::firstOrCreate(["slug"=>"alas-led"], ["name"=>"Alas LED","icon"=>"accessories","is_active"=>true,"sort_order"=>11,"size_type"=>"inherit","description"=>"Alas LED decorativas para moto: proyección de luz en el piso, en distintos modelos y colores."]);
$c->update(["name"=>"Alas LED","is_active"=>true]);
$p = App\Models\Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
$antes = $p->category_id;
$p->update(["category_id"=>$c->id]);
echo "CATEGORIA=".$c->id." PRODUCTO_ANTES=$antes AHORA=".$p->fresh()->category_id;
'
echo
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/categories | python3 -c "import sys,json;d=json.load(sys.stdin);d=d.get('data',d);print([(c['id'],c['name'],c['products_count']) for c in d])")"
