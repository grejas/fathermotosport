# Estado actual — 2026-12-11

## Funcionando
- Checkout móvil corregido (PR #211). Pagos: Stripe (tarjeta/billeteras en MXN para México, OXXO, Afterpay/Affirm/Klarna/Scalapay), Mercado Pago manual por link, cripto, transferencias.
- Recuperación: correos 1 h / 24 h / 72 h (`carritos:recuperar`), ficha OXXO 2 h + 24 h antes de vencer, push al equipo a los 10 min con WhatsApp listo.
- Campaña 12.12 hasta el 13-dic 00:00 Bolivia; promos bloqueadas el 13-dic.

## Bloqueado (necesita a Gerson)
1. WhatsApp automático: secret `MANYCHAT_API_KEY` + saldo en ManyChat; luego correr `wa-manychat-setup.sh`.
2. Mercado Pago Checkout Pro: secrets `MERCADOPAGO_ACCESS_TOKEN`, `MERCADOPAGO_PUBLIC_KEY`, `MERCADOPAGO_WEBHOOK_SECRET`; luego `mp-credenciales.sh`.
3. Meses sin intereses: activarlos en Mercado Pago (vendedor absorbe) y decir los plazos para anunciarlos en la web.
4. Reactivar la campaña Meta Alas LED (FMS-026/027), pausada el 11-dic 11:37: solo con su OK.
5. Resend Pro (tope 100 correos/día), revocar token Hostinger "Claude - envio NAVIDAD20 10-dic".

## Datos útiles
- Meta 4–10 dic: USD 347 de gasto, 425 add to cart, 203 inicios de checkout, 1 compra.
- Resultados de la API: 13 tests fallan igual en main (PopupCorreos ×8, ShippingReturns ×4, WhatsappCampana ×1).
