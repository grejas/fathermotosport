import { useQuery } from "@tanstack/react-query";
import * as productsApi from "@/lib/api/products";
import type { Product, ProductFilters } from "@/lib/types";

export function useProducts(filters: ProductFilters = {}) {
  return useQuery({
    queryKey: ["products", filters],
    queryFn: () => productsApi.getProducts(filters),
  });
}

export function useFeaturedProducts() {
  return useQuery({
    queryKey: ["products", "featured"],
    queryFn: productsApi.getFeaturedProducts,
  });
}

/**
 * `inicial`: el producto que ya leyó el servidor. La ficha se pinta completa en el HTML
 * (foto principal incluida, que es el LCP) en vez de un esqueleto que espera al fetch
 * del navegador. Se marca como viejo (updatedAt 0): igual se vuelve a pedir al montar,
 * así stock y precio salen al día aunque la caché del servidor tenga unos minutos.
 */
export function useProduct(slug: string, inicial?: Product | null) {
  return useQuery({
    queryKey: ["product", slug],
    queryFn: () => productsApi.getProductBySlug(slug),
    enabled: !!slug,
    ...(inicial ? { initialData: inicial, initialDataUpdatedAt: 0 } : {}),
  });
}
