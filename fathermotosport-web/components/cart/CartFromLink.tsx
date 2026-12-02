"use client";

import { useEffect } from "react";
import { useSearchParams } from "next/navigation";
import { useTranslations } from "next-intl";
import toast from "react-hot-toast";
import { usePathname, useRouter } from "@/lib/i18n/navigation";
import { useCartStore } from "@/store/cartStore";
import { restoreCart } from "@/lib/api/ventas";

/**
 * ?recuperar=ID&t=TOKEN en el carrito (botón «Retomar mi compra» de los correos de
 * recuperación): vuelve a cargar los productos del pedido que no se pagó, con su talla
 * y su visor. Solo agrega lo que tiene stock y no está ya en el carrito.
 */
/** Un enlace se procesa una vez aunque el carrito vacío y el lleno monten este componente. */
const procesados = new Set<string>();

export function CartFromLink() {
  const t = useTranslations("cart");
  const params = useSearchParams();
  const router = useRouter();
  const pathname = usePathname();
  const addItem = useCartStore((s) => s.addItem);
  const hasItem = useCartStore((s) => s.hasItem);
  const setGiftVisor = useCartStore((s) => s.setGiftVisor);
  const orderId = params.get("recuperar");
  const token = params.get("t");
  const regalo = params.get("regalo");

  useEffect(() => {
    if (!orderId || !token || procesados.has(orderId)) return;
    procesados.add(orderId);
    // 3.er correo: visera extra de regalo (se elige el color en el checkout).
    if (regalo && /^[a-f0-9]{64}$/i.test(regalo)) setGiftVisor({ orderId, signature: regalo });

    restoreCart(orderId, token)
      .then((lineas) => {
        let agregadas = 0;
        for (const l of lineas) {
          const variant = l.product.variants?.find((v) => v.id === l.variant_id);
          if (!variant || !variant.is_active || variant.stock <= 0 || hasItem(variant.id)) continue;
          addItem(l.product, variant, Math.min(l.quantity, variant.stock), undefined, l.visor);
          agregadas++;
        }
        if (regalo) toast.success(t("gift_visor_ready"), { duration: 6000 });
        else if (agregadas > 0) toast.success(t("restored"));
      })
      .catch(() => toast.error(t("restore_error")))
      .finally(() => {
        // Se quitan del URL el id y el token; las UTM quedan para la analítica.
        const resto = new URLSearchParams(params.toString());
        resto.delete("recuperar");
        resto.delete("t");
        resto.delete("regalo");
        const qs = resto.toString();
        router.replace(qs ? `${pathname}?${qs}` : pathname);
      });
  }, [orderId, token, regalo, addItem, hasItem, setGiftVisor, params, pathname, router, t]);

  return null;
}
