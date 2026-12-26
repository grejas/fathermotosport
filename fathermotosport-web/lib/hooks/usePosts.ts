import { useQuery } from "@tanstack/react-query";
import * as postsApi from "@/lib/api/posts";
import type { PaginatedResponse, Post } from "@/lib/types";

/** `inicial`: la primera página ya leída (y traducida) en el servidor. */
export function usePosts(page = 1, inicial?: PaginatedResponse<Post> | null) {
  return useQuery({
    queryKey: ["posts", page],
    queryFn: () => postsApi.getPosts(page),
    ...(inicial && page === 1 ? { initialData: inicial } : {}),
  });
}

export function usePost(slug: string) {
  return useQuery({
    queryKey: ["post", slug],
    queryFn: () => postsApi.getPostBySlug(slug),
    enabled: !!slug,
  });
}
