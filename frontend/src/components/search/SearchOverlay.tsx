import { useRef } from 'react';
import { useOverlay } from '../../lib/useOverlay';
import { ArrowLeftIcon } from '../icons';
import SearchBox from './SearchBox';
import styles from './SearchOverlay.module.css';

/** Full-screen search on phones (opened by the 🔍 button in the header). */
export default function SearchOverlay({ onClose }: { onClose: () => void }) {
  const panel = useRef<HTMLDivElement>(null);
  useOverlay(onClose, panel);

  return (
    <div ref={panel} className={styles.overlay} role="dialog" aria-modal="true" aria-label="Search">
      <button type="button" className={styles.back} onClick={onClose} aria-label="Close search">
        <ArrowLeftIcon />
      </button>
      <SearchBox variant="overlay" autoFocus onDone={onClose} />
    </div>
  );
}
