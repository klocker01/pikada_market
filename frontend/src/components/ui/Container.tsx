import type { ReactNode } from 'react';
import { cx } from '../../lib/cx';
import styles from './Container.module.css';

/** Centers content with a maximum width and side padding (same on every page). */
export function Container({ children, className }: { children: ReactNode; className?: string }) {
  return <div className={cx(styles.container, className)}>{children}</div>;
}
