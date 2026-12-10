import { Suspense } from "react";
import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { BlogClient } from "./BlogClient";
import { Spinner } from "@/components/ui/Spinner";
import { alternatesFor, ogImageDefault, ogLocale } from "@/lib/seo";

export async function generateMetadata({ params: { locale } }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale, namespace: "seo" });
  return {
    title: t("blog_title"),
    description: t("blog_description"),
    alternates: alternatesFor("/blog", locale),
    openGraph: { locale: ogLocale(locale), images: [ogImageDefault(locale)] },
  };
}

export default function BlogPage() {
  return (
    <Suspense
      fallback={
        <div className="flex min-h-screen items-center justify-center">
          <Spinner size={32} />
        </div>
      }
    >
      <BlogClient />
    </Suspense>
  );
}
