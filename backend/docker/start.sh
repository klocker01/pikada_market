#!/bin/sh
# ------------------------------------------------------------------
# Runs every time the container starts on Render.
# ------------------------------------------------------------------
set -e  # stop at the first failing command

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

# Start Apache in the foreground ("exec" makes it the main process,
# so it receives Render's stop signals directly).
exec apache2-foreground
