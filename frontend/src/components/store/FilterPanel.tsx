import { useEffect, useRef, type ReactNode } from 'react';
import { useOverlay } from '../../lib/useOverlay';
import { CloseIcon } from '../icons';
import { Button } from '../ui/Button';
import styles from './FilterPanel.module.css';

/** Phone: full-screen "Sort and filter" panel. Filters apply live; the button just closes it. */
export default function FilterPanel({ total, onClose, children }: { total: number | undefined; onClose: () => void; children: ReactNode }) {
  const closeButton = useRef<HTMLButtonElement>(null);
  const panel = useRef<HTMLDivElement>(null);
  useOverlay(onClose, panel);
  useEffect(() => closeButton.current?.focus(), []);

  return (
    <div ref={panel} className={styles.panel} role="dialog" aria-modal="true" aria-label="Sort and filter">
      <div className={styles.top}>
        <h2 className={styles.title}>Sort and filter</h2>
        <button ref={closeButton} type="button" className={styles.close} onClick={onClose} aria-label="Close filters">
          <CloseIcon />
        </button>
      </div>
      <div className={styles.body}>{children}</div>
      <div className={styles.footer}>
        <Button fullWidth size="lg" onClick={onClose}>
          {total === undefined ? 'Show results' : `Show ${total} result${total === 1 ? '' : 's'}`}
        </Button>
      </div>
    </div>
  );
}
