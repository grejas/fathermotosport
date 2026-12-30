#!/bin/bash
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"; PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cat > /tmp/br.php <<'PHPEOF'
$apply = getenv("APPLY")==="1";
$bt = (new App\Models\Brand)->getTable();
foreach (DB::table($bt)->get() as $b) { $n=DB::table("products")->where("brand_id",$b->id)->count(); echo "B|".substr($b->id,0,6)."|".$b->name."|".$n.PHP_EOL; }
$comp = DB::table($bt)->whereRaw("lower(name)=?",["compatible"])->first();
if (!$comp) { echo "SIN_MARCA_COMPATIBLE".PHP_EOL; return; }
$find = function($nm) use ($bt){ return DB::table($bt)->whereRaw("lower(name)=?",[strtolower($nm)])->first(); };
$agv=$find("AGV"); $shoei=$find("Shoei"); $alp=$find("Alpinestars");
echo "AGV=".($agv?substr($agv->id,0,6):"NO")." SHOEI=".($shoei?substr($shoei->id,0,6):"NO").PHP_EOL;
$c=0;
foreach (DB::table("products")->where("brand_id",$comp->id)->get() as $p) {
  $nm = stripos($p->name,"alpinestars")!==false ? "Alpinestars" : (stripos($p->name,"shoei")!==false ? "Shoei" : "AGV"); $t = $nm==="Shoei"?$shoei:($nm==="Alpinestars"?$alp:$agv);
  echo "M|".mb_substr($p->name,0,40)."|".$nm."|".($t?"ok":"FALTA").PHP_EOL;
  if ($t) { $c++; if ($apply) DB::table("products")->where("id",$p->id)->update(["brand_id"=>$t->id]); }
}
echo "MOVIDOS|$c|apply=".($apply?1:0).PHP_EOL;
if ($apply) Cache::flush();
PHPEOF
$PHP artisan tinker --execute="$(cat /tmp/br.php)" 2>&1
