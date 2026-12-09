import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useId, useState, type FormEvent, type KeyboardEvent } from 'react';
import { useNavigate } from 'react-router';
import { fetchSuggestions } from '../../api/catalog';
import { cx } from '../../lib/cx';
import { formatPrice } from '../../lib/format';
import { useDebouncedValue } from '../../lib/useDebouncedValue';
import { SearchIcon } from '../icons';
import styles from './SearchBox.module.css';

/** Ask the API only after the user paused typing for this long. */
const DEBOUNCE_MS = 250;
/** The API needs at least 2 characters. */
const MIN_CHARS = 2;

type Props = {
  /** header = dropdown under the input; overlay = list fills the phone screen. */
  variant?: 'header' | 'overlay';
  autoFocus?: boolean;
  /** Called after the user picked something (the phone overlay closes itself). */
  onDone?: () => void;
};

/**
 * The search box used everywhere (header on big screens, overlay on phones).
 *
 *  - While typing, it shows up to 6 typo-tolerant suggestions from
 *    GET /api/search/suggest ("strfall" finds "Starfall Odyssey").
 *  - Enter opens the store with all results: /store?q=...
 *  - Keyboard: ↑/↓ move through suggestions, Enter opens one, Esc closes.
 */
export default function SearchBox({ variant = 'header', autoFocus = false, onDone }: Props) {
  const navigate = useNavigate();
  const listId = useId();
  const [query, setQuery] = useState('');
  const [isOpen, setIsOpen] = useState(false);
  const [activeIndex, setActiveIndex] = useState(-1);

  const term = useDebouncedValue(query.trim(), DEBOUNCE_MS);
  const canSearch = term.length >= MIN_CHARS;

  const { data: suggestions = [], isFetching, isError } = useQuery({
    queryKey: ['search-suggest', term],
    queryFn: ({ signal }) => fetchSuggestions(term, signal),
    enabled: canSearch,
    staleTime: 60_000,
    placeholderData: keepPreviousData, // keep old results visible while new ones load
  });

  const showList = canSearch && (isOpen || variant === 'overlay');

  function goTo(path: string) {
    setIsOpen(false);
    setActiveIndex(-1);
    onDone?.();
    navigate(path);
  }

  function handleSubmit(event: FormEvent) {
    event.preventDefault();
    const chosen = suggestions[activeIndex];
    if (chosen) {
      goTo(`/product/${chosen.slug}`);
    } else if (query.trim()) {
      goTo(`/store?${new URLSearchParams({ q: query.trim() })}`);
    }
  }

  function handleKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key === 'ArrowDown') {
      event.preventDefault();
      setIsOpen(true);
      setActiveIndex((index) => Math.min(index + 1, suggestions.length - 1));
    } else if (event.key === 'ArrowUp') {
      event.preventDefault();
      setActiveIndex((index) => Math.max(index - 1, -1));
    } else if (event.key === 'Escape') {
      setIsOpen(false);
      setActiveIndex(-1);
    }
  }

  return (
    <form role="search" className={cx(styles.form, styles[variant])} onSubmit={handleSubmit}>
      <SearchIcon className={styles.icon} />
      <input
        type="search"
        className={styles.input}
        value={query}
        placeholder="Search for games, gift cards and more"
        aria-label="Search products"
        autoComplete="off"
        autoFocus={autoFocus}
        // ARIA "combobox" pattern: screen readers announce the suggestion list.
        role="combobox"
        aria-expanded={showList}
        aria-controls={listId}
        aria-autocomplete="list"
        aria-activedescendant={activeIndex >= 0 ? `${listId}-${activeIndex}` : undefined}
        onChange={(event) => {
          setQuery(event.target.value);
          setIsOpen(true);
          setActiveIndex(-1);
        }}
        onFocus={() => setIsOpen(true)}
        onBlur={() => setIsOpen(false)}
        onKeyDown={handleKeyDown}
      />

      {showList && (
        // preventDefault on mousedown keeps the focus in the input, so a click
        // on a suggestion isn't cancelled by the input's onBlur closing the list.
        <div className={styles.dropdown} onMouseDown={(event) => event.preventDefault()}>
          <ul id={listId} role="listbox" className={styles.list}>
            {suggestions.map((product, index) => (
              <li
                key={product.id}
                id={`${listId}-${index}`}
                role="option"
                aria-selected={index === activeIndex}
                className={cx(styles.option, index === activeIndex && styles.active)}
                onClick={() => goTo(`/product/${product.slug}`)}
              >
                <img src={product.cover_url} alt="" width={36} height={48} loading="lazy" />
                <span className={styles.title}>{product.title}</span>
                {product.price_cents !== null ? (
                  <span className={styles.price}>{formatPrice(product.price_cents)}</span>
                ) : (
                  <span className={styles.soldOut}>Sold out</span>
                )}
              </li>
            ))}
          </ul>

          {isError && <p className={styles.message}>Search is unavailable right now.</p>}
          {!isError && !isFetching && suggestions.length === 0 && (
            <p className={styles.message}>No matches for “{term}”. Try another spelling.</p>
          )}

          <button type="submit" className={styles.seeAll}>
            See all results for “{query.trim()}”
          </button>
        </div>
      )}
    </form>
  );
}
