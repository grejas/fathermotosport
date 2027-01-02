{{-- Saludo de Año Nuevo a clientes que pagaron en los últimos meses (AnoNuevoClienteMail). Misma estética que los correos de ventas@; el cupón solo aparece si se pasa --cupon. --}}
<!DOCTYPE html>
<html lang="{{ $l }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>{{ $tx['subject'] }}</title>
<style>
  @media only screen and (max-width: 480px) {
    .px { padding-left: 20px !important; padding-right: 20px !important; }
    .titulo { font-size: 24px !important; line-height: 31px !important; }
        .fondo { padding: 12px 8px !important; }
  }
  @media (prefers-color-scheme: dark) { .fondo, .fondo-tabla { background: #000000 !important; } }
  a { text-decoration: none; }
</style>
</head>
<body style="margin:0; padding:0; background:#F2F2F2;" bgcolor="#F2F2F2">
<div style="display:none; max-height:0; max-width:0; overflow:hidden; opacity:0; mso-hide:all; font-size:1px; line-height:1px; color:#F2F2F2;">
  {{ $tx['preheader'] }}&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;
</div>
<table role="presentation" class="fondo-tabla" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F2F2F2" style="background:#F2F2F2;">
  <tr>
    <td class="fondo" align="center" style="padding:32px 12px;">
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
                  &#9679;&nbsp; {{ $tx['badge'] }}
                </td>
              </tr>
            </table>
            <p style="margin:20px 0 6px 0; font-size:15px; line-height:22px; color:#A3A3A3;">{{ $tx['greeting'] }}{{ $nombre ? ' '.$nombre : '' }},</p>
            <h1 class="titulo" style="margin:0 0 16px 0; font-size:27px; line-height:34px; font-weight:800; color:#FFFFFF;">{{ $tx['title'] }}</h1>
            <p style="margin:0; font-size:16px; line-height:25px; color:#E5E5E5;">{{ $tx['body'] }}</p>
            <p style="margin:14px 0 0 0; font-size:16px; line-height:25px; color:#E5E5E5;">{{ $tx['body2'] }}</p>
          </td>
        </tr>
        @if($codigo)
        <tr>
          <td class="px" style="padding:24px 32px 0 32px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td align="center" bgcolor="#141414" style="background:#141414; border:1px dashed #C9A84C; border-radius:14px; padding:20px 16px;">
                  <p style="margin:0 0 6px 0; font-size:17px; line-height:24px; font-weight:800; color:#FFFFFF;">{{ $tx['coupon_title'] }}</p>
                  <p style="margin:0 0 10px 0; font-size:13px; line-height:19px; color:#A3A3A3;">{{ $tx['coupon_label'] }}</p>
                  <p style="margin:0; font-size:26px; line-height:32px; font-weight:800; letter-spacing:3px; color:#C9A84C;">{{ $codigo }}</p>
                  <p style="margin:10px 0 0 0; font-size:13px; line-height:19px; color:#A3A3A3;">{{ $tx['coupon_valid'] }}</p>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        @endif
        <tr>
          <td class="px" style="padding:28px 32px 0 32px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td align="center" bgcolor="#E8001D" style="background:#E8001D; border-radius:12px;">
                  <a href="{{ $urlBoton }}" target="_blank" style="display:block; padding:17px 24px; font-size:16px; line-height:22px; font-weight:800; color:#FFFFFF; text-decoration:none; border-radius:12px;">{{ $tx['button'] }}</a>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td class="px" style="padding:20px 32px 0 32px;">
            <p style="margin:0; font-size:14px; line-height:22px; color:#BDBDBD;">{{ $tx['help'] }}</p>
            @if($whatsapp)
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:14px;">
                <tr>
                  <td bgcolor="#0F2A1A" style="background:#0F2A1A; border:1px solid #25D366; border-radius:10px;">
                    <a href="{{ $whatsapp }}" target="_blank" style="display:block; padding:11px 18px; font-size:14px; line-height:18px; font-weight:700; color:#25D366; text-decoration:none;">&#128172;&nbsp; WhatsApp</a>
                  </td>
                </tr>
              </table>
            @endif
          </td>
        </tr>
        <tr><td style="height:32px; line-height:32px; font-size:13px;">&nbsp;</td></tr>
        <tr>
          <td class="px" bgcolor="#050505" align="center" style="background:#050505; border-top:1px solid #1C1C1C; padding:22px 32px; font-size:13px; line-height:21px; color:#8F8F8F;">
            FatherMotoSport<br>{{ $tx['footer'] }}<br>
            <a href="{{ $urlBaja }}" style="color:#8F8F8F; text-decoration:underline;">{{ $tx['unsubscribe'] }}</a>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
