import { ApiError } from '../api/client';
import type { ValidationErrorBody } from '../api/types';

/**
 * Laravel's 422 answer -> { field: "first message" } for the form.
 * Django comparison: form.errors, but sent as JSON.
 */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof ApiError) || error.status !== 422) return {};
  const errors = (error.body as ValidationErrorBody | null)?.errors ?? {};
  return Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, messages[0]]));
}

/** A message for errors that don't belong to one field. Null when the field errors say it all. */
export function formError(error: unknown): string | null {
  if (!error) return null;
  if (error instanceof ApiError) {
    if (error.status === 422) return null;
    if (error.status === 429) return 'Too many attempts. Wait a minute and try again.';
    return error.message;
  }
  return 'Could not reach the server. Check your connection and try again.';
}
