"use client";

import { Check, ChevronRight } from "lucide-react";
import { useTranslations } from "next-intl";
import { siAfterpay } from "simple-icons";
import { cn, formatPrice } from "@/lib/utils";

interface Props {
  /** Total estimado del pedido en USD (productos − descuento + envío). */
  total: number;
  selected: boolean;
  onSelect: () => void;
}

/**
 * Las 4 cuotas tal como las cobra Afterpay: el total en centavos dividido en 4 y el
 * redondeo en la primera, así la suma da exacto lo que se cobra.
 */
export function cuotasAfterpay(total: number): number[] {
  const centavos = Math.round(total * 100);
  const base = Math.floor(centavos / 4);
  const primera = centavos - base * 3;
  return [primera, base, base, base].map((c) => c / 100);
}

/** Recuadro destacado de Afterpay en el checkout (solo envíos a EE. UU.). */
export function AfterpaySpotlight({ total, selected, onSelect }: Props) {
  const t = useTranslations("checkout");
  const cuotas = cuotasAfterpay(total);
  const etiquetas = [t("afterpay_today"), t("afterpay_in_weeks", { n: 2 }), t("afterpay_in_weeks", { n: 4 }), t("afterpay_in_weeks", { n: 6 })];

  return (
    <div
      className={cn(
        "relative mb-4 overflow-hidden rounded-2xl border p-4 transition sm:p-5",
        selected
          ? "border-[#B2FCE4] bg-[#B2FCE4]/[0.12] shadow-[0_0_0_1px_#B2FCE4,0_12px_40px_-12px_rgba(178,252,228,0.45)]"
          : "border-[#B2FCE4]/40 bg-gradient-to-br from-[#B2FCE4]/[0.10] via-transparent to-transparent"
      )}
    >
      {/* Brillo suave de la marca en la esquina. */}
      <div aria-hidden className="pointer-events-none absolute -right-16 -top-16 h-40 w-40 rounded-full bg-[#B2FCE4]/20 blur-3xl" />

      <div className="relative flex items-start gap-3">
        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#B2FCE4] text-black shadow-lg shadow-[#B2FCE4]/20">
          <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor" className="h-7 w-7">
            <path d={siAfterpay.path} />
          </svg>
        </span>
        <div className="min-w-0 flex-1">
          <p className="flex flex-wrap items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#B2FCE4]">
            <span translate="no">Afterpay</span>
            <span className="rounded-full bg-[#B2FCE4]/15 px-2 py-0.5 text-[10px] tracking-wider">{t("afterpay_badge")}</span>
          </p>
          <p className="mt-1 text-base font-bold leading-snug text-brand-white sm:text-lg">
            {t.rich("afterpay_headline", {
              amount: formatPrice(cuotas[1]),
              b: (chunks) => <span className="text-[#B2FCE4]">{chunks}</span>,
            })}
          </p>
          <p className="mt-0.5 text-xs text-brand-muted">{t("afterpay_sub")}</p>
        </div>
      </div>

      {/* Calendario de las 4 cuotas. */}
      <ol className="relative mt-4 grid grid-cols-4 gap-2">
        <span aria-hidden className="absolute left-[12.5%] right-[12.5%] top-[11px] h-px bg-[#B2FCE4]/30" />
        {cuotas.map((monto, i) => (
          <li key={i} className="relative flex flex-col items-center text-center">
            <span
              className={cn(
                "flex h-6 w-6 items-center justify-center rounded-full border text-[10px] font-bold",
                i === 0 ? "border-[#B2FCE4] bg-[#B2FCE4] text-black" : "border-[#B2FCE4]/50 bg-brand-black text-[#B2FCE4]"
              )}
            >
              {i + 1}
            </span>
            <span className="mt-1.5 text-sm font-semibold text-brand-white">{formatPrice(monto)}</span>
            <span className="text-[10px] leading-tight text-brand-muted">{etiquetas[i]}</span>
          </li>
        ))}
      </ol>

      <button
        type="button"
        onClick={onSelect}
        aria-pressed={selected}
        className={cn(
          "relative mt-4 flex w-full items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-bold transition",
          selected ? "bg-[#B2FCE4] text-black" : "bg-[#B2FCE4] text-black hover:brightness-105 active:scale-[0.99]"
        )}
      >
        {selected ? (
          <>
            <Check size={16} strokeWidth={3} /> {t("afterpay_selected")}
          </>
        ) : (
          <>
            {t("afterpay_title")} <ChevronRight size={16} strokeWidth={3} />
          </>
        )}
      </button>
    </div>
  );
}
