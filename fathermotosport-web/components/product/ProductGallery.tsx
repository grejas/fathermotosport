"use client";

import { useEffect, useRef, useState } from "react";
import { useTranslations } from "next-intl";
import { Box, ChevronLeft, ChevronRight, Maximize2 } from "lucide-react";
import type { ProductImage } from "@/lib/types";
import { cn, getImageUrl } from "@/lib/utils";
import { ImageLightbox } from "./ImageLightbox";
import { MedioPrincipal, MiniaturaDeMedio, primeraImagen, tipoDeMedio, useEtiquetaDeMiniatura } from "./MedioDeGaleria";

// Distancia mínima de swipe (px) para contar como cambio de imagen y no un tap.
const SWIPE_THRESHOLD = 40;

/**
 * Galería de la ficha: imágenes, GIF y videos mezclados, en el orden en que llegan de
 * la API (el que se arrastra en el panel; un video puede ir primero).
 */
export function ProductGallery({
  images,
  name,
  focusImageId,
  onImageSelect,
}: {
  images: ProductImage[];
  name: string;
  /** Si cambia (el cliente elige otra opción), la galería salta a esa foto. */
  focusImageId?: string | null;
  /** El cliente eligió una foto (miniatura, flechas o deslizando): la ficha puede elegir su opción. */
  onImageSelect?: (imageId: string) => void;
}) {
  const t = useTranslations("gallery");
  const etiquetaDeMiniatura = useEtiquetaDeMiniatura();
  const [active, setActive] = useState(0);
  // Al elegir una opción con foto propia (p. ej. color verde), se muestra esa foto.
  useEffect(() => {
    if (!focusImageId) return;
    const i = images.findIndex((img) => img.id === focusImageId);
    if (i >= 0) setActive(i);
  }, [focusImageId, images]);
  const current = images[active];
  const respaldo = primeraImagen(images);
  const touchStartX = useRef<number | null>(null);

  // Zoom: las fotos (no los videos) se amplían al pasar el mouse y a pantalla completa al tocar.
  const fotos = images.filter((m) => tipoDeMedio(m) !== "video");
  const esFoto = current ? tipoDeMedio(current) !== "video" : false;
  const [visor, setVisor] = useState<number | null>(null);
  const [lupa, setLupa] = useState<{ x: number; y: number } | null>(null);
  const abrirVisor = () => {
    const i = fotos.findIndex((m) => m.id === current?.id);
    if (i >= 0) setVisor(i);
  };
  const moverLupa = (e: React.PointerEvent<HTMLButtonElement>) => {
    if (e.pointerType !== "mouse") return;
    const r = e.currentTarget.getBoundingClientRect();
    setLupa({ x: ((e.clientX - r.left) / r.width) * 100, y: ((e.clientY - r.top) / r.height) * 100 });
  };

  const elegir = (i: number) => {
    setActive(i);
    const id = images[i]?.id;
    if (id) onImageSelect?.(id);
  };
  const goTo = (delta: number) => elegir((active + delta + images.length) % images.length);

  const onTouchStart = (e: React.TouchEvent) => {
    // Sobre los controles del video (barra de tiempo, botones) el deslizamiento es de
    // ellos, no un cambio de elemento.
    const enControl = (e.target as HTMLElement).closest("input, button");
    touchStartX.current = enControl ? null : e.touches[0].clientX;
  };

  const onTouchEnd = (e: React.TouchEvent) => {
    if (touchStartX.current === null) return;
    const deltaX = e.changedTouches[0].clientX - touchStartX.current;
    if (Math.abs(deltaX) > SWIPE_THRESHOLD) goTo(deltaX < 0 ? 1 : -1);
    touchStartX.current = null;
  };

  return (
    <div className="space-y-3">
      <div
        className="group relative aspect-square max-h-[400px] overflow-hidden rounded-2xl border border-white/10 bg-brand-dark sm:max-h-[500px] lg:max-h-none"
        onTouchStart={onTouchStart}
        onTouchEnd={onTouchEnd}
      >
        {current ? (
          <MedioPrincipal
            key={current.id}
            medio={current}
            nombre={name}
            prioridad={active === 0}
            respaldoUrl={respaldo}
            claseImagen="object-contain"
          />
        ) : (
          <div className="flex h-full items-center justify-center">
            <Box size={64} className="text-brand-muted opacity-30" />
          </div>
        )}

        {esFoto && current && (
          <>
            <button
              type="button"
              onClick={abrirVisor}
              onPointerEnter={moverLupa}
              onPointerMove={moverLupa}
              onPointerLeave={() => setLupa(null)}
              aria-label={t("zoom_open")}
              className="absolute inset-0 z-[5] cursor-zoom-in focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white"
            />
            {lupa && (
              <div
                aria-hidden
                className="pointer-events-none absolute inset-0 z-[4] bg-brand-dark bg-no-repeat"
                style={{
                  backgroundImage: `url("${getImageUrl(current.url)}")`,
                  backgroundSize: "240%",
                  backgroundPosition: `${lupa.x}% ${lupa.y}%`,
                }}
              />
            )}
            <span aria-hidden className="pointer-events-none absolute right-2 top-2 z-[6] rounded-full bg-black/50 p-2 text-white backdrop-blur-sm">
              <Maximize2 size={16} />
            </span>
          </>
        )}

        {images.length > 1 && (
          <>
            <button
              onClick={() => goTo(-1)}
              className="absolute left-2 top-1/2 -translate-y-1/2 z-10 rounded-full bg-black/50 p-2 text-white backdrop-blur-sm transition hover:bg-black/70"
              aria-label={t("prev")}
            >
              <ChevronLeft size={20} />
            </button>
            <button
              onClick={() => goTo(1)}
              className="absolute right-2 top-1/2 -translate-y-1/2 z-10 rounded-full bg-black/50 p-2 text-white backdrop-blur-sm transition hover:bg-black/70"
              aria-label={t("next")}
            >
              <ChevronRight size={20} />
            </button>
          </>
        )}
      </div>

      {images.length > 1 && (
        <div className="flex gap-2 overflow-x-auto">
          {images.map((img, i) => (
            <button
              key={img.id}
              onClick={() => elegir(i)}
              aria-label={etiquetaDeMiniatura(img, i, images.length)}
              aria-current={i === active || undefined}
              className={cn(
                "relative h-16 w-16 shrink-0 overflow-hidden rounded-lg border-2 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white",
                i === active ? "border-brand-red" : "border-white/10 hover:border-white/30"
              )}
            >
              <MiniaturaDeMedio medio={img} alt={`${name} ${i + 1}`} />
            </button>
          ))}
        </div>
      )}

      {visor !== null && <ImageLightbox fotos={fotos} inicio={visor} nombre={name} onClose={() => setVisor(null)} />}
    </div>
  );
}
