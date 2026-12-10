"use client";

import { useTranslations } from "next-intl";
import { Flame } from "lucide-react";

/** Franja del catálogo cuando se filtra por ofertas (?on_sale=1): deja claro el evento y su fin. */
export function Promo1212Strip() {
  const t = useTranslations("promo_1212");
  return (
    <div className="mb-6 flex items-center gap-2 rounded-xl border border-brand-gold/40 bg-brand-red/10 px-4 py-3 text-sm font-bold text-brand-white">
      <Flame size={16} className="shrink-0 text-brand-red" fill="#E8001D" />
      <span>{t("strip")}</span>
    </div>
  );
}
