import { useEffect, useState } from 'react';
import { useCart, type AddResult } from '../../cart/useCart';
import { cx } from '../../lib/cx';
import { CheckIcon } from '../icons';
import { Button } from '../ui/Button';
import styles from './AddToCartButton.module.css';

const FEEDBACK: Record<AddResult, string> = {
  added: 'Added',
  max_quantity: 'Max 5 in cart',
  cart_full: 'Cart is full',
};

type Props = {
  offerId: number;
  variant?: 'primary' | 'outline';
  /** Extra words for screen readers, e.g. the seller and price. */
  ariaLabel?: string;
  compact?: boolean;
  className?: string;
};

/**
 * "Add to cart" with 2 seconds of feedback ("✓ Added") on the button itself,
 * plus the same message for screen readers (aria-live).
 */
export default function AddToCartButton({ offerId, variant = 'outline', ariaLabel, compact, className }: Props) {
  const { add } = useCart();
  const [result, setResult] = useState<AddResult | null>(null);

  // Back to "Add to cart" after 2 seconds. The cleanup cancels the timer if
  // the button disappears or is clicked again.
  useEffect(() => {
    if (!result) return;
    const timer = setTimeout(() => setResult(null), 2000);
    return () => clearTimeout(timer);
  }, [result]);

  return (
    <>
      <Button
        variant={variant}
        className={cx(styles.button, compact && styles.compact, result === 'added' && styles.added, className)}
        aria-label={ariaLabel ? `Add to cart: ${ariaLabel}` : undefined}
        onClick={() => setResult(add(offerId))}
      >
        {result === 'added' && <CheckIcon size={18} />}
        {result ? FEEDBACK[result] : 'Add to cart'}
      </Button>
      <span className="visually-hidden" aria-live="polite">
        {result === 'added' ? 'Added to cart' : result ? FEEDBACK[result] : ''}
      </span>
    </>
  );
}
