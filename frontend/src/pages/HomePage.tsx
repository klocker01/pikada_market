import type { ComponentType } from 'react';
import { useHomeLayout } from '../api/queries';
import type { HomeSection } from '../api/types';
import CategoryStrip from '../components/home/CategoryStrip';
import HeroBanners from '../components/home/HeroBanners';
import ProductCarousel from '../components/home/ProductCarousel';
import { Container } from '../components/ui/Container';
import { ErrorState } from '../components/ui/ErrorState';
import { Skeleton } from '../components/ui/Skeleton';
import styles from './HomePage.module.css';

/**
 * Block registry: section "type" from the API -> React component.
 * The backend decides WHICH blocks appear and in WHAT order (GET /api/home);
 * this map only decides how each type LOOKS. Unknown types are skipped, so
 * the backend can add a new type before the frontend knows it.
 */
const BLOCKS: Record<string, ComponentType<{ section: HomeSection }>> = {
  hero_banner: HeroBanners,
  category_strip: CategoryStrip,
  product_carousel: ProductCarousel,
};

export default function HomePage() {
  const { data: sections, isPending, isError, refetch } = useHomeLayout();

  return (
    <div className={styles.page}>
      <title>Pikada Market: digital game keys (demo)</title>
      <h1 className="visually-hidden">Pikada Market: buy digital game keys at the best price</h1>

      {isPending && (
        <Container className={styles.loading}>
          <Skeleton className={styles.skeletonHero} />
          <Skeleton className={styles.skeletonRow} />
        </Container>
      )}

      {isError && (
        <Container className={styles.loading}>
          <ErrorState message="The homepage could not be loaded." onRetry={() => refetch()} />
        </Container>
      )}

      {sections?.map((section) => {
        const Block = BLOCKS[section.type];
        return Block ? <Block key={section.id} section={section} /> : null;
      })}
    </div>
  );
}
