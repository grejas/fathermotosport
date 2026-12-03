"use client";

import { useQuery } from "@tanstack/react-query";
import { useTranslations } from "next-intl";
import type { Product } from "@/lib/types";
import { getRelatedProducts } from "@/lib/api/products";
import { ProductCard } from "./ProductCard";

interface Props {
  categoryId?: number;
  currentSlug: string;
}

export function RelatedProducts({ categoryId, currentSlug }: Props) {
  const t = useTranslations("product");
  const { data } = useQuery({
    queryKey: ["related", categoryId, currentSlug],
    queryFn: () => getRelatedProducts(categoryId!, currentSlug),
    enabled: !!categoryId,
  });

  // Solo con stock: un «AGOTADO» en «También te puede interesar» frena más de lo que vende.
  const products = ((data ?? []) as Product[]).filter((p) =>
    p.variants?.some((v) => v.is_active && v.stock > 0)
  );
  if (!products.length) return null;

  return (
    <section className="mt-16">
      <h2 className="mb-6 text-2xl font-bold text-brand-white">{t("related_title")}</h2>
      <div className="grid grid-cols-2 gap-5 lg:grid-cols-4">
        {products.map((p) => (
          <ProductCard key={p.id} product={p} />
        ))}
      </div>
    </section>
  );
}
