import type { Metadata } from "next";
import { getTranslations, setRequestLocale } from "next-intl/server";
import { Layers, Ruler, Truck } from "lucide-react";
import { DE_LA_FAMILIA_PISTA, getProductosDeCategorias, PistaLanding } from "@/components/marketing/PistaLanding";
import { getStoreSettings, whatsappUrl } from "@/lib/api/storeSettings";
import { PISTA_PARTS_PATH, PISTA_SPOILER_PATH, PISTA_VISOR_PATH, tipoDePieza } from "@/lib/pista";
import { alternatesFor, localeUrl, ogImageDefault, ogLocale } from "@/lib/seo";

/**
 * Página de aterrizaje para quien ya tiene un AGV Pista GP R (o GP RR / Corsa R) y busca
 * repuestos: el cliente que nos interesa en EE. UU., Reino Unido, Europa y México
 * (reporte de espionaje web, 7-dic-2026). Los productos salen de la categoría 10 de la
 * API, en el idioma de la URL; se dejan fuera los que no son de esta familia de cascos.
 * Las páginas por tipo de pieza (alerones, visor) cuelgan de esta.
 */

const PATH = PISTA_PARTS_PATH;
const CATEGORIA_REPUESTOS = 10;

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
  const [t, tl, tWhatsapp, todos, settings] = await Promise.all([
    getTranslations({ locale, namespace: "parts_pista" }),
    getTranslations({ locale, namespace: "parts_links" }),
    getTranslations({ locale, namespace: "whatsapp" }),
    getProductosDeCategorias(locale, [CATEGORIA_REPUESTOS]),
    getStoreSettings(),
  ]);
  const productos = todos.filter((p) => DE_LA_FAMILIA_PISTA.test(p.name) || DE_LA_FAMILIA_PISTA.test(p.slug));
  const de = (tipo: ReturnType<typeof tipoDePieza>) => productos.filter((p) => tipoDePieza(p.slug) === tipo);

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
        { icon: Layers, title: t("usp_1_title"), body: t("usp_1_body") },
        { icon: Ruler, title: t("usp_2_title"), body: t("usp_2_body") },
        { icon: Truck, title: t("usp_3_title"), body: t("usp_3_body") },
      ]}
      grupos={[
        { id: "spoilers", titulo: t("group_spoilers"), productos: de("spoiler") },
        { id: "visor", titulo: t("group_visor"), productos: de("visor") },
        { id: "interior", titulo: t("group_interior"), productos: de("interior") },
      ]}
      vacio={t("empty")}
      compat={{
        titulo: t("fit_title"),
        intro: t("fit_intro"),
        colPieza: t("fit_col_part"),
        colModelos: t("fit_col_models"),
        filas: [
          { pieza: t("fit_spoiler"), modelos: t("fit_spoiler_models") },
          { pieza: t("fit_visor"), modelos: t("fit_visor_models") },
          { pieza: t("fit_interior"), modelos: t("fit_interior_models") },
        ],
      }}
      whatsapp={{
        href: whatsappUrl(settings.whatsappDigits, tWhatsapp("general_message")),
        texto: t("cta_whatsapp"),
        origen: "repuestos_pista",
      }}
      hermanas={{
        titulo: tl("title"),
        enlaces: [
          { href: PISTA_SPOILER_PATH, titulo: tl("spoiler"), texto: tl("spoiler_body") },
          { href: PISTA_VISOR_PATH, titulo: tl("visor"), texto: tl("visor_body") },
        ],
      }}
      faqTitulo={t("faq_title")}
      faqs={[1, 2, 3, 4].map((n) => ({ q: t(`faq_${n}_q`), a: t(`faq_${n}_a`) }))}
      aviso={t("disclaimer")}
    />
  );
}
