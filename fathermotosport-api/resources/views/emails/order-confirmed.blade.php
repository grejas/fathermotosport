@extends('emails.layouts.base')

@section('emoji', '✅')

@section('content')
  <div class="badge"><span class="badge-dot"></span> Pago confirmado</div>
  <div class="greeting">Hola{{ $user?->first_name ? ' ' . $user->first_name : '' }},</div>
  <div class="title">Tu pedido {{ $order->order_number }} fue confirmado</div>
  <div class="text">Recibimos tu pago y ya estamos preparando tu pedido. Te avisaremos cuando sea despachado.</div>

  <div class="box">
    @foreach($order->items as $item)
      @php $product = optional(optional($item->variant)->product); @endphp
      <div class="product-row">
        <div class="product-icon">🏍️</div>
        <div>
          <div class="product-name">{{ $product->name ?? 'Producto' }}</div>
          <div class="product-meta">
            {{ collect([$item->size, $item->color, $item->visor_color ? 'Visor: '.$item->visor_color : null])->filter()->implode(' · ') }} · x{{ $item->quantity }}
          </div>
        </div>
        <div class="product-price">${{ number_format($item->subtotal, 2) }}</div>
      </div>
    @endforeach
    @if($order->gift_visor_color)
      <div class="product-row">
        <div class="product-icon">🎁</div>
        <div>
          <div class="product-name">{{ __('regalo_visera.linea', [], $order->idioma()) }}</div>
          <div class="product-meta">Visor: {{ $order->gift_visor_color }} · x1</div>
        </div>
        <div class="product-price">{{ __('regalo_visera.gratis', [], $order->idioma()) }}</div>
      </div>
    @endif

    <div class="divider"></div>
    <div class="row"><span class="row-k">Subtotal</span><span class="row-v">${{ number_format($order->subtotal, 2) }}</span></div>
    @if($order->discount > 0)
      <div class="row"><span class="row-k">Descuento</span><span class="row-v">-${{ number_format($order->discount, 2) }}</span></div>
    @endif
    <div class="row">
      <span class="row-k">Envío{{ $order->shipping_method_name ? ' · ' . $order->shipping_method_name : '' }}</span>
      <span class="row-v">{{ $order->shipping > 0 ? '$' . number_format($order->shipping, 2) : 'Gratis' }}</span>
    </div>
    @if($order->tax > 0)
      <div class="row"><span class="row-k">Sales tax ({{ $order->address?->state }})</span><span class="row-v">${{ number_format($order->tax, 2) }}</span></div>
    @endif
    <div class="total-row"><span class="total-k">Total</span><span class="total-v">${{ number_format($order->total, 2) }}</span></div>
    @if(! empty($cobrado))
      <div class="row"><span class="row-k">Cobrado</span><span class="row-v">{{ $cobrado }}</span></div>
    @endif
  </div>

  @if($order->address)
    <div class="box">
      <div class="row"><span class="row-k">Entregar a</span><span class="row-v">{{ $order->address->full_name }}</span></div>
      <div class="row"><span class="row-k">Dirección</span><span class="row-v">{{ $order->address->address_line }}</span></div>
      <div class="row"><span class="row-k">Ciudad</span><span class="row-v">{{ $order->address->city }}, {{ $order->address->country }}</span></div>
    </div>
  @endif

  <div class="steps">
    <div class="step"><div class="step-dot step-done">✓</div><div class="step-label">Pagado</div></div>
    <div class="step"><div class="step-dot step-current">2</div><div class="step-label">Preparando</div></div>
    <div class="step"><div class="step-dot step-pending">3</div><div class="step-label">Enviado</div></div>
    <div class="step"><div class="step-dot step-pending">4</div><div class="step-label">Entregado</div></div>
  </div>

  <a href="{{ config('app.frontend_url') }}/orders/{{ $order->id }}" class="btn">Ver mi pedido</a>
@endsection
