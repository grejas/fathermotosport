"use client";

import Image from "next/image";
import { useMemo } from "react";
import { useLocale, useTranslations } from "next-intl";
import { ArrowUpRight, Gift, MapPin, Snowflake, Truck } from "lucide-react";
import { Link } from "@/lib/i18n/navigation";
import { WEB_SHIPPING_COUNTRIES, countryFlag } from "@/lib/data/shippingCountries";
import { useShipCountry } from "@/lib/hooks/useShipCountry";
import { useShippingEstimate } from "@/lib/hooks/useShippingEstimate";
import { christmasDeadline, deliveryRange, formatDeliveryDate } from "@/lib/utils/deliveryDates";
import { cn } from "@/lib/utils";

export interface Regalo {
  /** Clave del texto (navidad.gift_*). */
  clave: "helmets" | "gloves" | "hoodies" | "accessories";
  href: string;
  imagen: string | null;
}

/**
 * Bloque navideño de la portada: titular, la fecha límite REAL para que llegue antes
 * del 24 según el país de envío (mismo cálculo que la ficha y el checkout, con el plazo
 * máximo) y cuatro ideas de regalo con foto de un producto de cada categoría.
 * Si al país ya no llega a tiempo, lo dice y muestra el plazo normal: nunca se promete
 * una fecha que no se cumple.
 */
