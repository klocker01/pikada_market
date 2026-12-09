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
    .prefetch_related("category", "platform", "region") \
    .search(term) \
    .filter(platform__slug__in=["steam", "xbox"]) \
    .order_by(F("min_price_cents").asc(nulls_last=True))
# + Paginator(qs, 24)
```
- `whereRelation('category', 'slug', $slug)` ↔ `.filter(category__slug=slug)`
- `whereHas('availableKeys')` ↔ `.filter(Exists(...))` / `.filter(license_keys__status="available")`
- `withCount('availableKeys')` ↔ `.annotate(stock=Count("license_keys", filter=Q(...)))`
- `->with([...])` ↔ **`prefetch_related`**: one extra `WHERE id IN (...)` query per relation, not a JOIN like `select_related`. Without it, each card would run extra queries: the **N+1 problem**. Strict mode makes that an error in tests.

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

### Practice questions (Phase 3)

**Q1. Offers: €20 (5 keys), €15 (0 keys), €25 (2 keys but inactive). What price does the store show?**
**€20** (`price_cents: 2000`, `offer_count: 1`). The `withPricing()` subquery only counts offers that are **active AND have at least one available key**. The €15 offer can't deliver anything, and the €25 offer is switched off by its seller. `MIN(price_cents)` then runs over what's left. The product page uses the same rules, so the price on the card always matches an offer you can actually buy.

**Q2. Why does `->with(['category', 'platform', 'region'])` matter?**
It's **eager loading**, which avoids the **N+1 problem**.
- **Without it,** 24 cards would need 1 query for the products plus 24 × 3 = 72 extra queries (one per card per relation): 73 queries.
- **With it,** Laravel runs 1 query for the products and then 1 `WHERE id IN (...)` query per relation: 4 queries in total.
- **Django equivalent:** `prefetch_related` (separate `IN` queries). `select_related` would use a JOIN instead.
- Our strict mode makes forgotten eager loading throw an error in tests.

**Q3. Why escape `%` and `_`, and why is SQL injection impossible?**
These are two different things. "Sanitizing" is not quite the right word: we don't clean the input, we keep data separate from code.
- **Escaping `%` and `_`** is about *correct results*, not security. In `LIKE`, `%` means "anything" and `_` means "any one character". Unescaped, a search for `%` would match every product. Django's `icontains` escapes them for you; Laravel's `where(..., 'ilike', ...)` doesn't, so `escapeLike()` does it.
- **SQL injection is impossible** because every user value goes in as a **bound parameter** (`?`). The SQL text and the values travel to PostgreSQL separately, so a value is never read as SQL. That's also why typing `'; DROP TABLE products; --` is just a strange search term. Django's equivalent is `cursor.execute(sql, [params])`, and the ORM does it automatically.

---

## Phase 4 — Login and registration (Sanctum tokens)

### Endpoints
| Endpoint | Auth | Answer |
|---|---|---|
| `POST /api/auth/register` | – | 201 `{data: {user, token}}`, or 422 with field errors |
| `POST /api/auth/login` | – | 200 `{data: {user, token}}`, 422 for wrong credentials, 429 after too many tries |
| `GET /api/auth/me` | token | 200 `{data: user}`, or 401 |
| `POST /api/auth/logout` | token | 204 (no content) |

### How token login works
```
1. POST /api/auth/login {email, password}
2. Server checks the password and creates a token: "12|Xk9fQ2..." (id | 40 random chars)
   - The database stores only sha256("Xk9fQ2...") in personal_access_tokens
3. Frontend keeps the token and sends it on every request:
   Authorization: Bearer 12|Xk9fQ2...
4. auth:sanctum middleware: finds row 12, compares sha256(secret) with the stored hash,
   checks the 7-day expiry, then sets $request->user()
```

### Laravel vs Django side by side
| Concept | Laravel (our code) | Django / DRF |
|---|---|---|
| Token auth | Sanctum `createToken()`, `auth:sanctum` | DRF `TokenAuthentication` |
| Protect a route | `Route::middleware('auth:sanctum')` | `permission_classes = [IsAuthenticated]` |
| Current user | `$request->user()` | `request.user` |
| Hash on save | `'password' => 'hashed'` cast | `user.set_password()` / `create_user()` |
| Check password | `Hash::check($plain, $hash)` | `check_password(plain, hash)` |
| Validate input | `RegisterRequest::rules()` | `UserCreationForm` / serializer |
| Clean input first | `prepareForValidation()` | form `clean_email()` (Django runs it *after* field validation) |
| Rate limit | `RateLimiter::for('login', ...)` plus `throttle:login` | DRF `ScopedRateThrottle` / django-ratelimit |
| Logout | `currentAccessToken()->delete()` | `request.auth.delete()` |

```php
// Laravel: AuthController@login
$user = User::where('email', $email)->first();
if (! $user || ! Hash::check($password, $user->password)) {
    throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
}
return ['user' => new UserResource($user), 'token' => $user->createToken('web')->plainTextToken];
```
```python
# Django REST framework equivalent
user = authenticate(email=email, password=password)
if user is None:
    raise ValidationError({"email": "These credentials do not match our records."})
token = Token.objects.create(user=user)
return Response({"user": UserSerializer(user).data, "token": token.key})
```
**Two differences that make Sanctum stronger than DRF's built-in `authtoken`:**
- DRF stores the token **in plain text** and allows only **one token per user**, with **no expiry**.
- Sanctum stores a **hash**, allows one token per device, and we set a 7-day expiry. (The `django-rest-knox` package adds the same features to Django.)

### Security decisions (likely interview questions)
- **SHA-256 for tokens, bcrypt for passwords.** Why different?
  - Passwords are chosen by humans and are guessable, so they need a deliberately **slow** hash (bcrypt) that makes guessing leaked hashes expensive.
  - A token is 40 truly random characters (about 238 bits), which can't be guessed anyway. A **fast** hash is enough and keeps every request quick.
- **Same error for "no such email" and "wrong password":** the login form can't be used to discover who has an account. (Honest limit: registration still says "email already taken", like almost every site.)
- **Rate limits:**
  - **Login: 5 tries per minute per email.** This protects one account even if the attacker switches IPs.
  - **Login: 20 per minute per IP.** This slows down trying one password on many accounts.
  - Over the limit → **429** with a `Retry-After` header.
- **Emails lowercased and trimmed** before validation: PostgreSQL compares text case-sensitively, so otherwise `Jane@x.com` and `jane@x.com` could become two accounts.
- **Password rules:** 8+ characters with letters and numbers, confirmed, at most 72 (bcrypt ignores bytes after 72).
- **Tokens expire after 7 days.** Logout deletes only this device's token.
- **JSON 401 always.** Laravel normally redirects guests to a web login page, which an API doesn't have. That crashed with 500. Found by probing, fixed with `redirectGuestsTo(fn () => null)`, and covered by a test.

### Where will the frontend keep the token? (Phase 9 preview)
In `localStorage`. The trade-off:
- JavaScript can read it, so an XSS bug could steal it. **React escapes output by default**, and we never inject raw HTML.
- The alternative, httpOnly cookies, would need cross-site cookies between `vercel.app` and `onrender.com`. Browsers increasingly block those, and they need CSRF protection.
- The 7-day expiry limits the damage of a stolen token.

