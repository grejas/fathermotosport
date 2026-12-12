/**
 * Compatibilidad: el origen ahora lo calcula lib/attribution.ts (UTM, anuncios, sitio de
 * donde vino y directo). Estas dos funciones quedan para el popup y el checkout.
 */
import { origenParaPedido, registrarLlegada } from "@/lib/attribution";

export function captureUtm(): void {
  registrarLlegada();
}

export function readUtm(): Record<string, string> {
  return origenParaPedido();
}
