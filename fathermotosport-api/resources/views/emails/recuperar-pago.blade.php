@php
  $t = fn (string $k, array $d = []) => __("recuperar_pago.{$k}", $d, $l);
@endphp
{!! $nombre ? $t('hello', ['name' => $nombre]) : $t('hello_anon') !!}
@if($nota)

{!! $nota !!}
@endif

{!! $antes ? $t('intro_method', ['order' => $order->order_number, 'method' => $antes]) : $t('intro', ['order' => $order->order_number]) !!}

@foreach($items as $item)
- {!! $item['quantity'] !!}x {!! $item['name'] !!}{!! $item['size'] ? ' ('.$t('size').' '.$item['size'].')' : '' !!}
@endforeach

{!! $t('total') !!}: {!! $monto !!}

{!! $t('pay') !!}
{!! $url !!}

{!! $t('how') !!}

{!! $t('trust') !!}

{!! $t('help') !!}

{!! $t('bye') !!}
{!! $t('team') !!}
{!! $ventas !!}
{!! $web !!}
