import { cx } from '../lib/cx';
import styles from './Logo.module.css';

/**
 * Our own simple logo: a yellow tile with a key (we sell digital keys) and
 * the word "pikada". Deliberately not similar to Eneba's logo.
 */
export function LogoMark({ size = 32 }: { size?: number }) {
  return (
    <svg width={size} height={size} viewBox="0 0 32 32" aria-hidden="true">
      <rect width="32" height="32" rx="9" fill="#fad318" />
      <circle cx="12" cy="13" r="5.5" fill="none" stroke="#2c0e6c" strokeWidth="3" />
      <path d="M16 17l8 8M21 22l2.5-2.5M18.5 19.5l2-2" stroke="#2c0e6c" strokeWidth="3" strokeLinecap="round" />
    </svg>
  );
}

/**
 * compact    = always only "pikada"
 * responsive = "pikada" on small screens, "pikada market" on desktop
 */
export default function Logo({ compact = false, responsive = false }: { compact?: boolean; responsive?: boolean }) {
  return (
    <span className={cx(styles.logo, responsive && styles.responsive)}>
      <LogoMark />
      <span className={styles.word}>
        pikada{!compact && <span className={styles.market}> market</span>}
      </span>
    </span>
  );
}
