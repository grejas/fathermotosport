import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { getTranslations } from "next-intl/server";
import { PistaPartsLink } from "@/components/marketing/PistaPartsLink";
import { esFamiliaPista, tipoDePieza } from "@/lib/pista";
import { sanitizeProductHtml } from "@/lib/sanitizeProductHtml";
import { getShippingReturnsContent } from "@/lib/shippingReturns";
import { ProductClient } from "./ProductClient";
import { formatPrice, finalPrice } from "@/lib/utils";
import {
  absoluteImage,
  alternatesFor,
  getProductServidor,
  leerProductoServidor,
  jsonLdHtml,
  ogLocale,
  tituloSeo,
  plainText,
  productJsonLd,
  breadcrumbJsonLd,
  faqJsonLd,
  SITE_NAME,
} from "@/lib/seo";

type Params = { params: { locale: string; slug: string } };

/**
 * Título, descripción e imagen propios de cada producto: es lo que muestran Google y la
 * vista previa al compartir el link por WhatsApp, Instagram o Facebook.
 */
export async function generateMetadata({ params }: Params): Promise<Metadata> {
  const product = await getProductServidor(params.slug, params.locale);
  if (!product) return {};

  const precio = formatPrice(finalPrice(product));
  const titulo = product.name;
  const descripcion =
    plainText(product.short_description || product.description, 150) ||
    `${product.name}${product.brand?.name ? ` · ${product.brand.name}` : ""} · ${precio}`;
  const imagen = absoluteImage(product.primary_image);
  const path = `/product/${product.slug}`;

  return {
    title: tituloSeo(titulo),
    description: descripcion,
    alternates: alternatesFor(path, params.locale),
    openGraph: {
      type: "website",
      siteName: SITE_NAME,
      locale: ogLocale(params.locale),
      title: `${titulo} · ${precio}`,
      description: descripcion,
      url: alternatesFor(path, params.locale)?.canonical as string,
      ...(imagen ? { images: [{ url: imagen, alt: product.name }] } : {}),
    },
    twitter: {
      card: imagen ? "summary_large_image" : "summary",
      title: `${titulo} · ${precio}`,
      description: descripcion,
      ...(imagen ? { images: [imagen] } : {}),
    },
  };
}

export default async function ProductPage({ params }: Params) {
  // Se resuelve en el servidor para que el acordeón no dependa de un fetch del navegador.
  // El producto sale de la caché de datos (misma lectura que generateMetadata).
  const [{ summary }, { producto: product, noExiste }, tFaq] = await Promise.all([
    getShippingReturnsContent(params.locale),
    leerProductoServidor(params.slug, params.locale),
    getTranslations({ locale: params.locale, namespace: "quick_faq" }),
  ]);
  // El producto no existe o se despublicó: 404 de verdad, no una página vacía con código 200.
  if (noExiste) notFound();
  // Mismas preguntas que el acordeón de la ficha (la de talla depende del producto: se omite).
  const faq = (["delivery", "customs", "payment", "original", "returns", "trust"] as const).map((k) => ({
    q: tFaq(`q_${k}`),
    a: tFaq(`a_${k}`),
  }));

  return (
    <>
      {product && (
        <>
          <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(productJsonLd(product, params.locale))} />
          <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(breadcrumbJsonLd(product, params.locale))} />
          <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(faqJsonLd(faq))} />
        </>
      )}
      <ProductClient slug={params.slug} shippingReturns={summary} inicial={product && { ...product, description: sanitizeProductHtml(product.description) }} />
      {product && (esFamiliaPista(product.name) || esFamiliaPista(product.slug)) && (
        <div className="mx-auto max-w-7xl px-4 pb-12 sm:px-6">
          <PistaPartsLink
            tipo={(() => {
              const tipo = tipoDePieza(product.slug);
              return tipo === "interior" ? undefined : tipo;
            })()}
          />
        </div>
      )}
    </>
  );
}
