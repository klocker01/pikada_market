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
  /** That cheapest offer's id, for "Add to cart" on the card; null = sold out. */
  cheapest_offer_id: number | null;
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

/* ---------- Account, cart, checkout, orders ---------- */

export type User = { id: number; name: string; email: string; created_at: string };

/** POST /api/auth/login and /api/auth/register */
export type AuthPayload = { user: User; token: string };

/** Laravel's 422 answer: the first problem per field, e.g. { email: ["The email has already been taken."] }. */
export type ValidationErrorBody = { message: string; errors?: Record<string, string[]> };

/** One cart line as stored in the browser: only which offer and how many. Prices always come from the API. */
export type CartLine = { offer_id: number; quantity: number };

export type CartProblem = 'unavailable' | 'sold_out' | 'not_enough_stock';

/** One line of POST /api/cart/quote: today's price and stock for a stored cart line. */
export type CartQuoteItem = {
  offer_id: number;
  quantity: number;
  /** null = the offer doesn't exist any more. */
  unit_price_cents: number | null;
  line_total_cents: number;
  stock: number;
  problem: CartProblem | null;
  product: { slug: string; title: string; cover_url: string; platform: string; region: string } | null;
  seller: { name: string; slug: string } | null;
};

export type CartQuote = {
  items: CartQuoteItem[];
  /** Sum of the lines without problems. */
  total_cents: number;
  currency: string;
  can_checkout: boolean;
};

/** "simulated_success" or "simulated_decline": the buyer picks how the fake payment ends. */
export type PaymentMethod = 'simulated_success' | 'simulated_decline';

/** 402/409 answer of POST /api/checkout. */
export type CheckoutErrorBody = {
  message: string;
  code: 'out_of_stock' | 'price_changed' | 'offer_unavailable' | 'payment_declined';
  /** Fresh prices and stock, to show what changed. */
  cart: CartQuote;
};

export type OrderItem = {
  id: number;
  product_slug: string | null;
  product_title: string;
  cover_url: string | null;
  seller_name: string;
  unit_price_cents: number;
  quantity: number;
  line_total_cents: number;
  /** The key codes. Only in GET /api/orders/{id} and the checkout answer, never in the list. */
  keys?: string[];
};

export type Order = {
  id: number;
  status: 'pending' | 'paid';
  total_cents: number;
  currency: string;
  payment_reference: string | null;
  created_at: string;
  paid_at: string | null;
  item_count: number;
  items: OrderItem[];
};
