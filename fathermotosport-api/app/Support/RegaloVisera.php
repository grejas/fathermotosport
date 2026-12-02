<?php

namespace App\Support;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\VisorColor;
use App\Services\PromoCascos;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Visera extra gratis del 3.er correo de recuperación (72 h).
 *
 * El enlace del correo lleva una firma HMAC del pedido abandonado: sin haber recibido
 * ese correo no se puede pedir. Vale 7 días desde el envío, una sola vez por pedido
 * abandonado, y solo si la compra nueva lleva un casco. No cambia ningún precio: queda
 * anotada en el pedido para despacharla junto al casco.
 */
final class RegaloVisera
{
    public const DIAS_DE_VALIDEZ = 7;

    public static function firma(Order $abandonado): string
    {
        return hash_hmac('sha256', 'regalo-visera|'.$abandonado->getKey(), (string) config('app.key'));
    }

    /** ¿El carrito abandonado tenía un casco? (si no, el correo no ofrece la visera). */
    public static function teniaCasco(Order $abandonado): bool
    {
        $abandonado->loadMissing('items.variant.product');

        return $abandonado->items->contains(fn ($item) => $item->visor_color_id !== null
            || self::esCasco($item->variant?->product?->category_id));
    }

    /**
     * Valida el regalo pedido en el checkout. Devuelve [visor, pedido abandonado] o
     * lanza un error de validación en "gift_visor".
     *
     * @param  array{from_order?: string, signature?: string, visor_color_id?: string}  $regalo
     * @param  Collection<int, ProductVariant>|array<int, array{variant: ProductVariant}>  $lineas
     * @return array{0: VisorColor, 1: Order}
     */
    public static function validar(array $regalo, array $lineas): array
    {
        $error = fn (string $msg) => ValidationException::withMessages(['gift_visor' => [$msg]]);

        $abandonado = Order::query()->whereKey($regalo['from_order'] ?? null)->lockForUpdate()->first();
        if (! $abandonado || ! hash_equals(self::firma($abandonado), (string) ($regalo['signature'] ?? ''))) {
            throw $error(__('regalo_visera.invalido'));
        }
        if ((int) $abandonado->cart_recovery_step < 3 || ! $abandonado->cart_recovery_sent_at
            || $abandonado->cart_recovery_sent_at->lt(now()->subDays(self::DIAS_DE_VALIDEZ))) {
            throw $error(__('regalo_visera.vencido'));
        }
        $usado = Order::query()->where('gift_from_order_id', $abandonado->getKey())
            ->where('status', '!=', 'cancelled')->exists();
        if ($usado) {
            throw $error(__('regalo_visera.usado'));
        }
        $cascos = collect($lineas)->filter(fn ($l) => ($l['visor'] ?? null) !== null
            || self::esCasco($l['variant']->product?->category_id));
        if ($cascos->isEmpty()) {
            throw $error(__('regalo_visera.sin_casco'));
        }
        // El visor tiene que servirle a alguno de los cascos del pedido: los propios del
        // casco o, si no tiene, el catálogo general (como la ficha). Un Ruroc no va en un AGV.
        $visor = $cascos->map(function ($l) use ($regalo) {
            $propios = $l['variant']->product->visorColors()->where('visor_colors.is_active', true);

            return (clone $propios)->exists()
                ? $propios->where('visor_colors.id', $regalo['visor_color_id'] ?? null)->first()
                : VisorColor::active()->whereKey($regalo['visor_color_id'] ?? null)->first();
        })->filter()->first();
        if (! $visor) {
            throw $error(__('regalo_visera.sin_color'));
        }

        return [$visor, $abandonado];
    }

    private static function esCasco(mixed $categoriaId): bool
    {
        if ($categoriaId === null) {
            return false;
        }
        try {
            return (int) $categoriaId === PromoCascos::config()['categoria_id'];
        } catch (Throwable $e) {
            report($e);

            return (int) $categoriaId === 1;
        }
    }
}
