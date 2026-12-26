import type { PaginatedResponse, Product } from "@/lib/types";

export const CATALOGO_POR_PAGINA = 12;

/** Lo que define un listado sin filtros del cliente: categoría, ofertas y página. */
export interface VistaCatalogo {
  category?: string;
  onSale: boolean;
  page: number;
}

/** Primera carga del catálogo, leída en el servidor para que los productos vengan en el HTML. */
export interface CatalogoInicial {
  clave: string;
  datos: PaginatedResponse<Product>;
}

export function claveCatalogo({ category, onSale, page }: VistaCatalogo): string {
  return `${category ?? ""}|${onSale ? 1 : 0}|${page}`;
}

/** Número de página de la URL (?page=3); cualquier otra cosa es la primera. */
export function paginaDeUrl(valor: string | null | undefined): number {
  return /^[1-9]\d{0,3}$/.test(valor ?? "") ? Number(valor) : 1;
}

/** Dirección de una página del listado: las páginas son enlaces reales, que Google puede seguir. */
export function hrefCatalogo({ category, onSale, page }: VistaCatalogo, search?: string): string {
  const q = new URLSearchParams();
  if (category) q.set("category", category);
  if (search) q.set("search", search);
  if (onSale) q.set("on_sale", "1");
  if (page > 1) q.set("page", String(page));
  const s = q.toString();
  return s ? `/catalog?${s}` : "/catalog";
}
