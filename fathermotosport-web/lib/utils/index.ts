import { clsx, type ClassValue } from "clsx";
import { twMerge } from "tailwind-merge";
import type { OrderStatus } from "@/lib/types";

/** Combina clases de Tailwind resolviendo conflictos. */
export function cn(...inputs: ClassValue[]): string {
  return twMerge(clsx(inputs));
}

/**
 * Garantiza una URL de imagen absoluta para next/image.
 * - null/undefined → placeholder local
 * - URL absoluta (http) → se devuelve igual
 * - ruta que empieza con "/" → ruta local del frontend
 * - ruta relativa ("products/x.jpg") → la convierte a {API_HOST}/storage/products/x.jpg
 */
export function getImageUrl(url: string | null | undefined): string {
  if (!url) return "/images/placeholder-product.png";
  if (url.startsWith("http://") || url.startsWith("https://")) return url;
  if (url.startsWith("/")) return url;
  const apiHost = (process.env.NEXT_PUBLIC_API_URL ?? "").replace("/api/v1", "");
  return `${apiHost}/storage/${url.replace(/^storage\//, "")}`;
}

/** Formatea un precio en la moneda indicada (USD por defecto). */
export function formatPrice(price: string | number, currency: "USD" | "BOB" | "BRL" = "USD"): string {
  const value = typeof price === "string" ? parseFloat(price) : price;
  const locales: Record<string, string> = { USD: "en-US", BOB: "es-BO", BRL: "pt-BR" };
  try {
    return new Intl.NumberFormat(locales[currency] ?? "en-US", {
      style: "currency",
      currency,
      minimumFractionDigits: 2,
    }).format(isNaN(value) ? 0 : value);
  } catch {
    return `$${(isNaN(value) ? 0 : value).toFixed(2)}`;
  }
}

/** Formatea una fecha ISO a texto localizado. Sin locale, mantiene español (comportamiento previo). */
export function formatDate(dateString: string, locale: string = "es"): string {
  const date = new Date(dateString);
  if (isNaN(date.getTime())) return "";
  const intlLocales: Record<string, string> = { es: "es-ES", pt: "pt-BR", en: "en-US" };
  return new Intl.DateTimeFormat(intlLocales[locale] ?? "es-ES", {
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(date);
}

/** Calcula el porcentaje de descuento entre precio y precio de oferta. */
export function getDiscountPercent(price: string | number, salePrice?: string | number | null): number {
  const p = typeof price === "string" ? parseFloat(price) : price;
  const s = salePrice == null ? null : typeof salePrice === "string" ? parseFloat(salePrice) : salePrice;
  if (!s || !p || s >= p) return 0;
  return Math.round(((p - s) / p) * 100);
}

/** Cascos: llevan color de visor a elegir al comprar. */
export function isHelmet(product: { category?: { slug?: string } | null }): boolean {
  return product.category?.slug === "cascos";
}

/** Color hex de acento por categoría (según su slug). */
export function getCategoryColor(slug?: string): string {
  const map: Record<string, string> = {
    cascos: "#E8001D",
    guantes: "#6C63FF",
    botas: "#00C897",
    chamarras: "#FF7A00",
    viseras: "#00B4D8",
    repuestos: "#C9A84C",
    accesorios: "#00B4D8",
  };
  return (slug && map[slug]) || "#E8001D";
}

/**
 * Color de categoría para TEXTO chico sobre fondo oscuro: el rojo y el violeta de
 * getCategoryColor no llegan a 4,5:1 de contraste (WCAG AA), así que se aclaran un poco.
 */
export function getCategoryTextColor(slug?: string): string {
  const base = getCategoryColor(slug);
  const aclarado: Record<string, string> = { "#E8001D": "#FF3B4E", "#6C63FF": "#8A84FF" };
  return aclarado[base] ?? base;
}

/** Etiquetas en español de los estados de pedido. */
export const orderStatusLabels: Record<OrderStatus, string> = {
  pending: "Pendiente",
  processing: "En preparación",
  shipped: "Enviado",
  delivered: "Entregado",
  cancelled: "Cancelado",
};

/** Color del badge por estado de pedido. */
export const orderStatusColors: Record<OrderStatus, string> = {
  pending: "text-brand-gold",
  processing: "text-cat-accs",
  shipped: "text-cat-jackets",
  delivered: "text-cat-boots",
  cancelled: "text-brand-red",
};

/** Trunca un texto a un máximo de caracteres. */
export function truncate(text: string, maxLength: number): string {
  if (!text) return "";
  return text.length > maxLength ? text.slice(0, maxLength).trimEnd() + "…" : text;
}

/** Devuelve el precio vigente (sale_price si existe). */
export function currentPrice(price: string, salePrice?: string | null): number {
  return parseFloat(salePrice ?? price);
}

type ConPrecio = { price: string; sale_price: string | null; final_price?: string | null };

/**
 * Lo que paga el cliente: final_price de la API (el mejor entre el descuento propio y
 * el de su categoría, calculado en el servidor). El respaldo sale_price ?? price es para
 * productos guardados en el navegador antes de que existiera final_price.
 */
export function finalPrice(product: ConPrecio): number {
  return parseFloat(product.final_price ?? product.sale_price ?? product.price);
}

/** Si el precio final es menor al de lista (para mostrar el precio tachado). */
export function hasDiscount(product: ConPrecio): boolean {
  return finalPrice(product) < parseFloat(product.price);
}

/** "-15%" o "-7,5%" (decimales con la coma o el punto del idioma). */
export function formatDiscount(percent: number, locale: string): string {
  const locales: Record<string, string> = { es: "es-ES", pt: "pt-BR", en: "en-US" };
  const numero = new Intl.NumberFormat(locales[locale] ?? "es-ES", { maximumFractionDigits: 2 }).format(percent);
  return `-${numero}%`;
}

/**
 * Enmascara parcialmente un email para mostrarlo en el perfil.
 * gersonrejas@gmail.com → ger*****@gmail.com · ka@gmail.com → ***@gmail.com
 */
export function maskEmail(email: string): string {
  if (!email || !email.includes("@")) return email;
  const [user, domain] = email.split("@");
  if (user.length <= 3) return `***@${domain}`;
  const visible = user.slice(0, 3);
  const masked = "*".repeat(Math.min(user.length - 3, 5));
  return `${visible}${masked}@${domain}`;
}
