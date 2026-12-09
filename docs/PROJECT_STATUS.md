# Project status

> Living document: where the project stands right now. Updated after every phase. Outdated information is **removed**, not kept.
> **Last updated:** 2026-12-09 (Phase 11)

## Current state

- **Live:** frontend https://pikada-market.vercel.app, backend https://pikada-market-api.onrender.com/api/health.
- **The backend API is complete** (Phases 1–6), with 108 tests.
- **Every required feature works end to end (Phases 7–9):**
  - responsive layout with our own logo, Eneba-like colours, and the demo notice in the footer;
  - search with typo-tolerant suggestions on every page;
  - **homepage built from the backend blocks** (banners, categories, product rows);
  - **store** with filters (category, platform, region, price, in stock), sorting, search results, chips and pages; all of it lives in the URL;
  - **product page** with every seller's offer;
  - **cart → login → simulated payment → keys on the order page**, plus registration and order history;
  - checked at 320–1440 px, with a keyboard, and with axe-core (0 accessibility problems).
- **CI:** GitHub Actions runs the 108 backend tests, code style, lint and the frontend build on every push (green on the first run).
- **README** has a live link, a 2-minute tour, screenshots and a "How I used AI" section.
- **Live purchase tested** on 2026-12-09 in headless Chrome on the real site: register → cheapest product → Pay → order #5 shows the decrypted key; the order returns 401 without login and 404 to another user; 0 console errors. (The owner also bought successfully by hand.)
- **Security check** on 2026-12-09. Nothing exploitable found:
  - IDOR: other users' orders return 404 (test + live probe of ids 1–12);
  - XSS: HTML in the user name, the search term, the URL and the search box is shown as text, with 0 pop-ups (headless Chrome);
  - SQL injection: placeholders only; injection text returns 0 results or 422, and Render's Cloudflare also blocks it with 403;
  - open redirect after login: blocked; mass assignment at registration: blocked; fake or logged-out tokens: 401;
  - no debug output on live; CORS allows only the frontend; `composer audit` and `npm audit` report 0 vulnerabilities.
  - The one gap it found, missing security headers, is fixed: a strict CSP and anti-framing headers on the website, and security headers on the API (see the decisions).
- **Keep-alive:** cron-job.org calls `/api/ping` every 10 minutes (set up by the owner), so the free Render server doesn't sleep. `/api/ping` never touches the database, so Neon still sleeps when idle.
- Demo account `demo@pikada.test` / `demo12345`.

## Timeline

- **Hard deadline:** Monday 2026-12-14
- **Target:** Friday 2026-12-11
- **Deploy early:** the live site goes up from the first endpoints, and every phase after that is deployed.

## Phases

| # | Phase | Status |
|---|---|---|
| 0 | Setup: repo, docs, log export, local tools | ✅ done |
| 1 | Skeletons + **first deploy**: Laravel `/api/health`, React page showing backend status, Dockerfile, Render + Neon + Vercel | ✅ done |
| 2 | Database schema + fictive seed data | ✅ done |
| 3 | Catalog & search API (+ tests) | ✅ done |
| 4 | Auth API (+ tests) | ✅ done |
| 5 | Checkout, keys, orders API (+ tests) | ✅ done |
| 6 | Homepage block endpoints | ✅ done |
| 7 | Frontend design system + layout (header, nav, footer, demo bar, phone menu, search overlay) | ✅ done |
| 8 | Frontend: homepage, store, product page | ✅ done |
| 9 | Frontend: cart, login/register, checkout, orders | ✅ done |
| 10 | Responsive/accessibility polish, final docs | ✅ done |
| 11 | Optional: GitHub Actions CI, README screenshots | ✅ done |

## Decisions

