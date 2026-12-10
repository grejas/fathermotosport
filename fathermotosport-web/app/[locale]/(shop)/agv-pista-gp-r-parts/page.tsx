import type { Metadata } from "next";
import { getTranslations, setRequestLocale } from "next-intl/server";
import { Layers, MessageCircle, Ruler, Truck } from "lucide-react";
import { ProductGrid } from "@/components/product/ProductGrid";
import { TrackedWhatsappLink } from "@/components/analytics/TrackedWhatsappLink";
import { getStoreSettings, whatsappUrl } from "@/lib/api/storeSettings";
import { alternatesFor, jsonLdHtml, localeUrl, ogImageDefault, ogLocale, PRODUCTS_TAG, SITE_NAME } from "@/lib/seo";
import type { PaginatedResponse, Product } from "@/lib/types";

/**
 * Página de aterrizaje para quien ya tiene un AGV Pista GP R (o GP RR / Corsa R) y busca
 * repuestos: el cliente que nos interesa en EE. UU., Reino Unido, Europa y México
 * (reporte de espionaje web, 7-dic-2026). Los productos salen de la categoría 10 de la
 * API, en el idioma de la URL; se dejan fuera los que no son de esta familia de cascos.
 *
 * Regla de marca: las piezas se presentan como "compatibles", nunca como originales AGV.
 */

const PATH = "/agv-pista-gp-r-parts";
const CATEGORIA_REPUESTOS = 10;
const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "https://api.fathermotosport.com/api/v1";

/** Familia Pista GP R / GP RR / Corsa R (por nombre o slug, que viene en español). */
const DE_LA_FAMILIA = /pista|gp[\s-]*r|corsa[\s-]*r/i;

type Grupo = "spoilers" | "visor" | "interior";

function grupoDe(p: Product): Grupo {
  const s = p.slug.toLowerCase();
  if (s.includes("aleron")) return "spoilers";
  if (/visor|visera|mecanismo|pivote|boton|deflector/.test(s)) return "visor";
  return "interior";
}

async function getRepuestos(locale: string): Promise<Product[]> {
  try {
    const idioma = locale === "es" ? "" : `&locale=${encodeURIComponent(locale)}`;
    const res = await fetch(`${API_URL}/products?category=${CATEGORIA_REPUESTOS}&per_page=100${idioma}`, {
      headers: { Accept: "application/json" },
      next: { revalidate: 600, tags: [PRODUCTS_TAG] },
    });
    if (!res.ok) return [];
    const json = (await res.json()) as PaginatedResponse<Product>;
    return (json.data ?? []).filter(
      (p) => p.is_active !== false && (DE_LA_FAMILIA.test(p.name) || DE_LA_FAMILIA.test(p.slug))
    );
  } catch {
    return [];
  }
}

export async function generateMetadata({ params: { locale } }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale, namespace: "parts_pista" });
  const title = t("meta_title");
  const description = t("meta_description");
  return {
    title: { absolute: title },
    description,
    alternates: alternatesFor(PATH, locale),
    openGraph: { title, description, locale: ogLocale(locale), url: localeUrl(PATH, locale), images: [ogImageDefault(locale)] },
    twitter: { card: "summary_large_image", title, description, images: [ogImageDefault(locale).url] },
  };
}

