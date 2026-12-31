import { Suspense } from "react";
import { CatalogClient } from "./CatalogClient";
import { Spinner } from "@/components/ui/Spinner";
import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { categoryLabel, getMenuCategories } from "@/lib/api/categories";
import { claveCatalogo, hrefCatalogo, paginaDeUrl } from "@/lib/catalogoInicial";
import {
  alternatesFor,
  getCatalogoServidor,
  itemListJsonLd,
  jsonLdHtml,
  localeUrl,
  ogLocale,
  ogImageDefault,
  webPageJsonLd,
} from "@/lib/seo";

type SearchParams = Record<"category" | "search" | "on_sale" | "page", string | string[] | undefined>;

const uno = (v: string | string[] | undefined) => (Array.isArray(v) ? v[0] : v);

/**
 * Título propio por categoría (?category=1 → "Cascos | FatherMotoSport") en vez del
 * genérico. El canonical conserva la categoría y la página; orden, ofertas y filtros no cuentan.
 */
export async function generateMetadata({
  params,
  searchParams,
}: {
  params: { locale: string };
  searchParams: SearchParams;
}): Promise<Metadata> {
  const [t, tNav, tSeo, categories] = await Promise.all([
    getTranslations({ locale: params.locale, namespace: "catalog" }),
    getTranslations({ locale: params.locale, namespace: "nav" }),
    getTranslations({ locale: params.locale, namespace: "seo" }),
    getMenuCategories(),
  ]);
  const id = Number(uno(searchParams.category));
  const cat = Number.isFinite(id) ? categories.find((c) => Number(c.id) === id) : undefined;
  const nombre = cat ? categoryLabel(tNav, cat) : t("title");
  // Un listado filtrado (búsqueda u ofertas) apunta siempre a la primera página del suyo.
  const filtrado = !!uno(searchParams.search) || !!uno(searchParams.on_sale);
  const page = filtrado ? 1 : paginaDeUrl(uno(searchParams.page));
  const titulo = page > 1 ? `${nombre} · ${t("page_n", { n: page })}` : nombre;
  const path = hrefCatalogo({ category: cat ? String(cat.id) : undefined, onSale: false, page });
  const description = cat ? tSeo("catalog_category_description", { name: nombre }) : tSeo("catalog_description");
  return {
    title: titulo,
    description,
    alternates: alternatesFor(path, params.locale),
    openGraph: { title: titulo, description, locale: ogLocale(params.locale), images: [ogImageDefault(params.locale)] },
  };
}

export default async function CatalogPage({
  params,
  searchParams,
}: {
  params: { locale: string };
  searchParams: SearchParams;
}) {
  // La primera vista del listado se lee en el servidor: los productos y sus enlaces van en
  // el HTML. Las búsquedas y los filtros los sigue pidiendo el navegador.
  const vista = {
    category: uno(searchParams.category) || undefined,
    onSale: uno(searchParams.on_sale) === "1",
    page: paginaDeUrl(uno(searchParams.page)),
  };
  const [datos, categories, tNav] = await Promise.all([
    uno(searchParams.search) ? null : getCatalogoServidor(vista, params.locale),
    getMenuCategories(),
    getTranslations({ locale: params.locale, namespace: "nav" }),
  ]);
  // Nombre (traducido) de cada categoría por id, para el H1 del listado.
  const nombresCategorias = Object.fromEntries(categories.map((c) => [String(c.id), categoryLabel(tNav, c)]));

  // Schema del listado (CollectionPage + ItemList) con los productos que ya van en el HTML.
  const t = await getTranslations({ locale: params.locale, namespace: "catalog" });
  const tSeo = await getTranslations({ locale: params.locale, namespace: "seo" });
  const schema = datos
    ? webPageJsonLd({
        type: "CollectionPage",
        name: t("title"),
        description: tSeo("catalog_description"),
        path: hrefCatalogo({ category: vista.category, onSale: false, page: vista.page }),
        locale: params.locale,
        extra: {
          mainEntity: itemListJsonLd(
            datos.data.map((p) => ({ name: p.name, url: localeUrl(`/product/${p.slug}`, params.locale) }))
          ),
        },
      })
    : null;

  return (
    <>
    {schema && <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(schema)} />}
    <Suspense
      fallback={
        <div className="flex min-h-screen items-center justify-center">
          <Spinner size={32} />
        </div>
      }
    >
      <CatalogClient
        inicial={datos ? { clave: claveCatalogo(vista), datos } : null}
        nombresCategorias={nombresCategorias}
      />
    </Suspense>
    </>
  );
}