### Tests added (15, total 54)
Register (token works, password hashed and never returned, email lowercased, duplicates in any case, 5 invalid inputs), login (case-insensitive email, identical errors, lockout after 5 tries plus unlock after a minute, demo account), protected routes (no token, fake token, no Accept header → JSON 401), logout of only the current device, 7-day expiry (with `travel()` time travel), token stored as SHA-256.

### Practice questions (Phase 4)

**Q1. Tokens are hashed with SHA-256, passwords with bcrypt. Why not the same for both?**
First a correction: a hash **can't be decrypted**. Hashing is one-way; encryption is two-way. We *encrypt* license keys because we must show them to the buyer later. We *hash* passwords and tokens because we only need to check them.
- **Passwords are chosen by humans,** so they are short and guessable ("summer2024"). If the hashes leak, an attacker tries billions of guesses. bcrypt is **deliberately slow** (about 0.1 s per try), which makes that impractical.
- **Tokens are 40 random characters** (about 238 bits). They can't be guessed, even with a fast hash. Tokens are checked on **every** API request, so a slow hash would add about 0.1 s to every page load for nothing.

**Q2. Why is the login limit counted per email, not only per IP?**
- To guess one account's password, the attacker must send **that account's email** every time. They can't change it, but they can easily rotate IPs (proxies, botnets). So the per-email limit protects each account however many IPs are used.
- The **per-IP limit** covers the opposite attack: one machine trying a common password on many accounts ("password spraying").
- **Trade-off:** someone can lock a victim out by failing 5 times on purpose. That's why the lockout lasts only 1 minute.

**Q3. Status codes: wrong password, missing token, too many tries, registration.**
The classes are: 2xx success, 3xx redirect, 4xx client mistake, 5xx server error.
| Situation | Code | Why |
|---|---|---|
| Registration | **201 Created** | Something new was created (the account) |
| Wrong password | **422 Unprocessable Content** | The request was understood, but the data is wrong. Same shape as other form errors, so the frontend shows it under the field. (Some APIs use 401 here; both are defensible.) |
| Missing or invalid token | **401 Unauthorized** | Really means "unauthenticated": we don't know who you are, so log in |
| (compare) Not allowed | **403 Forbidden** | We know who you are, but you may not do this |
| 6th login in a minute | **429 Too Many Requests** | Rate limit, with a `Retry-After` header that says when to try again |

---

## Phase 5 — Checkout, key delivery, orders

### Endpoints
| Endpoint | Auth | Purpose |
|---|---|---|
| `POST /api/cart/quote` | – | Fresh prices and stock for the cart in localStorage |
| `POST /api/checkout` | token | Pay (simulated) and receive keys |
| `GET /api/orders` | token | My orders (no keys) |
| `GET /api/orders/{id}` | token | One of my orders, with keys |

### The checkout in Laravel and Django
```php
// Laravel: CheckoutService (shortened)
DB::transaction(function () use ($user, $lines, ...) {
    $order = $user->orders()->create(['status' => 'pending', 'idempotency_key' => $key, ...]);
    foreach ($lines as $line) {
        $offer = $offers->get($line['offer_id']);                       // price from the DATABASE
        if ($offer->price_cents !== $line['unit_price_cents']) throw CheckoutException::priceChanged(...);
        $keys = LicenseKey::where('offer_id', $offer->id)->where('status', 'available')
            ->orderBy('id')->limit($line['quantity'])
            ->lock('for update skip locked')->get(['id']);
        if ($keys->count() < $line['quantity']) throw CheckoutException::outOfStock(...);
    }
    $payment = $this->payments->charge($total, 'EUR', $paymentMethod, ...);
    if (! $payment->successful) throw CheckoutException::paymentDeclined(...);   // -> ROLLBACK
    // create order items, mark keys sold, order -> paid
});
```
```python
# Django equivalent
with transaction.atomic():
    order = Order.objects.create(user=user, status="pending", idempotency_key=key, total_cents=0)
    for line in lines:
        offer = offers[line["offer_id"]]
        if offer.price_cents != line["unit_price_cents"]:
            raise CheckoutError("price_changed")
        keys = list(LicenseKey.objects.select_for_update(skip_locked=True)
                    .filter(offer=offer, status="available").order_by("id")[: line["quantity"]])
        if len(keys) < line["quantity"]:
            raise CheckoutError("out_of_stock")
    result = payment_gateway.charge(total, "EUR", payment_method)
    if not result.successful:
        raise CheckoutError("payment_declined")      # exception -> atomic() rolls back
    ...
```
| Laravel | Django |
|---|---|
| `DB::transaction(fn () => ...)` | `with transaction.atomic():` |
| `->lock('for update skip locked')` | `.select_for_update(skip_locked=True)` |
| `UniqueConstraintViolationException` | `IntegrityError` |
| Service container injects `PaymentGateway` | A backend class chosen in settings (`EMAIL_BACKEND` style) |
| `$request->user()->orders()->findOrFail($id)` | `get_object_or_404(Order, pk=id, user=request.user)` |

### The four protections (explain these in the interview)
1. **All-or-nothing (transaction).** A problem anywhere throws an exception. The database then undoes the order, the items and the key changes. A declined payment leaves the keys available.
2. **No key sold twice (`FOR UPDATE SKIP LOCKED`).**
   - `FOR UPDATE`: the selected keys are locked until our transaction ends.
   - `SKIP LOCKED`: a parallel checkout skips them and takes the next free keys immediately, without waiting.
   - With only `FOR UPDATE`, the second buyer would wait and then find the key already sold, so they could get "out of stock" while other keys were free.
3. **Prices from the server.** The browser sends the price it showed only so we can detect changes (409 `price_changed`). We charge database prices, so editing the request to 1 cent only gets you a 409.
4. **Double submit (idempotency key).**
   - The frontend creates a UUID per checkout attempt.
   - A repeated request with the same UUID gets the same order back (200).
   - Two requests at the *same moment* are stopped by the database's unique index `(user_id, idempotency_key)`. That's why the order row is created *first*, before any key is touched.

### Proof with real parallel requests (not only unit tests)
Tests send one request at a time, so I also ran a local server with 8 workers:
| Scenario | Result |
|---|---|
| 8 buyers, 1 key each, only 3 keys | 3 × 201 and 5 × 409; 3 different keys |
| The same request 5 times at once | 1 × 201 and 4 × 200; 1 order; 1 key sold |
| A duplicate arrives while the first transaction is still open | all wait on the unique index, then get the existing order |
| Two `psql` sessions | B got the next key while A held the first: no waiting |

### Other decisions
- **HTTP codes:**
  - 201 new order, 200 repeated request;
  - **409 Conflict:** the request is fine, but the current state (stock or price) conflicts with it;
  - **402 Payment Required:** declined.
  - The 409 answer includes the fresh cart, so the frontend can update without another call.
