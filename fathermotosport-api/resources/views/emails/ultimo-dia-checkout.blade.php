@php $t = fn (string $k, array $d = []) => __("ultimo_dia_checkout.{$k}", $d, $l); @endphp
{!! $nombre ? $t('hello', ['name' => $nombre]) : $t('hello_sin_nombre') !!}

@if($vivo)
{!! $t('intro_pendiente', ['order' => $order->order_number]) !!}
@else
{!! $t('intro_cancelado') !!}
@endif

@foreach($items as $item)
- {!! $item['name'] !!}{!! $item['size'] ? ' · '.$t('size').' '.$item['size'] : '' !!}
@if(! $vivo && $item['url'])
  {!! $item['url'] !!}
@endif
@endforeach

@if($vivo)
{!! $t('cta_pendiente') !!}
{!! $urlPago !!}
@else
{!! $t('cta_cancelado') !!}
{!! $urlTienda !!}
@endif

{!! $t('ayuda') !!}

{!! $t('bye') !!}
{!! $t('team') !!}
{!! $ventas !!}
{!! $web !!}
