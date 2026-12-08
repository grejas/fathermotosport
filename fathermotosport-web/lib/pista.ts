/** Ruta de la página de repuestos para AGV Pista GP R / GP RR / Corsa R. */
export const PISTA_PARTS_PATH = "/agv-pista-gp-r-parts";

/** Producto de la familia Pista GP R / GP RR / Corsa R (por nombre o slug). */
export function esFamiliaPista(texto: string | null | undefined): boolean {
  return !!texto && /pista|gp[\s-]*r\b|gp[\s-]*rr|corsa[\s-]*r\b/i.test(texto);
}
