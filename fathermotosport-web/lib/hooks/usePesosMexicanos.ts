"use client";

import { useQuery } from "@tanstack/react-query";
import apiClient from "@/lib/api/client";
import { useShipCountry } from "@/lib/hooks/useShipCountry";

/**
 * Pesos mexicanos por 1 USD, solo para visitantes que envían a México (país de la IP o
 * el que eligieron). Es el mismo tipo de cambio con el que se cobra la tarjeta y OXXO, así
 * que el precio en pesos que ve el cliente coincide con el cobro. Null en cualquier otro
 * caso o si la API no tiene cotización: entonces la web muestra solo USD.
 */
export function usePesosMexicanos(): number | null {
  const [pais] = useShipCountry("");
  const { data } = useQuery({
    queryKey: ["fx", "mxn"],
    queryFn: async () => {
      const { data } = await apiClient.get<{ mxn_por_usd: number | null }>("/fx/mxn");
      return typeof data.mxn_por_usd === "number" && data.mxn_por_usd > 10 && data.mxn_por_usd < 40 ? data.mxn_por_usd : null;
    },
    enabled: pais === "MX",
    staleTime: 5 * 60_000,
    retry: 1,
  });

  return pais === "MX" ? data ?? null : null;
}

/** "$1,512 MXN": pesos sin centavos en listados, con centavos en el total del pedido. */
export function formatPesos(usd: number, mxnPorUsd: number, conCentavos = false): string {
  const pesos = usd * mxnPorUsd;
  const texto = new Intl.NumberFormat("es-MX", {
    style: "currency",
    currency: "MXN",
    currencyDisplay: "narrowSymbol",
    minimumFractionDigits: conCentavos ? 2 : 0,
    maximumFractionDigits: conCentavos ? 2 : 0,
  }).format(Math.round(pesos * 100) / 100);

  return `${texto} MXN`;
}
