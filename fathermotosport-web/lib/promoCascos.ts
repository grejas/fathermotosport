import type { HelmetBundlePromo } from "@/lib/api/storeSettings";
import type { LocalCartItem } from "@/store/cartStore";

/**
 * Promo "2 o más cascos": con minQty cascos en el carrito, percent % sobre todos los
 * cascos. Mismo cálculo que la API (PromoCascos); la API es la que cobra.
 */
export function helmetBundleDiscount(items: LocalCartItem[], promo: HelmetBundlePromo | null): number {
  if (!promo) return 0;
  const cascos = items.filter((i) => i.categoryId != null && Number(i.categoryId) === promo.categoryId);
  const unidades = cascos.reduce((n, i) => n + i.quantity, 0);
  if (unidades < promo.minQty) return 0;
  const base = cascos.reduce((s, i) => s + Math.round(i.price * i.quantity * 100) / 100, 0);
  return Math.round(base * promo.percent) / 100;
}

/** Cuántos cascos faltan para la promo (0 = ya aplica; null = sin promo o sin cascos). */
export function helmetsMissing(items: LocalCartItem[], promo: HelmetBundlePromo | null): number | null {
  if (!promo) return null;
  const unidades = items
    .filter((i) => i.categoryId != null && Number(i.categoryId) === promo.categoryId)
    .reduce((n, i) => n + i.quantity, 0);
  if (unidades === 0) return null;
  return Math.max(0, promo.minQty - unidades);
}
