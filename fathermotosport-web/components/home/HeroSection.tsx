"use client";

import imageLoader from "@/lib/imageLoader";
import { useEffect, useRef } from "react";
import { useLocale, useTranslations } from "next-intl";
import { Link } from "@/lib/i18n/navigation";
import { Box, ArrowRight } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { initHeroScroll } from "@/animations/scroll";
import type { Banner } from "@/lib/api/banners";
import { useTextoTraducido } from "@/lib/hooks/useTextoTraducido";
import { BannerVideo } from "@/components/media/BannerVideo";
import { cn } from "@/lib/utils";
import { HeroParticles } from "./HeroParticles";
import { Nieve } from "./navidad/Nieve";
import { BanderaCuadros } from "./navidad/BanderaCuadros";
import { AsfaltoNevado } from "./navidad/AsfaltoNevado";
import { CascoSanta } from "./navidad/CascoSanta";
import { Flag, Gift } from "lucide-react";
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
 * `navidad`: temporada navideña (1-dic al 6-ene, lo decide el servidor). Tema "Gran Premio
 * de Navidad": bandera a cuadros roja y verde, nieve, casco con gorro de Papá Noel sobre el
 * video, asfalto nevado abajo y titular/CTA de temporada que lleva al bloque de regalos.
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

  // Animación de entrada del hero (texto + botones + stats).
  useEffect(() => initHeroScroll(root.current), []);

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
        navidad ? "pb-28 md:pb-36" : "pb-16 md:pb-24"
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
      {navidad && <BanderaCuadros />}
      {navidad && <AsfaltoNevado />}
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
              className="inline-flex items-center gap-2 rounded-full border border-brand-gold/40 bg-gradient-to-r from-brand-red/20 via-brand-gold/10 to-[#1F9D55]/20 px-3 py-1 text-xs font-semibold text-brand-gold"
            >
              <Flag size={13} aria-hidden />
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
                {t("xmas_title")} <span className="navidad-brillo-rojo">{t("xmas_highlight")}</span>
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
            <div className={cn("relative lg:absolute lg:right-6 lg:top-1/2 lg:mt-0 lg:w-[52%] lg:-translate-y-1/2", navidad ? "mt-16" : "mt-8")}>
              {/* El casco con gorro "se asoma" por la esquina del video. */}
              {navidad && (
                <CascoSanta className="casco-flotar pointer-events-none absolute -left-5 -top-12 z-10 w-24 drop-shadow-[0_12px_24px_rgba(0,0,0,0.6)] sm:w-32 lg:-left-14 lg:-top-20 lg:w-44" />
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
                className="shadow-[0_24px_64px_rgba(0,0,0,0.5)]"
                // Video con sonido = VSL: adelanto en silencio, botón "con sonido" y, al
                // final, el botón del banner (texto y link del admin) debajo del video.
                vsl={
                  video.video_with_sound
                    ? {
                        adelantoSegundos: 12,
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
                <a href="#regalos" data-hero-cta>
                  <Button variant="primary" size="lg" icon={<Gift size={18} />}>
                    {t("xmas_cta")}
                  </Button>
                </a>
                <Link href="/catalog" data-hero-cta>
                  <Button variant="glass" size="lg" icon={<ArrowRight size={18} />}>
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

                La animación de entrada (GSAP, data-hero-cta) va en un envoltorio sin
                transición CSS: con transition-all en el mismo elemento, GSAP lo dejaba en
                opacity 0. Ahora que el banner llega con la página, la animación lo alcanza. */}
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
