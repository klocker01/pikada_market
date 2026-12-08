import { useEffect, useState } from 'react';
import { fetchHealth } from '../api/health';

/**
 * Shows whether the backend is reachable.
 *
 * Why it exists: Render's free server falls asleep after 15 minutes without
 * visitors, and the first request then takes up to a minute. Instead of a
 * silent, "broken"-looking page we tell the visitor what is happening.
 */

type Status = 'checking' | 'waking' | 'ok' | 'error';

/** After this delay we assume the server is asleep and show the "waking up" text. */
const WAKING_HINT_AFTER_MS = 3000;

const MESSAGES: Record<Status, string> = {
  checking: 'Connecting to the API…',
  waking: 'Waking up the free demo server… this can take up to a minute.',
  ok: 'API and database are online ✓',
  error: 'Could not reach the API.',
};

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

  function retry() {
    setStatus('checking');
    setAttempt((n) => n + 1);
  }

  return (
    <p className={`backend-status backend-status--${status}`} role="status">
      {MESSAGES[status]}{' '}
      {status === 'error' && (
        <button type="button" onClick={retry}>
          Try again
        </button>
      )}
    </p>
  );
}
