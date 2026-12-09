import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { quoteCart } from './cart';
import { fetchCatalogFilters } from './catalog';
import { fetchHomeBlock, fetchHomeLayout } from './home';
import { fetchOrder, fetchOrders } from './orders';
import { fetchProduct, fetchProducts } from './products';
import type { CartLine } from './types';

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

/** The query key of a cart quote (the checkout page updates it after a 409). */
export const cartQuoteKey = (lines: CartLine[]) => ['cart-quote', lines] as const;

/**
 * Today's prices and stock for the cart. staleTime 0: always asked again when
 * the cart or checkout page opens, because prices and stock change.
 */
export function useCartQuote(lines: CartLine[]) {
  return useQuery({
    queryKey: cartQuoteKey(lines),
    queryFn: ({ signal }) => quoteCart(lines, signal),
    enabled: lines.length > 0,
    placeholderData: keepPreviousData,
    staleTime: 0,
  });
}

/*
 * Everything that belongs to the logged-in user starts with 'account', so
 * logout can delete all of it from the cache in one call (key codes must not
 * stay in memory for the next person using this browser).
 */
export const ACCOUNT_KEY = 'account';

export function useOrders(page: number) {
  return useQuery({
    queryKey: [ACCOUNT_KEY, 'orders', page],
    queryFn: ({ signal }) => fetchOrders(page, signal),
    placeholderData: keepPreviousData,
  });
}

export const orderKey = (id: string | number) => [ACCOUNT_KEY, 'order', String(id)] as const;

export function useOrder(id: string) {
  return useQuery({
    queryKey: orderKey(id),
    queryFn: ({ signal }) => fetchOrder(id, signal),
  });
}
