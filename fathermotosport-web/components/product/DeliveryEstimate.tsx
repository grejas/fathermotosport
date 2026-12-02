"use client";

import { useMemo } from "react";
import { useLocale, useTranslations } from "next-intl";
import { Gift, MapPin, Truck } from "lucide-react";
import { cn } from "@/lib/utils";
import { WEB_SHIPPING_COUNTRIES, countryFlag } from "@/lib/data/shippingCountries";
import { useShipCountry } from "@/lib/hooks/useShipCountry";
import { useShippingEstimate } from "@/lib/hooks/useShippingEstimate";
import { christmasDeadline, deliveryRange, formatDeliveryDate } from "@/lib/utils/deliveryDates";

/**
 * Fecha estimada de llegada al país del visitante (mismo cálculo que el checkout) y, en
 * temporada, «Recíbelo antes de Navidad» SOLO si el plazo máximo llega al 24 de diciembre.
 * compact: una línea para carrito/checkout, sin selector de país.
 */
export function DeliveryEstimate({
  items = [],
  compact = false,
  className,
}: {
  items?: { variantId: string; quantity: number }[];
  compact?: boolean;
  className?: string;
}) {
  const t = useTranslations("delivery");
  const tCountries = useTranslations("countries");
  const locale = useLocale();
  const [country, setCountry] = useShipCountry();
  const { data, isLoading } = useShippingEstimate(country, items);

  const countries = useMemo(
    () =>
      WEB_SHIPPING_COUNTRIES.map((c) => ({ code: c.code, label: tCountries(c.code) })).sort((a, b) =>
        a.label.localeCompare(b.label, locale)
      ),
    [tCountries, locale]
  );

  const rango = data && data.min !== null && data.max !== null ? deliveryRange(data.min, data.max) : null;
  const navidad = data && data.max !== null ? christmasDeadline(data.max) : null;
  const gratis = data ? Number(data.option.price) <= 0 : false;

  const xmas =
    navidad?.arrives && navidad.orderBy ? (
      <p
        className={cn(
          "flex items-start gap-2 rounded-lg border border-cat-boots/30 bg-cat-boots/10 px-3 py-2 text-sm text-brand-white",
          compact && "text-xs"
        )}
      >
        <Gift size={compact ? 14 : 16} className="mt-0.5 shrink-0 text-cat-boots" aria-hidden />
        <span>
          <strong className="font-bold text-cat-boots">{t("xmas_title")}</strong>{" "}
          {t("xmas_order_by", { date: formatDeliveryDate(navidad.orderBy, locale) })}
        </span>
      </p>
    ) : null;

  if (compact) {
    if (!rango) return null;
    return (
      <div className={cn("space-y-2", className)}>
        <p className="flex items-center gap-2 text-xs text-brand-muted">
          <Truck size={14} className="shrink-0 text-cat-boots" aria-hidden />
          {t("arrives_to", {
            country: tCountries(country),
            from: formatDeliveryDate(rango.from, locale),
            to: formatDeliveryDate(rango.to, locale),
          })}
        </p>
        {xmas}
      </div>
    );
  }

  return (
    <div className={cn("space-y-2 rounded-xl border border-white/10 bg-brand-card px-4 py-3", className)}>
      <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
        <MapPin size={16} className="shrink-0 text-cat-boots" aria-hidden />
        <label htmlFor="delivery-country" className="text-brand-muted">
          {t("ship_to")}
        </label>
        <select
          id="delivery-country"
          value={country}
          onChange={(e) => setCountry(e.target.value)}
          className="rounded-md border border-white/10 bg-brand-carbon px-2 py-1 text-sm font-semibold text-brand-white"
        >
          {countries.map((c) => (
            <option key={c.code} value={c.code}>
              {countryFlag(c.code)} {c.label}
            </option>
          ))}
        </select>
      </div>
      <p className="flex items-center gap-2 text-sm font-semibold text-brand-white">
        <Truck size={16} className="shrink-0 text-cat-boots" aria-hidden />
        {isLoading ? (
          <span className="h-4 w-48 animate-pulse rounded bg-white/10" />
        ) : rango ? (
          <span>
            {gratis && <span className="text-cat-boots">{t("free")} · </span>}
            {t("arrives", {
              from: formatDeliveryDate(rango.from, locale),
              to: formatDeliveryDate(rango.to, locale),
            })}
          </span>
        ) : (
          <span className="font-normal text-brand-muted">{t("ask_whatsapp")}</span>
        )}
      </p>
      {xmas}
    </div>
  );
}