| Date | Decision | Why |
|---|---|---|
| 2026-12-08 | Name **Pikada Market**, own simple logo; demo notice in a top bar, the footer and the README | Assessment rule: no Eneba name or logo |
| 2026-12-08 | Hosting: Vercel (frontend), Render with Docker (backend), **Neon** (database) | Render's free Postgres expires after 30 days; Neon's doesn't |
| 2026-12-08 | Login with Sanctum **Bearer tokens** stored in localStorage | Cookies don't work across `vercel.app` ↔ `onrender.com`. Trade-off: a token in localStorage can be read by an XSS attack |
| 2026-12-08 | Money as integer cents | No floating-point rounding errors |
| 2026-12-08 | Search with PostgreSQL `pg_trgm` | Handles typos with no extra service to host |
| 2026-12-08 | Simulated payment (success/decline buttons, no card fields) behind a `PaymentGateway` interface | No real money allowed; no risk of real card numbers being typed in |
| 2026-12-08 | Cart in localStorage; checkout requires login | Simple; guests can still fill a cart |
| 2026-12-08 | Fictional games, sellers and publishers; real platform names as text only (no logos); generated covers | Avoid trademarks and copyrighted art |
| 2026-12-08 | CSS Modules + CSS variables (no Tailwind) | Plain CSS is easier to read and explain |
| 2026-12-08 | Out of scope: wishlist, reviews, emails, language/currency switcher, cashback, admin panel | Time limit; buttons that don't work would look broken |
| 2026-12-08 | AI conversation logs exported to Markdown with private data removed | Transparency for the assessment; the repo is public |
| 2026-12-08 | Laravel 13 (latest), PHP 8.5, Pest 4 for tests; tests use a real Postgres test DB | Latest stable versions; SQLite can't test `pg_trgm` or row locks |
| 2026-12-08 | Did not install "Laravel Boost" (suggested by `CLAUDE.md`/`AGENTS.md` that the Laravel installer generated); removed those files and the Blade/Vite asset scaffolding | Not requested; the backend is API-only, so less clutter for reviewers |
| 2026-12-08 | Docker image `php:8.5-apache`, max 10 Apache workers; migrations run when the container starts | Official image, easy to explain; the free instance has 512 MB RAM; Render's free plan has no pre-deploy step |
| 2026-12-08 | The default Laravel `/up` route was removed; `/api/health` also checks the database | One health endpoint that proves the full chain works |
| 2026-12-08 | Products have both `name` (base name, for the cover) and `title` (full listing title "X Steam Key GLOBAL", for search and lists) | Eneba-style titles without repeating the platform/region on the cover |
| 2026-12-08 | Demo data comes from a fixed-seed seeder and is seeded on server start (idempotent, one transaction) | Render's free plan has no shell or one-off jobs; a fixed seed gives the same data everywhere |
| 2026-12-08 | `fakerphp/faker` moved from dev to production dependencies | The production server runs the seeder, which uses Faker; Docker installs without dev packages |
| 2026-12-08 | Product covers are generated as SVG by `GET /api/covers/{slug}.svg` (no image files) | No copyrighted art, no files to store; strict CSP header so the SVG can't run scripts |
| 2026-12-08 | Sessions default to the `array` driver (no stored sessions); app name defaults to "Pikada Market" | The API is stateless (Bearer tokens), so no DB write on every request; fewer Render variables needed |
| 2026-12-09 | Colours measured from the pixels of the owner's Eneba screenshots, kept as CSS variables in `tokens.css` | Close to the Eneba look; one place to change it |
| 2026-12-09 | Font: Montserrat, self-hosted (`@fontsource-variable/montserrat`) | The closest free match to Eneba's geometric font; self-hosting sends no visitor data to Google |
| 2026-12-09 | React Router 8 (current version; `RouterProvider` comes from `react-router/dom`) and TanStack Query 5 | Routing and server-data caching as planned; checked the v8 changelog before using it |
| 2026-12-09 | Own icons as inline SVG components; own logo (yellow tile with a key) | No icon library to download; the logo is clearly different from Eneba's |
| 2026-12-09 | Breakpoints 768 / 1024 px; phone header is sticky, desktop header scrolls away | Phone users always reach search and cart; on desktop the tall header would waste space |
| 2026-12-09 | Search box: 250 ms debounce, ≥ 2 characters, keeps the previous results while loading, ARIA combobox | Fewer API calls, no flicker, usable with a keyboard and a screen reader |
| 2026-12-09 | API timeout 70 s and one automatic retry | Survives a Render cold start (about 1 minute) instead of failing |
| 2026-12-09 | Homepage = `GET /api/home` (layout from `home_sections`) plus one provider class per block at `GET /api/home/blocks/{key}`; section `settings` become the block URL's query string | Nothing hardcoded in the frontend; blocks load independently; one source class can feed several rows (e.g. `category` for any category) |
| 2026-12-09 | Homepage product rows show only in-stock products and link to the matching store page (`view_all_url`) | A homepage card should always be buyable; "View all" continues in the store |
| 2026-12-09 | `shop:restock` on every server start: active offers that buyers emptied (< 2 keys, at least one sold) are refilled to 10. Seeded sold-out offers (never had keys) are kept sold out | The demo shop never runs empty, but the "sold out" display stays visible |
| 2026-12-09 | Checkout = one transaction: order created first (claims the idempotency key), keys locked with `FOR UPDATE SKIP LOCKED`, payment, delivery | All-or-nothing; no key is sold twice; a double click never charges twice. Verified with real parallel requests |
| 2026-12-09 | The browser sends the price it saw, but the server only compares it (409 `price_changed`) and charges database prices | Buyers never pay a price they didn't see, and nobody can set their own price |
| 2026-12-09 | Errors: 409 (stock, price, offer) with the fresh cart, 402 for a declined payment | The frontend can show exactly what changed without another request |
| 2026-12-09 | Payments behind a `PaymentGateway` interface; the simulated gateway's outcome is picked by the buyer (`simulated_success` / `simulated_decline`) | Like Stripe test cards; a real provider would only change one binding |
| 2026-12-09 | Another user's order → 404, not 403; key codes only on the order page and in the checkout answer | Doesn't confirm that the order exists; keys are exposed as rarely as possible |
| 2026-12-09 | Cart limits 20 lines × 5 keys; checkout 10 per minute per user | Limits how fast one account can empty the stock |
| 2026-12-09 | Sales counters (`sold_count`, `sales_count`) updated after the transaction | Statistics, not money; keeps parallel checkouts from waiting on the same product rows |
| 2026-12-09 | Expired login tokens deleted on every server start (`sanctum:prune-expired` in `start.sh`, non-fatal) | Render's free plan has no scheduled jobs |
| 2026-12-09 | Login tokens expire after 7 days; logout revokes only the current device's token | A stolen token stops working by itself; logging out on one device doesn't log out the others |
| 2026-12-09 | Login rate limit: 5/min per email plus 20/min per IP; registration 10/min per IP | Per-email limits protect one account even if the attacker switches IPs; the per-IP limit slows down trying many accounts |
| 2026-12-09 | Same error for unknown email and wrong password; emails stored lowercase | The login form doesn't reveal who has an account; "Jane@x.com" and "jane@x.com" can't become two accounts |
| 2026-12-09 | Password rule: 8–72 characters, letters and numbers, confirmed | Simple but not trivial; 72 is bcrypt's maximum input length |
| 2026-12-09 | Store queries in a custom query builder (`ProductBuilder`), like a Django custom QuerySet | One readable place for search, filters, sorting and prices; controllers stay short |
| 2026-12-09 | Search matches every word separately; typo matching uses pg_trgm **strict** word similarity ≥ 0.25 | Measured: whole-phrase matching let "steam" match everything; non-strict similarity couldn't tell "star"→Steam (false) from "crwn"→Crown (typo) |
| 2026-12-09 | Prices in the API and in query parameters are in cents (`min_price_cents`) | One unit everywhere; the frontend converts for display |
| 2026-12-09 | Product page shows only active offers with stock; never key codes | Buyers can only choose deliverable offers; keys are secret until purchase |
| 2026-12-09 | Laravel strict mode outside production | Catches N+1 queries, missing attributes and mass-assignment mistakes in tests |
| 2026-12-09 | Public demo account `demo@pikada.test` / `demo12345` (requested by the owner), created by an idempotent seeder | Reviewers can test checkout without registering |
| 2026-12-09 | Store filters, sort, search and page live in the URL, with the same parameter names as the API | Shareable links, a working Back button, and the URL can be passed straight to the API |
| 2026-12-09 | Checkbox and radio filters apply immediately; the price range applies with a button | Instant feedback, but no search for "1" while typing "15" |
| 2026-12-09 | Homepage: a `type` → component map; each block loads and fails on its own; unknown types skipped; empty product rows hidden; a failed category strip is hidden without an error (the category bar has the same links) | The backend controls the page; one broken block doesn't break the rest |
| 2026-12-09 | Banner rotates every 6 s, pauses on mouse hover or keyboard focus, and stays still for "reduce motion" users | Moving content must be stoppable (accessibility) |
| 2026-12-09 | While new store results load, the old ones stay visible but dimmed; skeletons only on the first load | No flashing empty grid on every filter click |
| 2026-12-09 | Phone store: a "Sort and filter (n)" full-screen panel instead of the sidebar, plus horizontal product cards | Matches the Eneba phone layout; the sidebar doesn't fit on a phone |
| 2026-12-09 | Page numbers are real links (`?page=N`), not buttons | Each page has its own URL and can be opened in a new tab |
| 2026-12-09 | Product page "Add to cart" buttons shown but disabled until Phase 9 | The layout is final now; a button that does nothing would look broken |
| 2026-12-09 | "Add to cart" on product cards (owner's decision, like Eneba's phone cards). The card API now sends `cheapest_offer_id`; same price → lower id, and the product page uses the same order | One click from any list; the card's offer is always the product page's "Best price" offer |
| 2026-12-09 | Cards are an `<article>` with a stretched title link instead of one big link | A button inside a link is invalid HTML and breaks keyboard and screen-reader use |
| 2026-12-09 | The browser cart stores only offer ids and quantities; the cart and checkout pages ask `/api/cart/quote` every time | Prices and stock change; the server is the only source of truth |
| 2026-12-09 | Any 401 to a request with a token logs out; the saved token is checked once on page load | Expired (7 days) or revoked tokens can't leave a "logged in" screen that fails |
| 2026-12-09 | Logout clears the screen first, then revokes the token in the background, and deletes all cached account data (orders, keys) | Instant logout even while Render wakes up; key codes don't stay in memory for the next person |
| 2026-12-09 | Idempotency key rule: same key after an unknown outcome (timeout, network error, 5xx), new key after a clear answer (402, 409) | A retry can never pay twice, and a new attempt is never mistaken for the old one |
| 2026-12-09 | After a 409 the checkout shows the fresh cart from the error answer at once | The buyer sees what changed without another request, and pays the new price only by clicking again |
| 2026-12-09 | Login redirects back only to paths inside the site (`safeRedirect`) | Prevents an open redirect (`/login?redirect=//evil.com`) |
| 2026-12-09 | Login page shows the demo account with a "Fill in" button | Reviewers can test checkout in two clicks |
| 2026-12-09 | No "trending searches" list in the search overlay (owner's decision) | Not required by the assessment; the typo-tolerant suggestions cover search |
| 2026-12-09 | Faint text colour `#9d8fc0` → `#b3a7d4` | The measured Eneba colour had 3.58:1 contrast on our page background; WCAG AA needs 4.5:1 |
| 2026-12-09 | Header on phones narrower than 375 px: smaller icon buttons; below 350 px only the logo tile | The buttons were squeezed at 320 px; the logo link keeps its name for screen readers |
| 2026-12-09 | Panels trap focus and return it to their opener; page changes focus `<main>` | Standard dialog behaviour (WAI-ARIA); screen readers otherwise don't notice a page change in a single-page app |
| 2026-12-09 | Pause button on the rotating banner; 24 px dot targets | WCAG 2.2.2 (moving content must be stoppable) and 2.5.8 (minimum touch target) |
| 2026-12-09 | Accessibility checked with axe-core run in headless Chrome (installed outside the project, not a dependency) | An objective, repeatable check without adding packages to the app |
| 2026-12-09 | CI on GitHub Actions: backend (PHP 8.5, PostgreSQL 18 service, Pint + Pest) and frontend (Node 22, oxlint, tsc + Vite build) | Every push is tested on a clean machine, the same versions as local; a badge shows the result. It doesn't block Vercel/Render deploys (warning light, not a gate) |
| 2026-12-09 | README screenshots: 6 WebP images (≈370 KB in total) taken with headless Chrome from the local demo data | Reviewers see the result without waiting for the free server to wake up; WebP keeps the repo small |
| 2026-12-09 | Keep the Render server awake with a cron job on cron-job.org (every 10 min, set up by the owner) calling a new **`GET /api/ping`** that never touches the database; Render's health check path changed from `/api/health` to `/api/ping` | Reviewers don't wait a minute. Render's health check runs every few seconds while awake. With the database query in `/api/health`, Neon would stay awake 24/7 (≈186 CU-hours/month at 0.25 CU vs. 100 free) and be suspended mid-month. A test proves `/api/ping` runs no query |
| 2026-12-09 | Security headers: strict CSP (`default-src 'self'`, no `'unsafe-inline'`, `frame-ancestors 'none'`), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` on the website (`frontend/vercel.json`); `nosniff`, `X-Frame-Options`, `default-src 'none'` CSP and `no-referrer` on the API (global middleware) | The security check found that another site could frame ours (clickjacking), and that nothing would limit an XSS bug. The CSP was tested on a local production build with the same headers: 0 violations on every page, and framing was blocked |
| 2026-12-08 | Commits use author `klocker01` with the GitHub no-reply email (set for this repo only); the first 4 local commits were rewritten before the first push | Keeps the owner's real email out of the public history |

## Mistakes & fixes

| Date | Mistake | Fix |
|---|---|---|
| 2026-12-08 | The log export removed full email addresses, but the part before "@" still showed up inside a shell command in the logs. Caught before pushing. | The script now reads the owner's email from `git config` at runtime and removes both the full address and the part before "@". The commit was amended before any push. |
| 2026-12-08 | After this repo got its own git email, the export script would have read only that address and stopped hiding the owner's real email. | The script now reads the email from every git config level (system, global, repo) and skips GitHub no-reply addresses. |
| 2026-12-09 | Race tests against my local database left test users, products and orders in it. | Rebuilt the local database from the seeder (`migrate:fresh --seed`; the data is deterministic). The automated tests use a separate test database and clean up by themselves. |
| 2026-12-09 | A request to a protected route without an `Accept: application/json` header crashed with 500 "Route [login] not defined": Laravel tried to redirect the guest to a web login page that this API doesn't have. Found by probing before writing the auth code. | `redirectGuestsTo(fn () => null)` in `bootstrap/app.php`: guests always get JSON 401. A test covers it. |
| 2026-12-09 | Search: the first version (whole phrase, threshold 0.4) returned 48 results for "starfall steam" and 57 for "star", because "star"/"steam" share their start. Caught by manual testing on real data and by a failing test. | Matching per word with strict word similarity ≥ 0.25, a threshold chosen from measured scores ("star" now 12 results). Tests guard against false matches. |
| 2026-12-08 | Product covers: long names overflowed the picture (font too big). Found by rendering sample covers in headless Chrome. | The font size now adapts to the longest line, so the text always fits. |
| 2026-12-08 | The seeder would have crashed on Render, because Faker was a dev-only package and the Docker image installs without dev packages. Caught before deploy. | Faker moved to production dependencies; a production-style install (`composer install --no-dev`) + seed was tested locally. |
| 2026-12-09 | The phase table still showed Phases 6 and 7 as not done after they were finished. | Fixed in Phase 8. The table is now checked at every doc update. |
| 2026-12-09 | Store: with `sort=relevance` in the URL but no search term, the sort menu showed the wrong option; and the phone button "Sort and filter (n)" didn't count a filter with only a maximum price. Found while reviewing the code before the commit. | The frontend now uses the backend's rule (no search term → "Most popular"); the counter counts the price range once if either limit is set. Both were rechecked in the browser. |
| 2026-12-09 | The footer still showed "Log in" to a logged-in user. Found in the Phase 9 screenshots. | The footer reads the login state like the header. |
| 2026-12-09 | At 320 px the phone header squeezed the ☰ menu button to a dot (header built in Phase 7 and only checked at 390 px). The automatic "wider than the screen" check didn't catch it, because nothing stuck out: the button shrank instead. Found in the 320 px screenshots. | Header buttons can't shrink (`flex-shrink: 0`), are smaller below 375 px, and the logo word hides below 350 px. Button widths are now measured at 5 widths. |
| 2026-12-09 | The faint text colour, measured from the Eneba screenshots, failed contrast on our page background (3.58:1); the cart's cover link had no accessible name; the store skipped from h1 to h3. Found by the axe-core audit. | Colour lightened to 4.73:1, duplicate link hidden from Tab and screen readers, a hidden "Products" h2. axe now reports 0 violations. |
| 2026-12-09 | My first keyboard test reported that focus left the menu on every Tab. The test was wrong, not the app: it pressed Enter without the key's text, so the menu never opened. Noticed because the result didn't match "focus on: Open menu". | The test now sends a real Enter key. All three panels pass. Lesson: check that a test really reached the state it claims to test. |
| 2026-12-09 | While looking for old sessions, a folder listing printed the names of all the owner's Claude projects into the conversation, so the next log export would have published them. Caught before pushing. | The export script now reads the project folder names at runtime and replaces them with `[other project]`, so the names never appear in the script itself. A check confirmed that 0 names are left and that this project's own name is untouched. |
| 2026-12-08 | First Render deploy failed: `connection to 127.0.0.1:5432 … database "laravel"`. `DB_URL` was not set on Render, so Laravel used its built-in defaults. | Set `DB_URL` (exact name) in Render → Environment. `start.sh` now stops with a clear "DB_URL is not set" message instead of the confusing connection error. |

## Known issues / risks

- **The cart belongs to the browser, not the account:** it stays after logout and isn't shared between devices. A server-side cart would need a new table and merge rules.
- **Checkout needs HTTPS or localhost:** `crypto.randomUUID()` (the idempotency key) only exists on secure pages. Vercel is HTTPS; opening the dev server through a LAN IP over plain HTTP would fail.
- **Public demo account:** anyone can log in with it and see its orders (fake keys only).
- **The live database has test data:** the live purchase test left the account `qa-…@pikada.test` ("QA Test Buyer") with order #5 (one €4.29 key). Harmless; `shop:restock` refills stock.
- **Stock between restarts:** checkouts are limited (10 per minute per user, 100 keys per order), and `shop:restock` refills emptied offers on every server start. A heavy buyer could still empty an offer until the next restart.
- **Registration reveals whether an email is registered** ("email already taken"). Almost every site does this; hiding it would need email verification. For the same reason we don't equalize login response *timing* (unknown emails skip the password hash check, so they answer slightly faster).
- **No automated frontend tests in the repository.** Every page was checked with scripted headless-Chrome runs (purchase flow, keyboard, axe-core, 4 widths; see ARCHITECTURE section 5), but those scripts aren't part of the repo. Vitest + Testing Library or Playwright tests could be added.
- **Accessibility was checked with tools and keyboard scripts, not with a real screen reader** (NVDA, VoiceOver). axe-core finds about half of all WCAG problems; a manual screen-reader pass would find more.
- **Render's free server would sleep** after 15 min without visitors. The cron job prevents that. If the cron job stops (or Render restarts), the first request takes about 1 minute, and the frontend shows a "waking up" message.
- **Render's 750 free hours a month** cover exactly one always-awake service (744 hours in a 31-day month). Any other free Render service in the same workspace would share the hours, and when they run out Render suspends all free services until the next month.
- **The website's CSP names the API address** (`https://pikada-market-api.onrender.com`). If the backend moves, `VITE_API_URL` on Vercel and `frontend/vercel.json` must change together, or the site can't reach the API.
- **The first database query after 5 idle minutes is slightly slower** (Neon wakes its compute, usually under a second).
- **The Docker image can't be built locally** (Docker isn't installed), so the first real build happens on Render. If it fails, Render's build log shows why.

## Ideas waiting for a decision

- None right now.


## Deployment

| Part | URL |
|---|---|
| Frontend (Vercel) | https://pikada-market.vercel.app ✅ live |
| Backend (Render) | https://pikada-market-api.onrender.com ✅ live |
| Database (Neon) | ✅ live (region Frankfurt) |
