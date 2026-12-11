<?php

namespace App\Support;

use App\Models\MailUnsubscribe;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Utilidades de los correos automáticos que salen de ventas@ (recuperación de carrito y
 * pedido de reseña): enlaces con el token del pedido, baja por enlace firmado y la
 * regla de a quién no se le escribe.
 */
final class CorreosDeVentas
{
    /** Prefijo de idioma de la web: el español va sin prefijo (localePrefix "as-needed"). */
    public static function urlWeb(Order $order, string $ruta, array $query = []): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');
        $prefijo = $order->idioma() === Order::LOCALES[0] ? '' : '/'.$order->idioma();

        return $base.$prefijo.$ruta.($query ? '?'.http_build_query($query) : '');
    }

    /** Carrito de la web con los productos del pedido (los vuelve a cargar el navegador). */
    public static function urlRetomar(Order $order, string $campana, array $extra = []): string
    {
        return self::urlWeb($order, '/cart', [
            'recuperar' => $order->id,
            't' => $order->access_token,
            ...$extra,
            'utm_source' => 'email',
            'utm_medium' => 'recuperacion',
            'utm_campaign' => $campana,
        ]);
    }

    /** Página para reseñar los productos del pedido (sin cuenta: entra con el token). */
    public static function urlResena(Order $order, array $extra = []): string
    {
        return self::urlWeb($order, '/review/'.$order->id, [
            't' => $order->access_token,
            ...$extra,
            'utm_source' => 'email',
            'utm_medium' => 'resena',
        ]);
    }

    /** Baja firmada (sin vencimiento): GET confirma, POST = un clic de Gmail/Yahoo. */
    public static function urlBaja(Order $order): string
    {
        return URL::signedRoute('ventas.unsubscribe', ['order' => $order->getKey()]);
    }

    /** ¿Se dio de baja de estos correos (por su cuenta o por el correo)? */
    public static function dadoDeBaja(?string $email, ?User $user = null): bool
    {
        if (blank($email)) {
            return true;
        }
        if ($user?->promo_unsubscribed_at) {
            return true;
        }

        return MailUnsubscribe::query()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->exists();
    }

    public static function darDeBaja(Order $order): void
    {
        $email = mb_strtolower(trim((string) $order->emailDelCliente()));
        if ($email === '') {
            return;
        }
        if ($order->user && ! $order->user->promo_unsubscribed_at) {
            BajaDePromociones::darDeBaja($order->user, 'ventas', 'order:'.$order->order_number);

            return;
        }
        if (! MailUnsubscribe::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            MailUnsubscribe::create([
                'user_id' => $order->user_id,
                'email' => $email,
                'source' => 'ventas',
                'reference' => 'order:'.$order->order_number,
            ]);
        }
    }

    /**
     * Correos internos o de prueba: nunca reciben la secuencia. Incluye los del equipo y
     * los dominios reservados para pruebas de config('mail.dominios_prueba'), que Resend
     * rechaza y solo aparecen en pedidos de prueba del checkout.
     */
    public static function esInterno(?string $email): bool
    {
        $email = trim((string) $email);

        if (preg_match('/@fathermotosport\.com$/i', $email)) {
            return true;
        }

        $dominio = strtolower((string) substr(strrchr($email, '@') ?: '', 1));
        foreach ((array) config('mail.dominios_prueba', []) as $prueba) {
            $prueba = strtolower((string) $prueba);
            if ($dominio !== '' && $prueba !== '' && (str_starts_with($prueba, '.')
                ? str_ends_with($dominio, $prueba)
                : ($dominio === $prueba || str_ends_with($dominio, '.'.$prueba)))) {
                return true;
            }
        }

        return false;
    }

    /** Nombre de pila para el saludo, o null si no hay uno usable. */
    public static function nombre(Order $order): ?string
    {
        $completo = $order->user?->first_name ?: $order->address?->full_name;
        if (blank($completo) || $completo === Order::DATO_PENDIENTE) {
            return null;
        }

        return strtok(trim($completo), ' ') ?: null;
    }
}