export default async function PistaPartsPage({ params: { locale } }: { params: { locale: string } }) {
  setRequestLocale(locale);
  const [t, tWhatsapp, productos, settings] = await Promise.all([
    getTranslations({ locale, namespace: "parts_pista" }),
    getTranslations({ locale, namespace: "whatsapp" }),
    getRepuestos(locale),
    getStoreSettings(),
  ]);

  const grupos: { clave: Grupo; titulo: string }[] = [
    { clave: "spoilers", titulo: t("group_spoilers") },
    { clave: "visor", titulo: t("group_visor") },
    { clave: "interior", titulo: t("group_interior") },
  ];
  const porGrupo = (g: Grupo) => productos.filter((p) => grupoDe(p) === g);

  const faqs = [1, 2, 3, 4].map((n) => ({ q: t(`faq_${n}_q`), a: t(`faq_${n}_a`) }));
  const usps = [
    { icon: Layers, title: t("usp_1_title"), body: t("usp_1_body") },
    { icon: Ruler, title: t("usp_2_title"), body: t("usp_2_body") },
    { icon: Truck, title: t("usp_3_title"), body: t("usp_3_body") },
  ];
  const compat = [
    { pieza: t("fit_spoiler"), modelos: t("fit_spoiler_models") },
    { pieza: t("fit_visor"), modelos: t("fit_visor_models") },
    { pieza: t("fit_interior"), modelos: t("fit_interior_models") },
  ];

  const whatsappHref = whatsappUrl(settings.whatsappDigits, tWhatsapp("general_message"));
  const pageUrl = localeUrl(PATH, locale);

  const jsonLd = [
    {
      "@context": "https://schema.org",
      "@type": "CollectionPage",
      name: t("h1"),
      description: t("meta_description"),
      url: pageUrl,
      inLanguage: locale,
      mainEntity: {
        "@type": "ItemList",
        numberOfItems: productos.length,
        itemListElement: productos.map((p, i) => ({
          "@type": "ListItem",
          position: i + 1,
          url: localeUrl(`/product/${p.slug}`, locale),
          name: p.name,
        })),
      },
    },
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      itemListElement: [
        { "@type": "ListItem", position: 1, name: SITE_NAME, item: localeUrl("/", locale) },
        { "@type": "ListItem", position: 2, name: t("breadcrumb"), item: pageUrl },
      ],
    },
    {
      "@context": "https://schema.org",
      "@type": "FAQPage",
      mainEntity: faqs.map((f) => ({
        "@type": "Question",
        name: f.q,
        acceptedAnswer: { "@type": "Answer", text: f.a },
      })),
    },
  ];

  return (
    <div className="pb-20">
      <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(jsonLd)} />

      <section className="relative overflow-hidden border-b border-white/10">
        <div
          aria-hidden
          className="pointer-events-none absolute -right-40 -top-40 h-[28rem] w-[28rem] rounded-full bg-brand-red/20 blur-3xl"
        />
        <div
          aria-hidden
          className="pointer-events-none absolute inset-0 bg-[repeating-linear-gradient(135deg,rgba(255,255,255,0.025)_0_2px,transparent_2px_14px)]"
        />
        <div className="relative mx-auto max-w-6xl px-4 pb-12 pt-24 sm:px-6 sm:pt-28">
          <p className="text-xs font-bold uppercase tracking-[0.25em] text-brand-red">{t("eyebrow")}</p>
          <h1 className="mt-3 max-w-3xl text-4xl font-black leading-[1.05] text-brand-white sm:text-6xl">
            {t("h1")}
          </h1>
          <p className="mt-5 max-w-2xl text-base leading-relaxed text-brand-muted sm:text-lg">{t("intro")}</p>

          <div className="mt-10 grid gap-4 sm:grid-cols-3">
            {usps.map(({ icon: Icon, title, body }) => (
              <div key={title} className="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
                <Icon size={22} className="text-brand-red" aria-hidden />
                <h3 className="mt-3 text-base font-bold text-brand-white">{title}</h3>
                <p className="mt-1 text-sm leading-relaxed text-brand-muted">{body}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      <div className="mx-auto max-w-6xl space-y-16 px-4 pt-12 sm:px-6">
        {productos.length === 0 ? (
          <p className="text-brand-muted">{t("empty")}</p>
        ) : (
          grupos
            .filter((g) => porGrupo(g.clave).length > 0)
            .map((g) => (
              <section key={g.clave} id={g.clave} aria-labelledby={`h-${g.clave}`}>
                <h2 id={`h-${g.clave}`} className="mb-6 text-2xl font-extrabold text-brand-white sm:text-3xl">
                  {g.titulo}
                </h2>
                <ProductGrid products={porGrupo(g.clave)} />
              </section>
            ))
        )}

        <section aria-labelledby="h-fit">
          <h2 id="h-fit" className="text-2xl font-extrabold text-brand-white sm:text-3xl">
            {t("fit_title")}
          </h2>
          <p className="mt-2 max-w-2xl text-sm text-brand-muted">{t("fit_intro")}</p>
          <div className="mt-5 overflow-x-auto rounded-2xl border border-white/10">
            <table className="w-full text-left text-sm">
              <thead className="bg-white/[0.04] text-xs uppercase tracking-wider text-brand-muted">
                <tr>
                  <th className="px-4 py-3 font-semibold">{t("fit_col_part")}</th>
                  <th className="px-4 py-3 font-semibold">{t("fit_col_models")}</th>
                </tr>
              </thead>
              <tbody>
                {compat.map((c) => (
                  <tr key={c.pieza} className="border-t border-white/10">
                    <td className="px-4 py-3 font-semibold text-brand-white">{c.pieza}</td>
                    <td className="px-4 py-3 text-brand-muted">{c.modelos}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {whatsappHref && (
            <TrackedWhatsappLink
              href={whatsappHref}
              origen="repuestos_pista"
              className="mt-5 inline-flex items-center gap-2 rounded-full bg-brand-red px-5 py-2.5 text-sm font-bold text-white transition hover:brightness-110"
            >
              <MessageCircle size={16} aria-hidden /> {t("cta_whatsapp")}
            </TrackedWhatsappLink>
          )}
        </section>

        <section aria-labelledby="h-faq">
          <h2 id="h-faq" className="text-2xl font-extrabold text-brand-white sm:text-3xl">
            {t("faq_title")}
          </h2>
          <div className="mt-5 divide-y divide-white/10 rounded-2xl border border-white/10">
            {faqs.map((f) => (
              <details key={f.q} className="group px-5 py-4">
                <summary className="cursor-pointer list-none font-semibold text-brand-white">
                  {f.q}
                </summary>
                <p className="mt-2 text-sm leading-relaxed text-brand-muted">{f.a}</p>
              </details>
            ))}
          </div>
        </section>

        <p className="text-xs text-brand-muted/70">{t("disclaimer")}</p>
      </div>
    </div>
  );
}
