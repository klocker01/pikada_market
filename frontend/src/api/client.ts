/**
 * Small wrapper around fetch() for calling our Laravel API.
 * All API calls in the app go through here, so the base URL, headers and
 * error handling live in one place. (Auth headers are added in a later phase.)
 *
 * TypeScript note: `apiGet<T>` is a "generic" function. The caller says
 * which JSON shape it expects (T) and TypeScript checks the code that uses
 * the result. At runtime it is plain JavaScript; types vanish after the build.
 */

/** Where the API lives. Set VITE_API_URL in .env.local (dev) or in Vercel (prod). */
export const API_URL: string = import.meta.env.VITE_API_URL ?? 'http://localhost:8000';

/** Error thrown when the API answers with a non-2xx status code. */
export class ApiError extends Error {
  status: number;

  constructor(status: number, message: string) {
    super(message);
    this.status = status;
  }
}

type RequestOptions = {
  /** Give up after this many milliseconds (default 30 s). */
  timeoutMs?: number;
};

/** GET `/api{path}` and return the parsed JSON body. */
export async function apiGet<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const response = await fetch(`${API_URL}/api${path}`, {
    headers: { Accept: 'application/json' },
    signal: AbortSignal.timeout(options.timeoutMs ?? 30_000),
  });

  if (!response.ok) {
    throw new ApiError(response.status, `API request failed with status ${response.status}`);
  }

  return (await response.json()) as T;
}