- **Another user's order → 404, not 403**, so we don't even confirm that it exists. This blocks **IDOR** (Insecure Direct Object Reference): reading someone else's keys by changing the id in the URL.
- **Snapshots:** order items copy the title, seller and price. Later price changes don't rewrite history.
- **Keys exposed as rarely as possible:** only in the checkout answer and on the single order page. Never in lists, the cart or product pages.
- **Limits:** 20 lines × 5 keys per order and 10 checkouts per minute per user, so nobody can empty the stock in seconds.
- **Trade-off to mention:** with a real payment provider you wouldn't hold locks while waiting for it. You'd *reserve keys → redirect to pay → confirm through a webhook*, and release reservations after a timeout.

### Tests added (35, total 89)
- **Checkout:** correct charge and delivery, multi-item, no shared keys, snapshot, sales counters, gateway receives the server total, tampered price refused without charging, out of stock, one bad line cancels all, inactive/unknown offer, declined payment, double submit, per-user idempotency, database constraint, login required, 6 invalid inputs, rate limit.
- **Orders:** own orders only (newest first, no keys in the list), keys on the order page, IDOR → 404, login required, unknown or non-numeric id → 404.
- **Cart quote:** prices and totals, every problem type, empty cart, 5 invalid inputs.

### Practice questions (Phase 5)

**Q1. Two buyers press "Pay" at the same moment for the last key. What stops both from getting it?**
This is not the unique index; that one protects against the *same request twice* (idempotency). For keys, it's a **row lock**:
1. Buyer A's transaction runs `SELECT … FOR UPDATE SKIP LOCKED` and locks the key row.
2. Buyer B's query **skips** the locked row, finds 0 free keys, and the checkout throws `out_of_stock`.
3. B gets a clean **409** "Not enough keys left" with the fresh cart. There is no database error.
4. If A's payment is declined, the rollback releases the lock and the key is available again.

**Q2. Why does the browser send `unit_price_cents` if the server never charges it?**
- **Editing it is harmless:** you get 409 `price_changed` and are not charged.
- **Why send it:** to detect that **the price changed** between the moment the buyer saw the cart and the moment they paid. For example, a seller raised the price while the cart sat in localStorage. Without it, the server would silently charge the new price. It protects the *buyer* from paying a price they never saw.

