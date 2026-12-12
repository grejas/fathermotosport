# Changelog

## 2026-12-11 — Diagnóstico de ventas, checkout móvil y recuperación (PR #205, #208, #209, #211)
- **Checkout móvil roto desde el 8-dic (PR #211):** la tira de reseñas del checkout (`CheckoutReviews`, commit 9e1a7cf del 8-dic) ensanchaba la grilla sin columnas y el formulario medía ~796 px en un celular de 390. Se fija `grid-cols-1` / `minmax(0,1fr)`. Verificado en producción: 390 px en checkout y ficha. Coincide con la caída de ventas (Meta: 203 inicios de checkout y 1 compra en 7 días).
- PR #205: correos de dominios de prueba (example.com, .test…) se tratan como internos (`MAIL_DOMINIOS_PRUEBA`).
- PR #208: ficha OXXO por correo a las 2 h y 24 h antes de vencer; push al equipo a los 10 min de un pedido sin pagar con link de WhatsApp y mensaje listo (`pedidos:avisar-sin-pagar`); Checkout Pro de Mercado Pago con hasta 12 cuotas.
- PR #209: `whatsapp:recuperar` desde 30 min (antes 60) e incluye pendientes de `mercadopago_mx`. El workflow entrega `MERCADOPAGO_*` a scripts `mp-*` (`scripts/mp-credenciales.sh` los pasa al .env y verifica sin cobrar).
- **Bloqueo:** Meta rechaza el envío del WhatsApp automático ("Application does not have permission"): el número está en coexistencia con ManyChat. Se activa con el secret `MANYCHAT_API_KEY` (+ saldo en la billetera de WhatsApp de ManyChat) y `scripts/wa-manychat-setup.sh`. Plantillas `fms_pedido_pendiente` es/en/pt APPROVED.
- Mercado Pago: sin credenciales de API (token vacío). Meses sin intereses posibles con el link de pago (Tu negocio → Costos → Checkout); pendiente que Gerson los active y elija plazos (recomendado 3 y 6, desde ~MXN 3,000).
- Píxel: valores de AddToCart revisados por campaña, coherentes con los precios (no hay inflación).
- FMS-0170 marcado como contactado a mano (no recibe el WhatsApp automático).

## 2026-12-10 — Promo 12.12 (PR #196)
- Precios con fin el 13-dic 00:00 hora de Bolivia (`sale_ends_at` 04:00 UTC): cascos de 430 a 399; hoodies (cat. 9) -15%; guantes (cat. 2) -10%; repuestos AGV Pista GP R (15 productos de la cat. 10 y el pinlock) -10%. 107 productos en oferta; al vencer vuelven solos al precio de lista. Script `promo-1212-precios.sh`.
- Web: bloque 12.12 en la home con cuenta regresiva (`Promo1212`, reemplaza al 11.11), catálogo `?on_sale=1` con franja, etiqueta «12.12» en las tarjetas y banner «Oferta 12.12» en la ficha.
- API: filtro `on_sale` en `/products`; campañas manuales con `segmento.excluir_compradores` (fuera quien pagó o tiene pedido en curso); comando `carritos:promo-1212` y correo `CheckoutPerdido1212Mail` para checkouts perdidos (sale de ventas@, un correo por persona, paso 4 en `cart_recovery_step`).
- Campaña #10 «12.12 · Ofertas» a clientes con correo comprobado + popup con consentimiento (250); 13 checkouts perdidos enviados y 10 pendientes por el tope diario (100/día de Resend).
- Casco Soleluna 2022 nuevo: se quitó la 2.ª imagen.

## 2026-12-02 — Vercel en plan Pro
- Gerson pasó Vercel a Pro (17:15 La Paz); se publica la web pendiente de #104 y #105.

## 2026-12-02 — Visera de regalo (PR #104) y SEO/confianza
- Correo de 72 h: visera extra gratis del color elegido si el carrito tenía casco; firma HMAC del pedido abandonado, 7 días, un uso, solo con casco. Checkout con selector de color; queda en el pedido (panel y correos). El build web de #104 lo rechazó Vercel por límite del plan Hobby: se publica con este PR.
- JSON-LD del producto: envío gratis (OfferShippingDetails) a los destinos de la web y BreadcrumbList.
- Ficha: sin reseñas ya no se muestran 5 estrellas vacías ni «0 reseñas».
- robots: /review fuera del índice.
- framer-motion con LazyMotion + domAnimation (m): ~75 KB menos de JS en la ficha.
- Decisiones de Gerson (2-dic): aduana como está; ícono «Garantía legal»; cambio de talla con envío de vuelta a cargo del cliente y nuevo envío gratis (FAQ, política, correo de recuperación paso 2). JSON-LD con MerchantReturnPolicy por país (plazos legales, envío de vuelta a cargo del cliente).
- Vercel Hobby: límite diario de despliegues alcanzado el 2-dic (~16:30 La Paz); la web de #104 y de este PR sale cuando se libere.

## 2026-12-02 — Recuperación de carritos y pedido de reseña (PR #101, #102)
- `carritos:recuperar` (cada 15 min): 3 correos desde ventas@ a 1 h, 24 h y 72 h del pedido no pagado (ventana de 24 h por paso, nunca atrasados). Paso 2 responde envío/aduana/talla/pagos/desistimiento; paso 3 trae la promo de 2 cascos si está activa. «Obtenlo antes de Navidad» con la misma regla de la web. Nunca a quien compró después, a abandonos viejos del mismo correo, bajas, correos @fathermotosport.com, venta cruzada ni pagos manuales.
- Botón «Retomar mi compra» → `/cart?recuperar=ID&t=TOKEN`: la web vuelve a cargar productos, talla y visor (`GET /cart/restore/{order}`). Probado en producción con FMS-0106 (pedido de prueba a ventas@, se cancela solo).
- `resenas:pedir` (diario 11:00 La Paz): 3 días después de `delivered_at` (o 20 de `shipped_at` si no se marcó la entrega). Estrellas en el correo → `/review/{id}?t=` con la puntuación elegida; reseña sin cuenta (reviews.user_id opcional + order_id/author_name/author_country), queda pendiente de aprobación. Sin etiqueta pública de «compra verificada» (decisión previa).
- Baja de un clic firmada (`ventas.unsubscribe`), guarda en mail_unsubscribes.
- Correo de pago pendiente: sin PayPal, responde a ventas@, ya no dice «único aviso».
- Ficha: los videos sin poster usan la primera foto (LCP móvil 7,3 s → 6,3 s; nota 56 → 64).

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
- Hero: vuelve el primer video de la web (presentación de FatherMotoSport, 2:33, con sonido → modo VSL), recomprimido desde `storage/app/originales/banners/videos/01M4RKV8DHBNED9XWYJMZ2NHJX.mp4`: `fms-hero-720.mp4` (escritorio), `fms-hero-m.mp4` (celular 18:25) y póster. Banner activo id 6; el camaleón queda en el inactivo id 5. Script `scripts/restaurar-video-hero-original.sh`.
- Hero: video de camaleón y cascos (sin sonido, bucle) en lugar del de Black Friday. Dos cortes: escritorio/tablet 16:9 y móvil 18:25; recursos en `fathermotosport-api/database/seed-assets/banners/`. El botón del hero va a `/catalog` (UTM `camaleon_cascos`). La migración 100001 tocó por error el banner inactivo id 5; la 100002 aplicó el cambio al activo (id 6). (PR #85, #87)
- Popup de bienvenida con ruleta: 5 % (95 % de probabilidad) y 10 % (5 %); el premio lo decide el servidor (`/popup/spin`) y para canjear son obligatorios correo y WhatsApp. (PR #82)
- Productos: campo `released_at` y orden "newest" por fecha de lanzamiento. (PR #82)
- Vercel bloqueó la cuenta Hobby por tope de 1M CDN requests; se usó el período de gracia único de 30 días (límites x3, vence ~2027-01-01). Pasar a Pro antes de esa fecha.
