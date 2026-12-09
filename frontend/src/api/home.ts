import { apiGet } from './client';
import type { DataResponse, HomeSection } from './types';

/** GET /api/home: which blocks the homepage has, in order. */
export async function fetchHomeLayout(): Promise<HomeSection[]> {
  return (await apiGet<DataResponse<HomeSection[]>>('/home')).data;
}

/**
 * Loads one block from the `source` URL the layout gave us,
 * e.g. "/api/home/blocks/bestsellers?limit=12". apiGet adds "/api" itself,
 * so it is removed from the start of the path here.
 */
export async function fetchHomeBlock<T>(source: string): Promise<T> {
  return (await apiGet<DataResponse<T>>(source.replace(/^\/api/, ''))).data;
}
