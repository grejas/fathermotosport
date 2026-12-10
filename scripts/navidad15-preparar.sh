#!/bin/bash
# 1) Extiende NAVIDAD15 hasta el 11-dic 21:00 UTC (17:00 Bolivia).
# 2) Arma los 22 correos de oferta (mismo texto que pedidos:ofrecer-descuento) y los imprime
#    CIFRADOS (S/MIME con un certificado temporal): el log no lleva correos ni nombres en claro.
set -u
cd /home/u206357267/domains/fathermotosport.com/api || exit 1
umask 077
OUT=$(mktemp); ENC=$(mktemp); CERT=$(mktemp)
cat > "$CERT" <<'CRT'
-----BEGIN CERTIFICATE-----
MIID/TCCAmWgAwIBAgIUQWgj4uToO+yCkyRD+Imw31FUcV0wDQYJKoZIhvcNAQEL
BQAwDjEMMAoGA1UEAwwDbjE1MB4XDTI2MTIxMDIxMTkyMFoXDTI2MTIxMjIxMTky
MFowDjEMMAoGA1UEAwwDbjE1MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKC
AYEAwMUADdvDLUBS2kB+byO8DHSBR4U+XySyAPCGM+LX6S9UyhmkjMGZPFOgYDRf
3etKjsVk0z7dFOfd9LHLXQyrZs60o1ptdms6Ov0ScSxxDrZEZ1UK9hRFHZTt/+6r
GxOSUa2GOJbVAV+kzz276xvWWH7p8tAAKaHWvIGtIhnmXSyJW+08fcmfqFylB+YM
0nocgzf9KNN9fq5GeNnqGOGDcHW4+5gYarnYeTFxmoIeQnetCiyV2Z48/JjUlsdu
8qF4Hbzlq/0oLpwVpcrwej+hCP+lAwff28l8/NQPoLKfRYHkCzgwqlPJ2jObBSta
+pKG0c+/cuPy/qb9ucE/6QnKEkdrpzZjsQ5HABqAE7IvuiLg34eg1B9Bp46JmoWs
GPa5uaztJ8RqOeaLaHDOuPqVX0MACWmQNLSbLFfC/nm5Vqc/wgMzR/lhoIriZhPY
piGNvFVJZtMO/s3oV5/qlEYE5ztKrgC0cqbCO17vDYAKAf6VDyVJu7MlJ4aG2kcD
YCBpAgMBAAGjUzBRMB0GA1UdDgQWBBSlyxoW8dWjKkDkXN0tHGj1XcgTJTAfBgNV
HSMEGDAWgBSlyxoW8dWjKkDkXN0tHGj1XcgTJTAPBgNVHRMBAf8EBTADAQH/MA0G
CSqGSIb3DQEBCwUAA4IBgQBCPzMsMdecIiKmVO3Er/k8YLqSTNFystswoXuZi0/T
O7g62uhZq164InRnid8OuJ8yoUOExMTfKtGLlDH+nq+HFk8Epswis1nWojU9yyRj
qj/CSq1WhBJib3g2W59OkWl5hovAop+pUE3CSXdwqMLPp9o75zsLkk+QBBbNLOK/
NyXenMvJkNobWWSFVkJi9p1H1vFPfZiX6vn8xiSNGwr++hc7RSg/QmC6a4LqEdJS
0fyhRZ2IeZU7PvxZs1Ts++F+jg1wpFgtPZaYI8F3PmTDtqHskva+nx4NqYcz+XJ0
9R1Ys0oNuj/PU9ZAuwfizs1EuhslZ+Avob0EjcqSXj2LtshETVSLuqrKgmFMzvYY
edcrGUla4oX3am1A96GPGE50kO6jbYWCKY7rhmU6ewWGeLT0x8/twr05Vzc6gPJP
As9GRgDNDOd5G0dWXd8tiOcI/AbD4RyJPPh4HOsQLgHnoC3wzmBk0r9vKu6JkD/p
cMjXXrnKdIs1IT7YO/jn1/Y=
-----END CERTIFICATE-----
CRT
OUT="$OUT" /opt/alt/php82/usr/bin/php artisan tinker --execute='
$c = App\Models\Coupon::where("code","NAVIDAD15")->firstOrFail();
$fin = Carbon\Carbon::parse("2026-12-11 21:00:00","UTC");
$c->forceFill(["end_date"=>$fin,"expires_at"=>$fin,"is_active"=>true])->save();
fwrite(STDERR, "K| NAVIDAD15 vigente hasta ".$c->fresh()->expires_at." UTC · valido ahora: ".(App\Models\Coupon::valid()->where("code","NAVIDAD15")->exists()?"si":"no").PHP_EOL);
$nums = ["FMS-0128","FMS-0130","FMS-0131","FMS-0132","FMS-0133","FMS-0134","FMS-0135","FMS-0136","FMS-0137","FMS-0138","FMS-0139","FMS-0140","FMS-0141","FMS-0142","FMS-0144","FMS-0145","FMS-0146","FMS-0147","FMS-0149","FMS-0150","FMS-0154","FMS-0155"];
$out = [];
foreach ($nums as $n) {
  $o = App\Models\Order::with(["items.variant.product.images","address","user"])->where("order_number",$n)->first();
  $e = $o?->emailDelCliente();
  $m = match(true){ !$o=>"no existe", $o->payment_status==="paid"=>"pagado", blank($e)=>"sin correo", App\Support\CorreosDeVentas::esInterno($e)=>"interno", App\Support\CorreosDeVentas::dadoDeBaja($e,$o->user)=>"baja", default=>null };
  if ($m) { fwrite(STDERR, "S| $n omitido: $m".PHP_EOL); continue; }
  $mail = new App\Mail\OfertaRecuperacionMail($o, $c->fresh());
  $txt = $mail->render();
  $l = $o->idioma();
  $baja = App\Support\CorreosDeVentas::urlBaja($o);
  $txt .= "\n\n".($l==="en" ? "Unsubscribe: " : ($l==="pt" ? "Cancelar inscrição: " : "Dejar de recibir correos: ")).$baja;
  $out[] = ["order"=>$n, "to"=>$e, "subject"=>$mail->envelope()->subject, "text"=>$txt];
}
file_put_contents(getenv("OUT"), json_encode($out, JSON_UNESCAPED_UNICODE));
fwrite(STDERR, "N| ".count($out)." correos listos".PHP_EOL);' 2>&1 | grep -E "^[KSN]\| " | sed 's/^/M| /'
openssl smime -encrypt -binary -aes256 -in "$OUT" -outform PEM "$CERT" > "$ENC" && sed 's/^/E| /' "$ENC"
rm -f "$OUT" "$ENC" "$CERT"
