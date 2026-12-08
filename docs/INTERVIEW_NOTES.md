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

### Practice questions (Phase 2)

**Q1. Why are prices on offers, not products? Why cents?**
- **Offers:** one product is sold by several sellers, each at their own price. That is what a marketplace is.
- **Cents:** decimal numbers like 59.99 can't be stored exactly in binary floating point (`0.1 + 0.2 = 0.30000000000000004` in both Python and JS). Adding up many prices then slowly drifts. Integers are exact, so `5999` cents is always exactly €59.99. This also matters for the frontend: JavaScript has only one number type (a float), and whole numbers stay exact in it (up to 2^53).

**Q2. What if someone steals a database dump? What if `APP_KEY` changes?**
- **Stolen dump:** the `code` column holds only ciphertext (AES-256, encrypted with `APP_KEY`). Without the key it is useless. The key lives only in Render's environment variables, never in git.
- **Changed `APP_KEY`:** existing keys can **no longer be decrypted**. Laravel throws "The MAC is invalid" and buyers can't see the keys they bought. So you never rotate `APP_KEY` without re-encrypting the data. (Logins are not affected: Sanctum stores tokens as SHA-256 hashes, which don't use `APP_KEY`.)

**Q3. The seeder runs on every server start. What makes that safe?**
1. **Idempotent check:** "products already exist? → skip". Restarts never duplicate data. The demo user uses `firstOrCreate`, which is Django's `get_or_create`.
2. **One transaction** (`DB::transaction`, Django's `transaction.atomic()`): if seeding fails halfway, everything is rolled back. The database stays empty and the next start tries again cleanly, with no half-filled catalog.

### "How are keys generated? Can they be brute-forced?"
- **Generation** (`LicenseKey::generateCode()`): `PIKA-` plus 3 groups of 4 characters. The alphabet has 32 characters (no look-alikes such as 0/O, 1/I), and each character is picked with **`random_int()`**, a cryptographically secure random generator. It's the PHP version of Python's `secrets.choice()`.
- **How many combinations:** 32^12 = 2^60 ≈ 1.15 × 10^18. With 2,693 real keys, one random guess is right with probability ≈ 2.3 × 10^-15. At 1,000 guesses per second, finding *any* valid key takes about **13,500 years** on average.
- **There is nothing to brute-force against here.** No endpoint accepts a key and says "valid" or "invalid". Keys only go *out*, to their buyer. Real stores (Steam, etc.) also rate-limit key redemption.
- **Not predictable from the public repo:** the rest of the catalog uses a *fixed* Faker seed (same data everywhere), but key codes deliberately use `random_int()`, not Faker. Otherwise anyone could re-run the seeder from GitHub and get the same keys.
- **The real risks are theft, not guessing.** Each is handled:
  - database leak → keys are encrypted;
  - leaked `APP_KEY` → it is only in Render's environment, never in git;
  - one user reading another user's order (IDOR, "Insecure Direct Object Reference") → owner-only access plus tests (Phase 5);
  - key codes in public JSON → `#[Hidden]` plus a test that the product page never contains `PIKA-`.
- In a real marketplace the shop doesn't generate keys: **sellers upload keys** they bought from publishers. Our generator only simulates that stock.

---

## Phase 3 — Store and search API

### Endpoints
| Endpoint | What it returns |
|---|---|
| `GET /api/products?q=&category=&platform=steam,xbox&region=&min_price_cents=&max_price_cents=&in_stock=1&sort=&page=&per_page=` | Paginated product cards: `{data, links, meta}` |
| `GET /api/products/{slug}` | Product details plus in-stock offers, cheapest first |
| `GET /api/search/suggest?q=` | Up to 6 suggestions for the search dropdown |
| `GET /api/catalog/filters` | Categories, platforms, regions, price range, sort options (so the frontend hardcodes none of them) |

### Request flow (Laravel vs Django)
```
Laravel:  routes/api.php  →  FormRequest (validate)  →  Controller  →  ProductBuilder (queries)  →  API Resource (JSON)
Django:   urls.py         →  Form / serializer       →  View        →  custom QuerySet           →  serializer.data
```

### Custom query builder = Django custom QuerySet
```php
// Laravel (ProductController@index)
Product::query()
    ->withPricing()
    ->with(['category', 'platform', 'region'])      // eager loading
    ->search($term)
    ->onPlatforms(['steam', 'xbox'])
    ->sortBy('price_asc')
    ->paginate(24);
```
```python
# Django equivalent
Product.objects.with_pricing() \
    .select_related("category", "platform", "region") \
    .search(term) \
    .filter(platform__slug__in=["steam", "xbox"]) \
    .order_by(F("min_price_cents").asc(nulls_last=True))
# + Paginator(qs, 24)
```
- `whereRelation('category', 'slug', $slug)` ↔ `.filter(category__slug=slug)`
- `whereHas('availableKeys')` ↔ `.filter(Exists(...))` / `.filter(license_keys__status="available")`
- `withCount('availableKeys')` ↔ `.annotate(stock=Count("license_keys", filter=Q(...)))`
- `->with([...])` ↔ `select_related` / `prefetch_related`. Without it, each card would run extra queries: the **N+1 problem**. Strict mode makes that an error in tests.

### How prices are computed (`withPricing`)
```sql
LEFT JOIN (
  SELECT product_id, MIN(price_cents) AS min_price_cents, COUNT(*) AS offers_in_stock
  FROM offers
  WHERE is_active AND EXISTS (SELECT 1 FROM license_keys WHERE offer_id = offers.id AND status = 'available')
  GROUP BY product_id
) pricing ON pricing.product_id = products.id
```
It's a LEFT JOIN, so sold-out products still appear, with price `null`. `NULLS LAST` keeps them at the end when sorting by price.

### Typo-tolerant search: how it works and how it was tuned
- `pg_trgm` cuts words into 3-letter pieces: "steam" → `  s`, ` st`, `ste`, `tea`, `eam`, `am `. Two words are similar when they share many pieces.
- **Every typed word** must match the title, either as part of it (`ILIKE '%star%'`) or by similarity to a whole word (`'strfall' <<% title`).
- **How the threshold was chosen** (a good interview story):
  1. First version: the whole phrase with `word_similarity ≥ 0.4`. "starfall steam" gave 48 results, because "steam" matched every Steam product.
  2. Per-word matching fixed that, but a test failed: "star" matched every title containing "Steam" (they share "st").
  3. Measuring showed that non-strict similarity gave **0.40** for both the false match "star"→Steam and the real typo "crwn"→Crown. No threshold can separate them.
  4. `strict_word_similarity` compares with whole words: false matches ≤ 0.22, typos ≥ 0.29. So the threshold is **0.25**.
- **Ranking:** starts with the term → more exact word hits → `similarity()` of the whole title (extra words lower it) → most sold.
- **Index:** `EXPLAIN` shows Postgres can use the GIN trigram index for both `ILIKE` and `<<%`.
- **Security:** user input always goes in as a bound parameter (`?`), never glued into SQL, so there is no SQL injection. `%` and `_` are escaped so they can't act as wildcards.

### Validation (FormRequest = Django Form)
`ProductIndexRequest::rules()` checks types and limits (sort must be one of the allowed values, `per_page` ≤ 48, prices ≥ 0). Invalid input gets **422** automatically, before the controller runs.

### Strict mode
`Model::shouldBeStrict()` (in `AppServiceProvider`, outside production) turns silent mistakes into errors in tests: lazy loading in loops (N+1), reading an attribute the query didn't select, and mass-assigning a non-fillable field.

### Tests added (39 in total)
- **Catalog:** price = cheapest *in-stock* offer, discount %, sold-out handling and `in_stock=1`, every filter, every sort, paging, 422 for bad input, filter options.
- **Search:** typos ("strfall odysey", "hollw crwn", "pixl pirats", "ded signal"), partial names, any word order, no unrelated results, `%`/`_` not acting as wildcards, suggestions limited to 6, minimum 2 characters.
- **Product page:** offers sorted by price, sold-out and inactive offers hidden, **no key codes in the response**, 404.
- **Demo account:** created once, password stored hashed.
