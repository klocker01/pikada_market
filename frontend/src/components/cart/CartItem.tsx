import { Link } from 'react-router';
import type { CartLine, CartQuoteItem } from '../../api/types';
import { MAX_QUANTITY } from '../../cart/useCart';
import { formatPrice } from '../../lib/format';
import { MinusIcon, PlusIcon, TrashIcon } from '../icons';
import RegionBadge from '../product/RegionBadge';
import { Button } from '../ui/Button';
import { Skeleton } from '../ui/Skeleton';
import styles from './CartItem.module.css';

type Props = {
  line: CartLine;
  /** Today's price and stock from the API; undefined while it loads. */
  item: CartQuoteItem | undefined;
  onQuantity: (quantity: number) => void;
  onRemove: () => void;
};

/** One cart line: what it is, who sells it, how many, and what it costs today. */
export default function CartItem({ line, item, onQuantity, onRemove }: Props) {
  if (!item) return <Skeleton className={styles.skeleton} />;

  const product = item.product;
  // The + button stops at the stock or the cart limit, whichever is lower.
  const maxQuantity = Math.min(MAX_QUANTITY, Math.max(item.stock, 1));

  return (
    <li className={styles.item}>
      {product ? (
        // Same target as the title link: skipped by Tab and screen readers (no duplicate, no empty link).
        <Link to={`/product/${product.slug}`} className={styles.cover} tabIndex={-1} aria-hidden="true">
          <img src={product.cover_url} alt="" width={300} height={400} />
        </Link>
      ) : (
        <div className={styles.cover} />
      )}

      <div className={styles.info}>
        <p className={styles.title}>{product ? <Link to={`/product/${product.slug}`}>{product.title}</Link> : 'Unavailable item'}</p>
        {product && (
          <div className={styles.meta}>
            <RegionBadge name={product.region} />
            <span>{product.platform}</span>
          </div>
        )}
        {item.seller && <p className={styles.seller}>Sold by {item.seller.name}</p>}
        <Problem item={item} onQuantity={onQuantity} />
      </div>

      <div className={styles.controls}>
        <div className={styles.stepper} role="group" aria-label="Quantity">
          <button type="button" onClick={() => onQuantity(line.quantity - 1)} disabled={line.quantity <= 1} aria-label="One less">
            <MinusIcon size={16} />
          </button>
          <span aria-live="polite">{line.quantity}</span>
          <button type="button" onClick={() => onQuantity(line.quantity + 1)} disabled={line.quantity >= maxQuantity} aria-label="One more">
            <PlusIcon size={16} />
          </button>
        </div>

        <div className={styles.price}>
          {item.unit_price_cents !== null && <strong>{formatPrice(item.unit_price_cents * line.quantity)}</strong>}
          {item.unit_price_cents !== null && line.quantity > 1 && <span>{formatPrice(item.unit_price_cents)} each</span>}
        </div>

        <button type="button" className={styles.remove} onClick={onRemove} aria-label={`Remove ${product?.title ?? 'item'} from cart`}>
          <TrashIcon size={20} />
        </button>
      </div>
    </li>
  );
}

/** Why this line can't be bought right now, and how to fix it. */
function Problem({ item, onQuantity }: { item: CartQuoteItem; onQuantity: (quantity: number) => void }) {
  if (item.problem === 'not_enough_stock') {
    return (
      <p className={styles.problem}>
        Only {item.stock} left.{' '}
        <Button variant="ghost" className={styles.fix} onClick={() => onQuantity(item.stock)}>
          Change to {item.stock}
        </Button>
      </p>
    );
  }
  if (item.problem === 'sold_out') return <p className={styles.problem}>Sold out. Remove it to continue.</p>;
  if (item.problem === 'unavailable') return <p className={styles.problem}>This offer is no longer available. Remove it to continue.</p>;
  return null;
}
