import type { ComponentProps } from 'react';
import { Link } from 'react-router';
import { cx } from '../../lib/cx';
import styles from './Button.module.css';

/**
 * The app's buttons. Variants follow the Eneba look:
 *  - primary:   yellow, the main action of a screen ("Proceed to checkout")
 *  - outline:   white border ("Add to cart" on product cards)
 *  - secondary: dark violet panel button ("Sort and filter")
 *  - ghost:     no background (small actions)
 */
type Variant = 'primary' | 'outline' | 'secondary' | 'ghost';

type StyleProps = {
  variant?: Variant;
  size?: 'md' | 'lg';
  fullWidth?: boolean;
};

function classes({ variant = 'primary', size = 'md', fullWidth = false }: StyleProps, extra?: string) {
  return cx(styles.button, styles[variant], size === 'lg' && styles.large, fullWidth && styles.fullWidth, extra);
}

// ComponentProps<'button'> includes `ref` (React 19 passes it like any other prop).
export function Button({ variant, size, fullWidth, className, type = 'button', ...rest }: StyleProps & ComponentProps<'button'>) {
  return <button type={type} className={classes({ variant, size, fullWidth }, className)} {...rest} />;
}

/** A link that looks like a button (navigates instead of submitting). */
export function ButtonLink({ variant, size, fullWidth, className, ...rest }: StyleProps & ComponentProps<typeof Link>) {
  return <Link className={classes({ variant, size, fullWidth }, className)} {...rest} />;
}
