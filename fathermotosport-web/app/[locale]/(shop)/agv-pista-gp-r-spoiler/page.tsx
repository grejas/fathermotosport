import type { Metadata } from "next";
import { getTranslations, setRequestLocale } from "next-intl/server";
import { Palette, Wrench, Truck } from "lucide-react";
import { DE_LA_FAMILIA_PISTA, getProductosDeCategorias, PistaLanding } from "@/components/marketing/PistaLanding";
import { getStoreSettings, whatsappUrl } from "@/lib/api/storeSettings";
import { PISTA_PARTS_PATH, PISTA_SPOILER_PATH, PISTA_VISOR_PATH, tipoDePieza } from "@/lib/pista";
import { alternatesFor, localeUrl, ogImageDefault, ogLocale } from "@/lib/seo";

/** Alerones compatibles con AGV Pista GP R (búsqueda "alerón / spoiler pista gp r"). Cuelga de la página general de repuestos Pista GP R. */

const PATH = PISTA_SPOILER_PATH;

export async function generateMetadata({ params: { locale } }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale, namespace: "parts_spoiler" });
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

export default async function Page({ params: { locale } }: { params: { locale: string } }) {
  setRequestLocale(locale);
  const [t, tp, tl, tWhatsapp, todos, settings] = await Promise.all([
    getTranslations({ locale, namespace: "parts_spoiler" }),
    getTranslations({ locale, namespace: "parts_pista" }),
    getTranslations({ locale, namespace: "parts_links" }),
    getTranslations({ locale, namespace: "whatsapp" }),
    getProductosDeCategorias(locale, [10]),
    getStoreSettings(),
  ]);
  const productos = todos.filter(
    (p) => (DE_LA_FAMILIA_PISTA.test(p.name) || DE_LA_FAMILIA_PISTA.test(p.slug)) && tipoDePieza(p.slug) === "spoiler"
  );
  const esReplica = (slug: string) => /soleluna|mir|winter|misano|missano|ducati|yamaha|mugello|rossi/i.test(slug);
  const grupos = [
    { id: "replicas", titulo: t("group_replicas"), productos: productos.filter((p) => esReplica(p.slug)) },
    { id: "plain", titulo: t("group_plain"), productos: productos.filter((p) => !esReplica(p.slug)) },
  ];

  return (
    <PistaLanding
      locale={locale}
      path={PATH}
      eyebrow={t("eyebrow")}
      h1={t("h1")}
      intro={t("intro")}
      descripcion={t("meta_description")}
      breadcrumb={t("breadcrumb")}
      usps={[
        { icon: Palette, title: t("usp_1_title"), body: t("usp_1_body") },
        { icon: Wrench, title: t("usp_2_title"), body: t("usp_2_body") },
        { icon: Truck, title: t("usp_3_title"), body: t("usp_3_body") },
      ]}
      grupos={grupos}
      vacio={t("empty")}
      whatsapp={{
        href: whatsappUrl(settings.whatsappDigits, tWhatsapp("general_message")),
        texto: t("cta_whatsapp"),
        origen: "repuestos_pista_alerones",
      }}
      hermanas={{
        titulo: tl("title"),
        enlaces: [
          { href: PISTA_PARTS_PATH, titulo: tl("all"), texto: tl("all_body") },
          { href: PISTA_VISOR_PATH, titulo: tl("visor"), texto: tl("visor_body") },
        ],
      }}
      faqTitulo={tp("faq_title")}
      faqs={[1, 2, 3, 4].map((n) => ({ q: t(`faq_${n}_q`), a: t(`faq_${n}_a`) }))}
      aviso={t("disclaimer")}
    />
  );
}
