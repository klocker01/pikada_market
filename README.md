# Pikada Market

[![CI](https://github.com/klocker01/pikada_market/actions/workflows/ci.yml/badge.svg)](https://github.com/klocker01/pikada_market/actions/workflows/ci.yml)

> ⚠️ **Demo project for the Eneba internship assessment.**
> Not affiliated with Eneba. No real payments. All games, sellers and keys are fictional.

Pikada Market is a marketplace for digital game keys, styled like eneba.com. Visitors browse a catalog, compare offers from different sellers, buy with a simulated payment and receive a (fake) digital key.

**Live demo:** https://pikada-market.vercel.app (API health check: https://pikada-market-api.onrender.com/api/health). The free API server would fall asleep after 15 minutes without visitors, so a cron job (cron-job.org) calls `/api/ping` every 10 minutes to keep it awake. If it was asleep anyway, the first page load can take up to a minute, and the site shows a "waking up" message meanwhile.

**Status:** all required features are built, tested and deployed. See [docs/PROJECT_STATUS.md](docs/PROJECT_STATUS.md) for details, decisions and known issues.

![Homepage: banners, categories and product rows, all loaded from backend blocks](docs/screenshots/home.webp)

---

## Features

| Part | What it does |
|---|---|
| **Store** | Catalog of all products, with filters (category, platform, region, price, in stock), sorting, paging and search. Filters are kept in the URL. |
| **Homepage** | Built from blocks (banners, best sellers, deals…). The backend decides which blocks are shown and in what order, and each block loads from its own endpoint. Nothing is hardcoded in the frontend. |
| **Search** | Search bar on every page, with suggestions while typing. Handles typos and partial names using PostgreSQL `pg_trgm`. |
| **Product page** | Product details and offers from several sellers, sorted by price, with the cheapest offer highlighted. |
| **Checkout** | Cart → simulated payment → the buyer receives the digital key(s). Safe against double clicks and two people buying the last key at the same moment. |
| **Authentication** | Register, log in, log out. Checkout and order history need login. |
| **Styling** | Eneba-like look (colors, typography, spacing, components), responsive from 320 px phones to desktop. |
| **Security** | Users see only their own orders (no IDOR); React escaping plus a strict Content-Security-Policy against XSS; SQL with bound parameters only; rate limits on login, registration and checkout; security headers against clickjacking. Checked with tests, live probes and headless Chrome. |
| **Accessibility** | Works with a keyboard (focus stays inside open panels and returns afterwards), labels for screen readers, WCAG AA text contrast, a pause button on the rotating banner. Checked with axe-core: 0 problems on every page. |

## Try it (2 minutes)

1. **Search with a typo** in the top bar: `strfall` or `hollw crwn`.
2. **Store:** open "All products", tick *Steam* and *Europe*, sort by price. The filters are in the URL, so the link can be shared.
3. **Product page:** compare the offers from different sellers, then **Add to cart**.
4. **Cart → Proceed to checkout → log in** with the demo account (`demo@pikada.test` / `demo12345`, or the "Fill in" button).
5. Try **Simulate a declined payment** first (nothing is charged, the cart stays), then **Pay**: the keys appear on the order page and stay under *My orders*.

## Screenshots

| Store with filters in the URL | Product page: offers from several sellers |
|---|---|
| ![Store filtered by Steam, Xbox and Europe, sorted by price](docs/screenshots/store.webp) | ![Product page with two sellers' offers, the cheapest marked "Best price"](docs/screenshots/product.webp) |
| **Checkout with the simulated payment** | **Order page with the delivered keys** |
| ![Checkout: order lines, total, "Pay" and "Simulate a declined payment"](docs/screenshots/checkout.webp) | ![Order page after payment: "Payment successful" and the key codes with Copy buttons](docs/screenshots/order-keys.webp) |

**On a phone** (home, store, cart):

![Three phone screens: homepage, store list with "Sort and filter", cart](docs/screenshots/phone.webp)

## Tech stack

| Layer | Technology | Hosting (free tier) |
|---|---|---|
| Frontend | React 19 + TypeScript + Vite, React Router 8, TanStack Query, CSS Modules, self-hosted Montserrat | Vercel |
| Backend | PHP 8.5, Laravel, Laravel Sanctum (API tokens), Pest (tests) | Render (Docker) |
| Database | PostgreSQL with the `pg_trgm` extension | Neon |

## Architecture

```
 Browser (React app on Vercel)
      │  JSON over HTTPS, login token in "Authorization: Bearer <token>"
      ▼
 Laravel API on Render ── routes → controllers → service classes → Eloquent models
      │
      ▼
 PostgreSQL on Neon
```

```
pikada_market/
  backend/     Laravel REST API
  frontend/    React + TypeScript + Vite single-page app
  docs/        ARCHITECTURE.md, PROJECT_STATUS.md, INTERVIEW_NOTES.md, ai-logs/
  scripts/     helper scripts (export of AI conversation logs)
```

The database schema, API endpoints and main flows are in **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)**.

### Key decisions

- **Token login (Bearer) instead of cookies.** The frontend (`*.vercel.app`) and backend (`*.onrender.com`) are on different domains, and browsers block cookies between different sites.
- **Neon instead of Render's database.** Render's free PostgreSQL expires after 30 days and is then deleted. Neon's free tier does not expire.
- **Money stored as integer cents** (`1299` = €12.99), to avoid decimal rounding errors.
- **Typo-tolerant search inside PostgreSQL (`pg_trgm`)** instead of a separate search service. One less service to host.

## Why this scope

The goal was to build the required parts **properly** in a few days, rather than many parts halfway.

| Built in depth | Simplified on purpose (and why) |
|---|---|
| Checkout: one database transaction, row locking, prices always from the server, protection against double orders | **Simulated payment** with success/decline buttons and no card fields: no real money is allowed, and nobody types a real card into a public demo. A payment-gateway interface makes Stripe easy to add later. |
| Key delivery: keys encrypted in the database, only the buyer can see them | **One database with separate service classes** per homepage block, not real microservices. Much easier to host and explain; each block still has its own endpoint, so it could become a service later. |
| Typo-tolerant search with live suggestions | **Cart saved in the browser** (localStorage), not in the database. Guests can fill a cart; checkout still needs login. |
| Store filters, sorting and paging kept in the URL | **No admin panel or seller dashboard.** Data comes from seed scripts. |
| Homepage blocks controlled by the backend, each loading independently | **No emails** (verification, password reset, key delivery). Render's free plan also blocks email sending. |
| Responsive Eneba-like design | **Only EUR and English.** No wishlist, reviews, cashback or language switcher. |
| Automated tests for login, checkout and key delivery | **Generated product covers** instead of real game art (copyright). |

## Local setup

**Requirements:** PHP 8.5 with the `pdo_pgsql` extension, Composer, PostgreSQL, Node.js 22+, Python 3 (only for the log export script).

### 1. Database (Ubuntu)

```bash
sudo apt install -y php8.5-pgsql composer postgresql
sudo -u postgres psql -c "CREATE ROLE pikada WITH LOGIN PASSWORD 'pikada' CREATEDB;"
sudo -u postgres createdb -O pikada pikada_market        # app database
sudo -u postgres createdb -O pikada pikada_market_test   # used only by tests
```

### 2. Backend (Laravel API)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed   # tables + fictional demo catalog
php artisan serve            # → http://localhost:8000/api/health
```

### 3. Frontend (React)

```bash
cd frontend
npm install
cp .env.example .env.local   # VITE_API_URL=http://localhost:8000
npm run dev                  # → http://localhost:5173
```

## Demo data

All data is fictional and created by seeders: about 125 products (games, DLC, gift cards, in-game currency, software), 8 sellers, about 430 offers and 2,700 fake keys (`PIKA-XXXX-XXXX-XXXX`). The server seeds an empty database automatically on start. Locally, rebuild everything with:

```bash
cd backend && php artisan migrate:fresh --seed
```

**Restock:** on every server start, `php artisan shop:restock` refills offers that buyers have emptied (fewer than 2 keys left) back to 10 keys, so the demo shop never runs out. Offers the seeder created sold out on purpose stay sold out, so the "sold out" display can still be seen.

## Demo account

Reviewers can log in without registering: **`demo@pikada.test` / `demo12345`**. The credentials are public on purpose, because this is a demo with fake keys and no real payments. The account is created automatically by the seeder.

## Tests

```bash
cd backend && ./vendor/bin/pest
```

Backend tests run against the separate `pikada_market_test` PostgreSQL database (not SQLite), because the app uses Postgres-only features (`pg_trgm` search, row locks). Each test runs inside a transaction that is rolled back afterwards.

Current coverage (108 tests):
- **homepage:** layout order and URLs, every seeded block loads from its source, best sellers / deals / new releases / category rows, banners, categories, bad parameters;
- **restock:** refills emptied offers only, leaves seeded sold-out and inactive offers alone, keys encrypted, safe to run twice;
- **checkout and key delivery:**
  - the database price is charged and exactly the paid keys are delivered;
  - multi-item orders; no key ever goes to two buyers;
  - order snapshots and sales counters;
  - tampered prices are refused without charging;
  - all-or-nothing on missing stock, inactive offers and declined payments;
  - double submit returns the same order; idempotency is per user and backed by a database constraint;
  - login required, invalid input, rate limit;
- **orders:** only your own orders; keys only on the order page; another user's order → 404 (IDOR); unknown ids;
- **cart quote:** current prices, problems per line, totals, validation;
- **login and registration:** working tokens, hashed passwords, email normalization, duplicates, validation, identical login errors, brute-force lockout (429), demo account, JSON 401 on protected routes, per-device logout, 7-day expiry, tokens stored hashed;
- **store list:** prices, the cheapest offer's id for "Add to cart" on cards, sold-out handling, every filter and sort, paging, invalid input;
- **typo-tolerant search:** typos, partial names, word order, no false matches, `%`/`_` escaping, suggestions;
- **product page:** offers sorted by price, no key codes leaked, 404;
- **demo data:** complete catalog, encrypted keys, no duplicates, demo account;
- **cover generator;**
- **security headers** on every API response, errors included; the covers keep their own stricter CSP.

**CI:** GitHub Actions ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)) runs on every push and pull request. The backend job runs Pint and all Pest tests against a real PostgreSQL 18; the frontend job runs `npm ci`, oxlint and the production build. The badge at the top shows the result of the latest commit.

Frontend checks: `cd frontend && npm run build` (TypeScript + Vite) and `npm run lint` (oxlint). There are no automated frontend tests in the repository. Every page was checked with scripted headless-Chrome runs instead: the full purchase flow, keyboard use, an axe-core accessibility scan, and layout at 320 / 390 / 820 / 1440 px. See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), section 5.

Parallel-request behaviour (two buyers racing for the last key, double-clicked "Pay") was also checked by hand against a multi-worker server. See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md#43-checkout-and-key-delivery-built-phase-5).

## Deployment

```
GitHub (main branch) ──push──▶ GitHub Actions: tests + build (CI badge)
                     ├─push──▶ Vercel: builds frontend/ (Vite)
                     └─push──▶ Render: builds backend/Dockerfile, runs migrations on start
                                        │
                                        ▼
                                   Neon PostgreSQL
```

Both Vercel and Render redeploy automatically on every push to `main`.

| Service | Settings |
|---|---|
| **Neon** | Region: AWS Europe Central (Frankfurt). Use the direct (non-pooled) connection string. |
| **Render** | Web Service, root directory `backend`, runtime Docker, free instance, region Frankfurt, health check path **`/api/ping`** (it doesn't touch the database; see below). |
| **Vercel** | Root directory `frontend`, framework preset Vite. `frontend/vercel.json` sends every page to `index.html` (React Router) and adds the security headers (CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy`). The CSP names the API address, so **if the backend URL changes, update `VITE_API_URL` and `vercel.json` together.** |

Environment variables:

| Where | Variable | Value |
|---|---|---|
| Render | `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| Render | `APP_KEY` | output of `php artisan key:generate --show` (secret) |
| Render | `APP_URL` | the Render URL, e.g. `https://pikada-market-api.onrender.com` |
| Render | `DB_CONNECTION` / `DB_URL` | `pgsql` / the Neon connection string (secret) |
| Render | `LOG_CHANNEL` | `stderr` (logs show in the Render dashboard) |
| Render | `FRONTEND_URL` | the Vercel URL (allowed by CORS) |
| Vercel | `VITE_API_URL` | the Render URL |

**Keeping the free server awake:** Render's free server sleeps after 15 minutes without traffic, and the first request then takes up to a minute. A cron job on [cron-job.org](https://cron-job.org) calls `GET https://pikada-market-api.onrender.com/api/ping` every 10 minutes.
- `/api/ping` answers without touching the database. Render's health check (every few seconds while the server is awake) uses it too. If they used `/api/health`, which runs a query, the Neon database would never sleep and would use up Neon's free compute hours (100 CU-hours a month) by mid-month.
- One always-awake service uses about 744 of Render's 750 free hours a month, so no other free Render service should run in the same workspace.
- Turn the cron job off when the demo is no longer needed.

## Documentation

| Document | Content |
|---|---|
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Database schema, API endpoints, main flows |
| [docs/PROJECT_STATUS.md](docs/PROJECT_STATUS.md) | Current state, decisions, mistakes and fixes, next steps |
| [docs/INTERVIEW_NOTES.md](docs/INTERVIEW_NOTES.md) | Simple-English explanations of every part, plus practice questions |
| [docs/ai-logs/](docs/ai-logs/) | Full conversation with the AI assistant used to build this project |

## How I used AI

I built this project with **Claude Code**, an AI coding agent that works in my terminal: it reads the code, runs commands and writes files. I used no chat AI in the browser, so the **full AI history is in [docs/ai-logs/](docs/ai-logs/)**: every prompt and every answer, exported with `python3 scripts/export_conversation.py`. The script removes private data and secrets.

### My workflow
1. **Plan before code.** My first prompt gave the requirements and my stack (React + TypeScript + Vite, Laravel, PostgreSQL). I asked the AI to analyse it critically, tell me what I might have missed, and not do anything without my permission. Together we made a plan of 12 phases ([PROJECT_STATUS.md](docs/PROJECT_STATUS.md)).
2. **One phase at a time, with my approval.** The AI shows a plan for the phase, I approve or change it, and then it builds. It may **suggest** ideas but not add them on its own. For example, I approved "Add to cart" on product cards and CI with README screenshots, and I turned down trending searches.
3. **The AI proves its work.** It doesn't stop at "it compiles":
   - backend tests (Pest, 108) and a GitHub Actions CI run on every push;
   - scripted headless-Chrome runs of the whole purchase flow, locally and on the live site;
   - keyboard tests and axe-core accessibility audits;
   - screenshots at 320–1440 px, which it looks at itself.
4. **I learn the code.** My background is Python/Django, so after every phase the AI explains the new code in simple English **with Django comparisons**. Then it asks me 3 questions, grades my answers, and saves model answers in [INTERVIEW_NOTES.md](docs/INTERVIEW_NOTES.md). That file is my study guide for explaining the code.
5. **A living status document.** [PROJECT_STATUS.md](docs/PROJECT_STATUS.md) records every decision with its reason, every mistake with its fix, and the known issues. Outdated information is deleted, not kept.
6. **The AI commits and pushes after each phase** (marked `Co-Authored-By: Claude`). Before every push it scans the changes for private data and secrets.

### Who decided what
| Me | The AI |
|---|---|
| Stack, scope and what to leave out | Wrote most of the code, the tests and the first drafts of the docs |
| Approving each phase and each extra idea | Proposed the architecture, ideas and trade-offs for me to choose from |
| No Eneba name or logo, plus the demo notice | Looked up facts I needed: hosting free-tier limits, library versions |
| Setting up the hosting accounts and the keep-alive cron job | Tested everything and reported what failed |

### Mistakes the AI made, and how they were caught
The full list is in [PROJECT_STATUS.md → Mistakes & fixes](docs/PROJECT_STATUS.md). Some examples:
- **Screenshots beat a passing check:** at 320 px, the ☰ button shrank to a dot. The automatic "wider than the screen" check passed, because nothing stuck out; the screenshot showed the problem. In the same way, the screenshots showed the footer still saying "Log in" to a logged-in user.
- **Real data beat the first idea:** the first search version returned 48 results for "starfall steam". Manual testing and a failing test led to matching per word.
- **Caught before deploy:** the seeder would have crashed on Render, because a package it needs was installed only on development machines.
- **Its own test was wrong:** a keyboard test said the menu leaked focus. The result looked suspicious, and the test turned out to be pressing Enter incorrectly. The app was fine.
- **Researched before acting:** keeping the free server awake with Render's health check on `/api/health` would have kept the database awake 24/7 and used up its free compute by mid-month. A database-free `/api/ping` solved it.
- **Privacy:** an early log export still showed part of my email address inside a command. It was caught before pushing, and since then every push is scanned for private data and secrets.

### Ground rules (the logs are public)
- Never paste passwords or connection strings into the chat, because the logs are published.
- Ask before publishing anything personal.
- Don't create orders on the shared demo account on the live site; the live purchase test used its own throwaway account.
