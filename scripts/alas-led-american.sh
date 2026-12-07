#!/bin/bash
# Producto nuevo "Alas LED American" (Alas LED, 99.99 USD, 20 u.): video cuadrado primero + 7 fotos del video.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/ea555b5edfc5c555b104617993f1c54defcba39c/scripts/assets/alas-led-american"
cd "$APP" || exit 1
TMP=$(mktemp -d)
curl -fsSL "$RAW/MD5SUMS" -o "$TMP/MD5SUMS" || { echo "ABORTO: sin MD5SUMS"; exit 1; }
while read -r sum f; do
  curl -fsSL "$RAW/$f" -o "$TMP/$f" || { echo "ABORTO: no baja $f"; exit 1; }
  [ "$(md5sum "$TMP/$f" | cut -d' ' -f1)" = "$sum" ] || { echo "ABORTO: md5 distinto $f"; exit 1; }
done < "$TMP/MD5SUMS"
for f in "$TMP"/alas-led-american-*; do cp "$f" "storage/app/public/products/$(basename "$f")"; done
rm -rf "$TMP"
cat > /tmp/aa.php <<'PHPEOF'
<?php
use App\Models\{Product,ProductVariant,ProductImage};
$orig = Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
$slug = "alas-led-american";
$es = '<p>Lleva el orgullo americano a tu moto: las <strong>Alas LED American</strong> proyectan sobre el pavimento unas alas con el diseño de la bandera de Estados Unidos, con estrellas, rojo, blanco y azul, que se ven desde lejos en estacionamientos, encuentros y salidas nocturnas.</p><h3>Por qué te van a gustar</h3><ul><li>Proyección LED con imagen definida sobre el pavimento.</li><li>Diseñadas para uso exterior: resistentes al agua y al polvo, pensadas para durar en la moto.</li><li>Tamaño compacto y bajo consumo; instalación sencilla.</li><li>Kit de 2 proyectores, uno a cada lado de la moto.</li><li>Alimentación de 12 V, la habitual en motos.</li></ul><p><strong>Importante:</strong> son un accesorio decorativo para uso con la moto detenida o según la normativa de tu país. Confirma con nuestro equipo por WhatsApp la compatibilidad y el punto de instalación para tu modelo antes de comprar.</p>';
$en = '<p>Bring American pride to your bike: the <strong>American LED Wings</strong> cast wings styled after the US flag onto the pavement, with stars and red, white and blue, easy to spot from afar at parking spots, meet-ups and night rides.</p><h3>Why riders like them</h3><ul><li>LED projection with a well-defined image on the pavement.</li><li>Built for outdoor use: water- and dust-resistant, made to last on the bike.</li><li>Compact size and low power draw; easy to install.</li><li>Set of 2 projectors, one for each side of the bike.</li><li>12 V power, the usual on motorcycles.</li></ul><p><strong>Please note:</strong> this is a decorative accessory, for use with the bike stationary or as allowed by your local regulations. Confirm compatibility and mounting spot for your model with our team on WhatsApp before buying.</p>';
$pt = '<p>Leve o orgulho americano para a sua moto: as <strong>Asas de LED American</strong> projetam no pavimento asas com o desenho da bandeira dos Estados Unidos, com estrelas, vermelho, branco e azul, bem visíveis em estacionamentos, encontros e passeios noturnos.</p><h3>Por que os motociclistas gostam</h3><ul><li>Projeção em LED com imagem bem definida no pavimento.</li><li>Feitas para uso externo: resistentes à água e à poeira, pensadas para durar na moto.</li><li>Tamanho compacto e baixo consumo; instalação simples.</li><li>Kit com 2 projetores, um de cada lado da moto.</li><li>Alimentação de 12 V, a usual em motos.</li></ul><p><strong>Importante:</strong> é um acessório decorativo, para uso com a moto parada ou conforme a legislação do seu país. Confirme com nossa equipe pelo WhatsApp a compatibilidade e o ponto de instalação para o seu modelo antes de comprar.</p>';
$specs = ["Tipo:"=>"Proyector LED de alas con diseño de bandera de EE. UU. para moto","Efecto:"=>"Alas con estrellas y franjas proyectadas sobre el suelo","Resistencia:"=>"Agua y polvo (uso exterior)","Alimentación:"=>"12 V","Incluye:"=>"2 proyectores","Compatibilidad:"=>"Confírmala por WhatsApp antes de comprar"];
$p = Product::where("slug",$slug)->first() ?? new Product();
$p->fill(["brand_id"=>$orig->brand_id,"category_id"=>$orig->category_id,"sku"=>"FMS-ALAS-LED-AMERICAN","name"=>"Alas LED American","slug"=>$slug,"description"=>$es,"price"=>99.99,"cost"=>$orig->cost,"weight"=>$orig->weight,"minimum_stock"=>$orig->minimum_stock,"is_active"=>true,"is_new"=>true,"specs"=>$specs,"translations"=>["en"=>["name"=>"American LED Wings","description"=>$en],"pt"=>["name"=>"Asas de LED American","description"=>$pt]]]);
$p->save();
$v = ProductVariant::firstOrNew(["product_id"=>$p->id,"size"=>null]);
if (!$v->exists) $v->sku = ProductVariant::skuFor($p->sku,null);
$v->stock = 20; $v->is_active = true; $v->save();
ProductImage::where("product_id",$p->id)->get()->each->delete();
$i = 0;
ProductImage::create(["product_id"=>$p->id,"url"=>"products/alas-led-american-video.mp4","poster_url"=>"products/alas-led-american-video-poster.jpg","sort_order"=>$i++,"is_primary"=>false,"with_sound"=>false]);
foreach (["principal","plumas","ruta","lateral","atardecer","estrellas","producto"] as $c) {
  ProductImage::create(["product_id"=>$p->id,"url"=>"products/alas-led-american-$c.jpg","sort_order"=>$i,"is_primary"=>$i==1,"with_sound"=>false]); $i++;
}
echo "PRODUCTO cat=".$p->category_id." imgs=".ProductImage::where("product_id",$p->id)->count()." vars=".ProductVariant::where("product_id",$p->id)->count();
PHPEOF
$PHP artisan tinker --execute='require "/tmp/aa.php";'
echo
rm -f /tmp/aa.php
$PHP artisan cache:clear >/dev/null 2>&1
curl -s https://api.fathermotosport.com/api/v1/products/alas-led-american -H 'Accept: application/json' | python3 -c "
import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print('API',p['name'],p['price'],p['final_price'],[(v['size'],v['stock']) for v in p['variants']],[(i.get('type'),i['url'].split('/')[-1]) for i in p['images']])"
