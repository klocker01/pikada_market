/** Money formatting. Prices travel as integer cents and are only formatted for display. */

const euro = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' });

/** 1999 -> "€19.99" */
export function formatPrice(cents: number): string {
  return euro.format(cents / 100);
}
