"use client";

import { cn } from "@/lib/utils";
import { useTranslations } from "next-intl";
import { useStoreSettings } from "@/components/layout/StoreSettingsProvider";

interface MarqueeItem {
  label: string;
  /** Si es pill, se resalta con etiqueta dorada + ícono. */
  pill?: boolean;
  icon?: string;
  /** Pill en rojo satinado con texto dorado (temporada navideña). */
  rojo?: boolean;
  /** Nombre de marca: nunca se traduce (translate="no"). */
  brand?: boolean;
}

/** `navidad`: suma la etiqueta de regalos de temporada al inicio de la cinta. */
export function MarqueeBar({ navidad = false }: { navidad?: boolean }) {
  const t = useTranslations("benefits");
  const ajustes = useStoreSettings();
  const mercadopago = ajustes.mercadopago || ajustes.manualPaymentMethods.includes("mercadopago_mx");

  const items: MarqueeItem[] = [
    ...(navidad ? [{ label: t("xmas_gifts"), pill: true, icon: "✦", rojo: true }] : []),
    { label: t("free_shipping_pill"), pill: true },
    { label: t("international_shipping"), pill: true},
    // Solo lo que se anuncia como aceptado. PayPal no se anuncia (se cobra solo como pago manual en el checkout).
    { label: "Apple Pay", brand: true },
    { label: "Google Pay", brand: true },
    { label: "Visa · Mastercard", brand: true },
    ...(mercadopago ? [{ label: "Mercado Pago", brand: true }] : []),
    { label: "USDT", brand: true },
    { label: "Bitcoin", brand: true },
    { label: t("certified_helmets") },
    { label: "AGV", brand: true },
    { label: "Shoei", brand: true },
    { label: "Shark", brand: true },
  ];
  const row = [...items, ...items];

  return (
    <div
      className={cn(
        "overflow-hidden border-y py-3",
        navidad ? "border-[#E8C766]/20 bg-[#E8C766]/[0.035]" : "border-brand-red/20 bg-brand-red/[0.07]"
      )}
    >
      <div className="flex w-max animate-marquee gap-8 whitespace-nowrap">
        {row.map((item, i) => (
          <span key={i} className="flex items-center gap-8 text-sm font-semibold text-brand-white/80">
            {item.pill ? (
              <span
                className={cn(
                  "inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold",
                  item.rojo ? "boton-rojo shadow-none" : "bg-brand-gold text-brand-carbon"
                )}
              >
                {item.icon && <span aria-hidden>{item.icon}</span>}
                {item.label}
              </span>
            ) : item.brand ? (
              <span translate="no">{item.label}</span>
            ) : (
              item.label
            )}
            <span className={navidad ? "text-[#E8C766]/70" : "text-brand-red"}>·</span>
          </span>
        ))}
      </div>
    </div>
  );
}