**Q3. The payment is declined after the keys were locked. What happens?**
- The **database transaction** (`DB::transaction`, Django's `transaction.atomic`) guarantees all-or-nothing.
- The decline throws an exception, which triggers a **ROLLBACK**: the pending order row disappears, no items are saved, and the keys stay `available`.
- The row locks are released, so other buyers can take those keys immediately.
- The answer is **402** `payment_declined`.

### "How many workers does this project have?"
- The **8 workers** were only my **local test server** (`PHP_CLI_SERVER_WORKERS=8`), so I could fire 8 checkouts at the same moment.
- **On Render:** Apache starts with **2** PHP worker processes and grows to at most **10** when busy (`MaxRequestWorkers 10` in the Dockerfile). The free server has 512 MB of RAM, and each PHP process needs about 30–50 MB.
- **Workers ≠ users.** A worker handles **one request at a time**, and a request takes about 20–100 ms. So 2 workers can serve roughly 20–100 requests per second. 500 registered users almost never send requests at the *same* moment, so 2 workers (like a Django `gunicorn --workers 2`) is usually plenty. The usual rule for gunicorn is `2 × CPU cores + 1`.
- Workers run out when requests are **slow** (slow database queries, calling external APIs), not when there are many users.

---

## Phase 6 — Homepage blocks (and restock)

### How the homepage works
```
GET /api/home  ->  [{type: "hero_banner",      source: "/api/home/blocks/banners"},
                    {type: "product_carousel", title: "Best sellers", source: "/api/home/blocks/bestsellers?limit=12"},
                    {type: "product_carousel", title: "Popular gift cards", source: "/api/home/blocks/category?category=gift-cards&limit=8"}, ...]

frontend: for each section -> component for `type` -> fetch(`source`) -> draw it
```
- **Layout = database rows** (`home_sections`): reorder, hide or add rows without touching frontend code.
- **Each block = its own data source** (`GET /api/home/blocks/{key}`), loaded independently. A slow or broken block doesn't break the page.
- **The section's `settings` JSON becomes the query string,** so one source (`category`) can feed several rows: "Popular gift cards", "Popular software"…

### Laravel vs Django
```php
// Laravel: a registry of provider classes + one generic endpoint
class HomeBlockRegistry {
    public const BLOCKS = ['bestsellers' => BestsellersBlock::class, 'deals' => DealsBlock::class, ...];
}

public function block(Request $request, string $key): JsonResponse {
    $block = $this->blocks->find($key) ?? abort(404);
    $params = $request->validate($block->rules());       // each block validates its own ?params
    return response()->json(['data' => $block->data($params)]);
}

// A product row only says HOW to sort; the base class does the rest
class DealsBlock extends ProductCarouselBlock {
    protected function apply(ProductBuilder $query, array $params): void { $query->sortBy('discount'); }
    protected function viewAllUrl(array $params): string { return '/store?sort=discount'; }
}
```
```python
# Django equivalent
BLOCKS = {"bestsellers": BestsellersBlock, "deals": DealsBlock, ...}

def home_block(request, key):
    block_class = BLOCKS.get(key) or raise_404()
    form = block_class.Form(request.GET)                  # each block validates its own params
    if not form.is_valid():
        return JsonResponse(form.errors, status=422)
    return JsonResponse({"data": block_class().data(form.cleaned_data)})

class DealsBlock(ProductCarouselBlock):                   # same template-method pattern
    def apply(self, qs, params): return qs.order_by("-discount")
    view_all_url = "/store?sort=discount"
```
- **Patterns to name in the interview:**
  - **Registry / strategy:** one class per block, chosen by key.
  - **Template method:** `ProductCarouselBlock` runs the shared steps (pricing, in-stock filter, limit, JSON), and subclasses fill in `apply()` and `viewAllUrl()`.
- **Interface** `HomeBlock` = a Python abstract base class (or `Protocol`): every block must have `rules()` and `data()`.

### Rules inside the blocks
- **Product rows** show only **in-stock** products (a homepage card should always be buyable). `limit` must be 1–24, default 12; anything else is 422.
- **New releases** skip undated products (gift cards, software) and future release dates.
- **Banners** are split into `main` (big slider) and `side` (small tiles). Main banners take the featured product's cover as their image.
- **Categories** come with an icon name and a link to the filtered store.

### Restock (`php artisan shop:restock`, Django: a management command)
- Runs on every server start (`start.sh`), after seeding.
- Refills **active** offers that **buyers emptied** (fewer than 2 keys left *and* at least one sold) back to 10 keys.
- **Seeded sold-out offers** (they never had keys) are left alone, so the "sold out" display can still be seen.
- Keys are created through the model, so the `encrypted` cast encrypts them. Running it twice adds nothing more.

### Tests added (12, total 101)
Layout order, data URLs, inactive and unknown sections; every seeded block loads from its URL; best sellers, deals, new releases and category rows; bad parameters (422) and unknown blocks (404); banners and categories; restock (refills only emptied offers, skips seeded sold-out and inactive ones, encrypted keys, safe to run twice).

### Practice questions (Phase 6)

**Q1. Why a layout first and then one request per block, instead of one big response?**
All the data *is* needed, so it's not about skipping data. The reasons:
1. **Independence:** each block loads and fails on its own. A slow or broken block shows its own loading or error state; the rest of the page works.
2. **The layout is data:** the backend reorders, hides or adds blocks without a frontend deploy.
3. **Reuse and caching:** each block URL is cached separately and could be reused on other pages.
4. **Fast first paint:** the small layout answer arrives first, so the page structure (with placeholders) appears immediately.

The trade-off is more HTTP requests (7 instead of 1). That's fine with HTTP/2 and caching.

**Q2. Marketing wants "Popular software" between "Top deals" and "New releases". What changes?**
**Only the database.** Insert one `home_sections` row: `type = product_carousel`, `title = "Popular software"`, `source = category`, `settings = {"category": "software", "limit": 12}`, with a `position` between the two rows.
- No backend code: the `category` source already exists.
- No frontend code: the `product_carousel` component already exists.

Code changes only for a **new kind of data** (a new block class) or a **new look** (a new frontend component for a new `type`).

**Q3. Why does the homepage show only in-stock products, while the store lists sold-out ones too?**
- **Homepage = selling:** every card should lead to a purchase, so only buyable products.
- **Store and search = finding things:** a buyer who searches for a specific game should learn that it exists here, even if it's sold out right now (it may come back), instead of thinking we never sell it.
- Sold-out products are sorted last and shown without a price.

---

## Phase 7 — Frontend foundation (design system, layout, search)

### Structure (React vs Django templates)
| React (our code) | Django equivalent |
|---|---|
| `src/router.tsx`: `{ path: 'store', element: <StorePage /> }` | `urls.py`: `path("store/", store_view)` |
| `Layout.tsx` with `<Outlet />` | `base.html` with `{% block content %}` |
| A component (`Header.tsx`) | An `{% include "header.html" %}`, but with its own logic and state |
| Props: `<Logo compact />` | Template context variables / `{% include ... with compact=True %}` |
| `src/api/types.ts` | The shape of your serializer output |
| TanStack Query cache | Django's cache framework, but in the browser, per data key |

### Design system
- **Design tokens** (`src/styles/tokens.css`): every colour, size, spacing step and font is a CSS variable (`--color-primary: #fad318`). Components only use variables, so the whole look changes in one file.
- **The colours were measured** from pixels of the Eneba screenshots (Python + Pillow): page `#4618ac`, panels `#2c0e6c`, yellow buttons `#fad318`, green discounts `#84e916`, teal region label `#23c299`.
- **CSS Modules:** `Header.module.css` with `.bar` becomes a unique class like `_bar_x7f2a` at build time. Two components can both use `.title` without clashing. (Django templates have no built-in scoping; you'd need naming conventions such as BEM.)
- **Mobile first:** base CSS is for phones, and `@media (min-width: 768px)` adds tablet and desktop rules.

### React concepts used (explained for a Python developer)
- **`useState`:** a variable that, when changed, re-renders the component. `const [query, setQuery] = useState('')` is like an instance attribute whose setter also refreshes the screen.
- **`useEffect`:** "run this after rendering, and clean up later". Used for the Escape-key listener and the scroll lock: add the listener, and return a function that removes it. Like a context manager's `__enter__` and `__exit__`.
- **`useQuery`** (TanStack Query) for **server data**: `useQuery({ queryKey: ['search-suggest', term], queryFn: ... })`. It caches by key, removes duplicate requests (the side menu and the category bar share *one* `/catalog/filters` request), retries, and returns `{ data, isPending, isError }`.
- **UI state vs server state:**
  - `useState` holds things only the browser knows (is the menu open, what is typed);
  - `useQuery` holds copies of backend data.
- **Custom hooks** = reusable logic, like a Python helper function that can use other hooks: `useDebouncedValue`, `useOverlay`.

### The search box (the most complex component)
- **Debounce (250 ms):** wait until typing pauses before calling the API. Typing "starfall" doesn't send 8 requests, only one.
- **`keepPreviousData`:** the old suggestions stay visible while new ones load, so the list doesn't flicker.
- **Minimum 2 characters,** matching the API rule.
- **Keyboard:** ↑/↓ move, Enter opens the highlighted product (or `/store?q=…` if none is highlighted), Esc closes.
- **Accessibility:** ARIA combobox roles (`role="combobox"`, `aria-expanded`, `aria-activedescendant`), so screen readers announce the suggestions.
- **The click trick:** clicking a suggestion would first blur the input, which closes the list before the click lands. `onMouseDown={e => e.preventDefault()}` keeps the focus, so the click works.

### Other decisions
- **React Router 8** is a new major version. I read its changelog first: `RouterProvider` moved to `react-router/dom`, and it needs Node ≥ 22.22, so `package.json` has `engines.node`.
- **The fetch wrapper** uses a 70 s timeout and React Query retries once, so a sleeping Render server (about 1 minute to wake) doesn't make the first visit fail. `BackendStatus` shows "Waking up…" during that time.
- **Self-hosted font, own inline SVG icons, own logo:** no third-party requests, and nothing copied from Eneba except the general style.
- **Verified in a real browser:** headless Chrome screenshots at 1440 / 820 / 390 px, plus a small script using the Chrome DevTools Protocol that typed into the search, used the arrow keys and Enter, and opened and closed the menu and the overlay.

### Practice questions (Phase 7)

**Q1. The search box waits 250 ms after you stop typing before asking the API. Why? What would happen without that wait?**
Without the wait, every key press sends a request: typing "starfall" sends 8 requests, and 7 of them are for half-words nobody wants ("s", "st", "sta"…).
- **Server load:** 8× more API and database work for each person typing.
- **Flicker and wrong order:** the list jumps on every letter. An older, slower answer could even arrive after the newer one and show results for "sta" while the box says "starfall".
- **Rate limits:** a fast typist could hit the API's request limit.

With the 250 ms debounce, only the final word is sent. Same idea as not calling `.save()` on every keystroke in a Django form.

**Q2. In our app, what's the difference between data kept with `useState` and data kept with `useQuery`? Give one example of each.**
- **`useState` = UI state:** something only this browser tab knows, which doesn't exist on the server. Examples: is the phone menu open, what is typed in the search box, which suggestion is highlighted. It's lost when the component disappears.
- **`useQuery` = server state:** a **cached copy of backend data**. Examples: the categories from `/api/catalog/filters`, the search suggestions, a product. It gives caching by key (the category bar and the side menu share one request), loading and error states, retries, and refetching.
- **Rule of thumb:** if the data comes from the API → `useQuery`; if only the screen needs it → `useState`. Copying API data into `useState` by hand loses the caching and the loading and error handling.

**Q3. Why keep colours as variables in `tokens.css` and use CSS Modules, instead of writing colours and plain class names directly in each component?**
Two different problems:
1. **Tokens (CSS variables) = one source of truth for the design.** `--color-primary: #fad318` is defined once and used in 30 places. Changing the brand yellow is a one-line change, and every button, badge and link keeps exactly the same shade (no `#fad318` vs `#fbd31a` drift). Like Django `settings.py` constants instead of magic numbers.
2. **CSS Modules = no class-name clashes.** `.title` in `Header.module.css` becomes `_title_x7f2a` at build time, so `ProductCard`'s `.title` can't accidentally restyle the header. Each component's styles stay private to it, so styles can be deleted or changed safely.

---

## Phase 8 — Homepage, store with filters, product page

### How the pages get their data
```
HomePage   GET /api/home -> for each section: BLOCKS[section.type] -> that component fetches section.source
StorePage  URL ?category=games&platform=steam,xbox&page=2  ->  GET /api/products?same-parameters  ->  grid
ProductPage /product/:slug  ->  GET /api/products/{slug}  ->  details + offers
```

### 1. Homepage: block registry (`src/pages/HomePage.tsx`)
```tsx
const BLOCKS: Record<string, ComponentType<{ section: HomeSection }>> = {
  hero_banner: HeroBanners,
  category_strip: CategoryStrip,
  product_carousel: ProductCarousel,
};

{sections?.map((section) => {
  const Block = BLOCKS[section.type];
  return Block ? <Block key={section.id} section={section} /> : null;   // unknown type -> skipped
})}
```
```python
# Django equivalent: choose a template per block type
BLOCK_TEMPLATES = {"hero_banner": "home/hero.html", "product_carousel": "home/carousel.html"}
{% for section in sections %}{% include section.template %}{% endfor %}
```
- The **backend** decides WHICH blocks and in WHAT order; this map only decides how each type LOOKS. It's the frontend half of the Phase 6 registry.
- **Each block calls `useHomeBlock(section.source)` itself,** so it has its own skeleton and its own error box with "Try again". One broken block doesn't break the page.
- An empty product row (everything sold out) hides itself.
- **Banner slider:** `useEffect` + `setInterval` every 6 s. The cleanup function (`clearInterval`) runs when the slider is paused or removed. It pauses on mouse hover and keyboard focus, and never moves for users with "reduce motion" on (accessibility: moving content must be stoppable).

### 2. Store: the URL is the state (`src/lib/useStoreParams.ts`)
```tsx
const [params, setParams] = useSearchParams();      // like Django's request.GET, but writable
update({ platform: 'steam,xbox' });                 // -> URL becomes /store?platform=steam,xbox
const products = useProducts(params);               // queryKey ['products', 'platform=steam,xbox']
```
```python
# Django equivalent: a filter form that submits with GET
def store(request):
    form = StoreFilterForm(request.GET)              # the URL is the state
    qs = Product.objects.filter_from(form.cleaned_data)
    page = Paginator(qs, 24).get_page(request.GET.get("page"))
```
- **Why the URL and not `useState`?** A filtered page can be shared or bookmarked, the Back button undoes a filter, and a refresh keeps the filters. The parameter names are the API's names, so the URL is passed to the API unchanged.
- **The list "reacts" to the URL:** a filter only changes the URL. `useProducts` sees a new query key and fetches. No "apply filters" code in each checkbox.
- **Every filter change resets to page 1** (page 5 of a smaller result may not exist), and `preventScrollReset` keeps the page from jumping to the top.
- **Price:** typed in euros and stored in cents. It applies with a button, not on each key, so typing "15" doesn't search for "1" first. (The same reason as the search debounce.)
- **`keepPreviousData`:** while the next results load, the old grid stays visible but dimmed (`opacity`, plus `aria-busy` for screen readers). Skeletons appear only on the very first load, so no blank flash on every click.
- **States:** loading (skeleton), error (retry), **422** (someone edited the URL by hand → "Reset filters"), empty (spelling hint + "Clear search and filters").
- **Sort:** "Best match" appears only while searching. Without a search term the default is "Most popular", the same rule as the backend.
- **Pagination = real links** (`<Link to="?page=3">`), not buttons, so "open in new tab" works. Like Django's `?page=3` links.
- **Phone:** the sidebar becomes a full-screen "Sort and filter (n)" panel (role `dialog`, Escape closes it, focus moves inside). The bottom button shows "Show 88 results" from the live count.

### 3. Product page and offers
- **Every seller's offer, cheapest first** (the API sorts them): seller name, rating, sales count, stock ("Only 2 left" at 3 or fewer), price, and a "Best price" label on the first one. This is what makes it a **marketplace**: the same key from several sellers.
- The price shows **"From €47.69"** when there is more than one seller.
- **404** from the API → the normal "page not found" page. Sold out → a message instead of offers.
- "Add to cart" is already in the layout but **disabled until Phase 9** builds the cart.
- **Release dates are formatted in UTC:** `"2025-03-14"` parsed as a date would otherwise show 13 March for visitors west of London.

### React ideas used in this phase
- **Component composition:** `ProductCard` is reused by the homepage rows and the store grid (`layout="responsive"` turns it sideways on phones). `Price` is reused by the card and the product page.
- **`key` to reset a component:** `<PriceFilter key={minPrice + '-' + maxPrice} />`. When "Clear all" changes the URL, the key changes, so React builds a fresh form with empty inputs. The same trick replays the banner's fade-in.
- **`useRef`:** a handle to a real DOM element. It's used to scroll the product row (`track.current.scrollBy(...)`) and to focus the panel's close button. It's like `document.getElementById`, but safe inside React.
- **`useId`:** a unique id for `aria-labelledby`, so each carousel `<section>` is announced by its heading ("Best sellers").
- **React 19 `<title>`:** writing `<title>` inside a page component sets the browser tab title, with no extra library.

### How it was checked
- `npm run build` (TypeScript + Vite) and `oxlint`: no errors.
- Headless Chrome at 1440 / 820 / 390 px, plus a script that clicked filters and pages:
  - the "Results found" count for 6 filter combinations **matched the API exactly** (125, 68, 18, 45, 5, 88);
  - all blocks loaded; empty, 422 and 404 states worked; the typo search "hollw crwn" found 5 results;
  - **0 console errors and 0 failed requests**.
- **Two bugs found in my own review and fixed before committing:**
  - `sort=relevance` without a search term made the sort menu show the wrong option;
  - the phone filter counter ignored a filter with only a maximum price.

### Practice questions (Phase 8)

**Q1. Why keep the store filters in the URL (`/store?platform=steam`) instead of in `useState`? Name two benefits for the user.**
It's not about the number of requests (a filter click sends one request either way). It's about the user:
1. **Share and bookmark:** copying the link gives someone else exactly the same filtered list ("all Steam games under €15").
2. **Back button and refresh work:** each filter change is a history entry, so Back undoes it, and a refresh keeps the filters. With `useState`, a refresh resets everything and Back leaves the store.

For the developer, it's also **one source of truth**: the URL parameters have the API's names, so they're passed to `GET /api/products` unchanged, and each URL is cached separately. Django does the same with `request.GET` in a filter form that submits with GET.

**Q2. When you tick a filter, we go back to page 1. Why? What could go wrong if we stayed on page 5?**
A new filter means a **different, usually smaller list**. Page 5 of "all products" (125 results) exists; page 5 of "Steam + Europe" (18 results = 1 page) doesn't.
- The user would see **an empty page or "No products found"**, even though 18 products match. That would look like a bug.
- Even when page 5 exists, the user expects the **top** of the new results (best matches, most popular), not the middle.

It's like Django's paginator: `get_page(5)` on a smaller queryset gives a different page from the one you meant.

**Q3. The backend starts sending a new block type, `video_banner`, that the frontend doesn't know yet. What happens on the homepage, and why is that a good design?**
Nothing breaks: `BLOCKS['video_banner']` is `undefined`, so that section renders `null` (it's **skipped**), and every other block shows normally. CSS isn't involved; the registry lookup decides.
- **Why good:** the backend and frontend are deployed separately. The backend can add the new block first, and the frontend shows it once its component ships. An old frontend never crashes on new data.
- It's the same "tolerant reader" idea as an API client that ignores unknown JSON fields.

---

## Phase 9 — Cart, login, checkout, orders (frontend)

### The flow
```
Add to cart (card or offer) -> localStorage [{offer_id, quantity}]
/cart      -> POST /api/cart/quote          -> today's prices, stock, problems
/checkout  -> (login required) -> POST /api/checkout {items + prices seen, payment_method, idempotency_key}
           -> 201 order with keys -> /orders/{id}    | 402 declined | 409 cart changed (fresh cart included)
/orders    -> GET /api/orders (no keys)     /orders/:id -> GET /api/orders/{id} (with keys)
```

### 1. Global state with React Context (`useAuth`, `useCart`)
```tsx
// React: one provider at the top, any component reads it
<AuthProvider><CartProvider><RouterProvider router={router} /></CartProvider></AuthProvider>

const { user, logout } = useAuth();      // in the header
const { add, count } = useCart();        // in the Add to cart button
```
```python
# Django: middleware puts request.user on every request; a context processor makes cart_count available to every template
def cart(request):
    return {"cart_count": sum(request.session.get("cart", {}).values())}
```
- **Context = "global variables done right":** no passing props through 5 components. When the cart changes, only the components that use `useCart()` re-render.
- **Provider and hook in separate files** (`CartProvider.tsx` and `useCart.ts`), because React's fast refresh in development needs component files to export only components. The linter caught this.

### 2. The cart lives in the browser, but prices don't
- localStorage keeps only `[{offer_id: 12, quantity: 2}]`. **The price is never stored**; the cart page asks `/api/cart/quote` every time.
- **Why:** prices and stock change. If the browser stored €27.19 and the seller raised it to €30, an old copy could be shown or sent. Here the server is the only source of truth, like Django recomputing the cart total from the database, not from the session.
- **Problems are shown per line:** "Only 2 left" (with a "Change to 2" button), sold out, or no longer available. Checkout is disabled until all lines are fine.
- **Loading stored data defensively:** `loadCart()` drops malformed lines (old version, edited by hand) and duplicates, and applies the API's limits (20 × 5).

### 3. Login with a token
```ts
// client.ts: every request carries the token
headers: { Authorization: `Bearer ${token}` }
if (response.status === 401 && token) onUnauthorized();   // expired/revoked -> logout
```
```python
# Django REST Framework: TokenAuthentication reads the same header
Authorization: Token 9944b09199c62bcf9418ad846dd0e4bbdfc6ee4b
```
- **Saved:** `{token, user}` in localStorage, so a reload keeps you logged in.
- **Checked:** once on page load (`GET /auth/me`). A 401 means logout; a network error means "keep the session" (Render may be waking up).
- **Logout:** clears the screen immediately, revokes the token in the background, and **deletes all cached account data** (every query key starting with `account`), so key codes don't stay in memory for the next person on that computer.
- **Route guard** `RequireAuth` = `@login_required`: guests go to `/login?redirect=/checkout` and come back after logging in. **But the real protection is the API** (`auth:sanctum`); the guard is only UX.
- **Open-redirect protection:** `safeRedirect()` only accepts paths like `/orders`, never `//evil.com`. Otherwise a phishing link could log you in on our site and then send you somewhere else.

### 4. Checkout: the idempotency key (the most important idea of this phase)
```ts
const idempotencyKey = useRef(crypto.randomUUID());   // one id per purchase attempt
// unknown outcome (timeout, network error, 5xx)  -> keep the SAME key: a retry returns the existing order
// clear "no" (402 declined, 409 cart changed)   -> NEW key: the next click is a new attempt
```
- **The problem it solves:** you click "Pay", the server charges you, but the answer is lost (Wi-Fi drops). You click again. Without the key, you'd pay twice. With the same key, the server answers "this order already exists" (200) and shows it.
- Stripe's API works the same way (`Idempotency-Key` header).
- **The price you saw is sent with the order.** The server compares it and answers **409 `price_changed`** if the price changed. The error answer contains the fresh cart, so the page shows the new total immediately. You pay the new price only by clicking again.
- **After success:** the order (with keys) goes straight into the React Query cache (no extra request), the cart is emptied, the product lists are marked outdated (stock changed), and `navigate(..., { replace: true })` makes Back skip the checkout page.

### 5. `useMutation` vs `useQuery`
- `useQuery` = **read** (GET), cached, run automatically: product, cart quote, orders.
- `useMutation` = **change something** (POST), run only when you call `mutate()`: login, register, pay. It gives `isPending` (to disable the button and show "Paying…") and `error`.
- Django comparison: a GET view vs a POST view behind a form.

### 6. Add to cart on cards: valid HTML
- A `<button>` inside an `<a>` is **invalid HTML**: browsers and screen readers handle it badly.
- So the card is an `<article>`. The **title link is stretched** over the whole card with CSS (`.link::after { position: absolute; inset: 0 }`), and the button has `z-index: 1` to sit on top. Clicking the cover opens the product; clicking the button adds to the cart.
- The card uses `cheapest_offer_id` (new in the API, with 3 tests). Same price → lower id, the same order as the product page, so the card always adds the "Best price" offer.

### How it was checked
- **Backend:** 104 tests (3 new), Pint. **Frontend:** build and lint with no errors.
- **A headless Chrome script ran the whole purchase flow:**
  - add from a card and from the product page;
  - the cart with +/−;
  - a guest at checkout → login (wrong password, then the demo account) → back at checkout;
  - a **declined payment** (cart kept);
  - a **price changed in the database** between seeing and paying (409, new total shown);
  - a successful payment (4 keys shown, cart emptied, Back goes to the cart);
  - the orders list, an unknown order → 404, logout, a guest opening an order link → login, an invalid saved token → logged out, registration errors and then success.
- **0 console errors.** The only HTTP errors were the ones the test caused on purpose (401, 402, 404, 409, 422).

### Practice questions (Phase 9)

**Q1. The browser cart stores only offer ids and quantities, not prices. Why? What could go wrong if it stored prices?**
Each line already points to **one** offer (one seller), so "different sellers have different prices" isn't the reason. The reasons:
1. **Prices and stock change over time.** A price saved yesterday could be shown today as if it were current, and the buyer would be surprised at checkout.
2. **The browser can't be trusted.** Anyone can edit localStorage (DevTools → Application) and change €49.99 to €0.01. If prices came from the browser, they could set their own price.
3. **One source of truth:** the server (`/api/cart/quote`) always calculates prices from the database. Checkout sends the price the buyer *saw* only for comparison: the server charges its own price and answers 409 if they differ.

Django comparison: you never trust `request.POST["price"]`; you look the price up with `Offer.objects.get(id=...)`.

**Q2. You click "Pay", the Wi-Fi drops before the answer arrives, and you click "Pay" again. Why aren't you charged twice?**
✅ The **idempotency key**. Every payment attempt carries a random id (`crypto.randomUUID()`).
- The first request created the order and saved the key on it. A **unique database constraint** makes the key usable only once per user.
- The second request sends the **same key** (the frontend keeps it, because the outcome was unknown). The server finds the existing order and returns it (200) instead of charging again.
- After a *clear* "no" (402 declined, 409 cart changed), the frontend makes a **new** key, because the next click is a new attempt.

**Q3. Checkout and orders have a login guard in React (`RequireAuth`). Is that enough to protect someone's keys? Where is the real protection?**
**No.** The React guard is only UX: anyone can skip the website and call the API directly (`curl`, Postman). The real protection is on the **server**, in layers:
1. **`auth:sanctum` middleware:** no valid token → 401. Tokens are stored hashed and expire after 7 days.
2. **Ownership in the query:** `$request->user()->orders()->findOrFail($id)` only searches your own orders, so someone else's order id → 404 (protection against IDOR, "insecure direct object reference"). Django: `get_object_or_404(Order, id=id, user=request.user)`.
3. **Keys exposed as rarely as possible:** only on the order page and in the checkout answer, never in the order list or the product page; encrypted in the database.
4. **Rate limits** on login and checkout.

The frontend guard only stops a page from being shown when it can't work.

---

## Phase 10 — Responsive and accessibility polish, final docs

### How it was audited (tools, not guesses)
1. **Layout at 4 widths** (320, 390, 820, 1440 px) on 14 pages: a script checks that nothing is wider than the screen (`scrollWidth > clientWidth`) and takes 320 px screenshots.
2. **axe-core** (an open-source accessibility checker, the engine inside Lighthouse's accessibility score) ran inside headless Chrome on every page and on every open panel.
3. **Keyboard script:** Tab 25–40 times inside each panel, Escape, the skip link, the banner's pause button.

**Lesson:** the automatic overflow check passed, yet at 320 px the ☰ button had shrunk to a dot. Nothing stuck out because flexbox **squeezed** the button instead. Only the screenshot showed it. Automated checks and looking at the result complement each other.

### What was fixed, and the rule behind each fix
| Problem | Fix | Rule |
|---|---|---|
| ☰ button squeezed at 320 px | `flex-shrink: 0`; smaller buttons below 375 px; only the logo tile below 350 px | Responsive down to 320 px (the README's promise) |
| Faint text 3.58:1 on the violet background | `#9d8fc0` → `#b3a7d4` = 4.73:1 | WCAG AA contrast ≥ 4.5:1 for normal text |
| Store went h1 → h3 | Visually hidden `<h2>Products</h2>` | Screen-reader users jump by headings; levels shouldn't skip |
| Cart cover link had no name (image with `alt=""`) | `tabIndex={-1} aria-hidden="true"` (the title link next to it goes to the same page) | Every link needs a name; no duplicate tab stops |
| Tab could leave an open panel into the hidden page | Focus trap in `useOverlay`; focus returns to the opening button | WAI-ARIA dialog pattern |
| New page not announced in the single-page app | Focus moves to `<main>` when the path changes | A normal page load resets focus; a SPA must do it by hand |
| Banner moves by itself forever | Pause button | WCAG 2.2.2: moving content that lasts more than 5 s must be stoppable |
| 10 px banner dots | 24 × 24 px buttons with a 10 px dot drawn inside | WCAG 2.5.8: minimum target size 24 px |

### Focus trap in simple words
```ts
// Tab on the LAST element of the panel -> jump to the FIRST; Shift+Tab on the first -> the last.
if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
```
Without it, a keyboard user in the phone menu would press Tab and land on links **behind** the menu, which they can't see.

**Focus return:** the Header owns the ☰ button, so its `closeMenu()` does `setMenuOpen(false); menuButton.current?.focus()`. That puts the user back where they were.

### Django comparison
Accessibility is mostly HTML and CSS, so it's the same in Django templates. The difference: a Django site reloads the whole page on every click, so the browser resets focus and screen readers announce the new page automatically. A React single-page app swaps the content without a reload, so it must **move focus itself** (our `Layout` effect).

### Final docs
- **README:** live demo link, a 2-minute "Try it" tour for reviewers, an accessibility row, and how the frontend was checked.
- **ARCHITECTURE:** every section is built; the accessibility measures and audit results are in section 5.
- **PROJECT_STATUS:** all phases done; decisions; 3 new entries under "Mistakes & fixes"; honest known issues (no automated frontend tests in the repo; no real screen-reader test).

### Practice questions (Phase 10)

**Q1. At 320 px our automatic check ("nothing wider than the screen") passed, but the menu button had shrunk to a dot. Why didn't the check catch it, and what did?**
The check measured only **one thing**: is the page wider than the screen (`scrollWidth > clientWidth`)? Nothing stuck out, because **flexbox shrinks items to make them fit**. The button got narrower instead of overflowing, so the check passed even though the layout was broken. **The 320 px screenshot** caught it.
- **Lesson:** a passing test only proves what it measures. Combine automated checks with looking at the result.
- After the fix, a second check measures the button **widths** and overlaps at 5 screen sizes.

**Q2. What is a "focus trap" in a panel, and why does the phone menu need one?**
While a panel (dialog) is open, **Tab and Shift+Tab move only between the elements inside it**. From the last element, Tab jumps back to the first.
- **Why:** keyboard users move with Tab. Without the trap, the next Tab after the menu's last link lands on links **behind** the menu, on the hidden page. The user can't see where the focus is, and the menu is still open.
- It goes together with: focus moves **into** the panel when it opens, **Escape** closes it, and focus **returns to the ☰ button** after closing. This is the WAI-ARIA dialog pattern.

**Q3. Why must a React app move the focus itself when the page changes, when a normal Django site doesn't have to?**
✅ Right that React doesn't do it. The reason:
- **Django:** each click loads a **whole new HTML page**. The browser resets the focus to the top, and screen readers announce the new page title.
- **React single-page app:** clicking a link **only swaps part of the page** with JavaScript; the browser never loads a new page. To a screen reader, nothing happened, and the focus stays on the link that no longer exists.
- **So our `Layout` moves the focus to `<main>`** when the path changes. Screen readers then read the new content, and the next Tab starts there, as after a real page load.

---

## Phase 11 — Continuous integration (CI) and README screenshots

### What CI is
**CI = an automatic check on every push.** GitHub starts a clean Linux machine, installs the project from scratch, and runs the tests and the build. The result is a ✓ or ✗ next to every commit, plus the badge in the README.

```yaml
# .github/workflows/ci.yml (simplified)
on: [push, pull_request]
jobs:
  backend:
    services:
      postgres: { image: postgres:18 }       # a throwaway database for the tests
    steps:
      - composer install
      - cp .env.example .env && php artisan key:generate
      - vendor/bin/pint --test                # code style
      - php artisan test                      # 104 Pest tests
  frontend:
    steps:
      - npm ci                                # exact versions from package-lock.json
      - npm run lint                          # oxlint
      - npm run build                         # TypeScript check + Vite build
```
```yaml
# Django equivalent: the same idea
- run: pip install -r requirements.txt
- run: python manage.py test                  # with a postgres service
- run: ruff check .
```

### Why it matters
- **"Works on my machine" → works on a clean machine.** A forgotten file, a package missing from the lock file, or a test that only passes with your local data shows up immediately.
- **The same versions as local and production:** PHP 8.5, PostgreSQL 18 (the tests need `pg_trgm` and row locks, so not SQLite), Node 22.
- **Reviewers see a green badge** without running anything.
- It was green on the first run: backend 37 s (104 tests), frontend 20 s.

### Choices to be able to explain
- **`npm ci` instead of `npm install`:** installs exactly what `package-lock.json` says and fails if the lock file is out of date. Reproducible builds.
- **`concurrency` / `cancel-in-progress`:** a new push cancels the old, still-running check. Saves minutes.
- **`permissions: contents: read`:** the workflow can only read the repo (least privilege).
- **Not a deploy gate:** Vercel and Render deploy on their own, so a red CI is a warning light, not a blocker. A real team would make deploys wait for green CI.

### README screenshots
- 6 WebP images (about 370 KB in total) of home, store, product, checkout and order with keys, plus one phone sheet. They were taken with headless Chrome from the local demo data, so they show only fake data.
- **Why:** the free server sleeps, and a reviewer reading the README sees the result before waiting a minute.

### Keeping the free server awake: `/api/ping`
- **The goal:** Render's free server sleeps after 15 idle minutes, and waking takes about a minute. A cron job (cron-job.org) calls the API every 10 minutes, so reviewers never wait.
- **The trap I found before setting it up:** Render calls its **health check path every few seconds** while the server is awake. Our `/api/health` runs `select 1` on the database, so an always-awake server would keep the **Neon database awake 24/7**. That is about 186 compute hours a month against 100 free; Neon would suspend the database mid-month, and the site would break.
- **The fix:** `GET /api/ping` returns `{"status":"ok"}` and **never touches the database**. Render's health check and the cron job use it. Neon sleeps after 5 idle minutes and wakes in under a second for a real visitor.
- **Proved by a test:** `DB::enableQueryLog()`, call `/api/ping`, expect an empty query log. I also checked that the same check *does* see the query of `/api/health`, so the test can really fail.
- **Django comparison:** a view that returns `JsonResponse({"status": "ok"})` without touching any model, for the load balancer's health check. That's common practice: liveness ("is the process up?") vs. readiness ("can it reach the database?").

---

## Final security check: simple attacks and how the app stops them

| Attack | What it means | How we stop it | Django equivalent |
|---|---|---|---|
| **IDOR** (Insecure Direct Object Reference) | Change `/orders/4` to `/orders/5` and see someone else's order | The query only searches **the logged-in user's own** orders: `$request->user()->orders()->findOrFail($id)`, so it returns 404, not 403 (it doesn't even reveal that the order exists) | `get_object_or_404(Order, pk=id, user=request.user)` |
| **XSS** (Cross-Site Scripting) | Put `<img src=x onerror=...>` in your name or a search, so it runs as code in other people's browsers | React **escapes** everything put in `{}` and shows it as text. We never use `dangerouslySetInnerHTML`. SVG covers escape titles and send a CSP that forbids scripts | Templates auto-escape `{{ }}`; `mark_safe` is like `dangerouslySetInnerHTML` |
| **SQL injection** | Type `' OR 1=1--` so it becomes part of the SQL | Eloquent and every raw piece use **placeholders** (`?`); the typed text is sent separately from the SQL | The ORM, or `cursor.execute(sql, [params])`, never f-strings |
| **Open redirect** | `/login?redirect=https://evil.example` sends you to a fake site after login | `safeRedirect` allows only paths on our own site (`/...`, not `//` or `/\`) | `url_has_allowed_host_and_scheme()` in `LoginView` |
| **Mass assignment** | Send `"id": 1` or `"is_admin": true` when registering | `#[Fillable(['name','email','password'])]` and `$request->validated()`: other fields are ignored | A `ModelForm` with `fields = [...]` |
| **Price tampering** | Change the price in the request | The server takes prices from the database; the sent price is only compared | Never trust `request.POST['price']` |
| **Password guessing** | Try thousands of passwords | 5 attempts per minute per email, 20 per IP; tokens expire after 7 days and only their hash is stored | `django-axes` or a rate limit |
| **CORS** | A foreign website calls our API from a visitor's browser | Only the frontend's address is allowed | `django-cors-headers` with `CORS_ALLOWED_ORIGINS` |
| **Clickjacking** | Our page inside an invisible frame on another site, so the user clicks "Pay" without knowing | `X-Frame-Options: DENY` and CSP `frame-ancestors 'none'` (in `frontend/vercel.json`); the browser refuses to show us in a frame | Django's `XFrameOptionsMiddleware` is **on by default**: a good point to mention |

**How it was checked:** existing Pest tests (IDOR, tampered price, rate limit, token expiry), live requests (IDs 1–12 with the demo account, fake tokens, injection inputs, CORS), headless Chrome on a local copy (XSS in name, search and URL, open redirect), and `composer audit` / `npm audit` (0 known vulnerabilities).

**Lesson:** Render's Cloudflare firewall blocked the injection inputs with 403 before they reached the app. So I repeated them against the local server: the app itself must be safe, not only the firewall in front of it.

### Security headers (added after the check)
- **What a header does:** the server tells the browser extra rules for this page. The browser enforces them, so they protect users even from a bug in our own code.
- **Content-Security-Policy (CSP)** is the most important. It's an allow-list of where the page may load things from:
  ```
  default-src 'self';  script-src 'self';  style-src 'self';
  img-src 'self' https://pikada-market-api.onrender.com;
  connect-src 'self' https://pikada-market-api.onrender.com;
  frame-ancestors 'none'
  ```
  - If an attacker managed to inject `<script src="https://evil.example/x.js">` or an inline `<script>`, the browser would **refuse to run it**. A stolen token also couldn't be sent anywhere, because `connect-src` only allows our API.
  - It's **defence in depth:** React escaping is the first wall, and the CSP is the second.
- **Why no `'unsafe-inline'`:** our CSS is built into files, and React sets `style={{…}}` through JavaScript, which CSP allows. So the strict policy works, as the test showed: 0 violations on every page.
- **How I tested it safely:** I served the production build locally with exactly the same headers and clicked through every page in headless Chrome, recording each blocked resource. A too strict CSP fails silently: the page just goes blank or loses its fonts. That's why I tested before deploying.
- **Django comparison:** `SecurityMiddleware` (`SECURE_CONTENT_TYPE_NOSNIFF`, `SECURE_REFERRER_POLICY`), `XFrameOptionsMiddleware`, and the `django-csp` package (built into Django 6 as `ContentSecurityPolicyMiddleware`). Our Laravel equivalent is the small `SecurityHeaders` middleware; for the website, Vercel sends the headers, because Laravel never serves those pages.
