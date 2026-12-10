"use client";

import { Bebas_Neue } from "next/font/google";
import { useTranslations } from "next-intl";
import { ArrowRight, Flame, Hand, HardHat, Shirt, Wrench, type LucideIcon } from "lucide-react";
import { Link } from "@/lib/i18n/navigation";
import { useCountdown } from "@/lib/hooks/useCountdown";
import { useMounted } from "@/lib/hooks/useMounted";

const bebas = Bebas_Neue({ weight: "400", subsets: ["latin"] });

/** Fin de la promo: 13/12/2026 00:00 hora de Bolivia (UTC-4), igual que sale_ends_at de los productos. Después el bloque desaparece solo. */
const ENDS_AT = "2026-12-13T00:00:00-04:00";

interface Tile {
  key: "helmets" | "hoodies" | "gloves" | "parts";
  href: string;
  Icon: LucideIcon;
  /** Etiqueta de la esquina: el precio fijo de los cascos o el % de lo demás. */
  tag: "helmets" | string;
}

// Solo lo que está aplicado en la tienda: cascos de 430 a 399, hoodies -15%, guantes -10% y
// repuestos AGV Pista GP R -10%. Los enlaces abren el catálogo con on_sale=1 (solo lo que
// está en oferta ahora mismo) o la landing de repuestos.
const TILES: Tile[] = [
  { key: "helmets", href: "/catalog?category=1&on_sale=1", Icon: HardHat, tag: "helmets" },
  { key: "hoodies", href: "/catalog?category=9&on_sale=1", Icon: Shirt, tag: "-15%" },
  { key: "gloves", href: "/catalog?category=2&on_sale=1", Icon: Hand, tag: "-10%" },
  { key: "parts", href: "/catalog?category=10&on_sale=1", Icon: Wrench, tag: "-10%" },
];

const CLIP = "polygon(0 0, calc(100% - 28px) 0, 100% 28px, 100% 100%, 28px 100%, 0 calc(100% - 28px))";

/**
 * Evento 12.12 LIQUIDACIÓN de la home: numeral gigante en degradado dorado, cinta roja
 * inclinada, cuenta regresiva real y accesos a las categorías en oferta. Solo promete lo
 * que está aplicado (10% en las categorías y riñoneras listadas) y se oculta al terminar.
 */
