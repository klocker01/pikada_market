import { useState, type FormEvent } from 'react';
import type { CatalogFilters } from '../../api/types';
import type { StoreParams } from '../../lib/useStoreParams';
import { Button } from '../ui/Button';
import styles from './StoreFilters.module.css';

/**
 * The filter form (sidebar on desktop, inside the "Sort and filter" panel on
 * phones). Every change is written to the URL immediately; the product list
 * reacts to the URL.
 */
export default function StoreFilters({ filters, store }: { filters: CatalogFilters; store: StoreParams }) {
  const { params, update, list, toggle } = store;
  const category = params.get('category') ?? '';
  const platforms = list('platform');
  const regions = list('region');

  return (
    <div className={styles.filters}>
      <fieldset className={styles.group}>
        <legend className={styles.legend}>Category</legend>
        <label className={styles.option}>
          <input type="radio" name="category" checked={category === ''} onChange={() => update({ category: null })} />
          All categories
        </label>
        {filters.categories.map((item) => (
          <label key={item.slug} className={styles.option}>
            <input type="radio" name="category" checked={category === item.slug} onChange={() => update({ category: item.slug })} />
            {item.name}
          </label>
        ))}
      </fieldset>

      <fieldset className={styles.group}>
        <legend className={styles.legend}>Platform</legend>
        {filters.platforms.map((item) => (
          <label key={item.slug} className={styles.option}>
            <input type="checkbox" checked={platforms.includes(item.slug)} onChange={() => toggle('platform', item.slug)} />
            {item.name}
          </label>
        ))}
      </fieldset>

      <fieldset className={styles.group}>
        <legend className={styles.legend}>Region</legend>
        {filters.regions.map((item) => (
          <label key={item.slug} className={styles.option}>
            <input type="checkbox" checked={regions.includes(item.slug)} onChange={() => toggle('region', item.slug)} />
            {item.name}
          </label>
        ))}
      </fieldset>

      {/* key: when the URL's prices change elsewhere (e.g. "Clear all"), the inputs start over. */}
      <PriceFilter
        key={`${params.get('min_price_cents')}-${params.get('max_price_cents')}`}
        store={store}
        boundsCents={filters.price}
      />

      <fieldset className={styles.group}>
        <legend className={styles.legend}>Availability</legend>
        <label className={styles.option}>
          <input
            type="checkbox"
            checked={params.get('in_stock') === '1'}
            onChange={(event) => update({ in_stock: event.target.checked ? '1' : null })}
          />
          In stock only
        </label>
      </fieldset>
    </div>
  );
}

/** Euro inputs <-> cents in the URL. "12.5" -> 1250. Empty -> no limit. */
function eurosToCents(value: string): string | null {
  const euros = Number.parseFloat(value.replace(',', '.'));
  return Number.isFinite(euros) && euros >= 0 ? String(Math.round(euros * 100)) : null;
}

function centsToEuros(cents: string | null): string {
  return cents ? String(Number(cents) / 100) : '';
}

/**
 * Min/max price in euros. Applied with the button (or Enter), not on every
 * key press, so typing "15" doesn't search for "1" first.
 */
function PriceFilter({ store, boundsCents }: { store: StoreParams; boundsCents: CatalogFilters['price'] }) {
  const [min, setMin] = useState(centsToEuros(store.params.get('min_price_cents')));
  const [max, setMax] = useState(centsToEuros(store.params.get('max_price_cents')));

  function apply(event: FormEvent) {
    event.preventDefault();
    store.update({ min_price_cents: eurosToCents(min), max_price_cents: eurosToCents(max) });
  }

  return (
    <form className={styles.group} onSubmit={apply}>
      <fieldset className={styles.priceFieldset}>
        <legend className={styles.legend}>Price (€)</legend>
        <div className={styles.priceRow}>
          <input
            className={styles.priceInput}
            type="number"
            inputMode="decimal"
            min={0}
            step="0.01"
            placeholder={`${Math.floor(boundsCents.min_cents / 100)}`}
            aria-label="Minimum price in euros"
            value={min}
            onChange={(event) => setMin(event.target.value)}
          />
          <span aria-hidden="true">–</span>
          <input
            className={styles.priceInput}
            type="number"
            inputMode="decimal"
            min={0}
            step="0.01"
            placeholder={`${Math.ceil(boundsCents.max_cents / 100)}`}
            aria-label="Maximum price in euros"
            value={max}
            onChange={(event) => setMax(event.target.value)}
          />
        </div>
        <Button type="submit" variant="outline" className={styles.applyButton}>
          Apply price
        </Button>
      </fieldset>
    </form>
  );
}
