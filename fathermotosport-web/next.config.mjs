import createNextIntlPlugin from "next-intl/plugin";

const withNextIntl = createNextIntlPlugin("./i18n.ts");

/**
 * URLs viejas (tienda anterior, anuncios, enlaces externos) que hoy dan 404 → su destino
 * más parecido en el catálogo actual. Si no hay un producto equivalente, la categoría.
 * Cada ruta vieja se redirige también con /es, /en y /pt delante, directo al destino del
 * mismo idioma (sin pasar por la regla general /es/:path*).
 */
const CASCOS = "/catalog?category=1";
const URLS_VIEJAS = [
  // Casco de despedida de Rossi: no hay uno equivalente seguro en el catálogo.
  ["/product/agv-pista-gp-r-rossi-retirada", CASCOS],
  // Artículo del sitio viejo sobre el Pista GP R: no existe en el blog actual.
  ["/casco-agv-pista-gp-r-el-favorito-de-los-corredores-de-motogp", CASCOS],
  // No hay un Pista GP R Military en el catálogo.
  ["/product/pista-gp-r-military", CASCOS],
  // El mismo casco réplica Yamaha R1/R1M.
  ["/product/agv-pista-gp-r-yamaha-r1", "/product/casco-agv-pista-gp-r-yamaha-r1m"],
  // Producto viejo sin equivalente claro (no se sabe de qué categoría era): al catálogo.
  ["/product/evo-4-2", "/catalog"],
  // Search Console (1-ene-2027), "Duplicada sin canónica": slugs de antes del renombrado de
  // productos que hoy dan 404. Van a la ficha actual del mismo producto.
  ["/product/agv-pista-gp-r-black", "/product/casco-agv-pista-gp-r-black"],
  ["/product/agv-pista-gp-rr-black-carbon", "/product/casco-agv-pista-gp-rr-black-carbon"],
  ["/product/agv-pista-gpr-gold", "/product/casco-agv-pista-gp-r-gold"],
  ["/product/agv-pista-gp-r-performante-carbonred", "/product/casco-agv-pista-gp-rr-performante-carbonred"],
  ["/product/casco-agv-carbono-iridiscente", "/product/casco-agv-pista-gp-r-carbon-iridium"],
  ["/product/casco-agv-pista-gp-r-joan-mir-world-champion-2020", "/product/casco-agv-pista-gp-r-joan-mir-world-champion"],
  ["/product/ruroc-atlas-40-x-serpiente-rheon", "/product/casco-ruroc-atlas-40-serpente"],
  ["/product/shoei-x-fourteen-marquez-6-tc-1", "/product/casco-shoei-x-fourteen-marquez-6-tc-1"],
  ["/product/alpinestars-kanga-v2-waist-bag-black-gold", "/product/rinonera-alpinestars-kanga-v2-waits-blackgold"],
  ["/product/rinonera-alpinestars-kanga-v2-waist-bag-black-gold", "/product/rinonera-alpinestars-kanga-v2-waits-blackgold"],
  ["/product/alpinestars-kanga-v2-waist-bag-redfluo", "/product/rinonera-alpinestars-kanga-v2-waist-redfluo"],
  ["/product/rinonera-alpinestars-mm9-waist-bag-bluered", "/product/rinonera-alpinestars-mm93-waist-bluered"],
  ["/product/alpinestars-mm93-twin-ring-v2", "/product/guantes-alpinestars-mm93-twin-ring-v2-r"],
  // Mismo caso, pero sin una ficha equivalente segura: a cascos o al catálogo.
  ["/product/agv-pista-gp-r-en-la-grafica", CASCOS],
  ["/product/agv-pista-gp-r-misano-2015-pop", CASCOS],
  ["/product/agv-pista-gp-rossi-project-46-0", CASCOS],
  ["/product/casco-agv-pista-gp-r-rossi-winter-test-2021", CASCOS],
  ["/product/casco-agv-pista-gp-rr-black-brillante", CASCOS],
  ["/product/alpinestars-supertch-r10-arius-rojo", CASCOS],
  ["/product/guantes-alpinestars-gp-pro-r4", "/catalog"],
];
const PREFIJOS = [
  ["", ""],
  ["/es", ""],
  ["/en", "/en"],
  ["/pt", "/pt"],
];
const redireccionesViejas = URLS_VIEJAS.flatMap(([origen, destino]) =>
  PREFIJOS.map(([prefijo, idioma]) => ({ source: `${prefijo}${origen}`, destination: `${idioma}${destino}`, statusCode: 301 }))
);

