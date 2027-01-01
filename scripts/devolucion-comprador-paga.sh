#!/bin/bash
# Política de devoluciones (pedido de Gerson, 1-ene-2027): en todos los países el envío de la
# devolución lo paga el comprador, salvo que la ley de su país lo ponga a cargo del vendedor.
# Reemplaza las frases «sin costo» de summary y page_body (es/en/pt) en el panel. Idempotente.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
/opt/alt/php82/usr/bin/php artisan tinker --execute='
$R=json_decode(base64_decode("eyJlcyI6IFtbImxhIHJlcG9uZW1vcyBvIHRlIGRldm9sdmVtb3MgZWwgZGluZXJvIHNpbiBjb3N0by4iLCAibGEgcmVwb25lbW9zIG8gdGUgZGV2b2x2ZW1vcyBlbCBkaW5lcm8uIEVuIHRvZG9zIGxvcyBwYcOtc2VzLCBlbCBlbnbDrW8gZGUgbGEgZGV2b2x1Y2nDs24gbG8gcGFnYSBlbCBjb21wcmFkb3IsIHNhbHZvIHF1ZSBsYSBsZXkgZGUgc3UgcGHDrXMgbG8gcG9uZ2EgYSBjYXJnbyBkZWwgdmVuZGVkb3IuIl0sIFsidGUgZW52aWFtb3MgZWwgYXJ0w61jdWxvIGNvcnJlY3RvIHNpbiBjb3N0byBvIHRlIGRldm9sdmVtb3MgdHUgZGluZXJvLCBhIHR1IGVsZWNjacOzbi4iLCAidGUgZW52aWFtb3MgZWwgYXJ0w61jdWxvIGNvcnJlY3RvIG8gdGUgZGV2b2x2ZW1vcyB0dSBkaW5lcm8sIGEgdHUgZWxlY2Npw7NuLiBFbCBlbnbDrW8gZGUgbGEgZGV2b2x1Y2nDs24gbG8gcGFnYSBlbCBjb21wcmFkb3IsIHNhbHZvIHF1ZSBsYSBsZXkgZGUgdHUgcGHDrXMgbG8gcG9uZ2EgYSBjYXJnbyBkZWwgdmVuZGVkb3IuIl1dLCAiZW4iOiBbWyJ3ZSByZXBsYWNlIGl0IG9yIHJlZnVuZCB5b3UgYXQgbm8gY29zdC4iLCAid2UgcmVwbGFjZSBpdCBvciByZWZ1bmQgeW91LiBJbiBldmVyeSBjb3VudHJ5LCByZXR1cm4gc2hpcHBpbmcgaXMgcGFpZCBieSB0aGUgYnV5ZXIsIHVubGVzcyB0aGUgbGF3IG9mIHRoZWlyIGNvdW50cnkgcGxhY2VzIHRoYXQgY29zdCBvbiB0aGUgc2VsbGVyLiJdLCBbIndlIHNlbmQgdGhlIGNvcnJlY3QgaXRlbSBhdCBubyBjb3N0IG9yIHJlZnVuZCB5b3VyIG1vbmV5LCB5b3VyIGNob2ljZS4iLCAid2Ugc2VuZCB0aGUgY29ycmVjdCBpdGVtIG9yIHJlZnVuZCB5b3VyIG1vbmV5LCB5b3VyIGNob2ljZS4gUmV0dXJuIHNoaXBwaW5nIGlzIHBhaWQgYnkgdGhlIGJ1eWVyLCB1bmxlc3MgeW91ciBjb3VudHJ5J3MgbGF3IHBsYWNlcyB0aGF0IGNvc3Qgb24gdGhlIHNlbGxlci4iXV0sICJwdCI6IFtbInN1YnN0aXR1w61tb3Mgb3UgZGV2b2x2ZW1vcyBvIGRpbmhlaXJvIHNlbSBjdXN0by4iLCAic3Vic3RpdHXDrW1vcyBvdSBkZXZvbHZlbW9zIG8gZGluaGVpcm8uIEVtIHRvZG9zIG9zIHBhw61zZXMsIG8gZnJldGUgZGEgZGV2b2x1w6fDo28gw6kgcGFnbyBwZWxvIGNvbXByYWRvciwgc2Fsdm8gcXVhbmRvIGEgbGVpIGRvIHBhw61zIGRlbGUgYXRyaWJ1aSBlc3NlIGN1c3RvIGFvIHZlbmRlZG9yLiJdLCBbImVudmlhbW9zIG8gYXJ0aWdvIGNvcnJldG8gc2VtIGN1c3RvIG91IGRldm9sdmVtb3MgbyBzZXUgZGluaGVpcm8sIHZvY8OqIGVzY29saGUuIiwgImVudmlhbW9zIG8gYXJ0aWdvIGNvcnJldG8gb3UgZGV2b2x2ZW1vcyBvIHNldSBkaW5oZWlybywgdm9jw6ogZXNjb2xoZS4gTyBmcmV0ZSBkYSBkZXZvbHXDp8OjbyDDqSBwYWdvIHBlbG8gY29tcHJhZG9yLCBzYWx2byBxdWFuZG8gYSBsZWkgZG8gc2V1IHBhw61zIGF0cmlidWkgZXNzZSBjdXN0byBhbyB2ZW5kZWRvci4iXV19"),true);
$s=App\Models\ShippingReturnsSetting::current(); if(!$s){echo "M| sin configuracion".PHP_EOL; return;}
foreach(["summary","page_body"] as $campo){ $v=$s->$campo ?? [];
 foreach($R as $loc=>$pares){ $t=$v[$loc] ?? null; if(!is_string($t)) { echo "M| $campo $loc vacio".PHP_EOL; continue; }
  foreach($pares as [$a,$b]){ $n=substr_count($t,$a); $t=str_replace($a,$b,$t); echo "M| $campo $loc reemplazos=".$n.PHP_EOL; }
  $v[$loc]=$t; }
 $s->$campo=$v; }
$s->save(); echo "M| guardado".PHP_EOL;' 2>&1 | grep '^M|'
