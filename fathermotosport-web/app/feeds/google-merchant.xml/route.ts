import { EUROPE_COUNTRIES, FREE_SHIPPING_COUNTRIES } from "@/lib/data/shippingCountries";
import { absoluteImage, localeUrl, plainText, PRODUCTS_TAG, SITE_NAME, SITE_URL } from "@/lib/seo";
import type { PaginatedResponse, Product } from "@/lib/types";
import { finalPrice, hasDiscount } from "@/lib/utils";

/**
 * Archivo de productos para Google Merchant Center (fichas gratuitas en Google Shopping).
 *
 *   /feeds/google-merchant.xml                  → repuestos (categoría 10), en inglés, USD
 *   /feeds/google-merchant.xml?lang=es          → lo mismo en español (o pt)
 *   /feeds/google-merchant.xml?categoria=todas  → todo el catálogo activo
 *
 * Por defecto solo repuestos (decisión 7-dic-2026): son el producto con el que queremos
 * entrar a EE. UU., Reino Unido y Europa, y no arriesgan la cuenta de Merchant por
 * reclamos de marca como los cascos réplica. La marca sale del panel ("Compatible" en las
 * piezas compatibles con AGV/Shoei). El envío y los países se configuran en Merchant Center.
 *
 * 9-dic-2026: Google aprobó la cuenta. Para México y España se usa este mismo feed en USD con
 * ?lang=es (Merchant Center convierte la moneda; el país exige el idioma). No se cambia la
 * moneda según el país del visitante: Google lo prohíbe en la página de destino.
 */


const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "https://api.fathermotosport.com/api/v1";
const IDIOMAS = new Set(["es", "pt", "en"]);
const CATEGORIA_POR_DEFECTO = "10";
/**
 * Envío gratis a los países de la tienda menos Sudamérica, con 3–5 días hábiles de
 * preparación. Plazo total en días hábiles: EE. UU., México y Canadá 7–14, Europa 7–12
 * (los de la web) y Centroamérica y el Caribe 27–49 (los del panel).
 */
const NORTEAMERICA = new Set(["US", "MX", "CA"]);
const EUROPA = new Set(EUROPE_COUNTRIES.map((c) => c.code));
function transito(pais: string): [number, number] {
  if (NORTEAMERICA.has(pais)) return [4, 9];
  if (EUROPA.has(pais)) return [4, 7];
  return [24, 44];
}
const ENVIO_XML = [
  "<g:min_handling_time>3</g:min_handling_time>",
  "<g:max_handling_time>5</g:max_handling_time>",
  ...FREE_SHIPPING_COUNTRIES.map((c) => {
    const [min, max] = transito(c.code);
    return `<g:shipping><g:country>${c.code}</g:country><g:price>0.00 USD</g:price><g:min_transit_time>${min}</g:min_transit_time><g:max_transit_time>${max}</g:max_transit_time></g:shipping>`;
  }),
];

const CATEGORIA_GOOGLE = "Vehicles & Parts > Vehicle Safety & Protective Gear > Motorcycle Protective Gear";

async function getProductos(locale: string, categoria: string | null): Promise<Product[]> {
  const out: Product[] = [];
  const filtro = categoria ? `&category=${encodeURIComponent(categoria)}` : "";
  const idioma = locale === "es" ? "" : `&locale=${encodeURIComponent(locale)}`;
  for (let page = 1; page <= 50; page++) {
    try {
      const res = await fetch(`${API_URL}/products?page=${page}&per_page=60${filtro}${idioma}`, {
        headers: { Accept: "application/json" },
        next: { revalidate: 3600, tags: [PRODUCTS_TAG] },
      });
      if (!res.ok) break;
      const json = (await res.json()) as PaginatedResponse<Product>;
      out.push(...(json.data ?? []));
      if (!json.meta || page >= json.meta.last_page) break;
    } catch {
      break;
    }
  }
  return out.filter((p) => p.is_active !== false);
}