/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  // Black Friday 2026 terminó: los enlaces viejos (anuncios, TikTok, correos) van al catálogo.
  // Cabeceras de seguridad básicas: nadie puede meter la tienda en un iframe ajeno
  // (clickjacking del checkout), el navegador no adivina tipos de archivo y la URL
  // completa no se filtra a otros sitios. No se toca "payment" (Apple/Google Pay).
  async headers() {
    return [
      {
        source: "/:path*",
        headers: [
          { key: "Content-Security-Policy", value: "frame-ancestors 'self'" },
          { key: "X-Frame-Options", value: "SAMEORIGIN" },
          { key: "X-Content-Type-Options", value: "nosniff" },
          { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
          { key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=()" },
        ],
      },
    ];
  },
  // Fotos en el mismo dominio de la tienda (/media/v/... → API /storage/v/...): el
  // navegador reutiliza la conexión que ya abrió para la página y no paga DNS + TLS
  // de otro dominio antes de la foto principal (LCP en móvil). La CDN de Vercel las
  // guarda 30 días; las variantes /v/{ancho}/ no cambian una vez generadas.
  // /media/* lo sirve app/media/[...path]/route.ts (reintenta 429 y no cachea errores).
  async redirects() {
    // Soleluna 2022 cargado dos veces (9-dic-2026): queda la ficha original, con fotos y reseñas.
    const soleluna = { de: "casco-agv-pista-gp-r-soleluna-2022", a: "casco-pista-gp-r-soleluna-2022" };
    return [
      { source: "/black-friday", destination: "/catalog", permanent: true },
      { source: `/product/${soleluna.de}`, destination: `/product/${soleluna.a}`, permanent: true },
      { source: `/:locale(en|pt)/product/${soleluna.de}`, destination: `/:locale/product/${soleluna.a}`, permanent: true },
      { source: `/es/product/${soleluna.de}`, destination: `/product/${soleluna.a}`, permanent: true },
      ...redireccionesViejas,
      // El español va sin prefijo (localePrefix "as-needed"): /es/... no es una ruta propia,
      // el middleware solo la mandaba con un 307 temporal a la misma ruta sin /es. Con un 301
      // los buscadores pasan la señal a la URL buena. Va al final: las reglas de arriba ganan.
      { source: "/es", destination: "/", statusCode: 301 },
      { source: "/es/:path*", destination: "/:path*", statusCode: 301 },
    ];
  },
  images: {
    // El optimizador de Vercel devolvía 402 (OPTIMIZED_IMAGE_REQUEST_PAYMENT_REQUIRED)
    // con 208K imágenes sobre una cuota de 100K, y ninguna imagen del sitio cargaba.
    // Ahora se optimiza en origen: el loader pide a la API una versión WebP al ancho
    // justo (/storage/v/{ancho}/...), que se genera una vez y queda como archivo
    // estático. Sin cuota y sin pagar por visita.
    loader: "custom",
    loaderFile: "./lib/imageLoader.ts",
    // 320 es un ancho que la API genera (ver ANCHOS en el loader); sin él, el navegador saltaba al de 640.
    imageSizes: [16, 32, 48, 64, 96, 128, 256, 320, 384],
    // `formats` y `remotePatterns` no aplican con loader propio: se conservan por si
    // algún día se vuelve al optimizador de Next.
    formats: ["image/webp", "image/avif"],
    remotePatterns: [
      // Desarrollo local: imágenes servidas desde el storage de Laravel (:8000)
      {
        protocol: "http",
        hostname: "localhost",
        port: "8000",
        pathname: "/storage/**",
      },
      {
        protocol: "http",
        hostname: "127.0.0.1",
        port: "8000",
        pathname: "/storage/**",
      },
      // Producción: API Laravel en Hostinger (storage local vía storage:link)
      {
        protocol: "https",
        hostname: "api.fathermotosport.com",
        pathname: "/storage/**",
      },
      // Producción: Cloudflare R2 / dominio de storage
      {
        protocol: "https",
        hostname: "storage.fathermotosport.com",
        pathname: "/**",
      },
      {
        protocol: "https",
        hostname: "**.r2.cloudflarestorage.com",
        pathname: "/**",
      },
    ],
  },
};

export default withNextIntl(nextConfig);
