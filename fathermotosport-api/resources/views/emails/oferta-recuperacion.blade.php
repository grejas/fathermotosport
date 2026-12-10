@php
  $t = fn (string $k, array $d = []) => __("oferta_recuperacion.{$k}", $d, $l);
@endphp
{!! $nombre ? $t('hello', ['name' => $nombre]) : $t('hello_anon') !!}
@if($nota)

{!! $nota !!}
@endif

{!! $t('intro', ['order' => $order->order_number]) !!}

@foreach($items as $item)
- {!! $item['quantity'] !!}x {!! $item['name'] !!}{!! $item['size'] ? ' ('.$t('size').' '.$item['size'].')' : '' !!}
@if($item['video'])
  {!! $t('video') !!} {!! $item['video'] !!}
@endif
@if($item['url'])
  {!! $t('product') !!} {!! $item['url'] !!}
@endif
@endforeach

@if($fijo)
{!! $t('offer_fixed', ['amount' => $pct, 'code' => $codigo, 'date' => $hora['date'], 'hour' => $hora['hour'], 'zone' => $hora['zone']]) !!}
@else
{!! $t('offer', ['pct' => $pct, 'code' => $codigo, 'date' => $vence]) !!}
@endif

{!! $t('cta') !!}
{!! $urlCarrito !!}

{!! $t('help') !!}

{!! $t('bye') !!}
{!! $t('team') !!}
{!! $ventas !!}
{!! $web !!}
