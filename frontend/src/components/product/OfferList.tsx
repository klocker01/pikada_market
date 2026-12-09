import type { Offer } from '../../api/types';
import { cx } from '../../lib/cx';
import { formatNumber, formatPrice } from '../../lib/format';
import AddToCartButton from '../cart/AddToCartButton';
import styles from './OfferList.module.css';

/** Stock at or below this number shows "Only N left". */
const LOW_STOCK = 3;

type Props = { offers: Offer[] };

/**
 * All sellers' offers for one product, cheapest first (the API sorts them).
 * This is what makes it a marketplace: the same key from several sellers.
 */
export default function OfferList({ offers }: Props) {
  if (offers.length === 0) {
    return <p className={styles.none}>No seller has keys for this product right now.</p>;
  }

  return (
    <ul className={styles.list}>
      {offers.map((offer, index) => (
        <li key={offer.id} className={cx(styles.offer, index === 0 && styles.best)}>
          <div className={styles.seller}>
            {index === 0 && <span className={styles.bestLabel}>Best price</span>}
            <span className={styles.sellerName}>{offer.seller.name}</span>
            <span className={styles.sellerStats}>
              {offer.seller.rating}% positive · {formatNumber(offer.seller.sales_count)} sales
            </span>
          </div>
          <span className={cx(styles.stock, offer.stock <= LOW_STOCK && styles.lowStock)}>
            {offer.stock <= LOW_STOCK ? `Only ${offer.stock} left` : `${offer.stock} in stock`}
          </span>
          <span className={styles.price}>{formatPrice(offer.price_cents)}</span>
          <AddToCartButton
            offerId={offer.id}
            variant={index === 0 ? 'primary' : 'outline'}
            className={styles.add}
            ariaLabel={`${offer.seller.name}, ${formatPrice(offer.price_cents)}`}
          />
        </li>
      ))}
    </ul>
  );
}
