"use client";

import imageLoader from "@/lib/imageLoader";
import { useRef } from "react";
import { useLocale, useTranslations } from "next-intl";
import { Link } from "@/lib/i18n/navigation";
import { Box, ArrowRight } from "lucide-react";
import { Button } from "@/components/ui/Button";
import type { Banner } from "@/lib/api/banners";
import { useTextoTraducido } from "@/lib/hooks/useTextoTraducido";
import { BannerVideo } from "@/components/media/BannerVideo";
import { cn } from "@/lib/utils";
import { HeroParticles } from "./HeroParticles";
import { Nieve } from "./navidad/Nieve";
import { Sparkles } from "lucide-react";
import { Esferas } from "./navidad/Esferas";
import { TextoConMarcas } from "@/components/ui/TextoConMarcas";

/**
 * Hero de la portada. El banner "hero" llega del servidor (page.tsx), así el poster de
 * un video se precarga con prioridad: es lo primero que se pinta.
 *
 * Los textos, los botones y las estadísticas son siempre los fijos del hero: del banner
 * solo se usan el medio (imagen o video) y su botón opcional. El título y el texto del
 * banner son para "Debajo de categorías".
 *
 * Con video, el video ocupa el lugar de la imagen: en escritorio a la derecha del texto;
 * en celulares y tablets, entre la descripción y los botones. Siempre con sus controles.
 */
/**
 * `navidad`: temporada navideña (1-dic al 6-ene, lo decide el servidor). Edición premium
 * negro y oro con detalles en rojo satinado (esferas colgantes, cinta, resplandor): filo dorado arriba, resplandor cálido, nieve fina con polvo dorado, titular
 * y botón dorados que llevan a la colección de regalos, el video "envuelto" con una cinta
 * dorada en la esquina y un ornamento dorado al pie.
 */
