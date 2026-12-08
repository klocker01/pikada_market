# Project status

> Living document: where the project stands right now. Updated after every phase. Outdated information is **removed**, not kept.
> **Last updated:** 2026-12-08 (Phase 2)

## Current state

- **Live:** frontend https://pikada-market.vercel.app, backend https://pikada-market-api.onrender.com/api/health (database OK).
- **Phase 2 done:**
  - all database tables (catalog, sellers/offers, encrypted keys, orders, homepage);
  - Eloquent models with relations, and factories for tests;
  - a fictional demo catalog (125 products, 431 offers, 2,693 keys), seeded automatically on server start;
  - generated SVG product covers.
  - 11 tests pass.
- **Action needed:** `FRONTEND_URL` on Render holds the Vercel dashboard link instead of `https://pikada-market.vercel.app`, so the browser blocks API calls (CORS) until it's fixed.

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
| 3 | Catalog & search API (+ tests) | ⬜ |
| 4 | Auth API (+ tests) | ⬜ |
| 5 | Checkout, keys, orders API (+ tests) | ⬜ |
| 6 | Homepage block endpoints | ⬜ |
| 7 | Frontend design system + layout (header, nav, footer, demo bar, phone menu, search overlay) | ⬜ |
| 8 | Frontend: homepage, store, product page | ⬜ |
| 9 | Frontend: cart, login/register, checkout, orders | ⬜ |
| 10 | Responsive/accessibility polish, final docs | ⬜ |
| 11 | Optional if time is left: GitHub Actions CI, extras | ⬜ |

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
| 2026-12-08 | Commits use author `klocker01` with the GitHub no-reply email (set for this repo only); the first 4 local commits were rewritten before the first push | Keeps the owner's real email out of the public history |

## Mistakes & fixes

| Date | Mistake | Fix |
|---|---|---|
| 2026-12-08 | The log export removed full email addresses, but the part before "@" still showed up inside a shell command in the logs. Caught before pushing. | The script now reads the owner's email from `git config` at runtime and removes both the full address and the part before "@". The commit was amended before any push. |
| 2026-12-08 | After this repo got its own git email, the export script would have read only that address and stopped hiding the owner's real email. | The script now reads the email from every git config level (system, global, repo) and skips GitHub no-reply addresses. |
| 2026-12-08 | Product covers: long names overflowed the picture (font too big). Found by rendering sample covers in headless Chrome. | The font size now adapts to the longest line, so the text always fits. |
| 2026-12-08 | The seeder would have crashed on Render, because Faker was a dev-only package and the Docker image installs without dev packages. Caught before deploy. | Faker moved to production dependencies; a production-style install (`composer install --no-dev`) + seed was tested locally. |
| 2026-12-08 | First Render deploy failed: `connection to 127.0.0.1:5432 … database "laravel"`. `DB_URL` was not set on Render, so Laravel used its built-in defaults. | Set `DB_URL` (exact name) in Render → Environment. `start.sh` now stops with a clear "DB_URL is not set" message instead of the confusing connection error. |

## Known issues / risks

- **Render's free server sleeps** after 15 min without visitors, and the first request then takes about 1 minute. The frontend shows a "waking up" message (built). A keep-alive pinger is optional.
- **The Docker image can't be built locally** (Docker isn't installed), so the first real build happens on Render. If it fails, Render's build log shows why.

## Ideas waiting for a decision

- "Trending searches" list in the search overlay (Eneba has it). Could come from a backend endpoint.
- A ready-made **demo account** for reviewers (e.g. shown on the login page), so they can test checkout without registering.

## Deployment

| Part | URL |
|---|---|
| Frontend (Vercel) | https://pikada-market.vercel.app ✅ live |
| Backend (Render) | https://pikada-market-api.onrender.com ✅ live |
| Database (Neon) | ✅ live (region Frankfurt) |
