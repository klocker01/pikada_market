#!/bin/sh
# ------------------------------------------------------------------
# Runs every time the container starts on Render.
# ------------------------------------------------------------------
set -e  # stop at the first failing command

# Fail fast with a clear message if the database settings are missing.
# (Without them Laravel silently falls back to 127.0.0.1 / database "laravel",
# which produces a confusing "connection refused" error.)
if [ -z "$DB_URL" ] && [ -z "$DB_HOST" ]; then
    echo "ERROR: DB_URL is not set. Add the Neon connection string as DB_URL in Render -> Environment." >&2
    exit 1
fi

# Render says which port to listen on through $PORT (default 10000).
# Apache listens on 80 by default, so we rewrite its config.
PORT="${PORT:-10000}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Cache config and routes: faster requests. This must run here, not in the
# Dockerfile, because the environment variables (DB_URL, APP_KEY...) only
# exist at runtime on Render.
php artisan config:cache
php artisan route:cache

# Create/update database tables. --force = allowed in production.
# (Render's free plan has no separate "pre-deploy" step, so we do it here.)
php artisan migrate --force

# Fill the demo catalog. The seeder only runs on an empty database,
# so restarts never duplicate data (see database/seeders/DatabaseSeeder.php).
php artisan db:seed --force

# Refill offers that buyers emptied, so the demo shop never runs out
# (see app/Console/Commands/RestockOffers.php). Non-fatal like the next step.
php artisan shop:restock || echo "WARNING: restock failed" >&2

# Delete login tokens that expired more than 24 hours ago. Render's free plan
# has no scheduled jobs, so we clean up on every start instead. A failure here
# must not stop the website, so it only prints a warning.
php artisan sanctum:prune-expired --hours=24 || echo "WARNING: could not prune expired tokens" >&2

# Start Apache in the foreground ("exec" makes it the main process,
# so it receives Render's stop signals directly).
exec apache2-foreground
