import { cache } from "react";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { getPostBySlug } from "@/lib/api/posts";
import { getImageUrl } from "@/lib/utils";
import { BlogPostClient } from "./BlogPostClient";
import { alternatesFor, blogPostingJsonLd, jsonLdHtml, ogLocale, ogImageDefault, plainText, tituloSeo } from "@/lib/seo";
import { translateText } from "@/lib/utils/translate";
import type { Post } from "@/lib/types";

const getPost = cache(async (slug: string, locale = "es") => {
  try {
    return await getPostBySlug(slug, locale);
  } catch {
    return null;
  }
});

/**
 * El artículo en el idioma de la URL, traducido en el servidor (caché de 7 días): así el
 * HTML que lee Google ya viene en inglés o portugués. Si la traducción falla, queda el
 * original en español, como antes.
 */
const getPostTraducido = cache(async (slug: string, locale: string): Promise<Post | null> => {
  const post = await getPost(slug, locale);
  // Escrito a mano en ese idioma: se usa tal cual. Si no, traducción automática.
  if (!post || locale === "es" || post.translated) return post;
  const [title, excerpt, content] = await Promise.all([
    translateText(post.title, locale),
    post.excerpt ? translateText(post.excerpt, locale) : Promise.resolve(post.excerpt),
    translateText(post.content, locale),
  ]);
  return { ...post, title, excerpt, content };
});

export async function generateMetadata({ params }: { params: { slug: string; locale: string } }): Promise<Metadata> {
  const post = await getPostTraducido(params.slug, params.locale);
  if (!post) return {};

  // Título y descripción para Google escritos a mano; si no hay, los del artículo.
  const description = post.seo_description ?? (post.excerpt ? plainText(post.excerpt, 158) : undefined);
  const titulo = post.seo_title ?? post.title;

  return {
    title: tituloSeo(titulo),
    description,
    alternates: alternatesFor(`/blog/${post.slug}`, params.locale),
    openGraph: {
      title: titulo,
      description,
      type: "article",
      locale: ogLocale(params.locale),
      images: post.cover_image ? [{ url: getImageUrl(post.cover_image) }] : [ogImageDefault(params.locale)],
    },
  };
}

export default async function BlogPostPage({ params }: { params: { slug: string; locale: string } }) {
  const post = await getPostTraducido(params.slug, params.locale);
  if (!post) notFound();

  const schema = blogPostingJsonLd(post, params.locale, post.cover_image ? getImageUrl(post.cover_image) : undefined);
  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(schema)} />
      <BlogPostClient post={post} />
    </>
  );
}
