import { useQuery } from '@tanstack/react-query';
import { fetchCatalogFilters } from './catalog';

/**
 * React Query hooks: they fetch data, cache it, and give components
 * { data, isPending, isError }. Two components asking for the same key
 * share ONE request and one cached result.
 */

/** Filter options rarely change, so they stay fresh for 10 minutes. */
export function useCatalogFilters() {
  return useQuery({
    queryKey: ['catalog-filters'],
    queryFn: fetchCatalogFilters,
    staleTime: 10 * 60_000,
  });
}
