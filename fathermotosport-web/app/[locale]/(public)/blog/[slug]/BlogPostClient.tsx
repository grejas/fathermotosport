"use client";

import Image from "next/image";
import { useTranslations } from "next-intl";
import { ArrowLeft } from "lucide-react";
import type { Post } from "@/lib/types";
import { getImageUrl } from "@/lib/utils";
import { Link } from "@/lib/i18n/navigation";
import { ProductDescription } from "@/components/product/ProductDescription";

export function BlogPostClient({ post }: { post: Post }) {
  const t = useTranslations("seo");
  // El artículo ya llega traducido desde el servidor (page.tsx), en el idioma de la URL.
  const displayPost = post;

  return (
    <div className="mx-auto max-w-3xl px-4 pb-16 pt-16 sm:px-6 sm:pt-20 lg:pt-24">
      <Link
        href="/blog"
        className="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-brand-muted transition hover:text-brand-red"
      >
        <ArrowLeft size={16} /> {t("blog_back")}
      </Link>

      <div className="space-y-6">
        {post.cover_image && (
          <div className="card-product hover:border-brand-red/40">
            <div className="relative aspect-[16/9] w-full overflow-hidden bg-brand-dark">
              <Image
                src={getImageUrl(post.cover_image)}
                alt={displayPost.title}
                fill
                priority
                sizes="(max-width: 768px) 100vw, 768px"
                className="object-cover"
              />
            </div>
          </div>
        )}

        <article className="card-product hover:border-brand-red/40 p-6 sm:p-8 lg:p-10">
          <h1 className="text-2xl font-bold leading-snug text-brand-white sm:text-3xl lg:text-4xl">
            {displayPost.title}
          </h1>

          <div className="mt-8">
            <ProductDescription html={displayPost.content} />
          </div>
        </article>
      </div>

      <div className="mt-8">
        <Link href="/blog" className="btn-glass">
          <ArrowLeft size={16} /> {t("blog_back")}
        </Link>
      </div>
    </div>
  );
}
