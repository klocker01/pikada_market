import type { CatalogFilters, Lookup } from '../../api/types';
import { formatPrice } from '../../lib/format';
import type { StoreParams } from '../../lib/useStoreParams';
import { CloseIcon } from '../icons';
import styles from './ActiveFilters.module.css';

type Chip = { label: string; remove: () => void };

/** Removable "chips" for every active filter, plus "Clear all". */
export default function ActiveFilters({ filters, store }: { filters: CatalogFilters; store: StoreParams }) {
  const { params, update, list, toggle, query } = store;
  const nameOf = (items: Lookup[], slug: string) => items.find((item) => item.slug === slug)?.name ?? slug;

  const chips: Chip[] = [];
  if (query) chips.push({ label: `Search: “${query}”`, remove: () => update({ q: null }) });

  const category = params.get('category');
  if (category) chips.push({ label: nameOf(filters.categories, category), remove: () => update({ category: null }) });

  for (const slug of list('platform')) chips.push({ label: nameOf(filters.platforms, slug), remove: () => toggle('platform', slug) });
  for (const slug of list('region')) chips.push({ label: nameOf(filters.regions, slug), remove: () => toggle('region', slug) });

  const min = params.get('min_price_cents');
  const max = params.get('max_price_cents');
  if (min || max) {
    const label = min && max ? `${formatPrice(+min)} – ${formatPrice(+max)}` : min ? `From ${formatPrice(+min)}` : `Up to ${formatPrice(+max!)}`;
    chips.push({ label, remove: () => update({ min_price_cents: null, max_price_cents: null }) });
  }

  if (params.get('in_stock') === '1') chips.push({ label: 'In stock only', remove: () => update({ in_stock: null }) });

  if (chips.length === 0) return null;

  return (
    <ul className={styles.list} aria-label="Active filters">
      {chips.map((chip) => (
        <li key={chip.label}>
          <button type="button" className={styles.chip} onClick={chip.remove} aria-label={`Remove filter ${chip.label}`}>
            {chip.label} <CloseIcon size={14} />
          </button>
        </li>
      ))}
      {chips.length > 1 && (
        <li>
          <button
            type="button"
            className={styles.clear}
            onClick={() =>
              update({ q: null, category: null, platform: null, region: null, min_price_cents: null, max_price_cents: null, in_stock: null })
            }
          >
            Clear all
          </button>
        </li>
      )}
    </ul>
  );
}
