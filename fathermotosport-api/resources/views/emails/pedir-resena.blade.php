{{--
  Pedido de reseña tras la entrega (PedirResenaMail). Cada producto con sus 5 estrellas:
  cada estrella es un enlace a la página de reseña con esa puntuación ya elegida.
  Mismas reglas de maquetación que payment-recovery.
--}}
@php
  $l = $emailLocale;
  $t = fn (string $clave, array $datos = []) => __("pedir_resena.{$clave}", $datos, $l);
@endphp
<!DOCTYPE html>
<html lang="{{ $l }}" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>{{ $t('subject') }}</title>
<style>
  @media only screen and (max-width: 480px) {
    .px { padding-left: 20px !important; padding-right: 20px !important; }
    .titulo { font-size: 24px !important; line-height: 31px !important; }
    .fondo { padding: 12px 8px !important; }
    .estrella { font-size: 30px !important; padding: 0 3px !important; }
  }
  @media (prefers-color-scheme: dark) {
    .fondo, .fondo-tabla { background: #000000 !important; }
  }
  a { text-decoration: none; }
</style>
</head>
<body style="margin:0; padding:0; background:#F2F2F2; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;" bgcolor="#F2F2F2">

<div style="display:none; max-height:0; max-width:0; overflow:hidden; opacity:0; mso-hide:all; font-size:1px; line-height:1px; color:#F2F2F2;">
  {{ $t('preheader') }}&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;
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
                <td bgcolor="#2A2310" style="background:#2A2310; border:1px solid #5C4B1F; border-radius:20px; padding:5px 14px; font-size:13px; line-height:18px; font-weight:600; color:#F5D27A;">
                  &#9733;&nbsp; {{ $t('badge') }}
                </td>
              </tr>
            </table>
            <p style="margin:20px 0 6px 0; font-size:15px; line-height:22px; color:#A3A3A3;">
              {{ $t('greeting') }}{{ $nombre ? ' '.$nombre : '' }},
            </p>
            <h1 class="titulo" style="margin:0 0 16px 0; font-size:27px; line-height:34px; font-weight:800; color:#FFFFFF;">{{ $t('title') }}</h1>
            <p style="margin:0; font-size:16px; line-height:25px; color:#E5E5E5;">{{ $t('body') }}</p>
            <p style="margin:18px 0 0 0; font-size:14px; line-height:20px; font-weight:700; color:#A3A3A3;">{{ $t('tap') }}</p>
          </td>
        </tr>

        @foreach($productos as $producto)
          <tr>
            <td class="px" style="padding:14px 32px 0 32px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#121212"
                     style="background:#121212; border:1px solid #262626; border-radius:12px;">
                <tr>
                  <td style="padding:16px 18px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        @if($producto['image'])
                          <td width="72" valign="middle" style="width:72px; padding-right:14px;">
                            <img src="{{ $producto['image'] }}" width="72" height="72" alt="{{ $producto['name'] }}"
                                 style="display:block; width:72px; height:72px; border-radius:8px; border:0; object-fit:cover; background:#FFFFFF;">
                          </td>
                        @endif
                        <td valign="middle">
                          <div style="font-size:15px; line-height:21px; font-weight:700; color:#FFFFFF;">{{ $producto['name'] }}</div>
                          <div style="margin-top:6px; white-space:nowrap;">
                            @foreach($producto['stars'] as $n => $url)
                              <a href="{{ $url }}" class="estrella" title="{{ $t('stars', ['n' => $n]) }}" aria-label="{{ $t('stars', ['n' => $n]) }}"
                                 style="display:inline-block; padding:0 2px; font-size:28px; line-height:32px; color:#F5C542; text-decoration:none;">&#9733;</a>
                            @endforeach
                          </div>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
        @endforeach

        <tr>
          <td class="px" style="padding:18px 32px 0 32px;">
            <p style="margin:0; font-size:14px; line-height:22px; color:#BDBDBD;">{{ $t('photo_hint') }}</p>
          </td>
        </tr>

        <tr>
          <td class="px" style="padding:24px 32px 0 32px;">
            <!--[if mso]>
            <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $urlResena }}"
                         style="height:56px; v-text-anchor:middle; width:536px;" arcsize="18%" stroke="f" fillcolor="#E8001D">
              <w:anchorlock/>
              <center style="color:#FFFFFF; font-family:Arial,sans-serif; font-size:17px; font-weight:bold;">{{ $t('button') }}</center>
            </v:roundrect>
            <![endif]-->
            <!--[if !mso]><!-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td align="center" bgcolor="#E8001D" style="background:#E8001D; border-radius:12px;">
                  <a href="{{ $urlResena }}" target="_blank"
                     style="display:block; padding:18px 24px; font-size:17px; line-height:22px; font-weight:800; letter-spacing:0.5px; color:#FFFFFF; text-decoration:none; border-radius:12px;">
                    {{ $t('button') }}
                  </a>
                </td>
              </tr>
            </table>
            <!--<![endif]-->
          </td>
        </tr>

        <tr>
          <td class="px" style="padding:20px 32px 0 32px;">
            <p style="margin:0; font-size:14px; line-height:22px; color:#BDBDBD;">{{ $t('problem') }}</p>
          </td>
        </tr>

        <tr><td style="height:32px; line-height:32px; font-size:13px;">&nbsp;</td></tr>

        <tr>
          <td class="px" bgcolor="#050505" align="center" style="background:#050505; border-top:1px solid #1C1C1C; padding:22px 32px; font-size:13px; line-height:21px; color:#8F8F8F;">
            {{ $nombreTienda }}<br>
            {{ $t('footer_reason', ['number' => $order->order_number]) }}<br>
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
