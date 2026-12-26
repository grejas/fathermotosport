import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { BlogClient } from "./BlogClient";
import { alternatesFor, getBlogServidor, ogImageDefault, ogLocale } from "@/lib/seo";

export async function generateMetadata({ params: { locale } }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale, namespace: "seo" });
  return {
    title: t("blog_title"),
    description: t("blog_description"),
    alternates: alternatesFor("/blog", locale),
    openGraph: { locale: ogLocale(locale), images: [ogImageDefault(locale)] },
  };
}

export default async function BlogPage({ params: { locale } }: { params: { locale: string } }) {
  // Los artículos y sus enlaces van en el HTML, ya en el idioma de la página.
  return <BlogClient inicial={await getBlogServidor(locale)} />;
}
