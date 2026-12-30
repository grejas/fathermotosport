import { Link } from "@/lib/i18n/navigation";
import type { LucideIcon } from "lucide-react";
import { ArrowRight, MessageCircle } from "lucide-react";
import { ProductGrid } from "@/components/product/ProductGrid";
import { TrackedWhatsappLink } from "@/components/analytics/TrackedWhatsappLink";
import { jsonLdHtml, localeUrl, PRODUCTS_TAG, SITE_NAME } from "@/lib/seo";
import type { PaginatedResponse, Product } from "@/lib/types";

/**
 * Plantilla de las páginas de aterrizaje de repuestos AGV Pista GP R (todas las piezas,
 * alerones, visor...). Cada página arma sus textos y grupos; esta pinta el hero, los
 * grupos de productos, la tabla de compatibilidad, las preguntas frecuentes, los
 * enlaces entre páginas hermanas y los datos estructurados (CollectionPage + ItemList,
 * BreadcrumbList, FAQPage).
 *
 * Regla de marca: las piezas AGV/Shoei son originales (confirmado por Gerson 29-dic-2026); no usar "compatible" ni "réplica".
 */

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "https://api.fathermotosport.com/api/v1";

/** Familia Pista GP R / GP RR / Corsa R (por nombre o slug, que viene en español). */
export const DE_LA_FAMILIA_PISTA = /pista|gp[\s-]*r|corsa[\s-]*r/i;

/** Productos activos de las categorías pedidas, en el idioma de la URL. */
export async function getProductosDeCategorias(locale: string, categorias: number[]): Promise<Product[]> {
  const idioma = locale === "es" ? "" : `&locale=${encodeURIComponent(locale)}`;
  const listas = await Promise.all(
    categorias.map(async (cat) => {
      try {
        const res = await fetch(`${API_URL}/products?category=${cat}&per_page=100${idioma}`, {
          headers: { Accept: "application/json" },
          next: { revalidate: 600, tags: [PRODUCTS_TAG] },
        });
        if (!res.ok) return [];
        const json = (await res.json()) as PaginatedResponse<Product>;
        return (json.data ?? []).filter((p) => p.is_active !== false);
      } catch {
        return [];
      }
    })
  );
  const vistos = new Set<string>();
  return listas.flat().filter((p) => (vistos.has(String(p.id)) ? false : (vistos.add(String(p.id)), true)));
}

export type GrupoLanding = { id: string; titulo: string; productos: Product[] };
export type EnlaceHermano = { href: string; titulo: string; texto: string };

type Props = {
  locale: string;
  path: string;
  eyebrow: string;
  h1: string;
  intro: string;
  descripcion: string;
  breadcrumb: string;
  usps: { icon: LucideIcon; title: string; body: string }[];
  grupos: GrupoLanding[];
  vacio: string;
  compat?: { titulo: string; intro: string; colPieza: string; colModelos: string; filas: { pieza: string; modelos: string }[] };
  faqTitulo: string;
  faqs: { q: string; a: string }[];
  whatsapp?: { href: string | null; texto: string; origen: string };
  hermanas?: { titulo: string; enlaces: EnlaceHermano[] };
  aviso: string;
};

