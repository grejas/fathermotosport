@php
  $t = fn (string $k, array $d = []) => __("recordar_pago.{$k}", $d, $l);
@endphp
{!! $nombre ? $t('hello', ['name' => $nombre]) : $t('hello_anon') !!}
@if($nota)

{!! $nota !!}
@endif

{!! $t('intro', ['order' => $order->order_number]) !!}

@foreach($items as $item)
- {!! $item['quantity'] !!}x {!! $item['name'] !!}{!! $item['size'] ? ' ('.$t('size').' '.$item['size'].')' : '' !!}
@endforeach

{!! $t('total') !!}: {!! $monto !!}{!! $metodo === 'mercadopago_mx' ? ' · '.$t('via_mp') : '' !!}

{!! $oxxo ? $t('pay_oxxo') : ($metodo === 'mercadopago_mx' ? $t('pay_mp') : $t('pay')) !!}
{!! $url !!}
@if($vence)

{!! $oxxo ? $t('oxxo_until', ['date' => $vence]) : $t('reserved_until', ['date' => $vence]) !!}
@endif

{!! $t('trust') !!}

{!! $t('help') !!}

{!! $t('bye') !!}
{!! $t('team') !!}
{!! $ventas !!}
{!! $web !!}
