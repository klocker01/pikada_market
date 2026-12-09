/** Money formatting. Prices travel as integer cents and are only formatted for display. */

const euro = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' });

/** 1999 -> "€19.99" */
export function formatPrice(cents: number): string {
  return euro.format(cents / 100);
}

const number = new Intl.NumberFormat('en-IE');

/** 12345 -> "12,345" */
export function formatNumber(value: number): string {
  return number.format(value);
}

/**
 * "2025-03-14" -> "14 March 2025".
 * timeZone UTC: the date string has no time, so without it a visitor west of
 * London would see the previous day.
 */
export function formatDate(isoDate: string): string {
  return new Date(isoDate).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
}
