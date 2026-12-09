import { useCallback } from 'react';
import { useSearchParams } from 'react-router';

/**
 * The store's filters live in the page URL (/store?category=games&platform=steam,xbox).
 * So a filtered page can be bookmarked or shared, and the Back button undoes
 * a filter. This hook reads and changes those URL parameters.
 *
 * Django comparison: request.GET, but writable (changing it updates the URL).
 */
export function useStoreParams() {
  const [params, setParams] = useSearchParams();

  /** Set (or with null/'' remove) parameters. Any filter change goes back to page 1. */
  const update = useCallback(
    (changes: Record<string, string | null>) => {
      setParams(
        (current) => {
          const next = new URLSearchParams(current);
          for (const [key, value] of Object.entries(changes)) {
            if (value === null || value === '') next.delete(key);
            else next.set(key, value);
          }
          if (!('page' in changes)) next.delete('page');
          return next;
        },
        // Ticking a checkbox shouldn't jump to the top of the page.
        { preventScrollReset: true },
      );
    },
    [setParams],
  );

  /** "steam,xbox" -> ["steam", "xbox"] */
  const list = useCallback((key: string) => (params.get(key) ?? '').split(',').filter(Boolean), [params]);

  /** Add the value to a comma list if missing, remove it if present. */
  const toggle = useCallback(
    (key: string, value: string) => {
      const values = new Set(list(key));
      if (values.has(value)) values.delete(value);
      else values.add(value);
      update({ [key]: [...values].join(',') || null });
    },
    [list, update],
  );

  const query = params.get('q') ?? '';
  // Same rule as the backend: "best match" needs a search term, otherwise "most popular".
  const requestedSort = params.get('sort');
  const sort = requestedSort && !(requestedSort === 'relevance' && !query) ? requestedSort : query ? 'relevance' : 'popular';

  return { params, update, list, toggle, query, sort };
}

export type StoreParams = ReturnType<typeof useStoreParams>;
