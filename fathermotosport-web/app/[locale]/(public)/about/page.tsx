import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { Building2, Lock, MessageCircle, PackageSearch, RotateCcw, Truck } from "lucide-react";
import { Link } from "@/lib/i18n/navigation";
import { AboutWhatsapp } from "@/components/legal/AboutWhatsapp";
import { alternatesFor, jsonLdHtml, SITE_URL, webPageJsonLd } from "@/lib/seo";

export async function generateMetadata({ params: { locale } }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale, namespace: "about" });
  return { title: t("meta_title"), description: t("meta_description"), alternates: alternatesFor("/about", locale) };
}

/**
 * «Quiénes somos»: responde «¿es confiable?» con hechos que Gerson confirmó (2-dic-2026):
 * +6 años importando, +15.000 pedidos entregados, operada por FATHERSON IMP LLC (Wyoming).
 */
export default async function AboutPage({ params: { locale } }: { params: { locale: string } }) {
  const t = await getTranslations({ locale, namespace: "about" });

  const stats = [
    { value: t("stat_years_value"), label: t("stat_years_label") },
    { value: t("stat_orders_value"), label: t("stat_orders_label") },
    { value: t("stat_shipping_value"), label: t("stat_shipping_label") },
  ];
  const pillars = [
    { icon: Lock, title: t("p_secure_title"), body: t("p_secure_body") },
    { icon: PackageSearch, title: t("p_tracking_title"), body: t("p_tracking_body") },
    { icon: RotateCcw, title: t("p_returns_title"), body: t("p_returns_body") },
    { icon: MessageCircle, title: t("p_human_title"), body: t("p_human_body") },
  ];

  const schema = webPageJsonLd({
    type: "AboutPage",
    name: t("meta_title"),
    description: t("meta_description"),
    path: "/about",
    locale,
    extra: { mainEntity: { "@id": `${SITE_URL}/#organization` } },
  });

  return (
    <div className="pb-20">
      <script type="application/ld+json" dangerouslySetInnerHTML={jsonLdHtml(schema)} />
      <section className="relative overflow-hidden border-b border-white/10">
        <div
          aria-hidden
          className="pointer-events-none absolute -right-40 -top-40 h-[28rem] w-[28rem] rounded-full bg-brand-red/20 blur-3xl"
        />
        <div
          aria-hidden
          className="pointer-events-none absolute inset-0 bg-[repeating-linear-gradient(135deg,rgba(255,255,255,0.025)_0_2px,transparent_2px_14px)]"
        />
        <div className="relative mx-auto max-w-5xl px-4 pb-14 pt-24 sm:px-6 sm:pt-28">
          <p className="text-xs font-bold uppercase tracking-[0.25em] text-brand-red">{t("eyebrow")}</p>
          <h1 className="mt-3 max-w-3xl text-4xl font-black leading-[1.05] text-brand-white sm:text-6xl">
            {t("title")}
          </h1>
          <p className="mt-6 max-w-2xl text-base leading-relaxed text-brand-muted sm:text-lg">{t("story")}</p>

          <dl className="mt-10 grid grid-cols-1 gap-3 sm:grid-cols-3">
            {stats.map((s) => (
              <div key={s.label} className="rounded-2xl border border-white/10 bg-brand-card/80 p-5 backdrop-blur">
                <dt className="sr-only">{s.label}</dt>
                <dd className="text-4xl font-black text-brand-white">{s.value}</dd>
                <dd className="mt-1 text-sm text-brand-muted">{s.label}</dd>
              </div>
            ))}
          </dl>
        </div>
      </section>

      <section className="mx-auto max-w-5xl px-4 pt-14 sm:px-6">
        <h2 className="text-2xl font-extrabold text-brand-white sm:text-3xl">{t("how_title")}</h2>
        <p className="mt-2 max-w-2xl text-sm text-brand-muted">{t("how_intro")}</p>
        <div className="mt-8 grid gap-4 sm:grid-cols-2">
          {pillars.map(({ icon: Icon, title, body }) => (
            <div key={title} className="flex gap-4 rounded-2xl border border-white/10 bg-brand-card p-5">
              <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-cat-boots/10 text-cat-boots">
                <Icon size={20} aria-hidden />
              </span>
              <div>
                <h3 className="font-bold text-brand-white">{title}</h3>
                <p className="mt-1 text-sm leading-relaxed text-brand-muted">{body}</p>
              </div>
            </div>
          ))}
        </div>
      </section>

      <section className="mx-auto max-w-5xl px-4 pt-14 sm:px-6">
        <div className="grid gap-4 sm:grid-cols-[1.2fr_1fr]">
          <div className="rounded-2xl border border-white/10 bg-gradient-to-br from-brand-red/15 via-brand-card to-brand-card p-6">
            <Truck size={22} className="text-brand-red" aria-hidden />
            <h2 className="mt-3 text-xl font-extrabold text-brand-white">{t("cta_title")}</h2>
            <p className="mt-2 text-sm leading-relaxed text-brand-muted">{t("cta_body")}</p>
            <div className="mt-5 flex flex-wrap gap-3">
              <Link
                href="/catalog"
                className="rounded-xl bg-brand-red px-5 py-3 text-sm font-bold text-white transition hover:brightness-110"
              >
                {t("cta_catalog")}
              </Link>
              <AboutWhatsapp label={t("cta_whatsapp")} message={t("wa_message")} />
            </div>
          </div>
          <div className="rounded-2xl border border-white/10 bg-brand-card p-6">
            <Building2 size={22} className="text-brand-gold" aria-hidden />
            <h2 className="mt-3 text-xl font-extrabold text-brand-white">{t("legal_title")}</h2>
            <p className="mt-2 text-sm leading-relaxed text-brand-muted">{t("legal_body")}</p>
            <p translate="no" className="mt-4 text-sm font-semibold text-brand-white">
              FATHERSON IMP LLC
            </p>
            <p translate="no" className="text-sm text-brand-muted">
              30 N Gould St Ste R, Sheridan, WY 82801, USA
            </p>
            <div className="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-sm">
              <Link href="/returns-policy" className="font-semibold text-brand-red hover:brightness-125">
                {t("link_returns")}
              </Link>
              <Link href="/terms" className="font-semibold text-brand-red hover:brightness-125">
                {t("link_terms")}
              </Link>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}
