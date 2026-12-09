# Architecture

> Technical design of Pikada Market. Everything described here is built and deployed; section titles say in which phase.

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
  - About 10% of offers are sold out (they have no keys at all). `shop:restock` never refills these; it only refills offers that buyers emptied.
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
| GET | `/api/health` | – | ✅ built. API + database check; the frontend calls it first to wake the sleeping free server |
| GET | `/api/ping` | – | ✅ built. `{"status":"ok"}` **without touching the database**. Used by Render's health check (every few seconds) and the keep-alive cron job (every 10 min), so the Neon database can still sleep |
| GET | `/api/covers/{slug}.svg` | – | ✅ built. Generated product cover picture |
| GET | `/api/home` | – | ✅ built. Homepage layout: active blocks in order, each `{id, type, title, source}` where `source` is the URL of its data |
| GET | `/api/home/blocks/{key}` | – | ✅ built. Data for one block. Keys: `banners`, `categories`, `bestsellers`, `deals`, `new-releases`, `category` (`?category=slug`). Product rows accept `?limit=` (1–24, default 12) and return `{items, view_all_url}` |
| GET | `/api/catalog/filters` | – | ✅ built. Filter options: categories, platforms, regions, price range, sort options with labels |
| GET | `/api/products` | – | ✅ built. Store list. Each card has `price_cents` and `cheapest_offer_id` (the cheapest in-stock offer; same price → lower id, the same order as the product page). Query: `q`, `category`, `platform` (comma list), `region` (comma list), `min_price_cents`, `max_price_cents`, `in_stock=1`, `sort` (relevance, popular, price_asc, price_desc, newest, discount), `page`, `per_page` (max 48) |
| GET | `/api/products/{slug}` | – | ✅ built. Product details plus in-stock seller offers (cheapest first, with stock and seller rating) |
| GET | `/api/search/suggest?q=` | – | ✅ built. Up to 6 typo-tolerant suggestions (`q`: at least 2 characters) |
| POST | `/api/cart/quote` | – | ✅ built. Body `{items: [{offer_id, quantity}]}` (max 20 lines, quantity 1–5). Returns current prices, stock, a `problem` per line (`unavailable`, `sold_out`, `not_enough_stock`), the total and `can_checkout` |
| POST | `/api/auth/register` | – | ✅ built. Create an account (`name`, `email`, `password`, `password_confirmation`); returns `{user, token}`, 201. Max 10 per minute per IP |
| POST | `/api/auth/login` | – | ✅ built. Returns `{user, token}`. Max 5 tries per minute per email and 20 per IP, then 429 |
| POST | `/api/auth/logout` | ✅ | ✅ built. Revokes only the token of this request (this device), 204 |
| GET | `/api/auth/me` | ✅ | ✅ built. Current user `{id, name, email, created_at}` |
| POST | `/api/checkout` | ✅ | ✅ built. Body `{items: [{offer_id, quantity, unit_price_cents}], payment_method: simulated_success or simulated_decline, idempotency_key: UUID}`. Returns 201 for the paid order with keys, 200 for a repeated request (same order), 409 `out_of_stock`/`price_changed`/`offer_unavailable` with the fresh cart, 402 `payment_declined`. Max 10 per minute per user |
| GET | `/api/orders` | ✅ | ✅ built. Own orders, newest first, 10 per page, **without** key codes |
| GET | `/api/orders/{id}` | ✅ | ✅ built. One order **with** its keys; someone else's order → 404 |

## 4. Main flows

### 4.1 Homepage from backend blocks: built (Phase 6)
1. **Layout.** The frontend calls `GET /api/home` and gets the active rows of `home_sections`, in `position` order:
   ```json
   [{"id": 1, "type": "hero_banner", "title": null, "source": "/api/home/blocks/banners"},
    {"id": 3, "type": "product_carousel", "title": "Best sellers", "source": "/api/home/blocks/bestsellers?limit=12"},
    {"id": 5, "type": "product_carousel", "title": "Popular gift cards", "source": "/api/home/blocks/category?category=gift-cards&limit=8"}]
   ```
   The section's `settings` JSON becomes the query string of its `source`. Sections with an unknown source are skipped.
