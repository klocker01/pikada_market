import type { User } from '../api/types';

/**
 * The login "session" kept in the browser: the API token plus the user's
 * name and email (for the header). Stored in localStorage, so it survives
 * a page reload and is shared by all tabs.
 *
 * Trade-off (see docs/PROJECT_STATUS.md): JavaScript can read localStorage,
 * so an XSS bug could steal the token. Cookies don't work between our two
 * domains (vercel.app and onrender.com). The token expires after 7 days.
 */
export type Session = { token: string; user: User };

export const SESSION_KEY = 'pikada.session';

export function loadSession(): Session | null {
  try {
    const value: unknown = JSON.parse(localStorage.getItem(SESSION_KEY) ?? 'null');
    // Don't trust stored data blindly: it could be from an old version or edited by hand.
    if (value && typeof value === 'object' && 'token' in value && 'user' in value && typeof value.token === 'string') {
      return value as Session;
    }
  } catch {
    // Broken JSON: treat as logged out.
  }
  return null;
}

export function saveSession(session: Session): void {
  localStorage.setItem(SESSION_KEY, JSON.stringify(session));
}

export function clearSession(): void {
  localStorage.removeItem(SESSION_KEY);
}

/** The token for the Authorization header, or null when logged out. */
export function currentToken(): string | null {
  return loadSession()?.token ?? null;
}
