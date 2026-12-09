import { apiRequest } from './client';
import type { CartLine, CartQuote, DataResponse, Order, PaymentMethod } from './types';

/** Today's prices and stock for the stored cart lines (no login needed). */
export async function quoteCart(lines: CartLine[], signal?: AbortSignal): Promise<CartQuote> {
  return (await apiRequest<DataResponse<CartQuote>>('/cart/quote', { method: 'POST', body: { items: lines }, signal })).data;
}

export type CheckoutInput = {
  /** unit_price_cents = the price the buyer saw. The server only compares it (409 if it changed). */
  items: Array<CartLine & { unit_price_cents: number }>;
  payment_method: PaymentMethod;
  /** One random id per purchase attempt: sending it twice never creates two orders. */
  idempotency_key: string;
};

/** Pays and returns the order with its keys. 402 = declined, 409 = cart changed (see CheckoutErrorBody). */
export async function checkout(input: CheckoutInput): Promise<Order> {
  return (await apiRequest<DataResponse<Order>>('/checkout', { method: 'POST', body: input })).data;
}
