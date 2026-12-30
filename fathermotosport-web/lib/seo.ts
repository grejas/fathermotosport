import { FREE_SHIPPING_COUNTRIES, WEB_SHIPPING_COUNTRIES } from "@/lib/data/shippingCountries";
import type { Metadata } from "next";
import { unstable_cache } from "next/cache";
import imageLoader from "@/lib/imageLoader";
import { CATALOGO_POR_PAGINA, type VistaCatalogo } from "@/lib/catalogoInicial";
import type { PaginatedResponse, Post, Product } from "@/lib/types";
import { finalPrice } from "@/lib/utils";
import { translateText } from "@/lib/utils/translate";

/** Dominio público (con www: es al que redirige fathermotosport.com). */
export const SITE_URL = (process.env.NEXT_PUBLIC_SITE_URL ?? "https://www.fathermotosport.com").replace(/\/$/, "");
export const SITE_NAME = "FatherMotoSport";

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "https://api.fathermotosport.com/api/v1";

/** Tag de caché de productos (lo puede invalidar Laravel por /api/revalidate). */
export const PRODUCTS_TAG = "products";

export const LOCALES = ["es", "pt", "en"] as const;
const DEFAULT_LOCALE = "es";
const OG_LOCALE: Record<string, string> = { es: "es_ES", pt: "pt_BR", en: "en_US" };

/** URL absoluta de una ruta en un idioma (localePrefix "as-needed": el español va sin prefijo). */
export function localeUrl(path: string, locale: string): string {
  const limpio = path === "/" ? "" : path.startsWith("/") ? path : `/${path}`;
  const prefijo = locale === DEFAULT_LOCALE ? "" : `/${locale}`;
  return `${SITE_URL}${prefijo}${limpio}` || SITE_URL;
}

/** Canonical + hreflang (es, pt, en y x-default) para una ruta. */
export function alternatesFor(path: string, locale: string): Metadata["alternates"] {
  return {
    canonical: localeUrl(path, locale),
    languages: {
      ...Object.fromEntries(LOCALES.map((l) => [l, localeUrl(path, l)])),
      "x-default": localeUrl(path, DEFAULT_LOCALE),
    },
  };
}

export function ogLocale(locale: string): string {
  return OG_LOCALE[locale] ?? OG_LOCALE.es;
}

const OG_ALT: Record<string, string> = {
  es: "FatherMotoSport: cascos y repuestos para la pista, envío gratis a 40 países",
  pt: "FatherMotoSport: capacetes e peças para a pista, frete grátis para 40 países",
  en: "FatherMotoSport: helmets and parts built for the track, free shipping to 40 countries",
};

/** Versión de la imagen: subirla al cambiar los JPG para que WhatsApp/Facebook no muestren la vieja en caché. */
const OG_VERSION = "3";

/** Imagen para compartir por defecto (1200×630, una por idioma) en páginas sin foto propia. */
export function ogImageDefault(locale: string) {
  const l = OG_ALT[locale] ? locale : DEFAULT_LOCALE;
  return { url: `/og/og-${l}.jpg?v=${OG_VERSION}`, width: 1200, height: 630, alt: OG_ALT[l] };
}

const SUFIJO_MARCA = " | FatherMotoSport";
const TITULO_MAX = 60;
const TITULO_TOLERANCIA = 66;

/**
 * Título para Google sin pasar de ~60 caracteres (lo que muestra sin cortar).
 * - Si el nombre cabe con " | FatherMotoSport", se deja a la plantilla del layout.
 * - Si no, va sin la marca (title.absolute).
 * - Si el nombre solo ya es largo, se quitan modelos del final de la lista "A / B / C"
 *   (se conserva el primero, p. ej. "para AGV Pista GP R"); si no hay lista, va
 *   completo, sin la marca.
 */
export function tituloSeo(nombre: string): string | { absolute: string } {
  const limpio = nombre.replace(/\s+/g, " ").trim();
  if (limpio.length + SUFIJO_MARCA.length <= TITULO_MAX) return limpio;
  if (limpio.length <= TITULO_MAX) return { absolute: limpio };
  const partes = limpio.split(" / ");
  while (partes.length > 1) {
    partes.pop();
    const candidato = partes.join(" / ");
    if (candidato.length <= TITULO_TOLERANCIA) return { absolute: candidato };
  }
  // Sin lista que acortar: el nombre completo sin la marca (mejor que una frase cortada).
  return { absolute: limpio };
}