2. **Frontend: built (Phase 8).** The `BLOCKS` map in `src/pages/HomePage.tsx` links each `type` to a component in `src/components/home/` (`hero_banner` → `HeroBanners`, `category_strip` → `CategoryStrip`, `product_carousel` → `ProductCarousel`). Each component fetches its own `source` and has its own skeleton and error state with a retry button, so one failing block doesn't break the page. Unknown types are skipped, and a product row with no items is hidden.
3. **Backend.**
   - `App\Home\HomeBlockRegistry` maps each key to a provider class in `app/Home/Blocks/`. Each class implements `HomeBlock`: `rules()` for its query parameters (bad values → 422) and `data()`.
   - The product rows extend `ProductCarouselBlock`. They reuse `ProductBuilder`, show only in-stock products, and add a `view_all_url` to the matching store page.
   - New releases skip undated products (gift cards, software) and future dates.
4. **Changing the homepage** means editing database rows (`home_sections`, `banners`), with no frontend change. **Adding a new kind of data** means one new block class and one registry line.

### 4.2 Store queries and typo-tolerant search: built (Phase 3)
All store queries live in **`app/Models/Builders/ProductBuilder.php`**, a custom Eloquent query builder (the Laravel version of a Django custom QuerySet):

```php
Product::query()->withPricing()->search('strfall')->onPlatforms(['steam'])->sortBy('price_asc')->paginate(24);
```

- **`withPricing()`** LEFT JOINs a subquery that computes, per product, the cheapest price among active offers that still have keys (`min_price_cents`, null = sold out), plus the number of such offers.
- **`search()`** splits the term into words. **Every word** must either:
  - appear in the title (`ILIKE '%word%'`), for partial names; or
  - be similar to a whole word of the title (`word <<% title`, pg_trgm *strict word similarity* ≥ 0.25), for typos.
- **Why per word, and why "strict"?** Both choices were measured on our data:
  - Comparing the whole phrase let one common word ("steam") match every Steam product.
  - Non-strict `word_similarity` scored the false match `star`→"Steam" (0.40) the same as the real typo `crwn`→"Crown" (0.40).
  - `strict_word_similarity` separates them: false matches ≤ 0.22, real typos ≥ 0.29.
- **Ranking for `relevance`:** (1) title starts with the term, (2) more words matched exactly, (3) `similarity()` of the whole title (extra words lower it), (4) most sold.
- **Index:** `EXPLAIN` confirms that the GIN trigram index serves both `ILIKE` and `<<%`.
- **Safety:** `%` and `_` in user input are escaped, so they are not LIKE wildcards. All values go in as bound parameters, never pasted into SQL.
- The same search is used by the store (`/api/products?q=`) and the autocomplete (`/api/search/suggest`).

### 4.2b Authentication: built (Phase 4)
- **Laravel Sanctum API tokens.** Login returns a token such as `12|Xk9f…`, and the frontend sends it as `Authorization: Bearer 12|Xk9f…`. The `auth:sanctum` middleware protects routes; without a valid token the answer is always **JSON 401**, even without an `Accept: application/json` header.
- **Tokens are stored hashed:** the database keeps only SHA-256 of the secret part, so a leaked table gives no working tokens. They expire after **7 days** (`SANCTUM_EXPIRATION`, in minutes). Logout deletes only the current token; other devices stay logged in.
- **Passwords:** bcrypt via the model's `'hashed'` cast. At least 8 characters with letters and numbers, at most 72 (bcrypt's limit). Must be confirmed.
- **Emails** are trimmed and lowercased before validation, because PostgreSQL compares text case-sensitively.
- **Login errors** are identical for an unknown email and a wrong password.
- **Rate limits** (`AppServiceProvider::configureRateLimits`): login 5/min per email and 20/min per IP; register 10/min per IP. The counters are kept in the cache (the `cache` database table in production).