export function Promo1212() {
  const t = useTranslations("promo_1212");
  const tFlash = useTranslations("flash_promo");
  const mounted = useMounted();
  const { remaining, segments } = useCountdown(ENDS_AT, true);

  // Se pinta ya en el HTML del servidor (antes aparecía recién al hidratar y empujaba
  // el hero hacia abajo: CLS de 0,97 en móvil). Antes de montar, los dígitos van como
  // "--" para no depender del reloj del servidor; después, la cuenta real.
  if (mounted ? remaining <= 0 : Date.now() >= Date.parse(ENDS_AT)) return null;
  const casillas = mounted
    ? segments.map((seg) => ({ unitKey: seg.unitKey, texto: String(seg.value).padStart(2, "0") }))
    : (["days", "hours", "minutes", "seconds"] as const).map((unitKey) => ({ unitKey, texto: "--" }));

  return (
    <section aria-label={t("aria")} className="mx-auto max-w-7xl px-4 pt-6 sm:px-6">
      <div style={{ filter: "drop-shadow(0 0 28px rgba(232,0,29,0.35))" }}>
        <div className="p-px" style={{ clipPath: CLIP, background: "linear-gradient(135deg, #E8C766, rgba(201,168,76,0.25) 40%, #E8001D)" }}>
          <div
            className="relative overflow-hidden px-5 py-8 sm:px-10 sm:py-10"
            style={{
              clipPath: CLIP,
              background:
                "radial-gradient(circle at 12% 20%, rgba(232,0,29,0.38) 0%, transparent 48%), " +
                "radial-gradient(circle at 92% 90%, rgba(201,168,76,0.18) 0%, transparent 50%), " +
                "repeating-linear-gradient(115deg, rgba(255,255,255,0.025) 0 2px, transparent 2px 14px), " +
                "#0A0A0A",
            }}
          >
            <span
              aria-hidden
              className="pointer-events-none absolute inset-0 animate-flash-shine"
              style={{ background: "linear-gradient(105deg, transparent 42%, rgba(255,255,255,0.10) 50%, transparent 58%)" }}
            />

            <div className="relative grid items-center gap-8 lg:grid-cols-[1.1fr_1fr]">
              {/* Marca del evento */}
              <div>
                <span className="inline-flex items-center gap-1.5 rounded-full border border-brand-gold/40 bg-black/40 px-3 py-1 text-[10px] font-black uppercase tracking-[0.2em] text-brand-gold">
                  <Flame size={12} className="text-brand-red" fill="#E8001D" />
                  {t("eyebrow")}
                </span>

                <h2 className="mt-3 flex flex-wrap items-end gap-x-4 leading-none">
                  <span
                    className={`${bebas.className} text-[5.5rem] tracking-wide sm:text-[8rem]`}
                    style={{
                      backgroundImage: "linear-gradient(180deg, #FFF3C4 0%, #E8C766 45%, #A8832B 100%)",
                      WebkitBackgroundClip: "text",
                      backgroundClip: "text",
                      color: "transparent",
                      filter: "drop-shadow(0 4px 18px rgba(201,168,76,0.35))",
                    }}
                  >
                    12.12
                  </span>
                  <span
                    className={`${bebas.className} mb-2 inline-block -skew-x-12 bg-brand-red px-4 py-1 text-3xl uppercase tracking-wider text-white shadow-red-glow sm:mb-4 sm:text-5xl`}
                  >
                    <span className="inline-block skew-x-12">{t("title")}</span>
                  </span>
                </h2>

                <p className="mt-4 max-w-md text-sm text-white/80 sm:text-base">
                  <span className="font-extrabold text-brand-gold">{t("off")}</span> {t("subtitle")}
                </p>

                {/* Cuenta regresiva real hasta el fin de la promo */}
                <div className="mt-5">
                  <p className="mb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-white/70">{t("ends_in")}</p>
                  <div className="flex items-end gap-2">
                    {casillas.map((seg, i) => (
                      <div key={`${seg.unitKey}-${i}`} className="flex flex-col items-center">
                        <span
                          className={`${bebas.className} min-w-[3.25rem] rounded-md border border-brand-gold/30 bg-black/55 px-2 py-1 text-center text-3xl leading-none tabular-nums text-brand-gold sm:min-w-[4rem] sm:text-4xl`}
                          style={{ textShadow: "0 0 12px rgba(201,168,76,0.6)" }}
                        >
                          {seg.texto}
                        </span>
                        <span className="mt-1 text-[9px] font-bold uppercase tracking-wide text-white/70">
                          {tFlash(seg.unitKey)}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>
              </div>

              {/* Categorías en oferta */}
              <div>
                <div className="grid grid-cols-2 gap-3">
                  {TILES.map(({ key, href, Icon, tag }) => (
                    <Link
                      key={key}
                      href={href}
                      className="group relative flex flex-col gap-3 overflow-hidden rounded-xl border border-white/10 bg-white/[0.04] p-4 transition-all duration-300 hover:-translate-y-1 hover:border-brand-gold/50 hover:bg-white/[0.08]"
                    >
                      <span className={`${bebas.className} absolute right-0 top-0 rounded-bl-xl bg-brand-red px-2.5 py-1 text-lg leading-none text-white`}>
                        {tag === "helmets" ? t("tags.helmets") : tag}
                      </span>
                      <span className="flex h-11 w-11 items-center justify-center rounded-lg bg-brand-gold/10 text-brand-gold ring-1 ring-brand-gold/30">
                        <Icon size={22} />
                      </span>
                      <span className="text-sm font-bold text-brand-white">{t(`tiles.${key}`)}</span>
                      <span className="flex items-center gap-1 text-[11px] font-semibold uppercase tracking-wide text-brand-gold transition-all group-hover:gap-2">
                        {t("shop")} <ArrowRight size={12} />
                      </span>
                    </Link>
                  ))}
                </div>
                <Link href="/catalog?on_sale=1" className="mt-3 flex items-center justify-center gap-1.5 rounded-lg bg-brand-red px-4 py-3 text-sm font-extrabold uppercase tracking-wide text-white transition hover:brightness-110">
                  {t("see_all")} <ArrowRight size={14} />
                </Link>
                <p className="mt-3 text-center text-[11px] text-white/50">{t("fine_print")}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
