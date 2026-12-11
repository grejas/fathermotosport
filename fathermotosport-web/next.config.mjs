import createNextIntlPlugin from "next-intl/plugin";

const withNextIntl = createNextIntlPlugin("./i18n.ts");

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
      {
        source: "/media/v/:path*",
        headers: [
          { key: "Cache-Control", value: "public, max-age=604800, immutable" },
          { key: "Vercel-CDN-Cache-Control", value: "public, max-age=2592000" },
        ],
      },
    ];
  },
  // Fotos en el mismo dominio de la tienda (/media/v/... → API /storage/v/...): el
  // navegador reutiliza la conexión que ya abrió para la página y no paga DNS + TLS
  // de otro dominio antes de la foto principal (LCP en móvil). La CDN de Vercel las
  // guarda 30 días; las variantes /v/{ancho}/ no cambian una vez generadas.
  async rewrites() {
    return [{ source: "/media/:path*", destination: "https://api.fathermotosport.com/storage/:path*" }];
  },
  async redirects() {
    return [{ source: "/black-friday", destination: "/catalog", permanent: true }];
  },
  images: {
    // El optimizador de Vercel devolvía 402 (OPTIMIZED_IMAGE_REQUEST_PAYMENT_REQUIRED)
    // con 208K imágenes sobre una cuota de 100K, y ninguna imagen del sitio cargaba.
    // Ahora se optimiza en origen: el loader pide a la API una versión WebP al ancho
    // justo (/storage/v/{ancho}/...), que se genera una vez y queda como archivo
    // estático. Sin cuota y sin pagar por visita.
    loader: "custom",
    loaderFile: "./lib/imageLoader.ts",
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
