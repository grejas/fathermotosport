<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Guest checkout: el email es obligatorio solo si no hay usuario autenticado.
            'guest_email' => [
                $this->user('sanctum') ? 'nullable' : 'required',
                'email',
                'max:255',
            ],

            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'uuid', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            // Color de visor elegido (solo cascos). OrderService valida que sea del casco.
            'items.*.visor_color_id' => ['nullable', 'uuid'],

            'address' => ['required', 'array'],
            'address.full_name' => ['required', 'string', 'max:255'],
            'address.phone' => ['required', 'string', 'max:20'],
            'address.country' => ['required', 'string', 'max:100'],
            'address.state' => ['nullable', 'string', 'max:255'],
            'address.city' => ['required', 'string', 'max:255'],
            'address.postal_code' => ['nullable', 'string', 'max:20'],
            'address.address_line' => ['required', 'string', 'max:255'],
            'address.reference' => ['nullable', 'string', 'max:255'],

            'shipping_option_id' => ['nullable', 'integer', 'exists:shipping_options,id'],
            'shipping_country_code' => ['required_with:shipping_option_id', 'nullable', 'string', 'size:2'],
            'payment_method' => ['required', 'in:paypal,stripe,mercadopago,sepa,us_bank,usdt_trc20,usdt_bep20,btc,btc_bep20,binance_pay,mercadopago_mx,paypal_manual'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            // Visera extra de regalo del 3.er correo de recuperación (RegaloVisera la valida).
            'gift_visor' => ['nullable', 'array'],
            'gift_visor.from_order' => ['required_with:gift_visor', 'uuid'],
            'gift_visor.signature' => ['required_with:gift_visor', 'string', 'max:128'],
            'gift_visor.visor_color_id' => ['required_with:gift_visor', 'nullable', 'uuid'],
            // Subtotal que vio el cliente (sin envío ni cupón). Si no coincide con el
            // recalculado, OrderService rechaza el pedido para que la web lo refresque.
            'expected_subtotal' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            // De dónde llegó el comprador (UTM / ids de clic). Se filtra en Order::origenLimpio.
            'attribution' => ['nullable', 'array', 'max:12'],
            'attribution.*' => ['nullable', 'string', 'max:300'],
            // Idioma de la tienda al comprar. No se rechaza uno desconocido (un idioma no
            // vale perder una venta): OrderService lo descarta y queda el de respaldo.
            'locale' => ['nullable', 'string', 'max:5'],
            // Casilla de Términos y Privacidad del checkout. "sometimes": una web vieja en caché
            // que no la manda no pierde la venta; la web nueva no deja comprar sin marcarla.
            'terms_accepted' => ['sometimes', 'accepted'],
            'terms_version' => ['nullable', 'string', 'max:20'],
        ];
    }
}
