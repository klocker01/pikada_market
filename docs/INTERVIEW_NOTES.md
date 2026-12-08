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

---

## Phase 2 — Database, models and demo data

### Big picture
- **Tables:**
  - catalog: `categories`, `platforms`, `regions`, `products`;
  - marketplace: `sellers`, `offers` (seller + product + price);
  - stock: `license_keys`, linked to offers;
  - purchases: `orders`, `order_items`;
  - homepage: `home_sections`, `banners`.
- **Product = one platform + region version** ("Starfall Odyssey Steam Key GLOBAL"). Prices live in `offers`, because each seller sets its own price.
- **Stock = the number of `available` keys** of an offer. There is no stock column that could get out of sync.

### Migration: Laravel vs Django
In Django you describe fields on the model, and `makemigrations` writes the migration. In Laravel you write the migration (the table) yourself, and the model only adds behaviour.

```php
// Laravel: database/migrations/..._create_sellers_and_offers_tables.php
Schema::create('offers', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_id')->constrained()->cascadeOnDelete();
    $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
    $table->unsignedInteger('price_cents');
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->unique(['product_id', 'seller_id']);
});
```
```python
# Django equivalent
class Offer(models.Model):
    product = models.ForeignKey(Product, on_delete=models.CASCADE, related_name="offers")
    seller = models.ForeignKey(Seller, on_delete=models.CASCADE, related_name="offers")
    price_cents = models.PositiveIntegerField()
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)
    class Meta:
        constraints = [models.UniqueConstraint(fields=["product", "seller"], name="one_offer_per_seller")]
```

### Model relations: Laravel vs Django
```php
// Laravel: app/Models/Offer.php
public function product(): BelongsTo { return $this->belongsTo(Product::class); }      // Django: ForeignKey
public function licenseKeys(): HasMany { return $this->hasMany(LicenseKey::class); }   // Django: reverse FK (related_name)
public function availableKeys(): HasMany {
    return $this->licenseKeys()->where('status', KeyStatus::Available);
}
// usage: $offer->availableKeys()->count()
```
```python
# Django equivalent
offer.product
offer.license_keys.all()
offer.license_keys.filter(status=KeyStatus.AVAILABLE).count()
```

| Laravel | Django |
|---|---|
| `#[Fillable([...])]`: which fields `create([...])` may set | `fields = [...]` of a ModelForm / serializer |
| `casts()`: `'release_date' => 'date'`, `'settings' => 'array'` | field types: `DateField`, `JSONField` |
| `'code' => 'encrypted'` cast | an encrypted field package (e.g. django-fernet-fields) |
| `#[Hidden(['code'])]`: never in automatic JSON | leaving the field out of the serializer |
| PHP `enum KeyStatus: string` | `class KeyStatus(models.TextChoices)` |
| Factory: `Product::factory()->create()` | factory_boy `ProductFactory()` |
| Seeder + `php artisan db:seed` | management command / `loaddata` fixtures |
| Route model binding `{product:slug}` | `get_object_or_404(Product, slug=slug)` |

### Security points to mention
- **Keys are encrypted** in the database with the `APP_KEY`. A stolen database dump has no usable keys. Trade-off: if `APP_KEY` changes, existing keys can't be decrypted anymore.
- **`#[Hidden]`** keeps the key code out of any JSON by default. It is only shown where we add it on purpose (the buyer's own order, Phase 5).
- **SVG covers:**
  - All text is escaped (`&` → `&amp;`, `<` → `&lt;`), so a product name can't inject code.
  - A `Content-Security-Policy` header blocks scripts even if someone opens the SVG directly.

### Why the seeder is built this way
- **Fixed random seed** (`$faker->seed(2026)`): local, test and production databases get the same catalog. Like `random.seed(2026)` in Python.
- **Idempotent:** the server runs `db:seed` on every start. If products already exist, it does nothing.
- **One transaction:** if seeding fails halfway, everything is rolled back, so no half-filled catalog is left. Django equivalent: `with transaction.atomic():`.
- **Batch insert for keys:** about 2,700 keys go in as 6 `INSERT`s of 500 rows, not 2,700 separate ones. Batch inserts skip the model, so the code is encrypted by hand with `Crypt::encryptString()`, the same function the cast uses.
- **Faker had to become a production dependency.** Docker installs without dev packages, and the server runs the seeder. Same idea as a package that is only in `requirements-dev.txt` while production code imports it.

### Tests added (11 in total)
- **Seeder:** the full catalog exists, every product has at least 2 offers, prices are positive, keys are encrypted in the database but readable through the model, and running the seeder twice doesn't duplicate data.
- **Covers:** the SVG endpoint works with the right headers, unknown products return 404, special characters are escaped, long names are wrapped.
