# Pikada Market: backend (Laravel API)

API-only Laravel application. See the [main README](../README.md) for setup, architecture and deployment.

Quick commands (run inside `backend/`):

| Command | What it does |
|---|---|
| `php artisan serve` | Start the API at http://localhost:8000 |
| `php artisan migrate` | Create or update database tables |
| `./vendor/bin/pest` | Run the tests (uses the `pikada_market_test` database) |
| `php artisan route:list --path=api` | List all API endpoints |
