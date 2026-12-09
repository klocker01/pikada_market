import { cx } from '../../lib/cx';
import styles from './Skeleton.module.css';

/** Grey shimmering placeholder shown while data loads (keeps the layout from jumping). */
export function Skeleton({ className }: { className?: string }) {
  return <div className={cx(styles.skeleton, className)} aria-hidden="true" />;
}
