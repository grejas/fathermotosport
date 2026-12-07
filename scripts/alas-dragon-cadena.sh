#!/bin/bash
# Producto nuevo "Alas LED de dragón con cadena" (Alas LED, 75.99 USD): video primero + 6 colores (20 u. c/u).
# Uso: workflow con ref = SHA de este commit (los archivos se bajan de raw.githubusercontent a ese SHA).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
COMMIT="e76bed94d85dcfc96b121a26ee47335f44d3f8b6"
RAW="https://raw.githubusercontent.com/grejas/fathermotosport/$COMMIT/scripts/assets/alas-dragon-cadena"
cd "$APP" || exit 1
TMP=$(mktemp -d)
curl -fsSL "$RAW/MD5SUMS" -o "$TMP/MD5SUMS" || { echo "ABORTO: sin MD5SUMS"; exit 1; }
while read -r sum f; do
  curl -fsSL "$RAW/$f" -o "$TMP/$f" || { echo "ABORTO: no baja $f"; exit 1; }
  [ "$(md5sum "$TMP/$f" | cut -d' ' -f1)" = "$sum" ] || { echo "ABORTO: md5 distinto $f"; exit 1; }
done < "$TMP/MD5SUMS"
for f in "$TMP"/alas-dragon-cadena-*; do cp "$f" "storage/app/public/products/$(basename "$f")"; done
rm -rf "$TMP"
cat > /tmp/adc.php <<'PHPEOF'
<?php
use App\Models\{Product,ProductVariant,ProductImage};
$orig = Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
$slug = "alas-led-dragon-con-cadena";
$es = '<p>Convierte tu moto en una leyenda de noche: las <strong>Alas LED de Dragón con Cadena</strong> proyectan sobre el pavimento unas alas de dragón con cadenas de luz, con un detalle nítido que se ve desde lejos en estacionamientos, encuentros y salidas nocturnas.</p><h3>Elige tu color</h3><ul><li>Celeste, azul, blanco, amarillo, verde y rojo.</li><li>Al elegir el color, la galería te muestra cómo se ve.</li></ul><h3>Por qué te van a gustar</h3><ul><li>Proyección LED con imagen definida sobre el pavimento.</li><li>Diseñadas para uso exterior: resistentes al agua y al polvo, pensadas para durar en la moto.</li><li>Tamaño compacto y bajo consumo; instalación sencilla.</li><li>Kit de 2 proyectores, uno a cada lado de la moto.</li><li>Alimentación de 12 V, la habitual en motos.</li></ul><p><strong>Importante:</strong> son un accesorio decorativo para uso con la moto detenida o según la normativa de tu país. Confirma con nuestro equipo por WhatsApp la compatibilidad y el punto de instalación para tu modelo antes de comprar.</p>';
$en = '<p>Turn your bike into a night-time legend: the <strong>Dragon Wings with Chain LED Projector</strong> casts dragon wings with chains of light onto the pavement, a sharp detail you can spot from afar at parking spots, meet-ups and night rides.</p><h3>Pick your color</h3><ul><li>Light blue, blue, white, yellow, green and red.</li><li>When you choose a color, the gallery shows how it looks.</li></ul><h3>Why riders like them</h3><ul><li>LED projection with a well-defined image on the pavement.</li><li>Built for outdoor use: water- and dust-resistant, made to last on the bike.</li><li>Compact size and low power draw; easy to install.</li><li>Set of 2 projectors, one for each side of the bike.</li><li>12 V power, the usual on motorcycles.</li></ul><p><strong>Please note:</strong> this is a decorative accessory, for use with the bike stationary or as allowed by your local regulations. Confirm compatibility and mounting spot for your model with our team on WhatsApp before buying.</p>';
$pt = '<p>Transforme sua moto em uma lenda noturna: as <strong>Asas de LED de Dragão com Corrente</strong> projetam no pavimento asas de dragão com correntes de luz, um detalhe nítido que se vê de longe em estacionamentos, encontros e passeios noturnos.</p><h3>Escolha a sua cor</h3><ul><li>Azul-claro, azul, branco, amarelo, verde e vermelho.</li><li>Ao escolher a cor, a galeria mostra o resultado.</li></ul><h3>Por que os motociclistas gostam</h3><ul><li>Projeção em LED com imagem bem definida no pavimento.</li><li>Feitas para uso externo: resistentes à água e à poeira, pensadas para durar na moto.</li><li>Tamanho compacto e baixo consumo; instalação simples.</li><li>Kit com 2 projetores, um de cada lado da moto.</li><li>Alimentação de 12 V, a usual em motos.</li></ul><p><strong>Importante:</strong> é um acessório decorativo, para uso com a moto parada ou conforme a legislação do seu país. Confirme com nossa equipe pelo WhatsApp a compatibilidade e o ponto de instalação para o seu modelo antes de comprar.</p>';
$specs = ["Tipo:"=>"Proyector LED de alas de dragón con cadena para moto","Efecto:"=>"Alas y cadenas luminosas proyectadas sobre el suelo","Colores:"=>"Celeste, azul, blanco, amarillo, verde y rojo","Resistencia:"=>"Agua y polvo (uso exterior)","Alimentación:"=>"12 V","Incluye:"=>"2 proyectores","Compatibilidad:"=>"Confírmala por WhatsApp antes de comprar"];
$p = Product::where("slug",$slug)->first() ?? new Product();
$p->fill(["brand_id"=>$orig->brand_id,"category_id"=>$orig->category_id,"sku"=>"FMS-ALAS-DRAGON-CADENA","name"=>"Alas LED de dragón con cadena","slug"=>$slug,"description"=>$es,"price"=>75.99,"cost"=>$orig->cost,"weight"=>$orig->weight,"minimum_stock"=>$orig->minimum_stock,"is_active"=>true,"is_new"=>true,"specs"=>$specs,"translations"=>["en"=>["name"=>"Dragon wings with chain LED lights","description"=>$en],"pt"=>["name"=>"Asas de LED de dragão com corrente","description"=>$pt]]]);
$p->save();
foreach (["Celeste","Azul","Blanco","Amarillo","Verde","Rojo"] as $c) {
  $v = ProductVariant::firstOrNew(["product_id"=>$p->id,"size"=>$c]);
  if (!$v->exists) $v->sku = ProductVariant::skuFor($p->sku,$c);
  $v->stock = 20; $v->is_active = true; $v->save();
}
ProductImage::where("product_id",$p->id)->get()->each->delete();
$i = 0;
ProductImage::create(["product_id"=>$p->id,"url"=>"products/alas-dragon-cadena-video.mp4","poster_url"=>"products/alas-dragon-cadena-video-poster.jpg","sort_order"=>$i++,"is_primary"=>false,"with_sound"=>false]);
foreach (["celeste","azul","blanco","amarillo","verde","rojo"] as $c) {
  ProductImage::create(["product_id"=>$p->id,"url"=>"products/alas-dragon-cadena-$c.jpg","sort_order"=>$i,"is_primary"=>$i==1,"with_sound"=>false]); $i++;
}
echo "PRODUCTO id=".$p->id." imgs=".ProductImage::where("product_id",$p->id)->count()." vars=".ProductVariant::where("product_id",$p->id)->count();
PHPEOF
$PHP artisan tinker --execute='require "/tmp/adc.php";'
echo
rm -f /tmp/adc.php
$PHP artisan cache:clear >/dev/null 2>&1
echo "API: $(curl -s https://api.fathermotosport.com/api/v1/products/alas-led-dragon-con-cadena -H 'Accept: application/json' | python3 -c "import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print(p['price'],p['final_price'],[(v['size'],v['stock']) for v in p['variants']],[(i['media_type'],i['url'][-30:]) for i in p['images']])")"
