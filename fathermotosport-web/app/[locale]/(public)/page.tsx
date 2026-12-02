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
import { getBannersServidor } from "@/lib/api/banners";
import { getMenuCategories } from "@/lib/api/categories";
import type { Metadata } from "next";
import { alternatesFor, jsonLdHtml, ogLocale, organizationJsonLd } from "@/lib/seo";

export function generateMetadata({ params }: { params: { locale: string } }): Metadata {
  return {
    alternates: alternatesFor("/", params.locale),
    openGraph: { locale: ogLocale(params.locale), url: alternatesFor("/", params.locale)?.canonical as string },
  };
}

export default async function HomePage() {
  // En el servidor (con caché de 10 minutos y revalidación al guardar en el panel):
  // así el poster del hero llega en el HTML y se precarga como lo primero que se pinta.
  // Las categorías salen de la misma lectura cacheada que usa el layout.
  const [hero, despuesDeCategorias, categories] = await Promise.all([
    getBannersServidor("hero"),
    getBannersServidor("home_after_categories"),
    getMenuCategories(),
  ]);

  return (
    <>
      <Promo1111 />
      <FlashPromoBanner />
      <HeroSection banner={hero[0] ?? null} />
      <MarqueeBar />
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
