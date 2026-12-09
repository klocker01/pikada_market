import { useCallback, useRef, useState } from 'react';
import { ApiError } from '../api/client';
import { useCatalogFilters, useProducts } from '../api/queries';
import { CloseIcon } from '../components/icons';
import ProductCard from '../components/product/ProductCard';
import ActiveFilters from '../components/store/ActiveFilters';
import FilterPanel from '../components/store/FilterPanel';
import SortSelect from '../components/store/SortSelect';
import StoreFilters from '../components/store/StoreFilters';
import { Breadcrumbs, type Crumb } from '../components/ui/Breadcrumbs';
import { Button, ButtonLink } from '../components/ui/Button';
import { Container } from '../components/ui/Container';
import { ErrorState } from '../components/ui/ErrorState';
import { Pagination } from '../components/ui/Pagination';
import { Skeleton } from '../components/ui/Skeleton';
import { formatNumber } from '../lib/format';
import { useStoreParams } from '../lib/useStoreParams';
import styles from './StorePage.module.css';

/**
 * /store: product list with search, filters, sorting and pages.
 * Flow: URL parameters -> GET /api/products?same-parameters -> grid.
 * Filters only change the URL; the list follows the URL.
 */
export default function StorePage() {
  const store = useStoreParams();
  const { params, query } = store;
  const filtersQuery = useCatalogFilters();
  const products = useProducts(params);
  const [panelOpen, setPanelOpen] = useState(false);
  const filterButton = useRef<HTMLButtonElement>(null);
  const closePanel = useCallback(() => {
    setPanelOpen(false);
    filterButton.current?.focus();
  }, []);

  const filters = filtersQuery.data;
  const categorySlug = params.get('category');
  const categoryName = filters?.categories.find((c) => c.slug === categorySlug)?.name;
  const heading = query ? `Results for “${query}”` : (categoryName ?? 'All products');

  const crumbs: Crumb[] = [{ label: 'Home', to: '/' }, { label: 'Store', to: categoryName || query ? '/store' : undefined }];
  if (categoryName && !query) crumbs.push({ label: categoryName });

  // Number of active filters, shown on the phone button: "Sort and filter (3)".
  const hasPrice = Boolean(params.get('min_price_cents') || params.get('max_price_cents'));
  const activeCount =
    [params.get('category'), hasPrice, params.get('in_stock')].filter(Boolean).length + store.list('platform').length + store.list('region').length;

  /** Same URL with another page number, for the page links. */
  const hrefFor = (page: number) => {
    const next = new URLSearchParams(params);
    if (page > 1) next.set('page', String(page));
    else next.delete('page');
    return `?${next}`;
  };

  return (
    <Container className={styles.page}>
      <title>{`${heading} · Pikada Market`}</title>
      <Breadcrumbs items={crumbs} />

      <div className={styles.heading}>
        <h1 className={styles.title}>{heading}</h1>
        {products.data && <p className={styles.count}>Results found: {formatNumber(products.data.meta.total)}</p>}
      </div>

      <div className={styles.layout}>
        {/* Desktop sidebar */}
        <aside className={styles.sidebar} aria-label="Filters">
          {filters ? <StoreFilters filters={filters} store={store} /> : <Skeleton className={styles.sidebarSkeleton} />}
        </aside>

        <div className={styles.results}>
          <div className={styles.toolbar}>
            <Button ref={filterButton} variant="secondary" className={styles.filterButton} onClick={() => setPanelOpen(true)}>
              Sort and filter{activeCount > 0 && ` (${activeCount})`}
            </Button>
            {filters && (
              <div className={styles.sort}>
                <SortSelect sorts={filters.sorts} store={store} />
              </div>
            )}
          </div>

          {filters && <ActiveFilters filters={filters} store={store} />}

          {/* Screen readers navigate by headings: h1 page -> h2 list -> h3 each product. */}
          <h2 className="visually-hidden">Products</h2>

          <ProductResults products={products} query={query} store={store} />

          {products.data && (
            <Pagination page={products.data.meta.current_page} lastPage={products.data.meta.last_page} hrefFor={hrefFor} />
          )}
        </div>
      </div>

      {panelOpen && filters && (
        <FilterPanel total={products.data?.meta.total} onClose={closePanel}>
          <SortSelect sorts={filters.sorts} store={store} />
          <StoreFilters filters={filters} store={store} />
        </FilterPanel>
      )}
    </Container>
  );
}

/** The grid, or a loading / error / empty state. */
function ProductResults({ products, query, store }: { products: ReturnType<typeof useProducts>; query: string; store: ReturnType<typeof useStoreParams> }) {
  if (products.isPending) {
    return (
      <div className={styles.grid}>
        {Array.from({ length: 8 }, (_, i) => (
          <Skeleton key={i} className={styles.cardSkeleton} />
        ))}
      </div>
    );
  }

  if (products.isError) {
    // 422 = the URL contains an invalid filter (e.g. someone edited it by hand).
    if (products.error instanceof ApiError && products.error.status === 422) {
      return (
        <div className={styles.empty}>
          <p>Some filters in this link are not valid.</p>
          <ButtonLink to="/store" variant="outline">
            Reset filters
          </ButtonLink>
        </div>
      );
    }
    return <ErrorState message="Products could not be loaded." onRetry={() => products.refetch()} />;
  }

  if (products.data.data.length === 0) {
    return (
      <div className={styles.empty}>
        <p className={styles.emptyTitle}>No products found</p>
        <p className={styles.emptyText}>
          {query ? 'Check the spelling, or try fewer or different words.' : 'Try removing some filters.'}
        </p>
        <Button
          variant="outline"
          onClick={() => store.update({ q: null, category: null, platform: null, region: null, min_price_cents: null, max_price_cents: null, in_stock: null })}
        >
          <CloseIcon size={16} /> Clear search and filters
        </Button>
      </div>
    );
  }

  return (
    // While new results load, the old ones stay visible but dimmed (aria-busy for screen readers).
    <ul className={styles.grid} aria-busy={products.isPlaceholderData} data-loading={products.isPlaceholderData || undefined}>
      {products.data.data.map((product) => (
        <li key={product.id}>
          <ProductCard product={product} layout="responsive" />
        </li>
      ))}
    </ul>
  );
}
