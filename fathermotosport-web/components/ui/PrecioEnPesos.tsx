"use client";

import { useTranslations } from "next-intl";
import { formatPesos, usePesosMexicanos } from "@/lib/hooks/usePesosMexicanos";
import { cn } from "@/lib/utils";

interface Props {
  /** Precio en USD (el de la tienda). */
  usd: number | string;
  className?: string;
  /** Total del pedido: con centavos. Sigue siendo aproximado (Mercado Pago suma su comisión). */
  exacto?: boolean;
}

/**
 * Precio en pesos para visitantes de México, junto al precio en USD. No se muestra a nadie
 * más ni si falta la cotización (no rompe nada: queda solo el USD).
 */
export function PrecioEnPesos({ usd, className, exacto = false }: Props) {
  const t = useTranslations("common");
  const tasa = usePesosMexicanos();
  const valor = typeof usd === "string" ? parseFloat(usd) : usd;
  if (!tasa || !Number.isFinite(valor) || valor <= 0) return null;

  const texto = formatPesos(valor, tasa, exacto);

  return (
    <span className={cn("whitespace-nowrap text-brand-muted", className)} title={t("pesos_title")}>
      {t("pesos_aprox", { amount: texto })}
    </span>
  );
}