/** Texto seguro dentro de XML. */
function x(texto: string | number | null | undefined): string {
  return String(texto ?? "")
    .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

/**
 * Título para Google: en las piezas y cascos compatibles, la marca del modelo va primero y
 * "compatible" al final (decisión de Gerson 9-dic-2026), en los tres idiomas:
 *   "Casco compatible con AGV Pista GP RR"  → "Casco AGV Pista GP RR compatible"
 *   "Tornillos compatibles con AGV …"        → "Tornillos AGV … compatibles"
 *   "Capacete compatível com AGV …"          → "Capacete AGV … compatível"
 * Los que ya terminan en "compatible" no cambian; si la marca es "Compatible" y el nombre no lo
 * dice, se agrega al final. Solo el feed: el nombre en la tienda sigue igual.
 */
function tituloParaGoogle(nombre: string, locale: string, esCompatible: boolean): string {
  const limpio = nombre.trim().replace(/\s+/g, " ");
  if (/\b(compatibles?|compatível|compatíveis)$/i.test(limpio)) return limpio;
  const m = limpio.match(/^(.*?)\s+(compatibles?|compatível|compatíveis)\s+(con|with|com)\s+(.+)$/i);
  if (m) {
    const [, antes, palabra, , modelo] = m;
    return `${antes} ${modelo} ${palabra.toLowerCase()}`.replace(/\s+/g, " ").trim();
  }
  // Marca "Compatible" pero el nombre (en ese idioma) no lo dice: se agrega al final.
  if (esCompatible && !/\bcompat(ible|ibles|ível|íveis)\b/i.test(limpio)) {
    return `${limpio} ${locale === "pt" ? "compatível" : "compatible"}`;
  }
  return limpio;
}

function imagenes(p: Product): string[] {
  const fotos = (p.images ?? [])
    .filter((i) => i.type !== "video" && i.type !== "gif" && !/\.(mp4|webm|mov|gif)(\?|$)/i.test(i.url))
    .map((i) => absoluteImage(i.url))
    .filter(Boolean) as string[];
  const principal = absoluteImage(p.primary_image);
  if (principal && !fotos.includes(principal)) fotos.unshift(principal);
  return fotos.slice(0, 11);
}

function item(p: Product, locale: string): string | null {
  const fotos = imagenes(p);
  if (!fotos.length) return null; // Google rechaza productos sin imagen.

  const precioLista = Number(p.price);
  const precioFinal = finalPrice(p);
  const enStock = p.in_stock ?? (p.variants ?? []).some((v) => v.is_active && v.stock > 0);
  const descripcion = plainText(p.description || p.short_description, 4900) || p.name;

  const campos = [
    `<g:id>${x(p.sku || p.id)}</g:id>`,
    `<g:title>${x(tituloParaGoogle(p.name, locale, /^compatible$/i.test(p.brand?.name ?? "")).slice(0, 150))}</g:title>`,
    `<g:description>${x(descripcion)}</g:description>`,
    `<g:link>${x(localeUrl(`/product/${p.slug}`, locale))}</g:link>`,
    `<g:image_link>${x(fotos[0])}</g:image_link>`,
    ...fotos.slice(1).map((f) => `<g:additional_image_link>${x(f)}</g:additional_image_link>`),
    `<g:availability>${enStock ? "in_stock" : "out_of_stock"}</g:availability>`,
    `<g:price>${precioLista.toFixed(2)} USD</g:price>`,
    ...(hasDiscount(p) && precioFinal < precioLista ? [`<g:sale_price>${precioFinal.toFixed(2)} USD</g:sale_price>`] : []),
    `<g:condition>new</g:condition>`,
    ...ENVIO_XML,
    ...(p.brand?.name ? [`<g:brand>${x(p.brand.name)}</g:brand>`] : []),
    ...(p.barcode
      ? [`<g:gtin>${x(p.barcode)}</g:gtin>`]
      : [`<g:mpn>${x(p.sku || p.id)}</g:mpn>`, `<g:identifier_exists>no</g:identifier_exists>`]),
    `<g:google_product_category>${x(CATEGORIA_GOOGLE)}</g:google_product_category>`,
    ...(p.category?.name ? [`<g:product_type>${x(p.category.name)}</g:product_type>`] : []),
  ];
  return `<item>\n  ${campos.join("\n  ")}\n</item>`;
}

export async function GET(req: Request) {
  const url = new URL(req.url);
  const lang = url.searchParams.get("lang") ?? "en";
  const locale = IDIOMAS.has(lang) ? lang : "en";
  const param = url.searchParams.get("categoria");
  const categoria = param === "todas" ? null : /^\d+$/.test(param ?? "") ? param : CATEGORIA_POR_DEFECTO;

  const productos = await getProductos(locale, categoria);
  const items = productos.map((p) => item(p, locale)).filter(Boolean);

  const xml = `<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
<channel>
<title>${x(SITE_NAME)}</title>
<link>${x(SITE_URL)}</link>
<description>${x(`${SITE_NAME} — ${locale}`)}</description>
${items.join("\n")}
</channel>
</rss>
`;
  return new Response(xml, {
    headers: {
      "Content-Type": "application/xml; charset=utf-8",
      "Cache-Control": "public, max-age=0, s-maxage=3600, stale-while-revalidate=86400",
    },
  });
}
