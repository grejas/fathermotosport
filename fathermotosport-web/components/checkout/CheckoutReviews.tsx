"use client";

import { useEffect, useState } from "react";
import { useTranslations } from "next-intl";
import { Star } from "lucide-react";
import { getReviewsSummary, getReviewsWithPhotos } from "@/lib/api/reviews";
import type { Review, ReviewsSummary } from "@/lib/types";

/**
 * Prueba social junto al pago: promedio y cantidad de reseñas aprobadas, y una franja de
 * fotos de clientes. Las reseñas con fotos son de compras hechas en nuestros TikTok Live
 * (la reseña lo dice); la leyenda lo aclara. Si la API falla, no se muestra nada.
 */
export function CheckoutReviews() {
  const t = useTranslations("checkout_trust");
  const [resumen, setResumen] = useState<ReviewsSummary | null>(null);
  const [conFotos, setConFotos] = useState<Review[]>([]);

  useEffect(() => {
    let vivo = true;
    Promise.all([getReviewsSummary(), getReviewsWithPhotos(12)])
      .then(([r, f]) => {
        if (vivo) {
          setResumen(r);
          setConFotos(f);
        }
      })
      .catch(() => {});
    return () => {
      vivo = false;
    };
  }, []);

  const fotos = conFotos.flatMap((r) => (r.images ?? []).slice(0, 1).map((img) => ({ img, review: r }))).slice(0, 10);
  if (!resumen || resumen.total === 0) return null;

  return (
    <div className="space-y-2 border-t border-white/10 pt-2.5">
      <p className="flex items-center gap-1.5 text-brand-white">
        <Star size={14} className="fill-[#FFB800] text-[#FFB800]" aria-hidden />
        <strong>{t("reviews_title", { average: resumen.average.toFixed(1), total: resumen.total })}</strong>
      </p>
      {fotos.length > 0 && (
        <>
          <div className="-mx-1 flex snap-x gap-2 overflow-x-auto px-1 pb-1">
            {fotos.map(({ img, review }) => (
              <a
                key={img.id}
                href={img.url}
                target="_blank"
                rel="noopener noreferrer"
                className="relative block h-16 w-16 shrink-0 snap-start overflow-hidden rounded-lg border border-white/10"
                title={review.comment ?? undefined}
              >
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img
                  src={img.thumb_url || img.url}
                  alt={t("reviews_photo_alt", { product: review.product?.name ?? "" })}
                  loading="lazy"
                  className="h-full w-full object-cover"
                />
                <span className="absolute bottom-0.5 left-0.5 rounded bg-black/70 px-1 text-[10px] font-semibold text-[#FFB800]">
                  {review.rating}★
                </span>
              </a>
            ))}
          </div>
          <p className="text-[11px] text-brand-muted">
            {fotos.every(({ review }) => review.source === "tiktok_live") ? t("reviews_caption") : t("reviews_caption_generic")}
          </p>
        </>
      )}
    </div>
  );
}
