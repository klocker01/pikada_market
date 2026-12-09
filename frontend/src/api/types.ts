/**
 * TypeScript types for the JSON our Laravel API returns. They mirror the
 * API Resources in backend/app/Http/Resources (Django: serializer output).
 * Money is always in integer cents, e.g. 1999 = €19.99.
 */

/** {"data": ...}: every API answer wraps its content in "data". */
export type DataResponse<T> = { data: T };

/** Laravel's paginated answer (GET /api/products, GET /api/orders). */
export type Paginated<T> = {
  data: T[];
  meta: { current_page: number; last_page: number; per_page: number; total: number };
};

export type Lookup = { slug: string; name: string; icon?: string };

/** A product card (store grid, carousels, search suggestions). */
export type ProductCard = {
  id: number;
  slug: string;
  name: string;
  title: string;
  cover_url: string;
  category: Lookup;
  platform: Lookup;
  region: Lookup;
  /** Cheapest in-stock offer; null = sold out. */
  price_cents: number | null;
  msrp_cents: number;
  discount_percent: number | null;
  offer_count: number;
  in_stock: boolean;
};

export type Offer = {
  id: number;
  price_cents: number;
  stock: number;
  seller: { name: string; slug: string; rating: number; sales_count: number };
};

export type ProductDetail = ProductCard & {
  description: string;
  publisher: string | null;
  developer: string | null;
  release_date: string | null;
  offers: Offer[];
};

export type SortOption = { value: string; label: string };

/** GET /api/catalog/filters */
export type CatalogFilters = {
  categories: Lookup[];
  platforms: Lookup[];
  regions: Lookup[];
  price: { min_cents: number; max_cents: number };
  sorts: SortOption[];
};

/** One entry of GET /api/home: which block, and where its data comes from. */
export type HomeSection = {
  id: number;
  type: string;
  title: string | null;
  source: string;
};

/* ---------- Homepage block data (GET /api/home/blocks/{key}) ---------- */

export type Banner = {
  id: number;
  title: string;
  subtitle: string | null;
  cta_text: string | null;
  link_url: string;
  background_color: string;
  image_url: string | null;
};

/** hero_banner block: big rotating banners + small side tiles. */
export type BannersBlockData = { main: Banner[]; side: Banner[] };

/** category_strip block. */
export type CategoryTile = { slug: string; name: string; icon: string; link_url: string };

/** product_carousel block. */
export type CarouselBlockData = { items: ProductCard[]; view_all_url: string };
