"use client";

import Image from "next/image";
import { useMemo } from "react";
import { useLocale, useTranslations } from "next-intl";
import { ArrowRight, ArrowUpRight, MapPin, Truck } from "lucide-react";
import { CuentaRegresiva } from "./CuentaRegresiva";
import { Esferas } from "./Esferas";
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
    <section id="regalos" aria-labelledby="navidad-titulo" className="mx-auto max-w-7xl scroll-mt-24 px-4 pt-14 sm:px-6 md:pt-20">
      {/* Marco con filo dorado (borde degradado de 1px). */}
      <div
        className="relative overflow-hidden rounded-3xl p-px"
        style={{ background: "linear-gradient(140deg, rgba(255,244,214,0.55), rgba(201,168,76,0.25) 30%, rgba(168,15,39,0.35) 65%, rgba(210,18,46,0.6))" }}
      >
        <div
          className="relative overflow-hidden rounded-[calc(1.5rem-1px)] px-5 py-10 sm:px-12 sm:py-14"
          style={{
            background:
              "radial-gradient(ellipse 70% 60% at 0% 0%, rgba(232,199,102,0.13) 0%, transparent 60%), " +
              "radial-gradient(ellipse 60% 55% at 100% 100%, rgba(168,15,39,0.28) 0%, transparent 65%), " +
              "linear-gradient(180deg, #0D0C0A 0%, #070707 100%)",
          }}
        >
          {/* Esferas rojas colgando del borde superior: en escritorio sobre la columna de
              texto (que va centrada en alto y deja aire arriba); en celular, a la derecha de
              la etiqueta. */}
          <Esferas
            className="inset-x-0 top-0 hidden h-44 lg:block"
            esferas={[
              { x: "30%", hilo: 30, escala: 0.8, ritmo: 6.8 },
              { x: "37%", hilo: 70, escala: 0.95, ritmo: 5.9 },
            ]}
          />
          <Esferas
            className="inset-x-0 top-0 h-24 lg:hidden"
            esferas={[{ x: "calc(100% - 64px)", hilo: 14, escala: 0.65, ritmo: 6.4 }]}
          />
          <div className="relative grid gap-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-center">
            <div>
              <p className="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.3em] text-[#E8C766]">
                <span aria-hidden className="h-px w-8 bg-gradient-to-r from-[#D2122E] to-[#E8C766]" />
                {t("eyebrow")}
              </p>
              <h2 id="navidad-titulo" className="mt-5 text-4xl font-black leading-[1.05] tracking-tight text-brand-white sm:text-5xl">
                {t("title_1")} <span className="oro-metal">{t("title_2")}</span>
              </h2>
              <p className="mt-5 max-w-md text-base leading-relaxed text-brand-muted">{t("subtitle")}</p>

              <CuentaRegresiva />

              <div className="mt-8 border-t border-[#E8C766]/15 pt-6">
                <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                  <MapPin size={16} className="shrink-0 text-[#E8C766]" aria-hidden />
                  <label htmlFor="navidad-pais" className="text-brand-muted">
                    {t("ship_to")}
                  </label>
                  <select
                    id="navidad-pais"
                    value={pais}
                    onChange={(e) => setPais(e.target.value)}
                    className="rounded-lg border border-[#E8C766]/25 bg-black px-2.5 py-1 text-sm font-semibold text-brand-white focus:border-[#E8C766]/60 focus:outline-none"
                  >
                    {paises.map((c) => (
                      <option key={c.code} value={c.code}>
                        {countryFlag(c.code)} {c.label}
                      </option>
                    ))}
                  </select>
                </div>
                <p className="mt-3 flex items-start gap-2 text-sm leading-relaxed text-brand-muted">
                  <Truck size={16} className="mt-0.5 shrink-0 text-[#E8C766]" aria-hidden />
                  <span>{aviso}</span>
                </p>
              </div>

              <Link
                href="/catalog"
                className="boton-rojo group mt-8 inline-flex items-center gap-3 rounded-xl px-6 py-3.5 text-sm font-semibold uppercase tracking-[0.14em]"
              >
                {t("cta")} <ArrowRight size={16} className="transition group-hover:translate-x-1" aria-hidden />
              </Link>
            </div>

            <ul className="grid grid-cols-2 gap-3 sm:gap-5">
              {regalos.map((r, i) => (
                <li key={r.clave}>
                  <Link
                    href={r.href}
                    className={cn(
                      "group relative flex aspect-[4/5] flex-col justify-end overflow-hidden rounded-2xl bg-[#111] p-4 sm:p-5 shadow-[0_24px_50px_-24px_rgba(0,0,0,0.95)] transition duration-500 hover:-translate-y-1",
                      i % 2 === 1 && "sm:translate-y-8 sm:hover:translate-y-7"
                    )}
                  >
                    {r.imagen && (
                      <Image
                        src={r.imagen}
                        alt=""
                        fill
                        sizes="(min-width: 1024px) 22vw, 45vw"
                        className="object-cover transition duration-1000 ease-out group-hover:scale-105"
                      />
                    )}
                    <span className="pointer-events-none absolute inset-0 bg-gradient-to-t from-black via-black/50 to-transparent" />
                    {/* Filo dorado que se enciende al pasar el mouse. */}
                    <span className="pointer-events-none absolute inset-0 rounded-2xl ring-1 ring-inset ring-white/[0.08] transition duration-500 group-hover:ring-[#E8C766]/60 group-hover:shadow-[inset_0_0_40px_-10px_rgba(210,18,46,0.5)]" />
                    <span className="relative">
                      <span className="flex items-center gap-2 font-mono text-[11px] tracking-[0.2em] text-[#E8C766]">
                        <span aria-hidden className="h-1.5 w-1.5 rounded-full bg-[#D2122E] shadow-[0_0_6px_#D2122E]" />
                        Nº {String(i + 1).padStart(2, "0")}
                      </span>
                      <span className="mt-1.5 flex items-center justify-between gap-2 text-lg font-bold text-brand-white sm:text-xl">
                        {t(`gift_${r.clave}`)}
                        <ArrowUpRight size={18} className="shrink-0 text-white/40 transition group-hover:text-[#E8C766]" aria-hidden />
                      </span>
                      <span className="mt-0.5 block text-xs text-brand-muted">{t(`gift_${r.clave}_tag`)}</span>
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