export function NavidadRegalos({ regalos }: { regalos: Regalo[] }) {
  const t = useTranslations("navidad");
  const tCountries = useTranslations("countries");
  const locale = useLocale();
  const [pais, setPais] = useShipCountry();
  const { data, isLoading } = useShippingEstimate(pais);

  const paises = useMemo(
    () =>
      WEB_SHIPPING_COUNTRIES.map((c) => ({ code: c.code, label: tCountries(c.code) })).sort((a, b) =>
        a.label.localeCompare(b.label, locale)
      ),
    [tCountries, locale]
  );

  const plazo = data && data.max !== null ? christmasDeadline(data.max) : null;
  const rango = data && data.min !== null && data.max !== null ? deliveryRange(data.min, data.max) : null;

  let aviso: React.ReactNode = <span className="inline-block h-4 w-56 animate-pulse rounded bg-white/10" />;
  if (!isLoading) {
    if (plazo?.arrives && plazo.orderBy) {
      aviso = (
        <>
          <strong className="text-brand-white">{t("order_by", { date: formatDeliveryDate(plazo.orderBy, locale) })}</strong>{" "}
          {t("arrives_before", { country: tCountries(pais) })}
        </>
      );
    } else if (rango) {
      aviso = t("late", {
        country: tCountries(pais),
        from: formatDeliveryDate(rango.from, locale),
        to: formatDeliveryDate(rango.to, locale),
      });
    } else {
      aviso = t("ask");
    }
  }

  return (
    <section aria-labelledby="navidad-titulo" className="mx-auto max-w-7xl px-4 pt-14 sm:px-6 md:pt-20">
      <div
        className="relative overflow-hidden rounded-3xl border border-brand-gold/25 p-px"
        style={{ background: "linear-gradient(135deg, rgba(232,199,102,0.55), rgba(232,0,29,0.35) 45%, rgba(31,157,85,0.4))" }}
      >
        <div
          className="relative overflow-hidden rounded-[calc(1.5rem-1px)] px-5 py-8 sm:px-10 sm:py-12"
          style={{
            background:
              "radial-gradient(ellipse at 0% 0%, rgba(232,0,29,0.28) 0%, transparent 55%), " +
              "radial-gradient(ellipse at 100% 100%, rgba(31,157,85,0.22) 0%, transparent 55%), " +
              "radial-gradient(circle at 70% 10%, rgba(232,199,102,0.12) 0%, transparent 40%), " +
              "#0B0B0B",
          }}
        >
          {/* Copos grandes de fondo, decorativos. */}
          <Snowflake aria-hidden className="absolute -right-6 -top-6 h-40 w-40 text-white/[0.04]" strokeWidth={1} />
          <Snowflake aria-hidden className="absolute bottom-6 left-[38%] hidden h-24 w-24 text-white/[0.03] lg:block" strokeWidth={1} />

          <div className="relative grid gap-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-center">
            <div>
              <p className="inline-flex items-center gap-2 rounded-full border border-brand-gold/30 bg-brand-gold/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-brand-gold">
                <Gift size={14} aria-hidden /> {t("eyebrow")}
              </p>
              <h2 id="navidad-titulo" className="mt-4 text-4xl font-black leading-[1.05] text-brand-white sm:text-5xl">
                {t("title_1")} <span className="navidad-brillo">{t("title_2")}</span>
              </h2>
              <p className="mt-4 max-w-md text-base leading-relaxed text-brand-muted">{t("subtitle")}</p>

              <div className="mt-7 space-y-3 rounded-2xl border border-white/10 bg-black/40 p-4 backdrop-blur-sm">
                <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                  <MapPin size={16} className="shrink-0 text-brand-gold" aria-hidden />
                  <label htmlFor="navidad-pais" className="text-brand-muted">
                    {t("ship_to")}
                  </label>
                  <select
                    id="navidad-pais"
                    value={pais}
                    onChange={(e) => setPais(e.target.value)}
                    className="rounded-md border border-white/10 bg-brand-carbon px-2 py-1 text-sm font-semibold text-brand-white"
                  >
                    {paises.map((c) => (
                      <option key={c.code} value={c.code}>
                        {countryFlag(c.code)} {c.label}
                      </option>
                    ))}
                  </select>
                </div>
                <p className="flex items-start gap-2 text-sm leading-relaxed text-brand-muted">
                  <Truck size={16} className="mt-0.5 shrink-0 text-[#1F9D55]" aria-hidden />
                  <span>{aviso}</span>
                </p>
              </div>

              <Link
                href="/catalog"
                className="mt-7 inline-flex items-center gap-2 rounded-xl bg-brand-red px-6 py-3.5 text-sm font-bold text-white shadow-[0_10px_30px_-10px_rgba(232,0,29,0.8)] transition hover:bg-brand-red/90"
              >
                {t("cta")} <ArrowUpRight size={16} aria-hidden />
              </Link>
            </div>

            <ul className="grid grid-cols-2 gap-3 sm:gap-4">
              {regalos.map((r, i) => (
                <li key={r.clave}>
                  <Link
                    href={r.href}
                    className={cn(
                      "group relative flex aspect-[4/5] flex-col justify-end overflow-hidden rounded-2xl bg-gradient-to-b from-[#1a1a1a] to-[#0d0d0d] p-4 shadow-[0_20px_40px_-20px_rgba(0,0,0,0.9)] transition duration-300 hover:-translate-y-1",
                      i % 2 === 1 && "sm:translate-y-6 sm:hover:translate-y-5"
                    )}
                  >
                    {r.imagen && (
                      <Image
                        src={r.imagen}
                        alt=""
                        fill
                        sizes="(min-width: 1024px) 22vw, 45vw"
                        className="object-cover transition duration-700 group-hover:scale-110"
                      />
                    )}
                    {/* Moño dorado en la esquina. */}
                    <span aria-hidden className="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-brand-red/90 text-white shadow-lg shadow-brand-red/40">
                      <Gift size={15} />
                    </span>
                    <span className="pointer-events-none absolute inset-0 bg-gradient-to-t from-black via-black/55 to-transparent" />
                    <span className="pointer-events-none absolute inset-0 rounded-2xl ring-1 ring-inset ring-white/10 transition group-hover:ring-brand-gold/40" />
                    <span className="relative">
                      <span className="block text-[11px] font-semibold uppercase tracking-[0.16em] text-brand-gold">
                        {t(`gift_${r.clave}_tag`)}
                      </span>
                      <span className="mt-1 flex items-center justify-between gap-2 text-base font-bold text-brand-white sm:text-lg">
                        {t(`gift_${r.clave}`)}
                        <ArrowUpRight size={18} className="shrink-0 text-brand-muted transition group-hover:text-brand-gold" aria-hidden />
                      </span>
                    </span>
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        </div>
      </div>
    </section>
  );
}
