import { HeroSection } from "@/components/home/HeroSection";
import { Promo1111 } from "@/components/home/Promo1111";
import { FlashPromoBanner } from "@/components/home/FlashPromoBanner";
import { MarqueeBar } from "@/components/home/MarqueeBar";
import { CategoryGrid } from "@/components/home/CategoryGrid";
import { HomeAfterCategories } from "@/components/home/HomeAfterCategories";
import { PaymentBanner } from "@/components/home/PaymentBanner";
import { FooterStrip } from "@/components/home/FooterStrip";
import { ReviewsSection } from "@/components/home/ReviewsSection";
import { BlogSection } from "@/components/home/BlogSection";
import { FooterBanner } from "@/components/layout/FooterBanner";
import { NavidadRegalos, type Regalo } from "@/components/home/navidad/NavidadRegalos";
import { esTemporadaNavidad } from "@/lib/temporada";
import { getBannersServidor } from "@/lib/api/banners";
import { getMenuCategories } from "@/lib/api/categories";
import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { alternatesFor, jsonLdHtml, ogImageDefault, ogLocale, organizationJsonLd } from "@/lib/seo";

export async function generateMetadata({ params }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale: params.locale, namespace: "seo" });
  const title = t("home_title");
  const description = t("home_description");
  return {
    // El título de la home ya lleva la marca: sin la plantilla "| FatherMotoSport".
    title: { absolute: title },
    description,
    alternates: alternatesFor("/", params.locale),
    openGraph: {
      title,
      description,
      locale: ogLocale(params.locale),
      url: alternatesFor("/", params.locale)?.canonical as string,
      images: [ogImageDefault(params.locale)],
    },
  };
}

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "https://api.fathermotosport.com/api/v1";

/** Ideas de regalo de la temporada: cada una con la foto del primer producto (con stock) de su categoría. */
const REGALOS: { clave: Regalo["clave"]; categoria: number }[] = [
  { clave: "helmets", categoria: 1 },
  { clave: "gloves", categoria: 2 },
  { clave: "hoodies", categoria: 9 },
  { clave: "accessories", categoria: 7 },
];

async function getRegalos(): Promise<Regalo[]> {
  return Promise.all(
    REGALOS.map(async ({ clave, categoria }) => {
      let imagen: string | null = null;
      try {
        const res = await fetch(`${API_URL}/products?category=${categoria}&per_page=6&sort=recommended`, {
          next: { revalidate: 3600, tags: ["products"] },
        });
        if (res.ok) {
          const json = (await res.json()) as { data?: { primary_image: string | null; in_stock?: boolean }[] };
          const p = (json.data ?? []).find((x) => x.primary_image && x.in_stock !== false);
          imagen = p?.primary_image ?? null;
        }
      } catch {
        // Sin foto la tarjeta igual funciona (fondo oscuro con el texto).
      }
      return { clave, href: `/catalog?category=${categoria}`, imagen };
    })
  );
}

export default async function HomePage() {
  // En el servidor (con caché de 10 minutos y revalidación al guardar en el panel):
  // así el poster del hero llega en el HTML y se precarga como lo primero que se pinta.
  // Las categorías salen de la misma lectura cacheada que usa el layout.
  const navidad = esTemporadaNavidad();
  const [hero, despuesDeCategorias, categories, regalos] = await Promise.all([
    getBannersServidor("hero"),
    getBannersServidor("home_after_categories"),
    getMenuCategories(),
    navidad ? getRegalos() : Promise.resolve([] as Regalo[]),
  ]);

  return (
    <>
      <Promo1111 />
      <FlashPromoBanner />
      <HeroSection banner={hero[0] ?? null} navidad={navidad} />
      <MarqueeBar navidad={navidad} />
      {navidad && <NavidadRegalos regalos={regalos} />}
      <CategoryGrid categories={categories} />
      <HomeAfterCategories banners={despuesDeCategorias} />
      <PaymentBanner />
      <FooterStrip />
      <ReviewsSection />
      <BlogSection />
      <FooterBanner />
      {/* Al final: si va primero, el hero deja de ser :first-child y pierde el espacio
          bajo la barra fija (la etiqueta del hero quedaba tapada por el logo). */}
      <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(organizationJsonLd())} />
    </>
  );
}
