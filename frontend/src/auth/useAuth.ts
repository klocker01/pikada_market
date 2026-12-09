import { createContext, use } from 'react';
import type { RegisterInput } from '../api/auth';
import type { User } from '../api/types';

export type AuthContextValue = {
  /** null = logged out. */
  user: User | null;
  login: (email: string, password: string) => Promise<void>;
  register: (input: RegisterInput) => Promise<void>;
  logout: () => void;
};

/** Filled by <AuthProvider> (AuthProvider.tsx). */
export const AuthContext = createContext<AuthContextValue | null>(null);

/** Who is logged in, plus login/register/logout. Django comparison: request.user. */
export function useAuth(): AuthContextValue {
  const context = use(AuthContext);
  if (!context) throw new Error('useAuth() must be used inside <AuthProvider>');
  return context;
}
