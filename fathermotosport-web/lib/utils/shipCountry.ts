import { WEB_SHIPPING_COUNTRIES } from "@/lib/data/shippingCountries";

/**
 * País de envío "preferido" del visitante, compartido entre ficha, carrito y checkout:
 * 1) el que eligió él (localStorage), 2) el de su IP (cookie fms_geo que pone el middleware
 * con la cabecera de Vercel), 3) la región del idioma del navegador (es-MX → MX).
 * Solo devuelve destinos que la web vende; si no hay ninguno, null.
 */
const STORAGE_KEY = "fms_ship_country";
const DISPONIBLES = new Set(WEB_SHIPPING_COUNTRIES.map((c) => c.code));

function valido(code: string | null | undefined): string | null {
  const c = (code ?? "").toUpperCase();
  return DISPONIBLES.has(c) ? c : null;
}

export function getPreferredShipCountry(): string | null {
  if (typeof window === "undefined") return null;
  try {
    const elegido = valido(window.localStorage.getItem(STORAGE_KEY));
    if (elegido) return elegido;
  } catch {
    /* almacenamiento bloqueado */
  }
  const geo = valido(document.cookie.match(/(?:^|;\s*)fms_geo=([A-Za-z]{2})/)?.[1]);
  if (geo) return geo;
  const langs = navigator.languages?.length ? navigator.languages : [navigator.language];
  for (const l of langs) {
    const region = valido(l?.split("-")[1]);
    if (region) return region;
  }
  return null;
}

export function setPreferredShipCountry(code: string): void {
  if (!valido(code)) return;
  try {
    window.localStorage.setItem(STORAGE_KEY, code.toUpperCase());
    window.dispatchEvent(new Event("fms-ship-country"));
  } catch {
    /* almacenamiento bloqueado */
  }
}
