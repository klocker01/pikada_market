import { Link } from 'react-router';
import { useHomeBlock } from '../../api/queries';
import type { CategoryTile, HomeSection } from '../../api/types';
import { CategoryIcon } from '../icons';
import { Container } from '../ui/Container';
import { Skeleton } from '../ui/Skeleton';
import styles from './CategoryStrip.module.css';

/** Block type "category_strip": a row of category shortcuts with icons. */
export default function CategoryStrip({ section }: { section: HomeSection }) {
  const { data, isPending, isError } = useHomeBlock<CategoryTile[]>(section.source);

  // A missing shortcut row is not worth an error message: the category bar has the same links.
  if (isError) return null;

  return (
    <section aria-label="Categories" className={styles.section}>
      <Container>
        {isPending ? (
          <Skeleton className={styles.skeleton} />
        ) : (
          <ul className={styles.list}>
            {data.map((category) => (
              <li key={category.slug}>
                <Link to={category.link_url} className={styles.tile}>
                  <CategoryIcon name={category.icon} size={34} />
                  <span>{category.name}</span>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </Container>
    </section>
  );
}
