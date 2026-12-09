import { useId, useRef } from 'react';
import { Link } from 'react-router';
import { useHomeBlock } from '../../api/queries';
import type { CarouselBlockData, HomeSection } from '../../api/types';
import { ChevronRightIcon } from '../icons';
import ProductCard from '../product/ProductCard';
import { Container } from '../ui/Container';
import { ErrorState } from '../ui/ErrorState';
import { Skeleton } from '../ui/Skeleton';
import styles from './ProductCarousel.module.css';

/** Block type "product_carousel": a titled, horizontally scrolling row of products. */
export default function ProductCarousel({ section }: { section: HomeSection }) {
  const { data, isPending, isError, refetch } = useHomeBlock<CarouselBlockData>(section.source);
  const track = useRef<HTMLUListElement>(null);
  const headingId = useId();

  /** Arrow buttons scroll by (almost) one visible width. */
  function scroll(direction: 1 | -1) {
    const element = track.current;
    if (element) element.scrollBy({ left: direction * element.clientWidth * 0.9, behavior: 'smooth' });
  }

  // Nothing to show (e.g. every product sold out): hide the whole row.
  if (data && data.items.length === 0) return null;

  return (
    <section aria-labelledby={headingId} className={styles.section}>
      <Container>
        <div className={styles.header}>
          <h2 id={headingId} className={styles.title}>
            {section.title}
          </h2>
          {data && (
            <Link to={data.view_all_url} className={styles.viewAll}>
              View all <ChevronRightIcon size={16} />
            </Link>
          )}
          <div className={styles.arrows}>
            <button type="button" className={styles.arrow} onClick={() => scroll(-1)} aria-label={`Scroll ${section.title} left`}>
              <ChevronRightIcon className={styles.flip} />
            </button>
            <button type="button" className={styles.arrow} onClick={() => scroll(1)} aria-label={`Scroll ${section.title} right`}>
              <ChevronRightIcon />
            </button>
          </div>
        </div>

        {isPending && (
          <div className={styles.track}>
            {Array.from({ length: 6 }, (_, i) => (
              <Skeleton key={i} className={styles.skeletonCard} />
            ))}
          </div>
        )}
        {isError && <ErrorState message={`“${section.title}” could not be loaded.`} onRetry={() => refetch()} />}
        {data && (
          <ul ref={track} className={styles.track}>
            {data.items.map((product) => (
              <li key={product.id} className={styles.item}>
                <ProductCard product={product} />
              </li>
            ))}
          </ul>
        )}
      </Container>
    </section>
  );
}
