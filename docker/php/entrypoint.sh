#!/bin/sh
# Runs every time the container starts and prepares the project

cd /var/www/html

# Helper: run a command as the "laravel" user instead of root
as_laravel() { su laravel -s /bin/sh -c "$1"; }

# 1) Create .env if it does not exist
[ -f .env ] || as_laravel "cp .env.example .env"

# 2) Install the project packages
as_laravel "composer install --no-interaction"

# 3) Generate the app key if it is missing
grep -q '^APP_KEY=base64' .env || as_laravel "php artisan key:generate"

# 4) Create the database tables (if this fails, keep the site running)
as_laravel "php artisan migrate --force" || echo "WARNING: migrations failed - check .env"

# 5) Start PHP
exec "$@"