/** Las URLs de storage traen espacios y acentos: se codifican para que WhatsApp y Google las lean. */
export function absoluteImage(url: string | null | undefined): string | undefined {
  if (!url) return undefined;
  try {
    return encodeURI(decodeURI(url));
  } catch {
    return url;
  }
}

/** Por encima de esto WhatsApp suele mostrar el link sin foto. */
const OG_MAX_BYTES = 300 * 1024;
const OG_WIDTH = 1280;

/** Peso de la foto original (HEAD), cacheado 1 día: no se pregunta en cada visita. */
const pesoImagen = unstable_cache(
  async (url: string): Promise<number | null> => {
    try {
      const res = await fetch(url, { method: "HEAD" });
      const largo = Number(res.headers.get("content-length"));
      return res.ok && largo > 0 ? largo : null;
    } catch {
      return null;
    }
  },
  ["og-image-peso"],
  { revalidate: 86_400, tags: [PRODUCTS_TAG] }
);

/**
 * Foto para compartir (og:image). Si la original pesa más de 300 KB (hay PNG de 2,4 MB),
 * se usa la versión WebP de 1280 px que genera la API (/storage/v/1280/...), que pesa
 * ~10 veces menos. Las livianas quedan tal cual (JPEG/PNG: máxima compatibilidad).
 */
export async function ogImage(url: string | null | undefined): Promise<string | undefined> {
  const original = absoluteImage(url);
  if (!original) return undefined;
  const liviana = imageLoader({ src: original, width: OG_WIDTH });
  if (liviana === original) return original;
  const peso = await pesoImagen(original);
  return peso !== null && peso > OG_MAX_BYTES ? liviana : original;
}

