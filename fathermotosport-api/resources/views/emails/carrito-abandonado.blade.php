{{--
  Secuencia de recuperación de carrito (CarritoAbandonadoMail, pasos 1–3). Misma estética
  y mismas reglas que payment-recovery: tablas, estilos en línea, 600 px, nada bajo 13 px,
  colores en hex con bgcolor. Sale de ventas@ y lleva baja de un clic al pie.
--}}
@php
  $l = $emailLocale;
  $t = fn (string $clave, array $datos = []) => __("carrito_abandonado.{$clave}", $datos, $l);
  $dinero = fn ($valor) => '$'.number_format((float) $valor, 2);
  $p = $clave;
@endphp
<!DOCTYPE html>
<html lang="{{ $l }}" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>{{ $t("$p.subject") }}</title>
<!--[if mso]>
<noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript>
<![endif]-->
<style>
  @media only screen and (max-width: 480px) {
    .px { padding-left: 20px !important; padding-right: 20px !important; }
    .titulo { font-size: 24px !important; line-height: 31px !important; }
    .fondo { padding: 12px 8px !important; }
  }
  @media (prefers-color-scheme: dark) {
    .fondo, .fondo-tabla { background: #000000 !important; }
  }
  a { text-decoration: none; }
</style>
</head>
<body style="margin:0; padding:0; background:#F2F2F2; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;" bgcolor="#F2F2F2">

<div style="display:none; max-height:0; max-width:0; overflow:hidden; opacity:0; mso-hide:all; font-size:1px; line-height:1px; color:#F2F2F2;">
  {{ $t("$p.preheader") }}&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;
</div>

<table role="presentation" class="fondo-tabla" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F2F2F2" style="background:#F2F2F2;">
  <tr>
    <td class="fondo" align="center" style="padding:32px 12px;">
      <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#0A0A0A"
             style="max-width:600px; width:100%; background:#0A0A0A; border-radius:16px; overflow:hidden; font-family:'Inter',Arial,Helvetica,sans-serif;">

        <tr>
          <td class="px" bgcolor="#E8001D" style="background:#E8001D; padding:22px 32px;">
            <a href="{{ $urlTienda }}" style="font-size:19px; line-height:24px; font-weight:700; letter-spacing:1px; color:#FFFFFF; text-decoration:none;"><span style="color:#FFC2C9;">Father</span>MotoSport</a>
          </td>
        </tr>

        <tr>
          <td class="px" style="padding:32px 32px 8px 32px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td bgcolor="#2A1215" style="background:#2A1215; border:1px solid #5C1F27; border-radius:20px; padding:5px 14px; font-size:13px; line-height:18px; font-weight:600; color:#FF8A98;">
                  &#9679;&nbsp; {{ $t('badge') }}
                </td>
              </tr>
            </table>

            <p style="margin:20px 0 6px 0; font-size:15px; line-height:22px; color:#A3A3A3;">
              {{ $t('greeting') }}{{ $nombre ? ' '.$nombre : '' }},
            </p>
            <h1 class="titulo" style="margin:0 0 16px 0; font-size:27px; line-height:34px; font-weight:800; color:#FFFFFF;">
              {{ $t("$p.title") }}
            </h1>
            <p style="margin:0; font-size:16px; line-height:25px; color:#E5E5E5;">{{ $t("$p.body") }}</p>

            @if($navidad)
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:18px;">
                <tr>
                  <td bgcolor="#0E2A1F" style="background:#0E2A1F; border:1px solid #1F5C43; border-radius:10px; padding:14px 18px; font-size:15px; line-height:22px; font-weight:700; color:#5CE0A8;">
                    {{ $t('xmas', ['date' => $navidad]) }}
                  </td>
                </tr>
              </table>
            @endif
          </td>
        </tr>

        @if($paso === 2)
          {{-- Paso 2: las dudas típicas, una debajo de otra. --}}
          <tr>
            <td class="px" style="padding:20px 32px 0 32px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#121212"
                     style="background:#121212; border:1px solid #262626; border-radius:12px;">
                @foreach([1, 2, 3, 4, 5] as $n)
                  <tr>
                    <td style="padding:16px 20px; {{ $n > 1 ? 'border-top:1px solid #222222;' : '' }}">
                      <div style="font-size:15px; line-height:21px; font-weight:700; color:#FFFFFF;">{{ $t("faq.q$n") }}</div>
                      <div style="margin-top:4px; font-size:14px; line-height:21px; color:#BDBDBD;">{{ $t("faq.a$n") }}</div>
                    </td>
                  </tr>
                @endforeach
              </table>
            </td>
          </tr>
        @endif

        @if($regaloHasta)
          <tr>
            <td class="px" style="padding:20px 32px 0 32px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td bgcolor="#2A1215" style="background:#2A1215; border:2px dashed #E8001D; border-radius:12px; padding:18px 20px;">
                    <div style="font-size:17px; line-height:24px; font-weight:800; color:#FFFFFF;">{{ $t('paso3_regalo.gift', ['date' => $regaloHasta]) }}</div>
                    <div style="margin-top:6px; font-size:13px; line-height:19px; color:#FF8A98;">{{ $t('paso3_regalo.gift_note') }}</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
        @endif

        @if($paso === 3 && $promo)
          <tr>
            <td class="px" style="padding:20px 32px 0 32px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td bgcolor="#2A2310" style="background:#2A2310; border:1px solid #5C4B1F; border-radius:10px; padding:16px 18px; font-size:15px; line-height:23px; font-weight:700; color:#F5D27A;">
                    {{ $t('promo', ['percent' => $promo['percent'], 'min' => $promo['min']]) }}
                  </td>
                </tr>
              </table>
            </td>
          </tr>
        @endif

        {{-- Lo que dejó en el carrito. --}}
        <tr>
          <td class="px" style="padding:24px 32px 0 32px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#121212"
                   style="background:#121212; border:1px solid #262626; border-radius:12px;">
              <tr>
                <td style="padding:18px 20px 6px 20px; font-size:13px; line-height:18px; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:#A3A3A3;">
                  {{ $t('summary') }}
                </td>
              </tr>
              @foreach($order->items as $item)
                @php
                  $producto = $item->variant?->product;
                  $imagen = $miniaturas[$item->id] ?? null;
                  $detalle = collect([
                    $item->size ? $t('size').' '.$item->size : null,
                    $item->visor_color ? $t('visor').' '.$item->visor_color : null,
                    $t('quantity').': '.$item->quantity,
                  ])->filter()->implode(' · ');
                @endphp
                <tr>
                  <td style="padding:12px 20px; border-top:1px solid #222222;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        @if($imagen)
                          <td width="72" valign="top" style="width:72px; padding-right:14px;">
                            <img src="{{ $imagen }}" width="72" height="72" alt="{{ $producto?->name }}"
                                 style="display:block; width:72px; height:72px; border-radius:8px; border:0; object-fit:cover; background:#FFFFFF;">
                          </td>
                        @endif
                        <td valign="top">
                          <div style="font-size:15px; line-height:21px; font-weight:700; color:#FFFFFF;">{{ $producto?->name ?? $t('product') }}</div>
                          <div style="margin-top:3px; font-size:13px; line-height:19px; color:#A3A3A3;">{{ $detalle }}</div>
                        </td>
                        <td valign="top" align="right" style="padding-left:12px; white-space:nowrap; font-size:15px; line-height:21px; font-weight:700; color:#FFFFFF;">
                          {{ $dinero($item->subtotal) }}
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              @endforeach
            </table>
          </td>
        </tr>

        <tr>
          <td class="px" style="padding:28px 32px 0 32px;">
            <!--[if mso]>
            <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $urlRetomar }}"
                         style="height:56px; v-text-anchor:middle; width:536px;" arcsize="18%" stroke="f" fillcolor="#E8001D">
              <w:anchorlock/>
              <center style="color:#FFFFFF; font-family:Arial,sans-serif; font-size:17px; font-weight:bold;">{{ $regaloHasta ? $t('paso3_regalo.button') : $t('button') }}</center>
            </v:roundrect>
            <![endif]-->
            <!--[if !mso]><!-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td align="center" bgcolor="#E8001D" style="background:#E8001D; border-radius:12px;">
                  <a href="{{ $urlRetomar }}" target="_blank"
                     style="display:block; padding:18px 24px; font-size:17px; line-height:22px; font-weight:800; letter-spacing:0.5px; color:#FFFFFF; text-decoration:none; border-radius:12px;">
                    {{ $regaloHasta ? $t('paso3_regalo.button') : $t('button') }}
                  </a>
                </td>
              </tr>
            </table>
            <!--<![endif]-->
          </td>
        </tr>

        <tr>
          <td class="px" style="padding:20px 32px 0 32px;">
            <p style="margin:0; font-size:14px; line-height:22px; color:#BDBDBD;">{{ $t("$p.help") }}</p>
            @if($whatsapp)
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:14px;">
                <tr>
                  <td bgcolor="#0F2A1A" style="background:#0F2A1A; border:1px solid #25D366; border-radius:10px;">
                    <a href="{{ $whatsapp }}" target="_blank" style="display:block; padding:11px 18px; font-size:14px; line-height:18px; font-weight:700; color:#25D366; text-decoration:none;">
                      &#128172;&nbsp; {{ $t('whatsapp') }}
                    </a>
                  </td>
                </tr>
              </table>
            @endif
          </td>
        </tr>

        <tr><td style="height:32px; line-height:32px; font-size:13px;">&nbsp;</td></tr>

        <tr>
          <td class="px" bgcolor="#050505" align="center" style="background:#050505; border-top:1px solid #1C1C1C; padding:22px 32px; font-size:13px; line-height:21px; color:#8F8F8F;">
            {{ $nombreTienda }}<br>
            {{ $t('footer_reason') }}<br>
            <a href="{{ $urlBaja }}" style="color:#8F8F8F; text-decoration:underline;">{{ $t('unsubscribe') }}</a>
          </td>
        </tr>

      </table>
      <!--[if mso]></td></tr></table><![endif]-->
    </td>
  </tr>
</table>
</body>
</html>
