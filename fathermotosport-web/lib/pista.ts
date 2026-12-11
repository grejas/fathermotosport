/** Ruta de la página de repuestos para AGV Pista GP R / GP RR / Corsa R. */
export const PISTA_PARTS_PATH = "/agv-pista-gp-r-parts";
/** Páginas por tipo de pieza (búsquedas "alerón pista gp r" y "visor pista gp r"). */
export const PISTA_SPOILER_PATH = "/agv-pista-gp-r-spoiler";
export const PISTA_VISOR_PATH = "/agv-pista-gp-r-visor";

/** Producto de la familia Pista GP R / GP RR / Corsa R (por nombre o slug). */
export function esFamiliaPista(texto: string | null | undefined): boolean {
  return !!texto && /pista|gp[\s-]*r\b|gp[\s-]*rr|corsa[\s-]*r\b/i.test(texto);
}

/** Tipo de pieza por slug (viene en español en todos los idiomas). */
export function tipoDePieza(slug: string): "spoiler" | "visor" | "interior" {
  const s = slug.toLowerCase();
  if (s.includes("aleron")) return "spoiler";
  if (/visor|visera|mecanismo|pivote|boton|deflector|pinlock/.test(s)) return "visor";
  return "interior";
}
