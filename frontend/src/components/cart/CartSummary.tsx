import type { ReactNode } from 'react';
import type { CartQuote } from '../../api/types';
import { formatPrice } from '../../lib/format';
import styles from './CartSummary.module.css';

/** The total box (cart and checkout pages). Children = the action button(s). */
export default function CartSummary({ quote, count, children }: { quote: CartQuote | undefined; count: number; children: ReactNode }) {
  return (
    <div className={styles.summary}>
      <h2 className={styles.heading}>Summary</h2>
      <div className={styles.row}>
        <span>
          {count} {count === 1 ? 'key' : 'keys'}
        </span>
        <span>{quote ? formatPrice(quote.total_cents) : '…'}</span>
      </div>
      <div className={styles.total}>
        <span>Total</span>
        <strong>{quote ? formatPrice(quote.total_cents) : '…'}</strong>
      </div>
      {children}
      <p className={styles.note}>Digital keys only. You get them on the order page right after payment.</p>
    </div>
  );
}
