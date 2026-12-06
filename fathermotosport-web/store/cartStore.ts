import { create } from "zustand";
import { persist, createJSONStorage } from "zustand/middleware";
import type { Product, ProductVariant, VisorColor } from "@/lib/types";
import { SESSION_KEY } from "@/lib/api/client";
import type { CartPrice } from "@/lib/api/cart";
import { finalPrice } from "@/lib/utils";

export interface LocalCartItem {
  /**
   * Identifica la línea del carrito: variante + color de visor (el mismo casco con dos
   * visores distintos son dos líneas). Falta en items guardados antes: usar cartLineId().
   */
  lineId?: string;
  variantId: string;
  productId: string;
  /** Categoría del producto (promo "2 o más cascos"). Los carritos viejos la reciben al refrescar precios. */
  categoryId?: number | null;
  name: string;
  slug: string;
  image: string | null;
  color: string | null;
  size: string | null;
  /** Color de visor elegido (solo cascos). */
  visorColorId?: string | null;
  visorColor?: string | null;
  /** Lo que se cobra por unidad (precio final). Se refresca con /cart/prices. */
  price: number;
  /** Precio de lista, para tacharlo si hay descuento. Falta en items de antes. */
  listPrice?: number;
  discountPercent?: number;
  quantity: number;
  stock: number;
  /** Peso del producto en kg. null = sin peso cargado (el envío asume DEFAULT_WEIGHT_KG). */
  weightKg: number | null;
}

/** Clave de la línea del carrito (variante + visor). */
export function cartLineId(item: Pick<LocalCartItem, "lineId" | "variantId">): string {
  return item.lineId ?? item.variantId;
}

function buildLineId(variantId: string, visorColorId?: string | null): string {
  return visorColorId ? `${variantId}:${visorColorId}` : variantId;
}

/** Mismo valor que ShippingWeightService::DEFAULT_WEIGHT_KG en el backend. */
export const DEFAULT_WEIGHT_KG = 1;

/** Peso total del carrito en kg, asumiendo el valor por defecto donde falte. */
export function cartWeightKg(items: LocalCartItem[]): number {
  const total = items.reduce((sum, i) => sum + (i.weightKg ?? DEFAULT_WEIGHT_KG) * i.quantity, 0);
  return Math.round(total * 1000) / 1000;
}

interface CartState {
  items: LocalCartItem[];
  sessionId: string;
  isOpen: boolean;
  /**
   * `image`: foto de la opción elegida (si no, la principal del producto).
   * `visor`: color de visor elegido (cascos).
   */
  addItem: (
    product: Product,
    variant: ProductVariant,
    quantity?: number,
    image?: string | null,
    visor?: Pick<VisorColor, "id" | "name" | "price"> | null
  ) => void;
  /** Por línea: cartLineId(item). */
  removeItem: (lineId: string) => void;
  updateQuantity: (lineId: string, quantity: number) => void;
  clearCart: () => void;
  openCart: () => void;
  closeCart: () => void;
  toggleCart: () => void;
  itemCount: () => number;
  subtotal: () => number;
  hasItem: (variantId: string) => boolean;
  /** Aplica los precios de hoy del servidor. Devuelve los nombres cuyo precio cambió. */
  applyPrices: (prices: CartPrice[]) => string[];
  /**
   * Cupón que llegó por enlace (?cupon= en el carrito, por ejemplo desde un correo). Se
   * guarda hasta usarlo: si es personal, se aplica al iniciar sesión con su cuenta.
   */
  pendingCoupon: string | null;
  setPendingCoupon: (code: string | null) => void;
  /**
   * Visera extra de regalo del 3.er correo de recuperación (?regalo= en el enlace): el
   * pedido abandonado y su firma. El color se elige en el checkout; el servidor valida.
   */
  giftVisor: { orderId: string; signature: string } | null;
  setGiftVisor: (gift: { orderId: string; signature: string } | null) => void;
}

/** Genera (o recupera) un session id persistente para el carrito guest. */
function ensureSessionId(): string {
  if (typeof window === "undefined") return "";
  let id = localStorage.getItem(SESSION_KEY);
  if (!id) {
    id = crypto.randomUUID();
    localStorage.setItem(SESSION_KEY, id);
  }
  return id;
}

