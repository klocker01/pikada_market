import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react';
import type { CartLine } from '../api/types';
import { CartContext, MAX_LINES, MAX_QUANTITY, type AddResult } from './useCart';

const CART_KEY = 'pikada.cart';

/** Reads the saved cart, dropping anything malformed (old version, edited by hand). */
function loadCart(): CartLine[] {
  try {
    const value: unknown = JSON.parse(localStorage.getItem(CART_KEY) ?? '[]');
    if (!Array.isArray(value)) return [];
    const lines: CartLine[] = [];
    for (const line of value) {
      const valid = Number.isInteger(line?.offer_id) && line.offer_id > 0 && Number.isInteger(line?.quantity);
      if (!valid || lines.some((existing) => existing.offer_id === line.offer_id)) continue;
      lines.push({ offer_id: line.offer_id, quantity: Math.min(Math.max(line.quantity, 1), MAX_QUANTITY) });
    }
    return lines.slice(0, MAX_LINES);
  } catch {
    return [];
  }
}

/**
 * The shopping cart, kept in localStorage: it survives reloads, works for
 * guests, and needs no database table. It stores ONLY offer ids and
 * quantities. Prices, titles and stock are always asked from the API
 * (POST /api/cart/quote), so an old price in the browser can never be charged.
 * Django comparison: a cart in request.session, but stored in the browser.
 */
export function CartProvider({ children }: { children: ReactNode }) {
  const [lines, setLines] = useState<CartLine[]>(loadCart);

  // Save on every change.
  useEffect(() => localStorage.setItem(CART_KEY, JSON.stringify(lines)), [lines]);

  // The cart changed in another tab: show the same cart here.
  useEffect(() => {
    function onStorage(event: StorageEvent) {
      if (event.key === CART_KEY || event.key === null) setLines(loadCart());
    }
    window.addEventListener('storage', onStorage);
    return () => window.removeEventListener('storage', onStorage);
  }, []);

  const add = useCallback(
    (offerId: number): AddResult => {
      const existing = lines.find((line) => line.offer_id === offerId);
      if (existing && existing.quantity >= MAX_QUANTITY) return 'max_quantity';
      if (!existing && lines.length >= MAX_LINES) return 'cart_full';

      setLines((current) =>
        current.some((line) => line.offer_id === offerId)
          ? current.map((line) => (line.offer_id === offerId ? { ...line, quantity: Math.min(line.quantity + 1, MAX_QUANTITY) } : line))
          : [...current, { offer_id: offerId, quantity: 1 }],
      );
      return 'added';
    },
    [lines],
  );

  const setQuantity = useCallback((offerId: number, quantity: number) => {
    const clamped = Math.min(Math.max(Math.round(quantity), 1), MAX_QUANTITY);
    setLines((current) => current.map((line) => (line.offer_id === offerId ? { ...line, quantity: clamped } : line)));
  }, []);

  const remove = useCallback((offerId: number) => setLines((current) => current.filter((line) => line.offer_id !== offerId)), []);
  const clear = useCallback(() => setLines([]), []);

  const value = useMemo(
    () => ({ lines, count: lines.reduce((sum, line) => sum + line.quantity, 0), add, setQuantity, remove, clear }),
    [lines, add, setQuantity, remove, clear],
  );

  return <CartContext value={value}>{children}</CartContext>;
}
