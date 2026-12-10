"use client";

import { Bebas_Neue } from "next/font/google";
import { useLocale, useTranslations } from "next-intl";
import { Flame } from "lucide-react";
import { useCountdown } from "@/lib/hooks/useCountdown";
import { useMounted } from "@/lib/hooks/useMounted";
import { formatPrice } from "@/lib/utils";
import type { Product } from "@/lib/types";

const bebasNeue = Bebas_Neue({ weight: "400", subsets: ["latin"] });

/**
 * Banner de oferta con fecha de fin: "Antes $X · Ahora $Y", cuenta regresiva real
 * (sale_ends_at del servidor) y botón que lleva a elegir talla y comprar.
 * Solo aparece mientras la oferta del propio producto siga vigente.
 */
export function ProductSalePromo({ product }: { product: Product }) {
  const t = useTranslations("sale_promo");
  const tf = useTranslations("flash_promo");
  const locale = useLocale();
  const mounted = useMounted();

  const endsAt = product.sale_ends_at ?? null;
  const vigente = !!endsAt && product.sale_price !== null && Number(product.sale_price) < Number(product.price);
  const { remaining, segments } = useCountdown(endsAt, vigente);

  // Se pinta ya en el HTML del servidor (antes aparecía al hidratar y empujaba la
  // galería: CLS en móvil). Antes de montar, la cuenta va como "--".
  if (!vigente) return null;
  if (mounted ? remaining <= 0 : Date.now() >= new Date(endsAt!).getTime()) return null;
  const casillas = mounted
    ? segments.map((seg) => ({ unitKey: seg.unitKey, texto: String(seg.value).padStart(2, "0") }))
    : (["days", "hours", "minutes", "seconds"] as const).map((unitKey) => ({ unitKey, texto: "--" }));

  const fecha = new Intl.DateTimeFormat(locale, {
    day: "numeric",
    month: "long",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
    timeZone: "America/La_Paz",
  }).format(new Date(endsAt!));

  const clipPath =
    "polygon(0 0, calc(100% - 14px) 0, 100% 14px, 100% 100%, 14px 100%, 0 calc(100% - 14px))";

  return (
    <div className="mb-6" style={{ filter: "drop-shadow(0 0 16px rgba(232,0,29,0.30))" }}>
      <div className="p-px" style={{ clipPath, background: "rgba(232,0,29,0.55)" }}>
        <div
          className="relative flex flex-wrap items-center gap-x-5 gap-y-3 overflow-hidden px-4 py-3.5"
          style={{
            background:
              "radial-gradient(circle at 8% 40%, rgba(232,0,29,0.28) 0%, transparent 52%), " +
              "radial-gradient(rgba(255,255,255,0.035) 1px, transparent 1px), #0A0A0A",
            backgroundSize: "100% 100%, 18px 18px, 100% 100%",
            clipPath,
          }}
        >
          <span
            aria-hidden
            className="pointer-events-none absolute inset-0 animate-flash-shine"
            style={{ background: "linear-gradient(105deg, transparent 40%, rgba(255,255,255,0.10) 50%, transparent 60%)" }}
          />
          <span
            aria-hidden
            className="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-black/30 ring-2 ring-brand-red/70 animate-flash-glow"
          >
            <Flame size={20} className="text-brand-red" fill="#E8001D" />
          </span>

          <div className="relative min-w-0 flex-1">
            <span className="text-[10px] font-black uppercase tracking-[0.18em] text-brand-red">{t("badge")}</span>
            <p className={`${bebasNeue.className} flex flex-wrap items-baseline gap-x-3 text-2xl uppercase leading-tight tracking-wide text-white sm:text-3xl`}>
              <span className="text-base text-white/60 sm:text-lg">
                {t("was")} <span className="line-through">{formatPrice(product.price)}</span>
              </span>
              <span>
                {t("now")} <span className="text-brand-gold">{formatPrice(product.sale_price as string)}</span>
              </span>
            </p>
            <p className="mt-0.5 text-xs text-white/70">{t("ends_on", { date: fecha })}</p>
          </div>

          <div className="relative flex shrink-0 flex-col items-stretch gap-2 sm:items-end">
            <div className="flex items-end gap-1">
              {casillas.map((seg, i) => (
                <div key={`${seg.unitKey}-${i}`} className="flex flex-col items-center">
                  <span
                    className={`${bebasNeue.className} min-w-[2.25rem] rounded border border-brand-red/30 bg-black/50 px-1.5 py-0.5 text-center text-xl leading-none tabular-nums text-white`}
                  >
                    {seg.texto}
                  </span>
                  <span className="mt-0.5 text-[8px] font-bold uppercase tracking-wide text-white/70">{tf(seg.unitKey)}</span>
                </div>
              ))}
            </div>
            <button
              type="button"
              onClick={() => document.getElementById("product-buy")?.scrollIntoView({ behavior: "smooth", block: "start" })}
              className="rounded-lg bg-brand-red px-4 py-2 text-xs font-black uppercase tracking-wider text-white transition hover:brightness-110 active:scale-[0.98]"
            >
              {t("cta")}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
