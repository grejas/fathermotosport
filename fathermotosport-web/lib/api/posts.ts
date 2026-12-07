import apiClient from "./client";
import type { PaginatedResponse, Post } from "@/lib/types";

export async function getPosts(page = 1): Promise<PaginatedResponse<Post>> {
  const { data } = await apiClient.get<PaginatedResponse<Post>>("/posts", { params: { page } });
  return data;
}

/** `locale`: desde el servidor hay que pasarlo (el X-Locale solo lo pone el navegador). */
export async function getPostBySlug(slug: string, locale?: string): Promise<Post> {
  const { data } = await apiClient.get<{ data: Post }>(`/posts/${slug}`, {
    params: locale && locale !== "es" ? { locale } : undefined,
    headers: locale ? { "X-Locale": locale } : undefined,
  });
  return data.data;
}
