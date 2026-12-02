import apiClient from "./client";

/**
 * Sales tax de EE. UU. (Stripe Tax) para mostrarlo en el resumen del checkout. Solo
 * hay impuesto en los estados donde la tienda está registrada; en el resto vuelve 0.
 * El monto que se cobra lo recalcula la API al crear el pedido.
 */
export async function quoteSalesTax(params: {
  amount: number;
  shipping: number;
  country: string;
  state?: string;
  city?: string;
  postalCode?: string;
}): Promise<number> {
  const { data } = await apiClient.post<{ tax: number }>("/tax/quote", {
    amount: Math.round(params.amount * 100) / 100,
    shipping: Math.round(params.shipping * 100) / 100,
    country: params.country,
    state: params.state || undefined,
    city: params.city || undefined,
    postal_code: params.postalCode || undefined,
  });
  return Number(data.tax) || 0;
}
