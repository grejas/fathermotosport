"use client";

import { useEffect, useState } from "react";
import Script from "next/script";
import { useTranslations } from "next-intl";
import { RotateCw } from "lucide-react";
import type { ProductImage } from "@/lib/types";
import { cn } from "@/lib/utils";
import {
  MedioPrincipal,
  MiniaturaDeMedio,
  primeraImagen,
  useEtiquetaDeMiniatura,
} from "./MedioDeGaleria";

interface SpinGalleryProps {
  spinUrl: string;
  images: ProductImage[];
  name: string;
}

/** URL de la ficha del spin en Sirv (JSON con CORS abierto): responde 200 solo si el spin existe. */
function urlDeInfo(spinUrl: string): string {
  return spinUrl.includes("?") ? `${spinUrl}&info` : `${spinUrl}?info`;
}

/**
 * Spin 360° primero y, en las miniaturas, la galería (imágenes, GIF y videos) en el orden de la API.
 *
 * Si el spin no existe en Sirv (cuenta vieja → 403, archivo borrado → 404) o Sirv no
 * responde, se oculta y la galería arranca en la primera foto: antes quedaba un recuadro
 * negro como foto principal (Shoei X-Fourteen BMW, Winter Test 2019 LE, Italia Forgiato;
 * auditoría del 24-dic-2026).
 */
export function SpinGallery({ spinUrl, images, name }: SpinGalleryProps) {
  const t = useTranslations("gallery");
  const etiquetaDeMiniatura = useEtiquetaDeMiniatura();
  const [activeImage, setActiveImage] = useState<number | null>(null);
  const [spinRoto, setSpinRoto] = useState(false);

  useEffect(() => {
    if (images.length === 0) return;
    const control = new AbortController();
    const limite = window.setTimeout(() => control.abort(), 6000);
    fetch(urlDeInfo(spinUrl), { signal: control.signal, cache: "force-cache" })
      .then((r) => {
        if (!r.ok) throw new Error(String(r.status));
      })
      .catch(() => {
        setSpinRoto(true);
        setActiveImage((actual) => actual ?? 0);
      })
      .finally(() => window.clearTimeout(limite));
    return () => {
      window.clearTimeout(limite);
      control.abort();
    };
  }, [spinUrl, images.length]);

  const current = activeImage !== null ? images[activeImage] : null;

  return (
    <div className="space-y-3">
      {current ? (
        <div className="group relative aspect-square overflow-hidden rounded-2xl border border-white/10 bg-brand-dark">
          <MedioPrincipal
            key={current.id}
            medio={current}
            nombre={name}
            prioridad
            respaldoUrl={primeraImagen(images)}
            claseImagen="object-cover transition-transform duration-500 group-hover:scale-110"
          />
        </div>
      ) : (
        <>
          <div
            className="Sirv aspect-square w-full overflow-hidden rounded-2xl border border-white/10 bg-brand-dark"
            data-src={spinUrl}
            data-option-loop="true"
            data-option-autoplay="true"
            data-option-speed="50"
          />
          <Script
            src="https://scripts.sirv.com/sirvjs/v3/sirv.js"
            strategy="afterInteractive"
          />
        </>
      )}

      <div className="flex gap-2 overflow-x-auto">
        {!spinRoto && (
          <button
            onClick={() => setActiveImage(null)}
            className={cn(
              "flex h-16 w-16 shrink-0 items-center justify-center rounded-lg border-2 bg-brand-dark transition",
              activeImage === null
                ? "border-brand-red"
                : "border-white/10 hover:border-white/30",
            )}
            aria-label={t("view_spin")}
          >
            <RotateCw size={24} className="text-brand-white" />
          </button>
        )}
        {images.map((img, i) => (
          <button
            key={img.id}
            onClick={() => setActiveImage(i)}
            aria-label={etiquetaDeMiniatura(img, i, images.length)}
            aria-current={activeImage === i || undefined}
            className={cn(
              "relative h-16 w-16 shrink-0 overflow-hidden rounded-lg border-2 transition",
              activeImage === i
                ? "border-brand-red"
                : "border-white/10 hover:border-white/30",
            )}
          >
            <MiniaturaDeMedio medio={img} alt={`${name} ${i + 1}`} />
          </button>
        ))}
      </div>
    </div>
  );
}
