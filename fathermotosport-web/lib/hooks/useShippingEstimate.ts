"use client";

import { useQuery } from "@tanstack/react-query";
import { calculateShipping } from "@/lib/api/shipping";

/** Plazo de envío (la opción más rápida) para un país; mismo cálculo que el checkout. */
export function useShippingEstimate(country: string, items: { variantId: string; quantity: number }[] = []) {
  const key = items.map((i) => `${i.variantId}:${i.quantity}`).join(",");
  return useQuery({
    queryKey: ["ship-estimate", country, key],
    queryFn: async () => {
      const quote = await calculateShipping({ countryCode: country, items, weightKg: 1 });
      if (!quote.available || quote.options.length === 0) return null;
      const conPlazo = quote.options.filter(
        (o) => o.estimated_days_min !== null && o.estimated_days_max !== null
      );
      if (conPlazo.length === 0) return { option: quote.options[0], min: null, max: null };
      const mejor = conPlazo.reduce((a, b) =>
        (b.estimated_days_max ?? 999) < (a.estimated_days_max ?? 999) ? b : a
      );
      return { option: mejor, min: mejor.estimated_days_min!, max: mejor.estimated_days_max! };
    },
    staleTime: 10 * 60_000,
    enabled: !!country,
  });
}
