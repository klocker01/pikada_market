import { cx } from '../../lib/cx';
import { formatPrice } from '../../lib/format';
import styles from './Price.module.css';

type Props = {
  /** Current (cheapest) price; null = sold out. */
  priceCents: number | null;
  msrpCents?: number;
  discountPercent?: number | null;
  size?: 'md' | 'lg';
  /** "From €12.99" on the product page, where several offers exist. */
  showFrom?: boolean;
};

/**
 * Eneba-style price: the official price crossed out with the discount in
 * green, and the current price big below it.
 *      €59.99 -45%
 *      €32.99
 */
export default function Price({ priceCents, msrpCents, discountPercent, size = 'md', showFrom = false }: Props) {
  if (priceCents === null) {
    return <span className={styles.soldOut}>Sold out</span>;
  }

  return (
    <div className={cx(styles.price, size === 'lg' && styles.large)}>
      {discountPercent != null && msrpCents != null && (
        <div className={styles.old}>
          <s aria-label={`Official price ${formatPrice(msrpCents)}`}>{formatPrice(msrpCents)}</s>
          <span className={styles.discount}>-{discountPercent}%</span>
        </div>
      )}
      <div className={styles.current}>
        {showFrom && <span className={styles.from}>From </span>}
        {formatPrice(priceCents)}
      </div>
    </div>
  );
}