/** Texto plano corto para descripciones (la descripción del producto viene en HTML). */
export function plainText(html: string | null | undefined, max = 160): string {
  if (!html) return "";
  const txt = html
    .replace(/<[^>]*>/g, " ")
    .replace(/&nbsp;/g, " ")
    .replace(/&amp;/g, "&")
    .replace(/&quot;/g, '"')
    .replace(/&#0?39;/g, "'")
    .replace(/&[a-z]+;/gi, " ")
    .replace(/\s+/g, " ")
    .trim();
  return txt.length > max ? `${txt.slice(0, max - 1).replace(/\s+\S*$/, "")}…` : txt;
}

/**
 * Producto leído en el servidor (fetch nativo, Data Cache de 10 min) solo para los
 * metadatos y el JSON-LD. La ficha en sí la sigue pintando ProductClient.
 */
/**
 * El producto en el idioma de la página: la API devuelve nombre, descripción y ficha
 * traducidos (guardados en la base). Va por parámetro y no por cabecera porque la caché
 * de datos de Next distingue los fetch por URL.
 */
export async function getProductServidor(slug: string, locale = "es"): Promise<Product | null> {
  return (await leerProductoServidor(slug, locale)).producto;
}

/**
 * Igual, pero distingue "no existe" (la API contestó 404: la página responde 404) de "no se
 * pudo leer" (API caída: la ficha la intenta cargar el navegador, nunca un 404 falso).
 */
export async function leerProductoServidor(
  slug: string,
  locale = "es"
): Promise<{ producto: Product | null; noExiste: boolean }> {
  try {
    const idioma = locale === "es" ? "" : `?locale=${encodeURIComponent(locale)}`;
    const res = await fetch(`${API_URL}/products/${encodeURIComponent(slug)}${idioma}`, {
      headers: { Accept: "application/json" },
      next: { revalidate: 600, tags: [PRODUCTS_TAG] },
    });
    if (!res.ok) {
      // Solo el 404 en JSON es de Laravel. Uno en HTML es del servidor (mantenimiento, ruta
      // mal configurada) y no dice nada del producto: no se responde 404 por eso.
      const esDeLaApi = (res.headers.get("content-type") ?? "").includes("json");
      return { producto: null, noExiste: res.status === 404 && esDeLaApi };
    }
    const json = (await res.json()) as { data?: Product };
    return { producto: json.data ?? null, noExiste: false };
  } catch {
    return { producto: null, noExiste: false };
  }
}

/**
 * Una página del catálogo (mismo orden y tamaño que pide el navegador) para el HTML inicial.
 * Con límite de tiempo: si la API tarda o falla, null y el listado lo carga el navegador.
 */
export async function getCatalogoServidor(
  { category, onSale, page }: VistaCatalogo,
  locale: string
): Promise<PaginatedResponse<Product> | null> {
  if (category && !/^\d+$/.test(category)) return null;
  const q = new URLSearchParams({ sort: "recommended", page: String(page), per_page: String(CATALOGO_POR_PAGINA) });
  if (category) q.set("category", category);
  if (onSale) q.set("on_sale", "true");
  if (locale !== "es") q.set("locale", locale);
  try {
    const res = await fetch(`${API_URL}/products?${q}`, {
      headers: { Accept: "application/json" },
      next: { revalidate: 600, tags: [PRODUCTS_TAG] },
      signal: AbortSignal.timeout(5000),
    });
    if (!res.ok) return null;
    const json = (await res.json()) as PaginatedResponse<Product>;
    return Array.isArray(json.data) && json.meta ? json : null;
  } catch {
    return null;
  }
}

/** Primera página del blog en el idioma de la URL (sin el contenido, que la lista no usa). */
export async function getBlogServidor(locale: string): Promise<PaginatedResponse<Post> | null> {
  try {
    const idioma = locale === "es" ? "" : `&locale=${encodeURIComponent(locale)}`;
    const res = await fetch(`${API_URL}/posts?page=1${idioma}`, {
      headers: { Accept: "application/json" },
      next: { revalidate: 600 },
    });
    if (!res.ok) return null;
    const json = (await res.json()) as PaginatedResponse<Post>;
    if (!Array.isArray(json.data) || !json.meta) return null;
    const data = await Promise.all(
      json.data.map(async (post) => {
        const ligero = { ...post, content: "" };
        // Escrito a mano en ese idioma: tal cual. Si no, la misma traducción que el artículo.
        if (locale === "es" || post.translated) return ligero;
        const [title, excerpt] = await Promise.all([
          translateText(post.title, locale),
          post.excerpt ? translateText(post.excerpt, locale) : Promise.resolve(post.excerpt),
        ]);
        // Si la traducción falló vuelve el original: la tarjeta la reintenta en el navegador.
        return { ...ligero, title, excerpt, translated: title !== post.title };
      })
    );
    return { ...json, data };
  } catch {
    return null;
  }
}

/** Todas las páginas de un listado paginado de la API (para el sitemap). */
async function todasLasPaginas<T>(path: string, extra = ""): Promise<T[]> {
  const out: T[] = [];
  for (let page = 1; page <= 50; page++) {
    try {
      const res = await fetch(`${API_URL}${path}?page=${page}${extra}`, {
        headers: { Accept: "application/json" },
        next: { revalidate: 3600, tags: [PRODUCTS_TAG] },
      });
      if (!res.ok) break;
      const json = (await res.json()) as PaginatedResponse<T>;
      out.push(...(json.data ?? []));
      if (!json.meta || page >= json.meta.last_page) break;
    } catch {
      break;
    }
  }
  return out;
}

export function getAllProductsServidor(): Promise<Product[]> {
  return todasLasPaginas<Product>("/products", "&per_page=60");
}

export function getAllPostsServidor(): Promise<Post[]> {
  return todasLasPaginas<Post>("/posts");
}

/** Datos estructurados schema.org/Product: precio, stock, marca y estrellas en Google. */
export function productJsonLd(product: Product, locale: string) {
  const url = localeUrl(`/product/${product.slug}`, locale);
  const imagenes = (product.images ?? [])
    .filter((i) => i.type !== "video" && !/\.(mp4|webm|mov)(\?|$)/i.test(i.url))
    .map((i) => (i.type === "gif" ? i.thumbnail_url ?? i.url : i.url))
    .map(absoluteImage)
    .filter(Boolean) as string[];
  if (imagenes.length === 0 && product.primary_image) imagenes.push(absoluteImage(product.primary_image)!);

  const stock = product.total_stock ?? (product.variants ?? []).filter((v) => v.is_active).reduce((s, v) => s + v.stock, 0);
  const enStock = product.in_stock ?? stock > 0;

  return {
    "@context": "https://schema.org",
    "@type": "Product",
    name: product.name,
    sku: product.sku,
    ...(product.barcode ? { gtin: product.barcode } : {}),
    image: imagenes.slice(0, 6),
    description: plainText(product.short_description || product.description, 500) || product.name,
    ...(product.brand?.name ? { brand: { "@type": "Brand", name: product.brand.name } } : {}),
    ...(product.category?.name ? { category: product.category.name } : {}),
    offers: {
      "@type": "Offer",
      url,
      priceCurrency: "USD",
      price: finalPrice(product).toFixed(2),
      availability: enStock ? "https://schema.org/InStock" : "https://schema.org/OutOfStock",
      itemCondition: "https://schema.org/NewCondition",
      seller: { "@type": "Organization", name: SITE_NAME },
      // Envío gratis a los destinos que vende la web, menos Sudamérica (Google Shopping /
      // resultados de producto). Sin plazos: dependen del país y se muestran en la ficha.
      shippingDetails: {
        "@type": "OfferShippingDetails",
        shippingRate: { "@type": "MonetaryAmount", value: "0", currency: "USD" },
        shippingDestination: FREE_SHIPPING_COUNTRIES.map((c) => ({
          "@type": "DefinedRegion",
          addressCountry: c.code,
        })),
      },
      hasMerchantReturnPolicy: politicasDeDevolucion(),
    },
    ...(product.reviews_count && product.reviews_count > 0 && product.rating_avg
      ? {
          aggregateRating: {
            "@type": "AggregateRating",
            ratingValue: Number(product.rating_avg).toFixed(1),
            reviewCount: product.reviews_count,
          },
          // Hasta 5 reseñas aprobadas (las de la API ya vienen solo aprobadas y con texto real).
          review: (product.reviews ?? [])
            .filter((r) => r.is_approved !== false && (r.comment || r.title))
            .slice(0, 5)
            .map((r) => ({
              "@type": "Review",
              reviewRating: { "@type": "Rating", ratingValue: r.rating, bestRating: 5 },
              author: { "@type": "Person", name: r.user?.name || "Cliente" },
              ...(r.created_at ? { datePublished: r.created_at.slice(0, 10) } : {}),
              ...(r.title ? { name: r.title } : {}),
              ...(r.comment ? { reviewBody: plainText(r.comment, 500) } : {}),
            })),
        }
      : {}),
  };
}

/**
 * Plazo legal de desistimiento por país (días), el mismo de la política de devoluciones.
 * Solo los países con plazo fijado por ley; para el resto no se declara nada a Google.
 * Colombia, México, Uruguay y Nicaragua tienen 5 días hábiles: se declaran 5 (lo seguro).
 */
const DIAS_DE_DESISTIMIENTO: Record<string, number> = {
  ...Object.fromEntries(
    ["ES", "PT", "FR", "IT", "DE", "BE", "NL", "AT", "SE", "DK", "FI", "IE", "PL", "CZ", "HU", "RO", "GR", "NO", "GB"].map((c) => [c, 14])
  ),
  AR: 10, CL: 10, CR: 8, SV: 8, PE: 7, CO: 5, MX: 5, UY: 5, NI: 5,
};

function politicasDeDevolucion() {
  const vendidos = new Set(WEB_SHIPPING_COUNTRIES.map((c) => c.code));
  // EE. UU.: sin devoluciones por arrepentimiento (solo defectuosos avisados en 72 h).
  const sinDevoluciones = ["US"]
    .filter((pais) => vendidos.has(pais))
    .map((pais) => ({
      "@type": "MerchantReturnPolicy",
      applicableCountry: pais,
      returnPolicyCategory: "https://schema.org/MerchantReturnNotPermitted",
    }));
  return [...sinDevoluciones, ...Object.entries(DIAS_DE_DESISTIMIENTO)
    .filter(([pais]) => vendidos.has(pais))
    .map(([pais, dias]) => ({
      "@type": "MerchantReturnPolicy",
      applicableCountry: pais,
      returnPolicyCategory: "https://schema.org/MerchantReturnFiniteReturnWindow",
      merchantReturnDays: dias,
      returnMethod: "https://schema.org/ReturnByMail",
      // El envío de vuelta lo paga el cliente (política de devoluciones).
      returnFees: "https://schema.org/ReturnFeesCustomerResponsibility",
    }))];
}

/** Migas de pan: Inicio › Categoría › Producto. */
export function breadcrumbJsonLd(product: Product, locale: string) {
  const items = [
    { name: SITE_NAME, url: localeUrl("/", locale) },
    ...(product.category?.name
      ? [{ name: product.category.name, url: localeUrl(`/catalog?category=${product.category.id}`, locale) }]
      : []),
    { name: product.name, url: localeUrl(`/product/${product.slug}`, locale) },
  ];
  return {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: items.map((it, i) => ({ "@type": "ListItem", position: i + 1, name: it.name, item: it.url })),
  };
}

/**
 * La tienda para Google y los asistentes de IA: quién la opera, dónde está la tienda física,
 * cómo se la contacta y en qué horario. Solo datos reales y comprobables (E-E-A-T).
 */
export function organizationJsonLd() {
  return {
    "@context": "https://schema.org",
    "@type": ["OnlineStore", "Store"],
    "@id": `${SITE_URL}/#organization`,
    name: SITE_NAME,
    legalName: "FATHERSON IMP LLC",
    url: SITE_URL,
    logo: `${SITE_URL}/icon.png`,
    image: `${SITE_URL}/icon.png`,
    description:
      "Tienda de cascos y equipamiento para motociclistas (AGV, Alpinestars, Shoei, Ruroc y más) con envío gratis a Norteamérica, Centroamérica y Europa y tienda física en Cochabamba, Bolivia.",
    email: "contacto@fathermotosport.com",
    telephone: "+591 68736384",
    address: {
      "@type": "PostalAddress",
      streetAddress: "Calle Juan Huallparimachi 1828, Edificio Eminence I, piso 2, Cala Cala",
      addressLocality: "Cochabamba",
      addressCountry: "BO",
    },
    openingHoursSpecification: [
      {
        "@type": "OpeningHoursSpecification",
        dayOfWeek: ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],
        opens: "07:00",
        closes: "19:00",
      },
    ],
    contactPoint: [
      {
        "@type": "ContactPoint",
        contactType: "customer service",
        telephone: "+591 68736384",
        email: "ventas@fathermotosport.com",
        availableLanguage: ["es", "pt", "en"],
        url: "https://wa.me/59168736384",
      },
    ],
    areaServed: WEB_SHIPPING_COUNTRIES.map((c) => c.code),
    knowsAbout: ["cascos de moto", "equipamiento para motociclistas", "AGV", "Alpinestars", "Shoei", "Ruroc"],
    sameAs: [
      "https://instagram.com/fathermotosport",
      "https://www.facebook.com/share/19AeLpZAUo/",
      "https://www.youtube.com/@FatherMotoSports",
      "https://www.tiktok.com/@fathersonmotosport",
    ],
  };
}

