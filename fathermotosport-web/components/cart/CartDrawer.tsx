"use client";

import { PrecioEnPesos } from "@/components/ui/PrecioEnPesos";
import { useTranslations } from "next-intl";
import { Link } from "@/lib/i18n/navigation";
import { ShoppingBag } from "lucide-react";
import { cartLineId, useCartStore } from "@/store/cartStore";
import { Drawer } from "@/components/ui/Drawer";
import { Button } from "@/components/ui/Button";
import { formatPrice } from "@/lib/utils";
import { useCartPricesOnShow } from "@/lib/hooks/useCartPrices";
import { CompleteYourGear } from "./CompleteYourGear";
import { CartItem } from "./CartItem";
import { DeliveryEstimate } from "@/components/product/DeliveryEstimate";
import { useStoreSettings } from "@/components/layout/StoreSettingsProvider";
import { helmetBundleDiscount, helmetsMissing } from "@/lib/promoCascos";

export function CartDrawer() {
  const t = useTranslations("cart");
  const tProduct = useTranslations("product");
  const tCommon = useTranslations("common");
  const isOpen = useCartStore((s) => s.isOpen);
  const closeCart = useCartStore((s) => s.closeCart);
  const items = useCartStore((s) => s.items);
  const subtotal = useCartStore((s) => s.subtotal());
  // Precios de hoy cada vez que se abre (el carrito guarda los de cuando se agregó).
  useCartPricesOnShow(isOpen);
  const tCheckout = useTranslations("checkout");
  const { helmetBundle } = useStoreSettings();
  const promo = helmetBundleDiscount(items, helmetBundle);
  const faltan = helmetsMissing(items, helmetBundle);

  return (
    <Drawer
      open={isOpen}
      onClose={closeCart}
      title={`${t("title")} (${items.length})`}
      footer={
        items.length > 0 ? (
          <div className="space-y-3">
            <div className="flex items-center justify-between text-sm">
              <span className="text-brand-muted">{t("subtotal")}</span>
              <span className="text-right">
                <span className="block font-bold text-brand-white">{formatPrice(subtotal)}</span>
                <PrecioEnPesos usd={subtotal} className="block text-xs" />
              </span>
            </div>
            {helmetBundle && promo > 0 && (
              <div className="flex items-center justify-between text-sm text-cat-boots">
                <span>{tCheckout("helmet_bundle_label", { percent: helmetBundle.percent, n: helmetBundle.minQty })}</span>
                <span className="font-semibold">−{formatPrice(promo)}</span>
              </div>
            )}
            {helmetBundle && faltan != null && faltan > 0 && (
              <p className="rounded-lg border border-brand-red/30 bg-brand-red/10 px-3 py-2 text-xs font-medium text-brand-white">
                {tCheckout("helmet_bundle_hint", { missing: faltan, percent: helmetBundle.percent })}
              </p>
            )}
            <p className="text-xs text-cat-boots">{tProduct("free_shipping")}</p>
            <DeliveryEstimate compact items={items.map((i) => ({ variantId: i.variantId, quantity: i.quantity }))} />
            <Link href="/cart" onClick={closeCart} className="block">
              <Button variant="glass" className="w-full">
                {t("view_full_cart")}
              </Button>
            </Link>
            <Link href="/checkout" onClick={closeCart} className="block">
              <Button variant="primary" className="w-full">
                {t("checkout")}
              </Button>
            </Link>
          </div>
        ) : undefined
      }
    >
      {items.length === 0 ? (
        <div className="flex h-full flex-col items-center justify-center gap-3 text-center text-brand-muted">
          <ShoppingBag size={48} className="opacity-40" />
          <p>{t("empty_title")}</p>
          <Link href="/catalog" onClick={closeCart}>
            <Button variant="glass" size="sm">
              {tCommon("explore_products")}
            </Button>
          </Link>
        </div>
      ) : (
        <>
          {items.map((item) => (
            <CartItem key={cartLineId(item)} item={item} />
          ))}
          <CompleteYourGear limit={2} compact origen="cart_drawer" />
        </>
      )}
    </Drawer>
  );
}
