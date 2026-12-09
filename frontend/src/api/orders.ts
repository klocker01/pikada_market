import { apiGet } from './client';
import type { DataResponse, Order, Paginated } from './types';

/** The logged-in user's orders, newest first, 10 per page, without key codes. */
export function fetchOrders(page: number, signal?: AbortSignal): Promise<Paginated<Order>> {
  return apiGet<Paginated<Order>>(`/orders?page=${page}`, { signal });
}

/** One order with its key codes. Someone else's order -> 404. */
export async function fetchOrder(id: string, signal?: AbortSignal): Promise<Order> {
  return (await apiGet<DataResponse<Order>>(`/orders/${encodeURIComponent(id)}`, { signal })).data;
}
