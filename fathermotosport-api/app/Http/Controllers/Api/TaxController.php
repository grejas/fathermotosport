<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payments\StripeTaxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Vista previa del sales tax de EE. UU. para el resumen del checkout. El monto que se
 * cobra lo vuelve a calcular OrderService al crear el pedido (este solo muestra).
 */
class TaxController extends Controller
{
    public function quote(Request $request, StripeTaxService $tax): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'shipping' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'country' => ['required', 'string', 'max:60'],
            'state' => ['nullable', 'string', 'max:60'],
            'city' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'line1' => ['nullable', 'string', 'max:200'],
        ]);

        $clave = 'tax_quote_'.md5(json_encode([
            round((float) $data['amount'], 2), round((float) ($data['shipping'] ?? 0), 2),
            strtoupper($data['country']), strtoupper(trim((string) ($data['state'] ?? ''))),
            trim((string) ($data['postal_code'] ?? '')), mb_strtolower(trim((string) ($data['city'] ?? ''))),
        ]));

        $impuesto = Cache::remember($clave, now()->addMinutes(30), fn () => $tax->calcular(
            [['reference' => 'Pedido', 'amount' => (float) $data['amount'], 'quantity' => 1]],
            (float) ($data['shipping'] ?? 0),
            $data,
        )['tax']);

        return response()->json(['tax' => round((float) $impuesto, 2)]);
    }
}
