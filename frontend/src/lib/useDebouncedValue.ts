import { useEffect, useState } from 'react';

/**
 * Returns `value`, but only after it stopped changing for `delayMs`.
 * Used by the search box so we ask the API once the user pauses typing,
 * not on every key press.
 */
export function useDebouncedValue<T>(value: T, delayMs: number): T {
  const [debounced, setDebounced] = useState(value);

  useEffect(() => {
    const timer = setTimeout(() => setDebounced(value), delayMs);
    return () => clearTimeout(timer); // value changed again -> restart the timer
  }, [value, delayMs]);

  return debounced;
}
