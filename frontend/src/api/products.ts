import { apiGet } from './client';
import type { DataResponse, Paginated, ProductCard, ProductDetail } from './types';

/** Query parameters the store sends to GET /api/products (same names as in the page URL). */
export const STORE_PARAM_KEYS = [
  'q',
  'category',
  'platform',
  'region',
  'min_price_cents',
  'max_price_cents',
  'in_stock',
  'sort',
  'page',
] as const;

export const PRODUCTS_PER_PAGE = 24;

/** GET /api/products with the store's filters. Unknown URL parameters are not sent. */
export function fetchProducts(params: URLSearchParams, signal?: AbortSignal): Promise<Paginated<ProductCard>> {
  const query = new URLSearchParams({ per_page: String(PRODUCTS_PER_PAGE) });
  for (const key of STORE_PARAM_KEYS) {
    const value = params.get(key);
    if (value) query.set(key, value);
  }
  return apiGet<Paginated<ProductCard>>(`/products?${query}`, { signal });
}

/** GET /api/products/{slug}: details + in-stock offers (cheapest first). */
export async function fetchProduct(slug: string, signal?: AbortSignal): Promise<ProductDetail> {
  return (await apiGet<DataResponse<ProductDetail>>(`/products/${encodeURIComponent(slug)}`, { signal })).data;
}