export const useCartStore = create<CartState>()(
  persist(
    (set, get) => ({
      items: [],
      sessionId: "",
      isOpen: false,
      pendingCoupon: null,
      setPendingCoupon: (code) => set({ pendingCoupon: code?.trim().toUpperCase() || null }),
      giftVisor: null,
      setGiftVisor: (gift) => set({ giftVisor: gift }),

      addItem: (product, variant, quantity = 1, image, visor) => {
        const variantId = variant.id;
        const lineId = buildLineId(variantId, visor?.id);
        // El precio es del producto (no varía por talla): el final, con el mejor descuento.
        // Un color con precio propio (p. ej. visor transparente) cobra ese precio.
        const colorPrice = visor?.price != null ? parseFloat(visor.price) : null;
        const price = colorPrice ?? finalPrice(product);
        const listPrice = colorPrice ?? parseFloat(product.price);
        const discountPercent = colorPrice != null ? 0 : product.discount_percent;
        const existing = get().items.find((i) => cartLineId(i) === lineId);

        if (existing) {
          set({
            items: get().items.map((i) =>
              cartLineId(i) === lineId
                ? {
                    ...i,
                    quantity: Math.min(i.quantity + quantity, variant.stock),
                    price,
                    listPrice,
                    discountPercent,
                    image: image ?? i.image,
                  }
                : i
            ),
          });
        } else {
          set({
            items: [
              ...get().items,
              {
                lineId,
                variantId,
                productId: product.id,
                categoryId: product.category_id ?? (product.category?.id != null ? Number(product.category.id) : null),
                name: product.name,
                slug: product.slug,
                image: image ?? product.primary_image,
                // El color es del producto, no algo que el cliente elige.
                color: product.color ?? null,
                size: variant.size,
                visorColorId: visor?.id ?? null,
                visorColor: visor?.name ?? null,
                price,
                listPrice,
                discountPercent,
                quantity: Math.min(quantity, variant.stock),
                stock: variant.stock,
                weightKg: product.weight ? parseFloat(product.weight) : null,
              },
            ],
          });
        }
        set({ isOpen: true });
      },

      removeItem: (lineId) =>
        set({ items: get().items.filter((i) => cartLineId(i) !== lineId) }),

      updateQuantity: (lineId, quantity) =>
        set({
          items: get().items.map((i) =>
            cartLineId(i) === lineId
              ? { ...i, quantity: Math.max(1, Math.min(quantity, i.stock)) }
              : i
          ),
        }),

      // El regalo viaja con el pedido que se crea: después ya no aplica a otro carrito.
      clearCart: () => set({ items: [], giftVisor: null }),
      openCart: () => set({ isOpen: true }),
      closeCart: () => set({ isOpen: false }),
      toggleCart: () => set({ isOpen: !get().isOpen }),

      itemCount: () => get().items.reduce((sum, i) => sum + i.quantity, 0),
      subtotal: () => get().items.reduce((sum, i) => sum + i.price * i.quantity, 0),
      hasItem: (variantId) => get().items.some((i) => i.variantId === variantId),

      applyPrices: (prices) => {
        const porVariante = new Map(prices.map((p) => [p.variant_id, p]));
        const cambiados: string[] = [];

        const items = get().items.map((i) => {
          const hoy = porVariante.get(i.variantId);
          // Sin precio (ya no se vende): se deja como está; el pedido lo rechaza con su mensaje.
          if (!hoy?.available || hoy.final_price == null) return i;

          // Color con precio propio: manda ese precio, sin descuentos encima.
          const propio = i.visorColorId ? (hoy.visor_prices as Record<string, string> | undefined)?.[i.visorColorId] : undefined;
          const price = parseFloat(propio ?? hoy.final_price);
          if (Math.round(price * 100) !== Math.round(i.price * 100)) cambiados.push(i.name);

          return {
            ...i,
            price,
            listPrice: propio != null ? price : hoy.price != null ? parseFloat(hoy.price) : i.listPrice,
            discountPercent: propio != null ? 0 : hoy.discount_percent,
            stock: hoy.stock,
            categoryId: hoy.category_id ?? i.categoryId ?? null,
          };
        });

        set({ items });
        return cambiados;
      },
    }),
    {
      name: "fms-cart",
      storage: createJSONStorage(() => localStorage),
      partialize: (state) => ({
        items: state.items,
        sessionId: state.sessionId,
        pendingCoupon: state.pendingCoupon,
        giftVisor: state.giftVisor,
      }),
      onRehydrateStorage: () => (state) => {
        if (state) state.sessionId = ensureSessionId();
      },
    }
  )
);