export function PistaLanding(props: Props) {
  const { locale, path, grupos, faqs } = props;
  const productos = grupos.flatMap((g) => g.productos);
  const pageUrl = localeUrl(path, locale);

  const jsonLd = [
    {
      "@context": "https://schema.org",
      "@type": "CollectionPage",
      name: props.h1,
      description: props.descripcion,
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
        { "@type": "ListItem", position: 2, name: props.breadcrumb, item: pageUrl },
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
          <p className="text-xs font-bold uppercase tracking-[0.25em] text-brand-red">{props.eyebrow}</p>
          <h1 className="mt-3 max-w-3xl text-4xl font-black leading-[1.05] text-brand-white sm:text-6xl">{props.h1}</h1>
          <p className="mt-5 max-w-2xl text-base leading-relaxed text-brand-muted sm:text-lg">{props.intro}</p>

          <div className="mt-10 grid gap-4 sm:grid-cols-3">
            {props.usps.map(({ icon: Icon, title, body }) => (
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
          <p className="text-brand-muted">{props.vacio}</p>
        ) : (
          grupos
            .filter((g) => g.productos.length > 0)
            .map((g) => (
              <section key={g.id} id={g.id} aria-labelledby={`h-${g.id}`}>
                <h2 id={`h-${g.id}`} className="mb-6 text-2xl font-extrabold text-brand-white sm:text-3xl">
                  {g.titulo}
                </h2>
                <ProductGrid products={g.productos} />
              </section>
            ))
        )}

        {props.compat && (
          <section aria-labelledby="h-fit">
            <h2 id="h-fit" className="text-2xl font-extrabold text-brand-white sm:text-3xl">
              {props.compat.titulo}
            </h2>
            <p className="mt-2 max-w-2xl text-sm text-brand-muted">{props.compat.intro}</p>
            <div className="mt-5 overflow-x-auto rounded-2xl border border-white/10">
              <table className="w-full text-left text-sm">
                <thead className="bg-white/[0.04] text-xs uppercase tracking-wider text-brand-muted">
                  <tr>
                    <th className="px-4 py-3 font-semibold">{props.compat.colPieza}</th>
                    <th className="px-4 py-3 font-semibold">{props.compat.colModelos}</th>
                  </tr>
                </thead>
                <tbody>
                  {props.compat.filas.map((c) => (
                    <tr key={c.pieza} className="border-t border-white/10">
                      <td className="px-4 py-3 font-semibold text-brand-white">{c.pieza}</td>
                      <td className="px-4 py-3 text-brand-muted">{c.modelos}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </section>
        )}

        {props.whatsapp?.href && (
          <TrackedWhatsappLink
            href={props.whatsapp.href}
            origen={props.whatsapp.origen}
            className="inline-flex items-center gap-2 rounded-full bg-brand-red px-5 py-2.5 text-sm font-bold text-white transition hover:brightness-110"
          >
            <MessageCircle size={16} aria-hidden /> {props.whatsapp.texto}
          </TrackedWhatsappLink>
        )}

        {props.hermanas && props.hermanas.enlaces.length > 0 && (
          <section aria-labelledby="h-more">
            <h2 id="h-more" className="text-2xl font-extrabold text-brand-white sm:text-3xl">
              {props.hermanas.titulo}
            </h2>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              {props.hermanas.enlaces.map((e) => (
                <Link
                  key={e.href}
                  href={e.href}
                  className="group flex items-center justify-between gap-4 rounded-2xl border border-white/10 bg-white/[0.03] p-5 transition hover:border-brand-red/60"
                >
                  <span>
                    <span className="block font-bold text-brand-white">{e.titulo}</span>
                    <span className="mt-1 block text-sm text-brand-muted">{e.texto}</span>
                  </span>
                  <ArrowRight size={18} className="shrink-0 text-brand-red transition group-hover:translate-x-1" aria-hidden />
                </Link>
              ))}
            </div>
          </section>
        )}

        <section aria-labelledby="h-faq">
          <h2 id="h-faq" className="text-2xl font-extrabold text-brand-white sm:text-3xl">
            {props.faqTitulo}
          </h2>
          <div className="mt-5 divide-y divide-white/10 rounded-2xl border border-white/10">
            {faqs.map((f) => (
              <details key={f.q} className="group px-5 py-4">
                <summary className="cursor-pointer list-none font-semibold text-brand-white">{f.q}</summary>
                <p className="mt-2 text-sm leading-relaxed text-brand-muted">{f.a}</p>
              </details>
            ))}
          </div>
        </section>

        <p className="text-xs text-brand-muted/70">{props.aviso}</p>
      </div>
    </div>
  );
}
