<?php

namespace App\Support;

use App\Models\ShippingOption;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * «Obtenlo antes de Navidad» en los correos, con la misma regla que la web
 * (lib/utils/deliveryDates.ts): se usa el plazo MÁXIMO del envío más rápido del país,
 * en días hábiles, y solo del 15 de noviembre al 24 de diciembre. Si el peor caso no
 * llega al 24-dic, no se promete nada.
 */
final class EntregaNavidad
{
    public static function sumarDiasHabiles(CarbonImmutable $desde, int $dias): CarbonImmutable
    {
        $fecha = $desde->startOfDay();
        $restantes = max(0, $dias);
        while ($restantes > 0) {
            $fecha = $fecha->addDay();
            if (! $fecha->isWeekend()) {
                $restantes--;
            }
        }

        return $fecha;
    }

    /** Último día para pedir y que llegue antes de Navidad, o null si no aplica. */
    public static function pedirHasta(?string $pais, ?CarbonImmutable $hoy = null): ?CarbonImmutable
    {
        if (! $pais) {
            return null;
        }
        $hoy = ($hoy ?? CarbonImmutable::now())->startOfDay();
        $inicio = $hoy->setDate($hoy->year, 11, 15);
        $nochebuena = $hoy->setDate($hoy->year, 12, 24);
        if ($hoy->lt($inicio) || $hoy->gt($nochebuena)) {
            return null;
        }

        try {
            $opcion = ShippingOption::availableFor(strtoupper($pais), 1)
                ->filter(fn ($o) => $o->estimated_days_max !== null)
                ->sortBy('estimated_days_max')
                ->first();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
        if (! $opcion) {
            return null;
        }

        $max = (int) $opcion->estimated_days_max;
        if (self::sumarDiasHabiles($hoy, $max)->gt($nochebuena)) {
            return null;
        }

        $ultimo = $hoy;
        for ($d = $hoy; $d->lte($nochebuena); $d = $d->addDay()) {
            if (self::sumarDiasHabiles($d, $max)->lte($nochebuena)) {
                $ultimo = $d;
            } else {
                break;
            }
        }

        return $ultimo;
    }
}
