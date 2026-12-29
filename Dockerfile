FROM node:20-alpine AS node

FROM php:8.3-cli-alpine

# pdo_sqlite, sqlite3, mbstring, xml, dom dan curl sudah bawaan image resmi.
# Tambah hanya yang belum ada: pdo_mysql, zip, bcmath, intl.
RUN apk add --no-cache git unzip libzip-dev icu-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip bcmath intl

# Composer 2.8 dipakai karena 2.11 memblokir rilis Laravel 11 via advisory policy.
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

# Node dipakai Breeze saat membuild asset Tailwind/Vite.
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && mkdir -p /var/www /var/lib/sqlite \
    && chown 1000:1000 /var/lib/sqlite

WORKDIR /var/www

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint \
    && chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php", "artisan", "serve", "--host", "0.0.0.0", "--no-reload"]
