import type { SortOption } from '../../api/types';
import type { StoreParams } from '../../lib/useStoreParams';
import styles from './SortSelect.module.css';

/** Sort dropdown. "Best match" only makes sense while searching, so it's hidden otherwise. */
export default function SortSelect({ sorts, store }: { sorts: SortOption[]; store: StoreParams }) {
  const options = store.query ? sorts : sorts.filter((option) => option.value !== 'relevance');

  return (
    <label className={styles.label}>
      <span>Sort by</span>
      <select className={styles.select} value={store.sort} onChange={(event) => store.update({ sort: event.target.value })}>
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </label>
  );
}
