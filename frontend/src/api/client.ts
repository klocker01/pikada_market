/**
 * Small wrapper around fetch() for calling our Laravel API.
 * All API calls go through here, so the base URL, headers and error
 * handling live in one place.
 *
 * TypeScript note: `apiGet<T>` is a "generic" function. The caller says
 * which JSON shape it expects (T) and TypeScript checks the code that uses
 * the result. At runtime it is plain JavaScript; types vanish after the build.
 */

import { currentToken } from '../auth/session';

/** Where the API lives. Set VITE_API_URL in .env.local (dev) or in Vercel (prod). */
export const API_URL: string = import.meta.env.VITE_API_URL ?? 'http://localhost:8000';

/**
 * Render's free server sleeps and needs up to about a minute to wake up,
 * so requests wait longer than usual before giving up.
 */
const DEFAULT_TIMEOUT_MS = 70_000;

/** Error thrown when the API answers with a non-2xx status code. */
export class ApiError extends Error {
  status: number;
  /** Machine-readable reason sent by the API, e.g. "out_of_stock". */
  code: string | null;
  /** The parsed JSON body, e.g. validation errors or the fresh cart. */
  body: unknown;

  constructor(status: number, message: string, code: string | null, body: unknown) {
    super(message);
    this.status = status;
    this.code = code;
    this.body = body;
  }
}

type RequestOptions = {
  method?: 'GET' | 'POST';
  /** Sent as JSON. */
  body?: unknown;
  /** Give up after this many milliseconds. */
  timeoutMs?: number;
  /** Lets React Query cancel requests that are no longer needed. */
  signal?: AbortSignal;
  /** Send this token instead of the saved one (used by logout). */
  token?: string | null;
};

/**
 * Called when the API answers 401 to a request that carried a token: the
 * token expired or was revoked. The AuthProvider registers a function here
 * that logs the user out.
 */
let onUnauthorized: (() => void) | null = null;

export function setUnauthorizedHandler(handler: (() => void) | null): void {
  onUnauthorized = handler;
}

/** Call `/api{path}` and return the parsed JSON body. */
export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const timeout = AbortSignal.timeout(options.timeoutMs ?? DEFAULT_TIMEOUT_MS);
  // Logged in: every request carries "Authorization: Bearer <token>" (Sanctum reads it).
  const token = options.token !== undefined ? options.token : currentToken();

  const response = await fetch(`${API_URL}/api${path}`, {
    method: options.method ?? 'GET',
    headers: {
      Accept: 'application/json',
      ...(options.body !== undefined ? { 'Content-Type': 'application/json' } : {}),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
    signal: options.signal ? AbortSignal.any([options.signal, timeout]) : timeout,
  });

  // 204 No Content has no body.
  const body: unknown = response.status === 204 ? null : await response.json().catch(() => null);

  if (response.status === 401 && token) onUnauthorized?.();

  if (!response.ok) {
    const json = (body ?? {}) as { message?: string; code?: string };
    throw new ApiError(
      response.status,
      json.message ?? `API request failed with status ${response.status}`,
      json.code ?? null,
      body,
    );
  }

  return body as T;
}

/** GET shortcut. */
export function apiGet<T>(path: string, options: Omit<RequestOptions, 'method' | 'body'> = {}): Promise<T> {
  return apiRequest<T>(path, options);
}
