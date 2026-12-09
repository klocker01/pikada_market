import { createContext, use } from 'react';
import type { CartLine } from '../api/types';

/** Same limits as the API (CartQuoteRequest): 20 different offers, 5 keys of each. */
export const MAX_LINES = 20;
export const MAX_QUANTITY = 5;

export type AddResult = 'added' | 'max_quantity' | 'cart_full';

export type CartContextValue = {
  lines: CartLine[];
  /** Total number of keys (for the badge on the cart icon). */
  count: number;
  add: (offerId: number) => AddResult;
  setQuantity: (offerId: number, quantity: number) => void;
  remove: (offerId: number) => void;
  clear: () => void;
};

/** Filled by <CartProvider> (CartProvider.tsx). */
export const CartContext = createContext<CartContextValue | null>(null);

export function useCart(): CartContextValue {
  const context = use(CartContext);
  if (!context) throw new Error('useCart() must be used inside <CartProvider>');
  return context;
}
