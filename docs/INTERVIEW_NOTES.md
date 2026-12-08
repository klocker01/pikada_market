# Interview notes

> Simple-English explanations of every part of the project, written to prepare for the interview.
> After each phase there are 3 practice questions with model answers.

---

## Phase 0 — Setup

### What was done
- Created the repository layout: `backend/` (Laravel API), `frontend/` (React app), `docs/` (documentation) and `scripts/` (helper scripts).
- Wrote the README (what the project is, architecture, why this scope, setup).
- Wrote `docs/ARCHITECTURE.md`: database tables, API endpoints and the main flows (homepage blocks, search, checkout).
- Wrote `docs/PROJECT_STATUS.md`: a "living" status page with decisions, mistakes, risks and next steps.
- Wrote `scripts/export_conversation.py`. It turns the AI assistant's raw session logs (JSON Lines files) into readable Markdown in `docs/ai-logs/`, and it removes private data (email, home folder path, passwords, tokens) before anything is committed to the public repo.

### How the log export works (Python)
1. Find the folder where Claude Code keeps this project's sessions (`~/.claude/projects/<path-with-dashes>/`).
2. Read each `.jsonl` file line by line. Each line is one JSON object, such as a user message, an assistant reply, a tool call or a tool result.
3. Keep only real conversation entries and skip internal ones.
4. Pass every piece of text through `redact()`, which uses regular expressions to replace emails, home paths and secrets.
5. Write one Markdown file per session plus an index `README.md`.

### Practice questions

**Q1. Why is the database on Neon and not on Render's free PostgreSQL?**
Render's free database expires after 30 days and is deleted 14 days later. A reviewer opening the demo after a month would see a broken site. Neon's free database does not expire.

**Q2. Why does login use a token in a header instead of a cookie? What is the risk of keeping it in `localStorage`?**
The frontend (`vercel.app`) and backend (`onrender.com`) are different sites, and browsers block cookies between different sites. A token sent in the `Authorization: Bearer …` header works across domains.
Risk: if an attacker can run JavaScript on our page (an XSS attack), the script can read `localStorage` and steal the token. `httpOnly` cookies can't be read by JavaScript, so they are safer when frontend and backend share one domain.

**Q3. Why does the log export run everything through `redact()`?**
The repository is public. Raw logs contain personal data (email, home folder path) and could contain secrets (database passwords, tokens, the Laravel `APP_KEY`). `redact()` replaces them with placeholders before anything is committed.

---

## Phase 1 — Skeletons and first deploy

### Backend (Laravel 13)
- `composer create-project laravel/laravel backend` created the project, like `django-admin startproject`.
- `php artisan install:api` added:
  - `routes/api.php`, where every route automatically gets the `/api` prefix;
  - **Sanctum**, Laravel's official package for login tokens. The `HasApiTokens` trait was added to the `User` model; a trait is a reusable set of methods "mixed into" a class, like a Python mixin.
- **`GET /api/health`** (`app/Http/Controllers/Api/HealthController.php`):
  - runs `select 1` against the database and returns JSON `{status, app, database, time}`;
  - answers 200 if the database is reachable, otherwise 503 "Service Unavailable";
  - Render uses it to check that a deploy works; the frontend uses it to wake the sleeping server.
- **CORS** (`config/cors.php`): browsers block JavaScript from calling another domain unless that server allows it. We allow only the URLs in the `FRONTEND_URL` variable.
- **Trust proxies** (`bootstrap/app.php`): Render's load balancer handles HTTPS and passes the request on over plain HTTP. Trusting the proxy makes Laravel read the `X-Forwarded-*` headers, so it knows the original request was HTTPS.
- **Tests with Pest**, which works like pytest: `it('does X', function () {...})`.
  - They run against a separate PostgreSQL database, `pikada_market_test`.
  - `RefreshDatabase` wraps each test in a transaction and rolls it back, so tests don't affect each other.

### Docker / Render
- The `Dockerfile` is the recipe for the server image: start from the official PHP 8.5 + Apache image, add the Postgres driver, point Apache at `public/` (so `.env` can never be downloaded), install dependencies with Composer, then copy the code.
- Dependencies are copied and installed **before** the code. Docker caches each step, so a code-only change doesn't reinstall everything.
- `docker/start.sh` runs at every start:
  1. make Apache listen on Render's `$PORT`;
  2. cache the config and routes;
  3. run the migrations;
  4. start Apache.

### Frontend (Vite + React + TypeScript)
- `src/api/client.ts`: one place for all API calls (base URL, headers, timeout, errors). `apiGet<T>` is a *generic* function: the caller says which JSON shape it expects.
- `src/components/BackendStatus.tsx`: calls `/api/health`.
  - After 3 seconds without an answer, it shows "Waking up the free demo server…".
  - The `cancelled` flag in `useEffect` ignores answers that arrive after the component is gone. This is a common React pattern.
- `vercel.json` sends every URL to `index.html`, so a refresh on `/product/x` doesn't give a 404. React decides what to show.
- `VITE_API_URL`: Vite exposes only variables starting with `VITE_` to browser code. They are baked in at build time.

### Practice questions

**Q1. What does `/api/health` check, and who uses it?**
It checks two things: that Laravel answers, and that it can reach the database (it runs `select 1`). It answers 200 if all is fine, or 503 if the database is unreachable.
Two users:
- **Render's health check** decides whether a new deploy is healthy before switching traffic to it.
- **Our frontend** calls it first, to wake up the sleeping free server and show "waking up…" or "online".

**Q2. Why does the Dockerfile copy `composer.json` and run `composer install` before copying the rest of the code?**
Docker **layer caching**. Each Dockerfile step is saved as a layer. If the files used by a step haven't changed, Docker reuses the saved layer instead of running the step again. Dependencies change rarely and code changes often. Installing dependencies first means a code-only change reuses the slow `composer install` layer, so builds are faster.
Python example: `COPY requirements.txt .` → `RUN pip install -r requirements.txt` → `COPY . .`.

**Q3. What is CORS and what does our setting allow?**
CORS = Cross-Origin Resource Sharing. An *origin* is scheme + domain + port, e.g. `https://pikada-market.vercel.app`. By default a browser does not let JavaScript from one origin read responses from another origin. The server can allow it by sending an `Access-Control-Allow-Origin` header.
Our `config/cors.php` allows only the origins in `FRONTEND_URL` (our Vercel site, plus localhost for development), only on `/api/*` paths, and without cookies (we use Bearer tokens).
Note: CORS is enforced by **browsers**. It does not stop tools like `curl` or other servers, so it is not a replacement for authentication.