### 4.2c Security headers: built (final security check)
- **Website** (`frontend/vercel.json`, sent by Vercel on every page):
  - `Content-Security-Policy`: scripts, styles and fonts only from our own site; images and API calls only from our site and the API; `frame-ancestors 'none'`. Even if an XSS bug slipped in, a script from another site couldn't load, and data couldn't be sent anywhere else.
  - `X-Frame-Options: DENY` (the older browser version of `frame-ancestors`): no site can show ours in a frame (clickjacking).
  - `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, and a `Permissions-Policy` that turns off camera, microphone, location and payment APIs.
  - `style-src 'self'` works without `'unsafe-inline'`, because React sets `style={{…}}` through JavaScript (the CSSOM), which CSP allows; the CSS is built into files.
- **API** (`app/Http/Middleware/SecurityHeaders.php`, global): `nosniff`, `X-Frame-Options: DENY`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'`, `Referrer-Policy: no-referrer`. A header a controller already set is kept (the SVG covers have their own CSP).
- **Tested:** a local production build served with the same headers; every page, login, checkout, keys and the phone menu showed 0 CSP violations, and a page on another address could not frame the site.

### 4.3 Checkout and key delivery: built (Phase 5)
Code: `app/Services/CheckoutService.php`. Everything runs in **one database transaction**, so it's all-or-nothing.

