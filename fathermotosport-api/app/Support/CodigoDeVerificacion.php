<?php

namespace App\Support;

use App\Models\EmailVerificationCode;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Comprueba el código de 6 dígitos que se manda por correo (registro y verificación
 * del correo de una cuenta). Tras 5 intentos fallidos para el mismo correo el código
 * pendiente queda invalidado y hay que pedir otro, además del límite por IP de la ruta.
 */
class CodigoDeVerificacion
{
    public const MAX_INTENTOS = 5;

    /** Lo que dura un código (ver sendVerificationCode / enviarCodigo). */
    private const VENTANA_SEGUNDOS = 600;

    /**
     * Devuelve el código pendiente si coincide (sin marcarlo usado: eso lo hace quien
     * llama). Si no coincide, cuenta el intento y lanza la validación del campo `code`.
     */
    public static function comprobar(string $email, string $codigo): EmailVerificationCode
    {
        $pendiente = EmailVerificationCode::where('email', $email)
            ->whereNull('used_at')
            ->where('expires_at', '>=', now())
            ->latest('id')
            ->first();

        if (! $pendiente) {
            throw ValidationException::withMessages(['code' => [__('registro.code_invalid')]]);
        }

        if (hash_equals((string) $pendiente->code, $codigo)) {
            self::reiniciar($email);

            return $pendiente;
        }

        $clave = self::clave($email);
        RateLimiter::hit($clave, self::VENTANA_SEGUNDOS);

        if (RateLimiter::attempts($clave) >= self::MAX_INTENTOS) {
            EmailVerificationCode::where('email', $email)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);
            self::reiniciar($email);

            throw ValidationException::withMessages(['code' => [__('registro.code_too_many')]]);
        }

        throw ValidationException::withMessages(['code' => [__('registro.code_invalid')]]);
    }

    /** Un código nuevo empieza con los intentos en cero. */
    public static function reiniciar(string $email): void
    {
        RateLimiter::clear(self::clave($email));
    }

    private static function clave(string $email): string
    {
        return 'codigo-verificacion:'.sha1(mb_strtolower(trim($email)));
    }
}
