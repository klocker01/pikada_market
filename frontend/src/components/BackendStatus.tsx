import { useEffect, useState } from 'react';
import { fetchHealth } from '../api/health';
import styles from './BackendStatus.module.css';

/**
 * A slim banner shown ONLY when the backend is slow or unreachable.
 *
 * Why it exists: Render's free server falls asleep after 15 minutes without
 * visitors, and the first request then takes up to a minute. Instead of a
 * silent, "broken"-looking page we tell the visitor what is happening.
 */

type Status = 'checking' | 'waking' | 'ok' | 'error';

/** After this delay we assume the server is asleep and show the "waking up" text. */
const WAKING_HINT_AFTER_MS = 3000;

export default function BackendStatus() {
  const [status, setStatus] = useState<Status>('checking');
  // Bumping this number re-runs the effect below ("Try again" button).
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    // If the component unmounts (or retries) before the request finishes,
    // ignore the old result instead of updating state.
    let cancelled = false;

    const wakingTimer = setTimeout(() => {
      if (!cancelled) setStatus('waking');
    }, WAKING_HINT_AFTER_MS);

    fetchHealth()
      .then(() => {
        if (!cancelled) setStatus('ok');
      })
      .catch(() => {
        if (!cancelled) setStatus('error');
      })
      .finally(() => clearTimeout(wakingTimer));

    // Cleanup function: React runs it before the next effect / on unmount.
    return () => {
      cancelled = true;
      clearTimeout(wakingTimer);
    };
  }, [attempt]);

  if (status === 'ok' || status === 'checking') return null;

  return (
    <p className={status === 'error' ? styles.error : styles.waking} role="status">
      {status === 'waking'
        ? 'Waking up the free demo server… the first load can take up to a minute.'
        : 'Could not reach the server.'}
      {status === 'error' && (
        <button
          type="button"
          className={styles.retry}
          onClick={() => {
            setStatus('checking');
            setAttempt((n) => n + 1);
          }}
        >
          Try again
        </button>
      )}
    </p>
  );
}
