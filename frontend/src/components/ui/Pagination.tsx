import { Link } from 'react-router';
import { cx } from '../../lib/cx';
import { ChevronRightIcon } from '../icons';
import styles from './Pagination.module.css';

/**
 * Page links: ‹ 1 … 4 5 6 … 12 ›
 * Real links (not buttons), so each page has its own URL and opens in a new tab.
 */
export function Pagination({ page, lastPage, hrefFor }: { page: number; lastPage: number; hrefFor: (page: number) => string }) {
  if (lastPage <= 1) return null;

  // First, last, and the pages next to the current one; "…" for gaps.
  const wanted = new Set([1, lastPage, page - 1, page, page + 1].filter((p) => p >= 1 && p <= lastPage));
  const pages = [...wanted].sort((a, b) => a - b);

  return (
    <nav aria-label="Pages" className={styles.nav}>
      {page > 1 && (
        <Link to={hrefFor(page - 1)} className={styles.link} aria-label="Previous page">
          <ChevronRightIcon size={18} className={styles.flip} />
        </Link>
      )}
      {pages.map((p, index) => (
        <span key={p} className={styles.group}>
          {index > 0 && p - pages[index - 1] > 1 && <span className={styles.gap}>…</span>}
          <Link to={hrefFor(p)} className={cx(styles.link, p === page && styles.current)} aria-current={p === page ? 'page' : undefined}>
            {p}
          </Link>
        </span>
      ))}
      {page < lastPage && (
        <Link to={hrefFor(page + 1)} className={styles.link} aria-label="Next page">
          <ChevronRightIcon size={18} />
        </Link>
      )}
    </nav>
  );
}