export function HeroSection({ banner, navidad = false }: { banner: Banner | null; navidad?: boolean }) {
  const t = useTranslations("home");
  const locale = useLocale();
  const root = useRef<HTMLDivElement>(null);

  // Contenido del admin, cargado en español: se traduce al vuelo en pt/en.
  const botonBanner = useTextoTraducido(banner?.button_text, locale);

  // Solo cifras comprobables (las mismas de «Quiénes somos», confirmadas por Gerson el
  // 2-dic-2026). Antes decía 200+ productos, 15+ marcas y 5-7 días: ninguna era cierta.
  const tAbout = useTranslations("about");
  const stats = [
    { value: tAbout("stat_orders_value"), label: tAbout("stat_orders_label") },
    { value: tAbout("stat_years_value"), label: tAbout("stat_years_label") },
    { value: tAbout("stat_shipping_value"), label: tAbout("stat_shipping_label") },
  ];

  // La animación de entrada (data-hero-*) es CSS pura (styles/globals.css): corre
  // desde el primer pintado, sin esperar la hidratación ni cargar GSAP.

  // El poster es opcional: sin él, BannerVideo muestra fondo oscuro y el primer fotograma.
  const video = banner?.media_type === "video" && banner.video_url ? banner : null;
  const imagen = !video ? banner?.image_url : null;

  return (
    <section
      ref={root}
      // El hero mide lo que mide su contenido (sin min-h) y se ancla arriba con
      // items-start. El combo min-h-[84vh] + items-center que había antes era lo que
      // dejaba el hueco muerto encima de "Colección 2026", con y sin promo.
      // El espacio se controla solo con padding, en dos escenarios por breakpoint:
      //   · pt-6  / md:pt-10       => CON promo: separación del banner de arriba.
      //   · first:pt-24 / md:first:pt-32 => SIN promo el hero es :first-child y tiene que
      //     despejar él mismo el navbar fijo (h-16 = 64px); el resto es aire.
      //   · pb-16 / md:pb-24       => separación con el marquee de abajo.
      className={cn(
        "relative flex items-start overflow-hidden pt-6 first:pt-24 md:pt-10 md:first:pt-32",
        navidad ? "pb-24 md:pb-32" : "pb-16 md:pb-24"
      )}
    >
      {/* Fondo: imagen del banner del admin, detrás de partículas y contenido.
          La imagen es cuadrada (874x874); se limita al 55% del ancho y se alinea
          a la derecha para que el casco no invada el texto de la izquierda. */}
      {imagen && (
        <div className="absolute inset-0">
          <div
            className="absolute inset-0"
            style={{
              // WebP a 960 px: la imagen ocupa como mucho el 55% del ancho.
              backgroundImage: `url(${imageLoader({ src: imagen, width: 960 })})`,
              backgroundSize: "55%",
              backgroundPosition: "right center",
              backgroundRepeat: "no-repeat",
              opacity: 0.65,
            }}
          />
          {/* Scrim lateral: texto legible a la izquierda, banner visible a la derecha. */}
          <div className="absolute inset-0 bg-gradient-to-r from-brand-carbon via-brand-carbon/85 to-transparent" />
          {/* Scrim inferior. */}
          <div className="absolute inset-0 bg-gradient-to-t from-brand-carbon/60 via-transparent to-transparent" />
        </div>
      )}
      <HeroParticles />
      {navidad && <Nieve />}
      {navidad && (
        <>
          {/* Filo dorado bajo el navbar y resplandor cálido detrás del titular. */}
          <span aria-hidden className="pointer-events-none absolute inset-x-0 top-0 z-[2] h-px bg-gradient-to-r from-transparent via-[#E8C766]/80 to-transparent" />
          <span
            aria-hidden
            className="pointer-events-none absolute inset-0"
            style={{
              background:
                "radial-gradient(ellipse 60% 55% at 18% 32%, rgba(232,199,102,0.10) 0%, transparent 70%), " +
                "radial-gradient(ellipse 45% 50% at 78% 50%, rgba(232,199,102,0.06) 0%, transparent 70%), " +
                "radial-gradient(ellipse 55% 50% at 92% 92%, rgba(168,15,39,0.22) 0%, transparent 70%), " +
                "radial-gradient(ellipse 35% 35% at 0% 100%, rgba(168,15,39,0.12) 0%, transparent 70%)",
            }}
          />
          {/* Esferas rojas colgando bajo el navbar: a la derecha, sobre el video. */}
          <Esferas
            className="inset-x-0 top-16 hidden h-48 lg:block"
            esferas={[
              { x: "60%", hilo: 24, ritmo: 6.5 },
              { x: "71%", hilo: 70, escala: 1.15, ritmo: 7.4 },
              { x: "83%", hilo: 40, escala: 0.85, ritmo: 5.8 },
            ]}
          />
          <Esferas
            className="inset-x-0 top-16 h-28 lg:hidden"
            esferas={[
              { x: "74%", hilo: 6, escala: 0.6, ritmo: 6.2 },
              { x: "86%", hilo: 22, escala: 0.75, ritmo: 7.1 },
            ]}
          />
          {/* Ornamento al pie: líneas doradas y una estrella. */}
          <div aria-hidden className="pointer-events-none absolute inset-x-0 bottom-8 z-[1] flex items-center justify-center gap-4 px-6 md:bottom-12">
            <span className="h-px w-full max-w-[280px] bg-gradient-to-r from-transparent to-[#E8C766]/60" />
            <span className="flex items-center gap-2">
              <span className="h-1.5 w-1.5 rounded-full bg-[#D2122E] shadow-[0_0_8px_#D2122E]" />
              <span className="text-sm text-[#E8C766]">✦</span>
              <span className="h-1.5 w-1.5 rounded-full bg-[#D2122E] shadow-[0_0_8px_#D2122E]" />
            </span>
            <span className="h-px w-full max-w-[280px] bg-gradient-to-l from-transparent to-[#E8C766]/60" />
          </div>
        </>
      )}
      {/* Sin imagen (sin banner o con video): el gradiente original. */}
      {!imagen && (
        <div className="absolute inset-0 bg-gradient-to-t from-brand-carbon via-brand-carbon/40 to-transparent" />
      )}

      <div className="relative mx-auto w-full max-w-7xl px-4 sm:px-6">
        {/* Con video, la columna no es "relative" en escritorio: así el video (que va
            dentro, entre el texto y los botones) se posiciona respecto del contenedor. */}
        <div className={cn("relative max-w-2xl", video && "lg:static lg:max-w-[44%]")}>
          {navidad ? (
            <span
              data-hero-tag
              className="inline-flex items-center gap-2.5 rounded-full border border-[#E8C766]/35 bg-black/40 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.24em] text-[#E8C766] backdrop-blur-sm"
            >
              <span aria-hidden className="h-1.5 w-1.5 rounded-full bg-[#D2122E] shadow-[0_0_8px_2px_rgba(210,18,46,0.7)]" />
              <Sparkles size={13} aria-hidden />
              {t("xmas_tag")}
            </span>
          ) : (
            <span
              data-hero-tag
              className="inline-flex items-center gap-2 rounded-full border border-brand-red/30 bg-brand-red/10 px-3 py-1 text-xs font-semibold text-brand-red"
            >
              <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-brand-red" />
              {t("collection_tag")}
            </span>
          )}

          <h1 data-hero-title className="mt-5 text-5xl font-extrabold leading-[1.05] text-brand-white sm:text-6xl">
            {navidad ? (
              <>
                {t("xmas_title")} <span className="oro-metal">{t("xmas_highlight")}</span>
              </>
            ) : (
              <>
                {t("hero_title")} <span className="text-brand-red">{t("hero_highlight")}</span>
              </>
            )}
          </h1>

          <p data-hero-sub className="mt-5 max-w-lg text-lg text-brand-muted">
            {navidad ? t("xmas_desc") : t("hero_desc")}
          </p>

          {video && (
            // En celulares y tablets, entre la descripción y los botones: va en ese lugar
            // del DOM (no con CSS order), así el orden de lectura y de tabulación es el
            // visual. 18:25 (vertical) en celular, nunca más del 58% del alto de la pantalla, y
            // 25:16 en tablet (la columna mide 672px: 430px de alto). La proporción la reserva el CSS: no hay salto de layout.
            // En escritorio, el lugar de la imagen: a la derecha del texto (que se
            // angosta para no taparlo), centrado en alto.
            <div className={cn("relative lg:absolute lg:right-6 lg:top-1/2 lg:mt-0 lg:w-[52%] lg:-translate-y-1/2", "mt-8")}>
              {/* Cinta roja satinada con filos dorados: el video "envuelto" como regalo. */}
              {navidad && (
                <span aria-hidden className="pointer-events-none absolute right-0 top-0 z-10 h-28 w-28 overflow-hidden rounded-tr-2xl">
                  <span className="cinta-roja absolute -right-10 top-6 block w-44 rotate-45 py-1.5 text-center text-[10px] font-bold uppercase tracking-[0.28em]">
                    {t("xmas_ribbon")}
                  </span>
                </span>
              )}
              <BannerVideo
                videoUrl={video.video_url!}
                videoMobileUrl={video.video_mobile_url}
                posterUrl={video.poster_url}
                conSonido={video.video_with_sound}
                etiqueta={`${t("hero_title")} ${t("hero_highlight")}`}
                modo="hero"
                prioridad
                sizes="(min-width: 1024px) 52vw, 100vw"
                proporcion="aspect-[18/25] max-h-[58svh] md:aspect-[25/16] md:max-h-none lg:aspect-video"
                className={cn(
                  "shadow-[0_24px_64px_rgba(0,0,0,0.5)]",
                  navidad && "shadow-[0_24px_64px_rgba(0,0,0,0.55),0_0_0_1px_rgba(232,199,102,0.45),0_0_70px_-12px_rgba(168,15,39,0.45)]"
                )}
                // Video con sonido = VSL: adelanto en silencio, botón "con sonido" y, al
                // final, el botón del banner (texto y link del admin) debajo del video.
                vsl={
                  video.video_with_sound
                    ? {
                        adelantoSegundos: 12,
                        adelantoUrl: video.video_preview_url ?? null,
                        adelantoMovilUrl: video.video_mobile_preview_url ?? null,
                        cta: banner?.button_text ? { texto: botonBanner || banner.button_text, href: banner.link_url ?? "/catalog" } : null,
                      }
                    : undefined
                }
              />
            </div>
          )}

          <div className="mt-8 flex flex-wrap gap-3">
            {navidad ? (
              <>
                {/* Ancla al bloque de regalos de la misma página. */}
                <span data-hero-cta className="inline-flex">
                  <a href="#regalos" className="boton-oro inline-flex h-12 items-center gap-2 rounded-xl px-7 text-sm font-bold uppercase tracking-[0.12em]">
                    {t("xmas_cta")} <ArrowRight size={17} aria-hidden />
                  </a>
                </span>
                <Link href="/catalog" data-hero-cta>
                  <Button variant="glass" size="lg">
                    {t("view_catalog")}
                  </Button>
                </Link>
              </>
            ) : (
              <>
                <Link href="/catalog" data-hero-cta>
                  <Button variant="primary" size="lg" icon={<ArrowRight size={18} />}>
                    {t("view_catalog")}
                  </Button>
                </Link>
                <Link href="/catalog" data-hero-cta>
                  <Button variant="glass" size="lg" icon={<Box size={18} />}>
                    {t("view_3d")}
                  </Button>
                </Link>
              </>
            )}

            {/* Botón configurado en el admin (button_text), con el mismo estilo
                glass/pill que "Ver en 3D". Si no hay link_url, cae a /catalog.

                La animación de entrada (CSS, data-hero-cta) va en un envoltorio sin
                transición propia, para no mezclar las dos. */}
            {banner?.button_text && (
              <span data-hero-cta className="inline-flex">
                <a
                  href={banner.link_url ?? "/catalog"}
                  className="inline-flex h-11 items-center gap-2 rounded-full border border-white/20 bg-white/[0.08] px-6 text-sm font-medium uppercase tracking-widest text-white backdrop-blur-sm transition-all duration-[250ms] hover:border-white/35 hover:bg-white/[0.14]"
                >
                  {botonBanner && <TextoConMarcas texto={botonBanner} />}
                </a>
              </span>
            )}
          </div>

          <div className="mt-12 flex gap-10">
            {stats.map((s) => (
              <div key={s.label} data-hero-stat>
                <p className="text-3xl font-extrabold text-brand-white">{s.value}</p>
                <p className="text-sm text-brand-muted">{s.label}</p>
              </div>
            ))}
          </div>
        </div>
      </div>

      {/* La insignia 3D va en la esquina de la imagen; con video estaría sobre sus controles. */}
      {!video && (
        <div className="absolute bottom-8 right-8 hidden items-center gap-2 rounded-full bg-black/50 px-4 py-2 text-sm font-bold text-brand-white backdrop-blur lg:flex">
          <span className="h-2.5 w-2.5 animate-pulse rounded-full bg-brand-red" /> 360° 3D
        </div>
      )}
    </section>
  );
}
