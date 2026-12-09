import { useQueryClient } from '@tanstack/react-query';
import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react';
import * as authApi from '../api/auth';
import { setUnauthorizedHandler } from '../api/client';
import { ACCOUNT_KEY } from '../api/queries';
import type { AuthPayload } from '../api/types';
import { clearSession, loadSession, saveSession, SESSION_KEY, type Session } from './session';
import { AuthContext } from './useAuth';

/**
 * Holds "who is logged in" for the whole app. Any component can read it with
 * useAuth().
 *
 * Django comparison: request.user, but on the client. The real protection
 * is still on the server: every protected API route checks the token
 * (auth:sanctum). This context only decides what the screen shows.
 */
export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const [session, setSession] = useState<Session | null>(loadSession);

  /** Forget the token and every cached piece of account data (orders, keys). */
  const forget = useCallback(() => {
    clearSession();
    setSession(null);
    queryClient.removeQueries({ queryKey: [ACCOUNT_KEY] });
  }, [queryClient]);

  const start = useCallback(
    ({ token, user }: AuthPayload) => {
      queryClient.removeQueries({ queryKey: [ACCOUNT_KEY] }); // nothing left from a previous user
      saveSession({ token, user });
      setSession({ token, user });
    },
    [queryClient],
  );

  // An API call answered 401: the token expired (7 days) or was revoked.
  useEffect(() => {
    setUnauthorizedHandler(forget);
    return () => setUnauthorizedHandler(null);
  }, [forget]);

  // Logged in or out in another tab: follow it here too.
  useEffect(() => {
    function onStorage(event: StorageEvent) {
      if (event.key !== SESSION_KEY && event.key !== null) return;
      queryClient.removeQueries({ queryKey: [ACCOUNT_KEY] });
      setSession(loadSession());
    }
    window.addEventListener('storage', onStorage);
    return () => window.removeEventListener('storage', onStorage);
  }, [queryClient]);

  // On page load, check the saved token once. A 401 logs out (handler above);
  // a network error keeps the session (the server may just be waking up).
  const token = session?.token;
  useEffect(() => {
    if (!token) return;
    const controller = new AbortController();
    authApi
      .fetchMe(controller.signal)
      .then((user) => setSession((current) => (current?.token === token ? { token, user } : current)))
      .catch(() => {});
    return () => controller.abort();
  }, [token]);

  const login = useCallback(async (email: string, password: string) => start(await authApi.login(email, password)), [start]);
  const register = useCallback(async (input: authApi.RegisterInput) => start(await authApi.register(input)), [start]);

  const logout = useCallback(() => {
    const oldToken = loadSession()?.token;
    forget(); // the screen updates immediately...
    if (oldToken) authApi.logout(oldToken).catch(() => {}); // ...and the server revokes the token in the background
  }, [forget]);

  const value = useMemo(() => ({ user: session?.user ?? null, login, register, logout }), [session, login, register, logout]);

  return <AuthContext value={value}>{children}</AuthContext>;
}
