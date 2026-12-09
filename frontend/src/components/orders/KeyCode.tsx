import { useEffect, useState } from 'react';
import { CheckIcon, CopyIcon } from '../icons';
import styles from './KeyCode.module.css';

/** A delivered key with a "Copy" button (the code can also be selected by hand). */
export default function KeyCode({ code }: { code: string }) {
  const [copied, setCopied] = useState(false);

  useEffect(() => {
    if (!copied) return;
    const timer = setTimeout(() => setCopied(false), 2000);
    return () => clearTimeout(timer);
  }, [copied]);

  async function copy() {
    try {
      await navigator.clipboard.writeText(code);
      setCopied(true);
    } catch {
      // Clipboard blocked (old browser or permissions): the code is still selectable.
    }
  }

  return (
    <div className={styles.key}>
      <code className={styles.code}>{code}</code>
      <button type="button" className={styles.copy} onClick={copy} aria-label={copied ? 'Copied' : `Copy key ${code}`}>
        {copied ? <CheckIcon size={18} /> : <CopyIcon size={18} />}
        <span>{copied ? 'Copied' : 'Copy'}</span>
      </button>
    </div>
  );
}
