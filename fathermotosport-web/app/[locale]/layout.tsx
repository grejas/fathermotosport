import type { Metadata } from "next";
import { Suspense } from "react";
import { Inter } from "next/font/google";
import { notFound } from "next/navigation";
import { NextIntlClientProvider } from "next-intl";
import { getMessages, getTranslations, setRequestLocale } from "next-intl/server";
import "@/styles/globals.css";
import "flag-icons/css/flag-icons.min.css";
import { Providers } from "@/components/layout/Providers";
import { NavigationProgress } from "@/components/layout/NavigationProgress";
import { Navbar } from "@/components/layout/Navbar";
import { Footer } from "@/components/layout/Footer";
import { CartDrawer } from "@/components/cart/CartDrawer";
import { ProfileCompletionModal } from "@/components/account/ProfileCompletionModal";
import { StoreSettingsProvider } from "@/components/layout/StoreSettingsProvider";
import { AnalyticsScripts } from "@/components/analytics/AnalyticsScripts";
import { CookieBanner } from "@/components/legal/CookieBanner";
import { AttributionTracker } from "@/components/analytics/AttributionTracker";
import { PromoPopup } from "@/components/marketing/PromoPopup";
import { getMenuCategories } from "@/lib/api/categories";
import { getStoreSettings } from "@/lib/api/storeSettings";
import { SITE_NAME, SITE_URL, ogImageDefault } from "@/lib/seo";

const inter = Inter({ subsets: ["latin"], variable: "--font-inter" });

const locales = ["es", "pt", "en"];

export function generateStaticParams() {
  return locales.map((locale) => ({ locale }));
}

/** Título y descripción por defecto en el idioma de la URL (Google ve cada versión en su idioma). */
export async function generateMetadata({ params }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale: locales.includes(params.locale) ? params.locale : "es", namespace: "seo" });
  return {
    // Base para que canonical, hreflang y og:image salgan como URLs absolutas.
    metadataBase: new URL(SITE_URL),
    openGraph: { siteName: SITE_NAME, type: "website", images: [ogImageDefault(params.locale)] },
    twitter: { card: "summary_large_image" },
    title: {
      default: t("home_title"),
      template: "%s | FatherMotoSport",
    },
    description: t("home_description"),
    icons: {
      icon: "/icon.png",
      shortcut: "/favicon.ico",
    },
  };
}

export default async function RootLayout({
  children,
  params,
}: {
  children: React.ReactNode;
  params: { locale: string };
}) {
  const { locale } = params;
  if (!locales.includes(locale)) notFound();

  setRequestLocale(locale);
  // Lecturas cacheadas (tags "categories" y "store-settings") para el navbar, el footer y
  // los componentes de cliente que muestran el contacto.
  const [messages, categories, storeSettings] = await Promise.all([
    getMessages(),
    getMenuCategories(),
    getStoreSettings(),
  ]);

  return (
    <html lang={locale} className={inter.variable}>
      <head>
        {/* Las fotos (incluida la del hero, que es el LCP) vienen de la API: abrir la
            conexión con ese dominio desde el primer byte ahorra el DNS + TLS en móvil. */}
        <link rel="preconnect" href="https://api.fathermotosport.com" />
        <link rel="dns-prefetch" href="https://api.fathermotosport.com" />
      </head>
      <body suppressHydrationWarning className="min-h-screen bg-brand-carbon font-sans text-brand-white antialiased">
        <NextIntlClientProvider messages={messages}>
          <Providers>
            <StoreSettingsProvider value={storeSettings}>
              {/* Suspense: lee useSearchParams para saber cuándo llegó la página nueva. */}
              <Suspense fallback={null}>
                <NavigationProgress />
              </Suspense>
              <Navbar categories={categories} />
              <main className="min-h-screen">{children}</main>
              <Footer categories={categories} settings={storeSettings} />
              <CartDrawer />
              {/* Una vez tras iniciar sesión, si faltan teléfono, país o verificar el correo. */}
              <ProfileCompletionModal />
              {/* Píxeles de TikTok y Meta + GA4, cada uno solo si su ID está definido.
                  Suspense: lee useSearchParams para registrar cada cambio de página. */}
              <Suspense fallback={null}>
                <AnalyticsScripts />
              </Suspense>
              {/* De dónde llega cada visita (Google, Instagram, TikTok, YouTube…): panel → Origen del tráfico. */}
              <AttributionTracker />
              {/* Consentimiento de cookies: sin él no se carga ningún píxel ni GA4. */}
              <CookieBanner />
              {/* Cupón de 10–25 % a cambio del email (sale al 40 % de scroll, al intentar salir o a los 25 s; nunca en el pago). */}
              <PromoPopup />
            </StoreSettingsProvider>
          </Providers>
        </NextIntlClientProvider>
      </body>
    </html>
  );
}
