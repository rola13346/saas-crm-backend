# 1) Start from an image that already has PHP 8.5
FROM php:8.5-fpm-bookworm

# 2) Install the tools and PHP extensions Laravel needs
#    (PostgreSQL, zip, intl, Redis)
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libicu-dev \
    && docker-php-ext-install pdo_pgsql bcmath pcntl zip intl \
    && pecl install redis && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

# 3) Get Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# 4) Create a normal user "laravel", run PHP as that user, and let git trust the project folder
RUN useradd -m -u 1000 laravel \
    && sed -i 's/^user = .*/user = laravel/; s/^group = .*/group = laravel/' /usr/local/etc/php-fpm.d/www.conf \
    && git config --system --add safe.directory '*'

# 5) Copy the startup script (and remove Windows line endings)
COPY docker/php/entrypoint.sh /entrypoint.sh
RUN sed -i 's/\r$//' /entrypoint.sh

# 6) Project folder, and what runs when the container starts
WORKDIR /var/www/html
ENTRYPOINT ["sh", "/entrypoint.sh"]
CMD ["php-fpm"]
