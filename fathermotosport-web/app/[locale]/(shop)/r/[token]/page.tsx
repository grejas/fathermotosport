import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { InvitacionResenaClient } from "@/components/review/InvitacionResenaClient";

export async function generateMetadata({ params: { locale } }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale, namespace: "order_review" });
  return { title: t("meta_title"), robots: { index: false, follow: false } };
}

/** Reseña desde el enlace que el equipo manda por WhatsApp a quien compró fuera de la web. */
export default function InvitacionResenaPage({ params: { token } }: { params: { token: string } }) {
  return (
    <div className="mx-auto max-w-2xl px-4 pb-20 pt-24 sm:px-6">
      <InvitacionResenaClient token={token} />
    </div>
  );
}
