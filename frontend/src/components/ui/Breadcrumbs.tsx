import { Link } from 'react-router';
import { ChevronRightIcon } from '../icons';
import styles from './Breadcrumbs.module.css';

export type Crumb = { label: string; to?: string };

/** "Home › Store › Games" trail. The last item is the current page (no link). */
export function Breadcrumbs({ items }: { items: Crumb[] }) {
  return (
    <nav aria-label="Breadcrumb">
      <ol className={styles.list}>
        {items.map((item, index) => (
          <li key={item.label} className={styles.item}>
            {index > 0 && <ChevronRightIcon size={14} className={styles.separator} />}
            {item.to ? <Link to={item.to}>{item.label}</Link> : <span aria-current="page">{item.label}</span>}
          </li>
        ))}
      </ol>
    </nav>
  );
}
