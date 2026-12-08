# Architecture

> Technical design of Pikada Market. Each section is marked **planned** or **built**, and the marks are updated as the project grows.

## 1. Overview

```
 Browser (React app on Vercel)
      │  JSON over HTTPS, login token in "Authorization: Bearer <token>"
      ▼
 Laravel API on Render ── routes → controllers → service classes → Eloquent models
      │
      ▼
 PostgreSQL on Neon (pg_trgm extension for typo-tolerant search)
```

### Laravel explained through Python

| Laravel | Python equivalent |
|---|---|
| Laravel | Django |
| Eloquent model | Django ORM model |
| Migration | Django migration |
| `routes/api.php` | `urls.py` |
| Controller | Django view |
| FormRequest (input validation) | DRF serializer validation |
| API Resource (output JSON shape) | DRF serializer output |
| Sanctum tokens | DRF TokenAuthentication |
| Seeder / Factory | fixtures / factory_boy |
| `php artisan …` | `python manage.py …` |
| Composer | pip |
| Pest | pytest |
| TypeScript | JavaScript + type hints (like Python's `typing`) |

## 2. Database: built (Phase 2)

```
categories      id, name, slug, icon, position                Games, DLC & Add-ons, Gift Cards, In-Game Currency, Software
platforms       id, name, slug                                Steam, PlayStation, Xbox, Nintendo, EA app, Ubisoft Connect, GOG, Epic Games, Battle.net, Windows
regions         id, name, slug                                Global, Europe, North America, United Kingdom, Latin America
products        id, name, title, slug, description, category_id, platform_id, region_id,
                publisher, developer, release_date, cover_url, msrp_cents, sold_count
sellers         id, name, slug, rating (positive feedback %), sales_count
offers          id, product_id, seller_id, price_cents, is_active          unique(product_id, seller_id)
license_keys    id, offer_id, code (ENCRYPTED), status (available|sold), order_item_id, sold_at
orders          id, user_id, status (pending|paid), total_cents, currency, idempotency_key,
                payment_reference, paid_at                                 unique(user_id, idempotency_key)
order_items     id, order_id, offer_id, product_id, product_title, seller_name, unit_price_cents, quantity
home_sections   id, type, title, source, settings (json), position, is_active
banners         id, slot (main|side), title, subtitle, cta_text, link_url, background_color, product_id, position, is_active
users, personal_access_tokens (Sanctum), cache, jobs   (Laravel defaults)
```

Relations: a product has many offers; a seller has many offers; an offer has many license keys; a user has many orders; an order has many order items; an order item has many license keys (the delivered ones).

**Why it looks like this**
- **A product is one platform + region version.** "Starfall Odyssey Steam Key GLOBAL" and "Starfall Odyssey Xbox Key EUROPE" are separate products, like on Eneba. This keeps the platform and region filters simple.
  - `name` is the base name, shown on the cover.
  - `title` is the full listing title, used for search and lists.
- **Money is stored as integer cents.** Floats give rounding errors (`0.1 + 0.2 != 0.3`).
- **Stock is counted from available keys**, not stored as a separate number that could get out of sync.
- **Order items keep a copy** of the title, seller name and price, so old orders don't change when prices change.
- **Keys are encrypted at rest** with Laravel's `encrypted` cast (AES-256 with the `APP_KEY`). They are also `#[Hidden]` from automatic JSON output.
- **Indexes:**
  - GIN trigram index on `products.title` (fast typo-tolerant search);
  - `(offer_id, status)` on `license_keys` (stock checks);
  - indexes on the filter and sort columns, because PostgreSQL doesn't index foreign keys automatically.
- **`unique(user_id, idempotency_key)`**: the database itself prevents a double-clicked checkout from creating two orders.

### Demo data (seeders)
- `database/seeders/data/catalog.php` holds only data: 30 fictional games, 10 DLCs, 9 gift cards, 8 in-game currency packs, 6 software products and 8 sellers.
- `CatalogSeeder` turns that data into about 125 products, 430 offers (2–5 sellers per product) and 2,700 keys.
  - Each seller's price is 0–25% above the cheapest one.
  - About 10% of offers are sold out.
- A **fixed random seed** gives every machine the same catalog.
- `HomepageSeeder` creates 6 homepage sections and 5 banners.
- `DatabaseSeeder` is **idempotent**: it only fills an empty database, inside one transaction. The server runs it at every start.
- Keys look like `PIKA-7KQ2-M9XD-3HTR`, so they are clearly fake.

### Product covers
- `GET /api/covers/{slug}.svg` draws a cover from the product name, the platform and a hash of the slug (`app/Support/CoverArt.php`). There are no image files and no copyrighted art.
- The response is cached by browsers for 7 days and sent with a strict `Content-Security-Policy`, so the SVG can't run scripts.

## 3. API endpoints

| Method | URL | Auth | Purpose |
|---|---|---|---|
| GET | `/api/health` | – | ✅ built. Health check; also wakes the sleeping free server |
| GET | `/api/covers/{slug}.svg` | – | ✅ built. Generated product cover picture |
| GET | `/api/home` | – | Homepage layout: ordered list of blocks |
| GET | `/api/home/blocks/{key}` | – | Data for one block: `banners`, `bestsellers`, `deals`, `new-releases`, `categories` |
| GET | `/api/catalog/filters` | – | Filter options (platforms, regions, categories, price range) |
| GET | `/api/products` | – | Store list. Query: `q, category, platform, region, min_price, max_price, in_stock, sort, page` |
| GET | `/api/products/{slug}` | – | Product details plus seller offers |
| GET | `/api/search/suggest?q=` | – | Autocomplete suggestions (typo-tolerant) |
| POST | `/api/cart/quote` | – | Recalculate the cart with current prices and stock |
| POST | `/api/auth/register` | – | Create an account; returns a token |
| POST | `/api/auth/login` | – | Log in (rate-limited); returns a token |
| POST | `/api/auth/logout` | ✅ | Revoke the current token |
| GET | `/api/auth/me` | ✅ | Current user |
| POST | `/api/checkout` | ✅ | Pay (simulated) and receive keys |
| GET | `/api/orders` | ✅ | Own order history |
| GET | `/api/orders/{id}` | ✅ | One order with its keys (owner only) |

## 4. Main flows — planned

### 4.1 Homepage from backend blocks
1. The frontend calls `GET /api/home` and gets e.g.
   `[{type: "hero_banner", source: "/api/home/blocks/banners"}, {type: "product_carousel", title: "Best sellers", source: "/api/home/blocks/bestsellers"}]`.
2. A frontend registry maps each block `type` to a React component. Each component fetches its own `source` and has its own loading and error state. One failing block doesn't break the page, and unknown types are skipped.
3. On the backend, each block key maps to its own provider class (`BestSellersBlock`, `DealsBlock`…) that reads its own data.

### 4.2 Typo-tolerant search
- The `pg_trgm` extension splits text into 3-letter pieces ("trigrams") and measures how many pieces two strings share, so `"strfall odysy"` still matches "Starfall Odyssey".
- This is combined with `ILIKE '%term%'` for partial names and backed by a GIN trigram index.
- Results are ranked: names that start with the term first, then by similarity.
- The same search is used by autocomplete (`/api/search/suggest`) and the store (`/store?q=…`).

### 4.3 Checkout and key delivery (one database transaction)
1. Validate the input: 1–20 items, quantity 1–5 each.
2. Same idempotency key as an earlier request → return the earlier order (protects against double clicks).
3. Load prices from the database. Prices sent by the browser are never trusted.
4. Lock the needed keys with `SELECT … FOR UPDATE SKIP LOCKED` so two buyers can't get the same key.
5. Not enough keys → `409 Out of stock`. The price changed since the cart was loaded → `409`. Nothing is saved.
6. Charge through the `PaymentGateway` interface (simulated now, Stripe-ready).
7. Success → mark the keys as sold, link them to the order items, save the order as `paid`, and return it with the keys.
8. Declined → roll everything back; the keys stay available.

Trade-off: with a real payment provider you would not hold database locks while waiting for its answer. You would reserve keys → pay → confirm. A simulated payment is instant, so one transaction is fine here.

## 5. Frontend — planned

- **Routes:** `/`, `/store`, `/product/:slug`, `/cart`, `/login`, `/register`; login required: `/checkout`, `/orders`, `/orders/:id`; plus a 404 page.
- **State:**
  - Server data: TanStack Query (caching, loading and error states).
  - Cart: React context + localStorage.
  - Login: React context + token in localStorage.
- **Styling:** CSS Modules, plus design tokens (colors, spacing, fonts) as CSS variables in one file.
- **Responsive:**
  - Phone: one-row header with ☰, logo, search, cart and user icons; full-screen search overlay; side menu; "Sort and filter" button that opens a filter panel; horizontal product cards.
  - Tablet and desktop: full search bar and nav bar; product grid with 3–5 columns.

### Design reference (from eneba.com screenshots)
- **Colors:** violet background, darker violet cards and panels, yellow primary buttons ("Proceed to checkout"), green for positive notes (discount %, savings), teal/green region label ("GLOBAL"), white text. Exact values get sampled from the screenshots in the styling phase.
- **Phone product card:** cover on the left; title (2 lines max), region label, crossed-out old price + discount %, large current price, outlined "add to cart" button.
- **Cart:** item card with "Sold by <seller>", quantity −/+, price, delete; summary card with the item count and a big total; full-width yellow CTA.
- **Search overlay (phone):** back arrow, input, close ✕, then a list of suggestions.
- **Side menu (phone):** logo + ✕, category links, divider.
