# Changelog

## 2026-12-02 — Romper objeciones antes del pago (PR #99)
- Ficha: fecha estimada de llegada por país (selector; país = elegido / IP vía cookie `fms_geo` / navegador) y «Obtenlo antes de Navidad» solo si el plazo MÁXIMO llega al 24-dic (hoy: EE. UU., México, España, UE y Reino Unido hasta el 13-dic; no para Latam de 22–49 días).
- Ficha: preguntas rápidas (entrega, aduana, pagos, talla, desistimiento, confianza) con WhatsApp en aduana, talla y confianza; «¿Dudas de talla?» junto a la guía.
- Carrito y cajón: fecha de llegada + Navidad. Checkout: bloque de confianza junto al botón (Stripe, descriptor FATHERMOTOSPORT, rastreo, desistimiento, WhatsApp), WhatsApp en el aviso de aduana y Navidad en la opción de envío.
- Checkout: fuera BR, BO, PY y EC del selector; país por defecto EE. UU. (antes Bolivia).
- «También te puede interesar» sin productos agotados.
- Nueva página `/about` (Quiénes somos) con +6 años, +13.000 pedidos y FATHERSON IMP LLC (confirmado por Gerson), en footer y sitemap.
- Meta RMK carritos: creativos v2 (Soleluna 2018 en lugar del Mugello 2019 agotado; ES con «Pide hasta el 13 dic»). Recordatorio programado el 13-dic para quitar la fecha.

## 2026-12-02 — Nuevo producto: Visera para Casco AGV K1, K3 y K5
- Categoría Repuestos, marca AGV, USD 49,99. 15 colores como opciones (20 uds c/u = 300). Galería: portada + 15 fotos en fondo blanco 1000x1000; el selector de color cambia la foto.
- Etiqueta "Color" (en vez de "Diseño") en productos cuyo nombre contiene visera/visor.
- Pendiente confirmar con el proveedor: material (policarbonato) y filtro UV.

## 2026-12-02
- Hero: video de camaleón y cascos (sin sonido, bucle) en lugar del de Black Friday. Dos cortes: escritorio/tablet 16:9 y móvil 18:25; recursos en `fathermotosport-api/database/seed-assets/banners/`. El botón del hero va a `/catalog` (UTM `camaleon_cascos`). La migración 100001 tocó por error el banner inactivo id 5; la 100002 aplicó el cambio al activo (id 6). (PR #85, #87)
- Popup de bienvenida con ruleta: 5 % (95 % de probabilidad) y 10 % (5 %); el premio lo decide el servidor (`/popup/spin`) y para canjear son obligatorios correo y WhatsApp. (PR #82)
- Productos: campo `released_at` y orden "newest" por fecha de lanzamiento. (PR #82)
- Vercel bloqueó la cuenta Hobby por tope de 1M CDN requests; se usó el período de gracia único de 30 días (límites x3, vence ~2027-01-01). Pasar a Pro antes de esa fecha.