1. **Repeated request?** If this user already has an order with this `idempotency_key`, return it (200). Nothing is charged again.
2. **Create the order first** (`pending`). This claims the idempotency key: a parallel duplicate request now waits on the unique index `(user_id, idempotency_key)`, fails when the first commits, and gets the first order back.
3. **For each cart line:**
   - load the offer and its price **from the database**;
   - inactive or missing offer → 409 `offer_unavailable`;
   - the price the buyer saw differs → 409 `price_changed` (the browser's price is only compared, never charged);
   - lock the keys with `SELECT … FOR UPDATE SKIP LOCKED LIMIT quantity`; too few keys → 409 `out_of_stock`.
4. **Charge** the database total through the `PaymentGateway` interface. The simulated gateway is bound in `AppServiceProvider`, and the outcome is chosen by the `payment_method` button. Declined → 402, rollback, keys stay available.
5. **Deliver:**
   - create the order items, with a snapshot of title, seller and price;
   - mark the locked keys `sold` with `order_item_id` and `sold_at`;
   - set the order to `paid` with the payment reference.
6. **After commit:** increase the product's `sold_count` and the seller's `sales_count`. These are statistics, kept outside the transaction so parallel checkouts don't wait on shared product rows.

**Verified with real parallel requests** (local server with 8 workers):
- 8 buyers racing for 3 keys: exactly 3 × 201 and 5 × 409, with 3 different keys;
- 5 identical requests at once: 1 × 201 and 4 × 200, 1 order, 1 key;
- a duplicate held open inside a transaction: all duplicates got the existing order;
- two `psql` sessions show `SKIP LOCKED` handing out the next key without waiting.

**Trade-off:** with a real payment provider you would not hold database locks while waiting for its answer. You would reserve keys → pay → confirm (for example with a webhook). The simulated payment is instant, so one transaction is fine here.

**Order access:** orders are always queried through `$request->user()->orders()`, so another user's order id gives 404. Key codes appear only in `GET /api/orders/{id}` and in the checkout answer.

## 5. Frontend: built (Phases 7–9)

- **Routes** (`src/router.tsx`, React Router 8):
  - `/`, `/store`, `/product/:slug`, `/cart`, `/login`, `/register`;
  - login required: `/checkout`, `/orders`, `/orders/:id`. They sit inside `RequireAuth` (`src/auth/RequireAuth.tsx`), which sends guests to `/login?redirect=/checkout` (like Django's `@login_required` with `?next=`). The API checks the token too; the guard only avoids showing a page that can't work;
  - 404 page and an error boundary page.
  - Every page renders inside `Layout` (header, page, footer).
- **State:**
  - Server data: TanStack Query (`src/api/queries.ts`). It caches by key, shares one request between components, retries once (helps while Render wakes up), and gives loading and error states.
  - **Cart** (`src/cart/`): React context + localStorage (`pikada.cart`). It stores **only offer ids and quantities**. Prices, titles and stock always come from `POST /api/cart/quote`, so an old price in the browser can never be charged. Limits match the API (20 offers × 5 keys). Other tabs follow changes through the `storage` event.
  - **Login** (`src/auth/`): React context + `{token, user}` in localStorage (`pikada.session`).
    - `client.ts` adds `Authorization: Bearer <token>` to every request.
    - Any **401** to a request that carried a token logs out (expired or revoked token).
    - On page load, the saved token is checked once with `GET /auth/me`. A network error keeps the session, because the server may only be waking up.
    - **Logout** clears the screen immediately and revokes the token in the background. It deletes every cached query under the key `account` (orders and key codes), so the next person on that browser can't see them.
    - Logging in or out in one tab is followed by the other tabs.
- **API layer:**
  - `src/api/client.ts`: one `fetch` wrapper. Its 70 s timeout survives a Render cold start, and `ApiError` carries `status`, `code` and `body`.
  - `src/api/types.ts`: TypeScript types that mirror the Laravel API Resources.
- **Styling:**
  - CSS Modules, one `.module.css` per component, so class names can't clash.
  - Design tokens in `src/styles/tokens.css`: colours measured from the screenshots, spacing, fonts, layers.
  - Montserrat is self-hosted through `@fontsource-variable/montserrat`, so no request goes to Google.
- **Layout components** (`src/components/layout/`):
  - `Header`: logo, search, cart, account;
  - `CategoryNav`: categories from `/api/catalog/filters`;
  - `SideMenu`: phone;
  - `Footer`: with the demo notice;
  - `BackendStatus`: a banner shown only while the server wakes up or is unreachable.
- **Search from anywhere** (`src/components/search/SearchBox.tsx`), in the header on tablet and desktop and in a full-screen overlay on phones:
  - debounced (250 ms) suggestions from `/api/search/suggest`, keeping the old results visible while new ones load;
  - Enter opens `/store?q=`;
  - keyboard: ↑/↓/Enter/Esc;
  - ARIA combobox roles.
- **Pages built in Phase 8:**
  - **Homepage** (`src/pages/HomePage.tsx`): block registry (see 4.1). The big banner rotates every 6 s, pauses on mouse hover or keyboard focus, and doesn't move for visitors with "reduce motion" on. Product rows scroll sideways with snap points; arrow buttons on desktop.
  - **Store** (`src/pages/StorePage.tsx`, `src/components/store/`):
    - **The URL is the single source of truth.** `useStoreParams` (`src/lib/useStoreParams.ts`) reads and writes the URL parameters, which have the same names as the API's (`q`, `category`, `platform=steam,xbox`, `region`, `min_price_cents`, `max_price_cents`, `in_stock`, `sort`, `page`). `useProducts` sends them unchanged to `GET /api/products`. A filtered page can be shared or bookmarked, and the Back button undoes a filter.
    - Every filter change resets to page 1 and doesn't scroll the page. Checkboxes apply immediately; the price applies with a button, so typing "15" doesn't search for "1" first. Prices are typed in euros and stored in the URL in cents.
    - Sort: "Best match" only appears while searching. Without a search term the default is "Most popular", the same rule as the backend.
    - Active filters are removable chips, with "Clear all".
    - While the next results load, the old ones stay visible but dimmed (`keepPreviousData`). Skeletons appear on the first load only.
    - Empty result → a message with a spelling hint and a clear button. An invalid URL (API 422) → "Reset filters".
    - Page numbers are real links (`?page=3`), so they work with "open in new tab".
    - Phone and tablet: the sidebar is replaced by a "Sort and filter (n)" button that opens a full-screen panel. Filters apply live there too, and the bottom button shows "Show N results". Phone cards are horizontal (cover on the left).
  - **Product page** (`src/pages/ProductPage.tsx`):
    - breadcrumbs, cover, full title, region label, platform, and the price with "From" when several sellers sell it;
    - **offer list** (`OfferList`): every seller's offer, cheapest first, with "Best price" on the first. Each offer shows the seller's rating and sales, stock ("Only N left" at 3 or fewer), and price;
    - "Add to cart" on every offer (built in Phase 9);
    - description and a details table (publisher, developer, release date, platform, region, category);
    - a sold-out message when no seller has keys, and the 404 page for an unknown product.
  - **Shared pieces:** `ProductCard`, `Price` (old price crossed out, green `-N%`), `RegionBadge`, `Breadcrumbs`, `Pagination`, `Skeleton`. Each page sets its browser-tab title with React 19's `<title>` tag.
- **Pages built in Phase 9:**
  - **Add to cart:** on every product card (the card's `cheapest_offer_id`) and on every offer of the product page. The button shows "✓ Added" for 2 seconds, and the header badge counts the keys.
    - HTML doesn't allow a button inside a link, so the card is an `<article>`. Its title link is stretched over the whole card with CSS (`.link::after { position: absolute; inset: 0 }`), and the button sits above it.
  - **Cart** (`/cart`): each line has cover, title, region, platform, "Sold by", a −/+ quantity stepper (up to the stock or 5), price, and remove.
    - Problems from the quote appear on the line: "Only 2 left" with a "Change to 2" button, sold out, or no longer available. "Proceed to checkout" stays disabled until every line can be bought.
    - The summary box shows the key count and the total.
  - **Checkout** (`/checkout`, login required): the order lines plus a payment box with **"Pay €X"** (`simulated_success`) and **"Simulate a declined payment"** (`simulated_decline`).
    - **Idempotency key:** `crypto.randomUUID()`, one per purchase attempt. If the outcome is unknown (timeout, network error, 5xx), the next click sends the **same** key, so a payment that went through is returned instead of charged again. A clear answer (402 declined, 409 cart changed) creates a new key, because the next click is a new attempt.
    - **402** → "Payment declined. Nothing was charged." **409** → the fresh cart from the error answer replaces the shown prices and stock immediately ("Your cart changed"). **429** → "Wait a minute."
    - **Success** → the order (with keys) goes straight into the cache, the cart is emptied, product data is marked outdated (stock changed), and the page moves to `/orders/{id}` with `replace`, so Back doesn't return to an empty checkout.
  - **Orders** (`/orders`): newest first, 10 per page; number, status, product names, date, key count, total. **Order** (`/orders/:id`): a "Payment successful" banner right after paying, date, simulated payment reference, and each item with its **keys** and a Copy button. Someone else's order → the 404 page.
  - **Login / Register:** server-side validation messages under each field (422), "Too many attempts" for 429. After logging in, the user returns to `?redirect=`, but only to a path inside this site (`safeRedirect` refuses `//evil.com`). The login page shows the demo account with a "Fill in" button.
  - **Header:** a cart badge; logged in, "Log in | Register" becomes the user's name (→ My orders) and "Log out". The phone menu and the footer follow the same rules.
- **Responsive breakpoints:** phone < 768 px, tablet 768–1023 px, desktop ≥ 1024 px.
  - **Phone:** one-row sticky header with ☰, logo, 🔍, 🛒, 👤; side menu; search overlay.
  - **Tablet and desktop:** search bar plus a category bar. The header scrolls away with the page.
- **Accessibility** (Phase 7 basics, Phase 10 audit and fixes):
  - icon buttons have labels; a "Skip to content" link; visible focus outlines; reduced-motion support;
  - **panels** (side menu, phone search, filter panel) are dialogs: focus moves in when they open, Tab and Shift+Tab stay inside (`useOverlay` focus trap), Escape closes them, and focus returns to the button that opened them;
  - **page changes** move focus to `<main>`, so screen readers announce the new page (a single-page app doesn't do this by itself);
  - **banner:** a pause button, because content that moves by itself must be stoppable (WCAG 2.2.2); dots are 24 × 24 px touch targets (WCAG 2.5.8);
  - **contrast:** every text colour passes WCAG AA (4.5:1). The faint text colour was lightened from `#9d8fc0` (3.58:1 on the page background) to `#b3a7d4` (4.73:1);
  - headings go h1 → h2 → h3 (the store list has a visually hidden "Products" h2); the cart's duplicate cover link is hidden from Tab and screen readers;
  - live regions announce "Added to cart" and quantity changes; form errors are linked to their fields (`aria-describedby`, `aria-invalid`).
- **Checked in a real browser:** headless Chrome at 1440 / 820 / 390 px, plus scripted typing and clicking through the Chrome DevTools Protocol:
  - Phase 7: suggestions, keyboard navigation, no-match message, side menu, overlay;
  - Phase 8: all homepage blocks load; ticking a filter updates the URL and the list; the "Results found" count for 6 filter combinations matches the API exactly; price filter, page 2, empty result, invalid URL (422), the typo search "hollw crwn", the phone filter panel, product page, unknown product (404);
  - Phase 9, the whole purchase flow:
    - add from a card and from the product page; the cart with +/−;
    - a guest at checkout → login (wrong password, then the demo account) → back to checkout;
    - a declined payment (cart kept);
    - a price changed in the database between seeing and paying (409, new total shown);
    - a successful payment (order page with 4 keys, cart emptied, Back goes to the cart);
    - the order list, an unknown order (404), logout, a guest opening an order URL (sent to login), an invalid saved token (logged out), and registration errors, then success;
  - the browser console showed no errors, warnings or failed requests (only the HTTP errors the test caused on purpose);
  - Phase 10 audit:
    - **layout:** 14 pages at 320, 390, 820 and 1440 px, with nothing wider than the screen;
    - **axe-core 4.14:** the same 14 pages at 390 and 1440 px, plus the side menu, phone search, desktop search suggestions and the filter panel. **0 violations** after the fixes (3 found before: heading order, contrast, a link without a name);
    - **keyboard:** focus stays inside each panel for 25–40 Tabs, Escape returns focus to the opener, the skip link works, and the banner's pause button stops the rotation;
    - **header:** button widths measured at 320, 340, 360, 375 and 390 px, with no overlap.

### Design reference (from eneba.com screenshots)
- **Colours (measured from screenshot pixels):**
  - page `#4618ac`;
  - category bar `#341282` (token `#351183`);
  - panels `#2c0e6c`;
  - cart cards `#2f0f73`;
  - product cards `#1f0a4d`;
  - inputs `#230b56`;
  - yellow buttons `#fad318`;
  - discount/savings green `#84e916`;
  - region label teal `#23c299`;
  - muted text `#c1b7d5`.
- **Phone product card:** cover on the left; title (2 lines max), region label, crossed-out old price + discount %, large current price, outlined "add to cart" button.
- **Cart:** item card with "Sold by <seller>", quantity −/+, price, delete; summary card with the item count and a big total; full-width yellow CTA.
- **Search overlay (phone):** back arrow, input, close ✕, then a list of suggestions.
- **Side menu (phone):** logo + ✕, category links, divider.
