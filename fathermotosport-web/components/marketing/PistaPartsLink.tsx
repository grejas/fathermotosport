"use client";

import { ArrowRight, Wrench } from "lucide-react";
import { useTranslations } from "next-intl";
import { Link } from "@/lib/i18n/navigation";
import { cn } from "@/lib/utils";
import { PISTA_PARTS_PATH, PISTA_SPOILER_PATH, PISTA_VISOR_PATH } from "@/lib/pista";

/**
 * Tarjeta que lleva a la página de repuestos del Pista GP R. Va en la ficha de los
 * cascos y repuestos de esa familia y en el catálogo de Repuestos: es el enlace interno
 * que le da fuerza en Google y lleva ahí a quien ya está mirando un Pista.
 */
export function PistaPartsLink({ className, tipo }: { className?: string; tipo?: "spoiler" | "visor" }) {
  const t = useTranslations("parts_pista");
  const tl = useTranslations("parts_links");
  // En la ficha de un alerón o de una pieza del visor, el enlace va a la página de ese
  // tipo de pieza (más específica para Google y para quien está comprando).
  const destino =
    tipo === "spoiler"
      ? { href: PISTA_SPOILER_PATH, titulo: tl("spoiler"), texto: tl("spoiler_body") }
      : tipo === "visor"
        ? { href: PISTA_VISOR_PATH, titulo: tl("visor"), texto: tl("visor_body") }
        : { href: PISTA_PARTS_PATH, titulo: t("link_title"), texto: t("link_body") };
  return (
    <Link
      href={destino.href}
      className={cn(
        "group flex items-center gap-4 rounded-2xl border border-brand-red/30 bg-brand-red/[0.06] p-4 transition hover:border-brand-red/60 hover:bg-brand-red/10",
        className
      )}
    >
      <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-red/15 text-brand-red">
        <Wrench size={18} aria-hidden />
      </span>
      <span className="min-w-0 flex-1">
        <span className="block text-sm font-bold text-brand-white">{destino.titulo}</span>
        <span className="block text-xs text-brand-muted">{destino.texto}</span>
      </span>
      <ArrowRight size={18} className="shrink-0 text-brand-red transition group-hover:translate-x-0.5" aria-hidden />
    </Link>
  );
}
