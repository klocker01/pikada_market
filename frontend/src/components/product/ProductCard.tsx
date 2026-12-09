import { Link } from 'react-router';
import type { ProductCard as ProductCardData } from '../../api/types';
import { cx } from '../../lib/cx';
import Price from './Price';
import RegionBadge from './RegionBadge';
import styles from './ProductCard.module.css';

type Props = {
  product: ProductCardData;
  /**
   * vertical   = cover on top (carousels, desktop grid)
   * responsive = cover on the LEFT on phones (store list), vertical from tablet up
   */
  layout?: 'vertical' | 'responsive';
};

/** A product tile. The whole card is one link to the product page. */
export default function ProductCard({ product, layout = 'vertical' }: Props) {
  return (
    <Link to={`/product/${product.slug}`} className={cx(styles.card, layout === 'responsive' && styles.responsive)}>
      <div className={styles.cover}>
        <img src={product.cover_url} alt="" width={300} height={400} loading="lazy" />
      </div>
      <div className={styles.body}>
        <h3 className={styles.title}>{product.title}</h3>
        <RegionBadge name={product.region.name} />
        <div className={styles.price}>
          <Price priceCents={product.price_cents} msrpCents={product.msrp_cents} discountPercent={product.discount_percent} />
        </div>
      </div>
    </Link>
  );
}
