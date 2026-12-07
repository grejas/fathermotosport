#!/bin/bash
# ALAS LED DECORATIVO ILUMINADO: precio 59.99 y se retira el modelo "dragón con cadena" (opciones y fotos).
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/aq.php <<'PHPEOF'
<?php
use App\Models\{Product,ProductVariant,ProductImage};
$p = Product::where("slug","alas-led-decorativo-iluminado")->firstOrFail();
$p->price = 59.99; $p->sale_price = null;
// texto: fuera el modelo dragón con cadena
$d = $p->description; $e = $p->translations["en"]["description"] ?? null; $t = $p->translations["pt"]["description"] ?? null;
$d = str_replace('<li><strong>Alas de dragón con cadena</strong>: diseño agresivo con detalle de cadena.</li>','',$d);
$tr = $p->translations ?? [];
if ($e) $tr["en"]["description"] = str_replace('<li><strong>Dragon wings with chain</strong>: an aggressive design with a chain detail.</li>','',$e);
if ($t) $tr["pt"]["description"] = str_replace('<li><strong>Asas de dragão com corrente</strong>: design agressivo com detalhe de corrente.</li>','',$t);
$specs = $p->specs ?? []; if (isset($specs["Modelos:"])) $specs["Modelos:"] = "Alas de ángel y alas de dragón largas";
$p->description = $d; $p->translations = $tr; $p->specs = $specs; $p->save();
$vq = ProductVariant::where("product_id",$p->id)->where("size","like","Alas de dragón con cadena%");
$nv = 0; $nd = 0;
foreach ($vq->get() as $v) { try { $v->delete(); $nv++; } catch (\Throwable $ex) { $v->is_active = false; $v->stock = 0; $v->save(); $nd++; } }
$ni = 0;
foreach (ProductImage::where("product_id",$p->id)->where("url","like","%dragon-con-cadena%")->get() as $im) { $im->delete(); $ni++; }
echo "PRECIO=".$p->fresh()->price." VARIANTES_BORRADAS=$nv DESACTIVADAS=$nd FOTOS_BORRADAS=$ni";
PHPEOF
$PHP artisan tinker --execute='require "/tmp/aq.php";'
echo
rm -f /tmp/aq.php
$PHP artisan cache:clear >/dev/null 2>&1
curl -s https://api.fathermotosport.com/api/v1/products/alas-led-decorativo-iluminado -H 'Accept: application/json' | python3 -c "
import sys,json;p=json.load(sys.stdin);p=p.get('data',p);print('API',p['price'],p['final_price'],len(p['variants']),[i['url'].split('/')[-1] for i in p['images']])"
