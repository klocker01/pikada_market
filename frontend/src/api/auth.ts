import { apiGet, apiRequest } from './client';
import type { AuthPayload, DataResponse, User } from './types';

export type RegisterInput = { name: string; email: string; password: string; password_confirmation: string };

export async function login(email: string, password: string): Promise<AuthPayload> {
  return (await apiRequest<DataResponse<AuthPayload>>('/auth/login', { method: 'POST', body: { email, password } })).data;
}

export async function register(input: RegisterInput): Promise<AuthPayload> {
  return (await apiRequest<DataResponse<AuthPayload>>('/auth/register', { method: 'POST', body: input })).data;
}

/** Who owns the saved token (also checks that it still works). */
export async function fetchMe(signal?: AbortSignal): Promise<User> {
  return (await apiGet<DataResponse<User>>('/auth/me', { signal })).data;
}

/** Revokes this one token on the server (other devices stay logged in). */
export async function logout(token: string): Promise<void> {
  await apiRequest<null>('/auth/logout', { method: 'POST', token, timeoutMs: 15_000 });
}
