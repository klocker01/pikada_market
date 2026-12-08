# Project status

> Living document: where the project stands right now. Updated after every phase. Outdated information is **removed**, not kept.
> **Last updated:** 2026-12-08 (Phase 0)

## Current state

Phase 0 (setup) is done: repository, documentation and log export script. The local tools are installed (PHP Postgres driver, Composer, PostgreSQL 18, local databases `pikada_market` and `pikada_market_test`). Next: Phase 1 (skeletons + first deploy).

## Timeline

- **Hard deadline:** Monday 2026-12-14
- **Target:** Friday 2026-12-11
- **Deploy early:** the live site goes up from the first endpoints, and every phase after that is deployed.

## Phases

| # | Phase | Status |
|---|---|---|
| 0 | Setup: repo, docs, log export, local tools | ✅ done |
| 1 | Skeletons + **first deploy**: Laravel `/api/health`, React page showing backend status, Dockerfile, Render + Neon + Vercel | ⬜ |
| 2 | Database schema + fictive seed data | ⬜ |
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

## Mistakes & fixes

| Date | Mistake | Fix |
|---|---|---|
| 2026-12-08 | The log export removed full email addresses, but the part before "@" still showed up inside a shell command in the logs. Caught before pushing. | The script now reads the owner's email from `git config` at runtime and removes both the full address and the part before "@". The commit was amended before any push. |

## Known issues / risks

- **Render's free server sleeps** after 15 min without visitors, and the first request then takes about 1 minute. Plan: the frontend shows "waking up the server". A keep-alive pinger is optional.
- **Git author identity:** `user.name` is not set, so commits use the computer username `pikada`. Commits also contain the email from the git config, which becomes public when pushed. Waiting for the user's decision before the first push.

## Ideas waiting for a decision

- "Trending searches" list in the search overlay (Eneba has it). Could come from a backend endpoint.

## Deployment

| Part | URL |
|---|---|
| Frontend (Vercel) | _not deployed yet_ |
| Backend (Render) | _not deployed yet_ |
| Database (Neon) | _not created yet_ |
