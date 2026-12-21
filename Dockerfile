# Stage 1: Builder — compile PHP extensions & install production dependencies
FROM php:8.4-cli-alpine AS builder

RUN apk add --no-cache \
    $PHPIZE_DEPS \
    libpq-dev \
    oniguruma-dev \
    libzip-dev \
    linux-headers \
    && docker-php-ext-install pdo_pgsql pgsql pcntl bcmath mbstring zip \
    && pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --no-progress

COPY . .

RUN sed -i 's/\r$//' /var/www/html/docker/entrypoint.sh \
    && composer dump-autoload --no-dev --optimize --no-interaction --no-scripts \
    && rm -f /var/www/html/bootstrap/cache/*.php

# Stage 2: Runtime — minimal image without compilers, composer, or root user
FROM php:8.4-cli-alpine AS runtime

RUN apk add --no-cache \
    libpq \
    libzip \
    oniguruma \
    curl

COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

RUN addgroup -S -g 1000 appgroup \
    && adduser -S -u 1000 -G appgroup -h /home/appuser -s /sbin/nologin appuser

WORKDIR /var/www/html

COPY --from=builder --chown=root:root /var/www/html /var/www/html

RUN chmod 755 /var/www/html/docker/entrypoint.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R appuser:appgroup /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

USER appuser

EXPOSE 8000

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["sh", "-c", "cd /var/www/html/public && exec php -S 0.0.0.0:8000 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]
