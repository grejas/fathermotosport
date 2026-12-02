<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Web Push sin dependencias (solo OpenSSL): cifrado aes128gcm (RFC 8291) y firma VAPID
 * (RFC 8292). Sirve para Chrome/Android, Safari/iPhone (app agregada a inicio) y Firefox.
 */
class WebPush
{
    /** Prefijo DER de una clave pública EC P-256 (SubjectPublicKeyInfo). */
    private const SPKI_P256 = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    public function __construct(
        private readonly ?string $publicKey,
        private readonly ?string $privateKey,
        private readonly string $subject,
    ) {}

    public static function desdeConfig(): self
    {
        return new self(
            config('services.webpush.public_key'),
            config('services.webpush.private_key'),
            (string) config('services.webpush.subject', 'mailto:ventas@fathermotosport.com'),
        );
    }

    public function configurado(): bool
    {
        return filled($this->publicKey) && filled($this->privateKey);
    }

    public function clavePublica(): ?string
    {
        return $this->publicKey;
    }

    /**
     * Envía un mensaje. Devuelve el código HTTP del servicio push
     * (201 = entregado; 404/410 = la suscripción ya no existe).
     */
    public function enviar(string $endpoint, string $p256dh, string $auth, string $payload, int $ttl = 86400): int
    {
        if (! $this->configurado()) {
            throw new RuntimeException('Faltan VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY en .env');
        }

        $cuerpo = self::cifrar($payload, self::b64d($p256dh), self::b64d($auth));
        $jwt = $this->jwtVapid($endpoint);

        $respuesta = Http::timeout(10)
            ->withHeaders([
                'Authorization' => 'vapid t='.$jwt.', k='.$this->publicKey,
                'Content-Encoding' => 'aes128gcm',
                'Content-Type' => 'application/octet-stream',
                'TTL' => (string) $ttl,
                'Urgency' => 'high',
            ])
            ->withBody($cuerpo, 'application/octet-stream')
            ->post($endpoint);

        return $respuesta->status();
    }

    /**
     * Cifra el mensaje para la clave del navegador (RFC 8291, un solo registro).
     *
     * @param  string|null  $efimeraPem  y $salt solo para pruebas (valores fijos).
     */
    public static function cifrar(string $mensaje, string $uaPublic, string $authSecret, $efimera = null, ?string $salt = null): string
    {
        if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04") {
            throw new RuntimeException('Clave p256dh inválida');
        }

        $efimera ??= openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $asPublic = self::publicaCruda($efimera);
        $salt ??= random_bytes(16);

        $compartido = openssl_pkey_derive(self::pemPublica($uaPublic), $efimera, 32);
        if ($compartido === false) {
            throw new RuntimeException('No se pudo derivar la clave compartida');
        }

        $prkKey = hash_hmac('sha256', $compartido, $authSecret, true);
        $ikm = substr(hash_hmac('sha256', "WebPush: info\0".$uaPublic.$asPublic."\x01", $prkKey, true), 0, 32);

        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\0\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\0\x01", $prk, true), 0, 12);

        $tag = '';
        $cifrado = openssl_encrypt($mensaje."\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);

        return $salt.pack('N', 4096).chr(65).$asPublic.$cifrado.$tag;
    }

    /** JWT ES256 para el origen del servicio push, válido 12 horas. */
    public function jwtVapid(string $endpoint, ?int $ahora = null): string
    {
        $partes = parse_url($endpoint);
        $aud = $partes['scheme'].'://'.$partes['host'].(isset($partes['port']) ? ':'.$partes['port'] : '');

        $cabecera = self::b64e(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $datos = self::b64e(json_encode([
            'aud' => $aud,
            'exp' => ($ahora ?? time()) + 43200,
            'sub' => $this->subject,
        ], JSON_UNESCAPED_SLASHES));

        $firmar = $cabecera.'.'.$datos;
        $clave = self::pemPrivada(self::b64d($this->privateKey), self::b64d($this->publicKey));
        if (! openssl_sign($firmar, $der, $clave, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('No se pudo firmar el JWT VAPID');
        }

        return $firmar.'.'.self::b64e(self::derAFirmaCruda($der));
    }

    /** @return array{public: string, private: string} claves VAPID nuevas en base64url. */
    public static function generarClaves(): array
    {
        $clave = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $ec = openssl_pkey_get_details($clave)['ec'];

        return [
            'public' => self::b64e(self::publicaCruda($clave)),
            'private' => self::b64e(str_pad($ec['d'], 32, "\0", STR_PAD_LEFT)),
        ];
    }

    // ---- utilidades -------------------------------------------------------------

    public static function b64e(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function b64d(string $txt): string
    {
        $txt = strtr(trim($txt), '-_', '+/');

        return (string) base64_decode($txt.str_repeat('=', (4 - strlen($txt) % 4) % 4), true);
    }

    private static function publicaCruda($clave): string
    {
        $ec = openssl_pkey_get_details($clave)['ec'];

        return "\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    }

    private static function pemPublica(string $cruda)
    {
        $der = hex2bin(self::SPKI_P256).$cruda;

        return openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n");
    }

    private static function pemPrivada(string $d, string $publica)
    {
        // ECPrivateKey (RFC 5915) con la curva P-256 y la clave pública.
        $der = hex2bin('30770201010420').$d
            .hex2bin('a00a06082a8648ce3d030107a144034200').$publica;

        $pem = "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END EC PRIVATE KEY-----\n";
        $clave = openssl_pkey_get_private($pem);
        if ($clave === false) {
            throw new RuntimeException('VAPID_PRIVATE_KEY inválida');
        }

        return $clave;
    }

    /** Firma ECDSA DER (SEQUENCE{r,s}) → r||s de 64 bytes. */
    private static function derAFirmaCruda(string $der): string
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7F;
        }
        $leer = function () use ($der, &$pos): string {
            $largo = ord($der[$pos + 1]);
            $valor = substr($der, $pos + 2, $largo);
            $pos += 2 + $largo;

            return str_pad(ltrim($valor, "\0"), 32, "\0", STR_PAD_LEFT);
        };

        return $leer().$leer();
    }
}
