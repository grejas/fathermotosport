import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { BlogClient } from "./BlogClient";
import {
  alternatesFor,
  getBlogServidor,
  itemListJsonLd,
  jsonLdHtml,
  localeUrl,
  ogImageDefault,
  ogLocale,
  webPageJsonLd,
} from "@/lib/seo";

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
  const [inicial, t] = await Promise.all([getBlogServidor(locale), getTranslations({ locale, namespace: "seo" })]);
  const schema = webPageJsonLd({
    type: "CollectionPage",
    name: t("blog_title"),
    description: t("blog_description"),
    path: "/blog",
    locale,
    extra: inicial?.data.length
      ? { mainEntity: itemListJsonLd(inicial.data.map((p) => ({ name: p.title, url: localeUrl(`/blog/${p.slug}`, locale) }))) }
      : {},
  });
  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(schema)} />
      <BlogClient inicial={inicial} />
    </>
  );
}
