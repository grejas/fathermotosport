"use client";

import { useTranslations } from "next-intl";
import { Check } from "lucide-react";
import { cn } from "@/lib/utils";
import type { CuotasModo } from "@/lib/api/payments";

/**
 * Otras opciones de pago en cuotas (Affirm, Klarna, Scalapay), debajo de Afterpay. Cada
 * financiera aprueba al cliente y define sus condiciones: acá solo se dice lo que ofrece
 * (cuotas, plazos máximos) sin prometer montos ni aprobación.
 */
interface Props {
  modos: CuotasModo[];
  selected: CuotasModo | null;
  onSelect: (modo: CuotasModo) => void;
  /** Métodos locales (OXXO, Bizum, cripto): sin el aviso legal de las financieras. */
  local?: boolean;
}

const MARCA: Record<Exclude<CuotasModo, "afterpay">, { nombre: string; fondo: string; texto: string }> = {
  affirm: { nombre: "Affirm", fondo: "#4A4AF4", texto: "#FFFFFF" },
  klarna: { nombre: "Klarna", fondo: "#FFB3C7", texto: "#0A0B09" },
  scalapay: { nombre: "Scalapay", fondo: "#F5F5F5", texto: "#0A0A0A" },
  klarna_eu: { nombre: "Klarna", fondo: "#FFB3C7", texto: "#0A0B09" },
  oxxo: { nombre: "OXXO", fondo: "#FFD100", texto: "#E2231A" },
  bizum: { nombre: "Bizum", fondo: "#05B4D3", texto: "#FFFFFF" },
  crypto: { nombre: "USDC", fondo: "#2775CA", texto: "#FFFFFF" },
};

function Logo({ modo }: { modo: Exclude<CuotasModo, "afterpay"> }) {
  const m = MARCA[modo];
  return (
    <span
      className="flex h-10 min-w-[4.75rem] shrink-0 items-center justify-center rounded-lg px-2 text-[13px] font-extrabold tracking-tight shadow-sm"
      style={{ background: m.fondo, color: m.texto }}
      translate="no"
    >
      {m.nombre}
    </span>
  );
}

export function CuotasOpciones({ modos, selected, onSelect, local = false }: Props) {
  const t = useTranslations("checkout");
  const otros = modos.filter((m): m is Exclude<CuotasModo, "afterpay"> => m !== "afterpay");
  if (otros.length === 0) return null;

  return (
    <ul className="space-y-2.5">
      {otros.map((modo) => {
        const activo = selected === modo;
        return (
          <li key={modo}>
            <button
              type="button"
              onClick={() => onSelect(modo)}
              aria-pressed={activo}
              className={cn(
                "flex w-full items-center gap-3 rounded-2xl border p-3.5 text-left transition sm:p-4",
                activo
                  ? "border-brand-red bg-brand-red/[0.08] shadow-[0_0_0_1px_rgba(232,0,29,0.6)]"
                  : "border-white/10 bg-white/[0.02] hover:border-white/25"
              )}
            >
              <Logo modo={modo} />
              <span className="min-w-0 flex-1">
                <span className="flex flex-wrap items-center gap-2 text-sm font-bold text-brand-white">
                  {t(`cuotas_${modo}_title`)}
                  <span className="rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-brand-muted">
                    {t(`cuotas_${modo}_badge`)}
                  </span>
                </span>
                <span className="mt-0.5 block text-xs leading-snug text-brand-muted">{t(`cuotas_${modo}_desc`)}</span>
              </span>
              <span
                aria-hidden
                className={cn(
                  "flex h-6 w-6 shrink-0 items-center justify-center rounded-full border",
                  activo ? "border-brand-red bg-brand-red text-white" : "border-white/25"
                )}
              >
                {activo && <Check size={14} strokeWidth={3} />}
              </span>
            </button>
          </li>
        );
      })}
      {!local && <li className="px-1 text-[11px] leading-snug text-brand-muted">{t("cuotas_legal")}</li>}
    </ul>
  );
}
