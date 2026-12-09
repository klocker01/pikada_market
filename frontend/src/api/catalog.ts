import { apiGet } from './client';
import type { CatalogFilters, DataResponse, ProductCard } from './types';

/** Categories, platforms, regions, price range and sort options. */
export async function fetchCatalogFilters(): Promise<CatalogFilters> {
  return (await apiGet<DataResponse<CatalogFilters>>('/catalog/filters')).data;
}

/** Up to 6 typo-tolerant matches for the search box (needs >= 2 characters). */
export async function fetchSuggestions(query: string, signal?: AbortSignal): Promise<ProductCard[]> {
  const params = new URLSearchParams({ q: query });
  return (await apiGet<DataResponse<ProductCard[]>>(`/search/suggest?${params}`, { signal })).data;
}
