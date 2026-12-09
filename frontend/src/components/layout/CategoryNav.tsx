import { Link, useLocation } from 'react-router';
import { useCatalogFilters } from '../../api/queries';
import { cx } from '../../lib/cx';
import { Container } from '../ui/Container';
import styles from './CategoryNav.module.css';

/**
 * The violet category bar under the header (tablet and desktop).
 * Categories come from the API (GET /api/catalog/filters), not from code.
 */
export default function CategoryNav() {
  const { data } = useCatalogFilters();
  const location = useLocation();
  const params = new URLSearchParams(location.search);
  const onStore = location.pathname === '/store';
  const activeCategory = onStore ? params.get('category') : null;

  return (
    <nav className={styles.nav} aria-label="Categories">
      <Container>
        <ul className={styles.list}>
          <li>
            <Link to="/store" className={cx(styles.link, onStore && !activeCategory && styles.active)}>
              All products
            </Link>
          </li>
          {data?.categories.map((category) => (
            <li key={category.slug}>
              <Link
                to={`/store?category=${category.slug}`}
                className={cx(styles.link, activeCategory === category.slug && styles.active)}
              >
                {category.name}
              </Link>
            </li>
          ))}
        </ul>
      </Container>
    </nav>
  );
}
