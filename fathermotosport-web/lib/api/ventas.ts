import apiClient from "./client";
import type { Product } from "@/lib/types";

/** Línea del pedido para volver a cargarla en el carrito (enlace de recuperación). */
export interface LineaRecuperada {
  product: Product;
  variant_id: string;
  quantity: number;
  visor: { id: string; name: string } | null;
}

export async function restoreCart(orderId: string, token: string): Promise<LineaRecuperada[]> {
  const { data } = await apiClient.get<{ data: LineaRecuperada[] }>(`/cart/restore/${orderId}`, { params: { t: token } });
  return data.data;
}

export interface ProductoParaResenar {
  id: string;
  name: string;
  slug: string;
  image: string | null;
  reviewed: boolean;
}

export async function getReviewItems(
  orderId: string,
  token: string
): Promise<{ order_number: string; first_name: string | null; products: ProductoParaResenar[] }> {
  const { data } = await apiClient.get(`/orders/${orderId}/review-items`, { params: { t: token } });
  return data.data;
}

export async function submitOrderReview(
  orderId: string,
  token: string,
  review: { productId: string; rating: number; title?: string; comment?: string; photos: File[] }
): Promise<void> {
  const form = new FormData();
  form.append("product_id", review.productId);
  form.append("rating", String(review.rating));
  if (review.title) form.append("title", review.title);
  if (review.comment) form.append("comment", review.comment);
  review.photos.forEach((f) => form.append("photos[]", f));
  await apiClient.post(`/orders/${orderId}/reviews`, form, {
    params: { t: token },
    headers: { "Content-Type": "multipart/form-data" },
  });
}

/** Invitación a reseñar que el equipo manda por WhatsApp (fathermotosport.com/r/{token}). */
export interface InvitacionResena {
  first_name: string;
  status: "pendiente" | "usada" | "vencida";
  product: Omit<ProductoParaResenar, "reviewed">;
}

export async function getInvitacionResena(token: string, locale: string): Promise<InvitacionResena> {
  const { data } = await apiClient.get(`/review-invitations/${token}`, { params: { locale } });
  return data.data;
}

export async function submitInvitacionResena(
  token: string,
  review: { rating: number; title?: string; comment?: string; photos: File[] }
): Promise<void> {
  const form = new FormData();
  form.append("rating", String(review.rating));
  if (review.title) form.append("title", review.title);
  if (review.comment) form.append("comment", review.comment);
  review.photos.forEach((f) => form.append("photos[]", f));
  await apiClient.post(`/review-invitations/${token}`, form, { headers: { "Content-Type": "multipart/form-data" } });
}
