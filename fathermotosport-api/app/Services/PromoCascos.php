<?php

namespace App\Services;

use App\Models\StoreConfig;
use Illuminate\Support\Carbon;

/**
 * Promo "2 o más cascos": si el pedido trae al menos N cascos (unidades de la categoría
 * configurada), todos los cascos llevan X% de descuento. Se configura en el panel.
 *
 * No se suma a un cupón: el pedido usa el descuento mayor de los dos (el que más le
 * conviene al cliente). La web calcula lo mismo para mostrarlo; el que manda es este.
 */
class PromoCascos
{
    /**
     * @return array{activa: bool, porcentaje: float, minimo: int, categoria_id: int, hasta: ?string}
     */
    public static function config(?StoreConfig $config = null): array
    {
        $config ??= StoreConfig::current();
        $hasta = $config?->promo_cascos_hasta;
        $vigente = (bool) ($config?->promo_cascos_activa)
            && ($hasta === null || now()->startOfDay()->lte($hasta));

        return [
            'activa' => $vigente && (float) $config->promo_cascos_porcentaje > 0,
            'porcentaje' => (float) ($config?->promo_cascos_porcentaje ?? 0),
            'minimo' => max(2, (int) ($config?->promo_cascos_minimo ?? 2)),
            'categoria_id' => (int) ($config?->promo_cascos_categoria_id ?? 1),
            'hasta' => $hasta ? Carbon::parse($hasta)->toDateString() : null,
        ];
    }

    /**
     * Descuento en USD para las líneas del pedido.
     *
     * @param  array<int, array{category_id: int|string|null, quantity: int, subtotal: float}>  $lineas
     */
    public static function descuento(array $lineas, ?StoreConfig $config = null): float
    {
        $c = self::config($config);
        if (! $c['activa']) {
            return 0.0;
        }

        $cascos = array_filter($lineas, fn ($l) => (int) $l['category_id'] === $c['categoria_id']);
        $unidades = array_sum(array_map(fn ($l) => (int) $l['quantity'], $cascos));
        if ($unidades < $c['minimo']) {
            return 0.0;
        }

        $base = array_sum(array_map(fn ($l) => (float) $l['subtotal'], $cascos));

        return round($base * $c['porcentaje'] / 100, 2);
    }
}