/** Preguntas frecuentes de la ficha como FAQPage: son las mismas que se ven en el acordeón. */
export function faqJsonLd(items: { q: string; a: string }[]) {
  return {
    "@context": "https://schema.org",
    "@type": "FAQPage",
    mainEntity: items.map(({ q, a }) => ({
      "@type": "Question",
      name: q,
      acceptedAnswer: { "@type": "Answer", text: a },
    })),
  };
}

/**
 * Página fija (catálogo, blog, quiénes somos, legales) como WebPage o una de sus variantes,
 * ligada a la tienda por su @id. `extra` suma campos propios (p. ej. mainEntity).
 */
export function webPageJsonLd(opts: {
  type: "WebPage" | "CollectionPage" | "AboutPage";
  name: string;
  description?: string;
  path: string;
  locale: string;
  extra?: Record<string, unknown>;
}) {
  const url = localeUrl(opts.path, opts.locale);
  return {
    "@context": "https://schema.org",
    "@type": opts.type,
    "@id": `${url}#webpage`,
    url,
    name: opts.name,
    ...(opts.description ? { description: opts.description } : {}),
    inLanguage: opts.locale,
    isPartOf: { "@type": "WebSite", "@id": `${SITE_URL}/#website`, url: SITE_URL, name: SITE_NAME },
    publisher: { "@id": `${SITE_URL}/#organization` },
    ...(opts.extra ?? {}),
  };
}

