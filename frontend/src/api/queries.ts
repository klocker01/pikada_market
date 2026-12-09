import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { fetchCatalogFilters } from './catalog';
import { fetchHomeBlock, fetchHomeLayout } from './home';
import { fetchProduct, fetchProducts } from './products';

/**
 * React Query hooks: they fetch data, cache it, and give components
 * { data, isPending, isError }. Two components asking for the same key
 * share ONE request and one cached result.
 * (Django comparison: like cache.get_or_set(key, function), but in the browser.)
 */

/** Filter options rarely change, so they stay fresh for 10 minutes. */
export function useCatalogFilters() {
  return useQuery({
    queryKey: ['catalog-filters'],
    queryFn: fetchCatalogFilters,
    staleTime: 10 * 60_000,
  });
}

export function useHomeLayout() {
  return useQuery({ queryKey: ['home-layout'], queryFn: fetchHomeLayout });
}

/** One homepage block. The cache key is its source URL. */
export function useHomeBlock<T>(source: string) {
  return useQuery({
    queryKey: ['home-block', source],
    queryFn: () => fetchHomeBlock<T>(source),
  });
}

/**
 * The store list. The key contains the filters, so every filter combination
 * is cached separately. keepPreviousData keeps the old results on screen
 * while the new ones load (no empty flash when a filter changes).
 */
export function useProducts(params: URLSearchParams) {
  return useQuery({
    queryKey: ['products', params.toString()],
    queryFn: ({ signal }) => fetchProducts(params, signal),
    placeholderData: keepPreviousData,
  });
}

export function useProduct(slug: string) {
  return useQuery({
    queryKey: ['product', slug],
    queryFn: ({ signal }) => fetchProduct(slug, signal),
  });
}
