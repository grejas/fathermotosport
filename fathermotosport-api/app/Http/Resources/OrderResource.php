<?php

namespace App\Http\Resources;

use App\Services\Payments\ManualPaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            // Solo llega a quien ya está autorizado a ver el pedido; es lo que permite
            // al comprador invitado volver a consultarlo sin cuenta.
            'access_token' => $this->access_token,
            'user_id' => $this->user_id,
            'guest_email' => $this->guest_email,
            // Pedido sin cuenta: la pantalla de éxito ofrece crearla con estos datos.
            'is_guest' => $this->user_id === null,
            'status' => $this->status,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'shipping' => $this->shipping,
            'shipping_method_name' => $this->shipping_method_name,
            'tax' => $this->tax,
            'total' => $this->total,
            'payment_status' => $this->payment_status,
            'shipping_status' => $this->shipping_status,
            'payment_method' => $this->payment_method,
            'country' => $this->country,
            'notes' => $this->notes,
            // Visera extra de regalo (3.er correo de recuperación): se despacha con el casco.
            'gift_visor_color' => $this->gift_visor_color,
            // Transferencia / cripto: monto exacto, referencia y datos para pagar. Este
            // recurso solo llega a quien puede ver el pedido (token o dueño).
            'manual_payment' => app(ManualPaymentService::class)->instrucciones($this->resource),

            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'address' => new AddressResource($this->whenLoaded('address')),
            'payment' => new PaymentResource($this->whenLoaded('payments', fn () => $this->payments->last())),
            'shipment' => $this->whenLoaded('shipment', fn () => $this->shipment ? [
                'tracking_number' => $this->shipment->tracking_number,
                'carrier' => $this->shipment->carrier,
                'status' => $this->shipment->status,
                'shipped_at' => $this->shipment->shipped_at,
                'delivered_at' => $this->shipment->delivered_at,
            ] : null),

            'created_at' => $this->created_at,
        ];
    }
}
