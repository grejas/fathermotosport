import type { Metadata } from "next";
import { Suspense } from "react";
import { getTranslations } from "next-intl/server";
import { OrderReviewClient } from "@/components/review/OrderReviewClient";

export async function generateMetadata({ params: { locale } }: { params: { locale: string } }): Promise<Metadata> {
  const t = await getTranslations({ locale, namespace: "order_review" });
  return { title: t("meta_title"), robots: { index: false, follow: false } };
}

/** Reseña de los productos de un pedido, desde el enlace del correo (entra con ?t=). */
export default function OrderReviewPage({ params: { id } }: { params: { id: string } }) {
  return (
    <div className="mx-auto max-w-2xl px-4 pb-20 pt-24 sm:px-6">
      <Suspense fallback={null}>
        <OrderReviewClient orderId={id} />
      </Suspense>
    </div>
  );
}
