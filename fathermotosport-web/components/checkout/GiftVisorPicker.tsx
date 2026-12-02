"use client";

import Image from "next/image";
import { useTranslations } from "next-intl";
import { Gift } from "lucide-react";
import { useQuery } from "@tanstack/react-query";
import { useVisorColors } from "@/lib/hooks/useVisorColors";
import { getProductBySlug } from "@/lib/api/products";
import { cn, getImageUrl } from "@/lib/utils";

/**
 * Visera extra de regalo (3.er correo de recuperación): el cliente elige el color.
 * No cambia el total; el servidor valida el regalo al crear el pedido.
 */
export function GiftVisorPicker({
  helmetSlug,
  value,
  onChange,
  error,
}: {
  /** Casco del carrito: se ofrecen SUS visores (un visor Ruroc no le sirve a un AGV). */
  helmetSlug: string | null;
  value: string | null;
  onChange: (id: string) => void;
  error?: boolean;
}) {
  const t = useTranslations("checkout");
  const { data: casco, isLoading } = useQuery({
    queryKey: ["gift-visor-helmet", helmetSlug],
    queryFn: () => getProductBySlug(helmetSlug!),
    enabled: !!helmetSlug,
    staleTime: 10 * 60_000,
  });
  const propios = casco?.visor_colors ?? [];
  // Sin visores propios, el catálogo general (igual que la ficha del casco).
  const { data: generales } = useVisorColors(!isLoading && propios.length === 0);
  const visores = propios.length > 0 ? propios : generales;

  return (
    <section
      id="gift-visor"
      className={cn(
        "rounded-2xl border-2 border-dashed p-4",
        error ? "border-brand-red bg-brand-red/10" : "border-brand-red/50 bg-brand-red/5"
      )}
    >
      <p className="flex items-center gap-2 text-sm font-bold text-brand-white">
        <Gift size={18} className="text-brand-red" aria-hidden /> {t("gift_visor_title")}
      </p>
      <p className="mt-1 text-xs text-brand-muted">{t("gift_visor_desc")}</p>
      <div className="mt-3 flex flex-wrap gap-3" role="radiogroup" aria-label={t("gift_visor_title")}>
        {(visores ?? []).map((v) => (
          <button
            key={v.id}
            type="button"
            role="radio"
            aria-checked={value === v.id}
            onClick={() => onChange(v.id)}
            className="flex w-16 flex-col items-center gap-1"
          >
            <span
              className={cn(
                "relative h-11 w-11 overflow-hidden rounded-full border-2 transition",
                value === v.id ? "border-brand-red ring-2 ring-brand-red/40" : "border-white/20 hover:border-white/50"
              )}
              style={v.image_url ? undefined : { backgroundColor: v.hex_color }}
            >
              {v.image_url && <Image src={getImageUrl(v.image_url)} alt={v.name} fill className="object-cover" sizes="44px" />}
            </span>
            <span className={cn("line-clamp-2 text-center text-[11px] leading-tight", value === v.id ? "font-semibold text-brand-white" : "text-brand-muted")}>
              {v.name}
            </span>
          </button>
        ))}
      </div>
      {error && <p className="mt-2 text-xs font-semibold text-brand-red">{t("gift_visor_required")}</p>}
    </section>
  );
}