/** Lista ordenada de enlaces (productos de un listado, artículos del blog). */
export function itemListJsonLd(items: { name: string; url: string }[]) {
  return {
    "@type": "ItemList",
    numberOfItems: items.length,
    itemListElement: items.map((it, i) => ({ "@type": "ListItem", position: i + 1, name: it.name, url: it.url })),
  };
}

/** Un artículo del blog como BlogPosting. */
export function blogPostingJsonLd(post: Post, locale: string, image?: string) {
  const url = localeUrl(`/blog/${post.slug}`, locale);
  return {
    "@context": "https://schema.org",
    "@type": "BlogPosting",
    "@id": `${url}#article`,
    mainEntityOfPage: url,
    headline: post.title.slice(0, 110),
    ...(post.excerpt ? { description: plainText(post.excerpt, 300) } : {}),
    ...(image ? { image } : {}),
    ...(post.published_at ? { datePublished: post.published_at } : {}),
    inLanguage: locale,
    author: post.author?.name ? { "@type": "Person", name: post.author.name } : { "@id": `${SITE_URL}/#organization` },
    publisher: { "@id": `${SITE_URL}/#organization` },
  };
}

/** <script type="application/ld+json"> seguro (escapa "<" para que no cierre la etiqueta). */
export function jsonLdHtml(data: unknown): { __html: string } {
  return { __html: JSON.stringify(data).replace(/</g, "\\u003c") };
}
