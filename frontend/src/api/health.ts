import { apiGet } from './client';

/** JSON returned by GET /api/health (see backend HealthController.php). */
export type HealthResponse = {
  status: 'ok' | 'degraded';
  app: string;
  database: 'ok' | 'unreachable';
  time: string;
};

/**
 * The free Render server sleeps when nobody uses it and needs up to
 * about a minute to wake up, so this call waits up to 90 seconds.
 */
export function fetchHealth(): Promise<HealthResponse> {
  return apiGet<HealthResponse>('/health', { timeoutMs: 90_000 });
}
