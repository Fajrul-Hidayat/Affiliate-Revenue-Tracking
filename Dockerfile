FROM php:8.2-apache

# ── System dependencies ───────────────────────────────────────────────────────
RUN apt-get update && apt-get install -y \
    git curl unzip libpq-dev libzip-dev \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql bcmath zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# ── Composer ─────────────────────────────────────────────────────────────────
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ── Apache config: point DocumentRoot to /var/www/html/public ────────────────
RUN sed -ri -e 's!/var/www/html!/var/www/html/public!g' \
        /etc/apache2/sites-available/000-default.conf \
        /etc/apache2/sites-available/default-ssl.conf \
    && sed -ri -e 's!/var/www/!!/var/www/!g' \
        /etc/apache2/apache2.conf \
        /etc/apache2/conf-available/*.conf

# ── Apache AllowOverride for .htaccess ────────────────────────────────────────
RUN echo '<Directory /var/www/html/public>\n\
    Options -Indexes +FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# ── App source ────────────────────────────────────────────────────────────────
WORKDIR /var/www/html
COPY . .

# ── PHP dependencies ─────────────────────────────────────────────────────────
RUN composer install --no-dev --optimize-autoloader --no-interaction

# ── Permissions ───────────────────────────────────────────────────────────────
RUN chown -R www-data:www-data /var/www/html/storage \
        /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage \
        /var/www/html/bootstrap/cache

# ── Storage directories ───────────────────────────────────────────────────────
RUN mkdir -p storage/app/reports \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
    && chown -R www-data:www-data storage

# ── Entrypoint script ─────────────────────────────────────────────────────────
COPY docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Apache listens on $PORT from Render (default 80)
EXPOSE 80

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
