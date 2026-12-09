import { Link } from 'react-router';
import type { ProductCard as ProductCardData } from '../../api/types';
import { cx } from '../../lib/cx';
import AddToCartButton from '../cart/AddToCartButton';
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

/**
 * A product tile. Clicking anywhere opens the product page; the button adds
 * the cheapest offer to the cart.
 *
 * HTML doesn't allow a button inside a link, so the card is not one big <a>.
 * The title link is stretched over the whole card with CSS (.link::after),
 * and the button sits on top of it.
 */
export default function ProductCard({ product, layout = 'vertical' }: Props) {
  return (
    <article className={cx(styles.card, layout === 'responsive' && styles.responsive)}>
      <div className={styles.cover}>
        <img src={product.cover_url} alt="" width={300} height={400} loading="lazy" />
      </div>
      <div className={styles.body}>
        <h3 className={styles.title}>
          <Link to={`/product/${product.slug}`} className={styles.link}>
            {product.title}
          </Link>
        </h3>
        <RegionBadge name={product.region.name} />
        <div className={styles.price}>
          <Price priceCents={product.price_cents} msrpCents={product.msrp_cents} discountPercent={product.discount_percent} />
        </div>
        {product.cheapest_offer_id !== null && (
          <AddToCartButton offerId={product.cheapest_offer_id} ariaLabel={product.title} compact className={styles.add} />
        )}
      </div>
    </article>
  );
}
