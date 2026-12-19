# Wholesale Club — একটা Docker ইমেজে পুরো সাইট (Render / Railway / যেকোনো Docker হোস্টিং)
# GitHub রিপো Render এ যুক্ত করলে Render এই ফাইল দেখে নিজেই সাইট বানিয়ে চালায়।
FROM php:8.2-apache-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libzip-dev unzip git sqlite3 \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd zip pdo_mysql opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Apache: সাইটের রুট = public/, পোর্ট = হোস্টিং এর দেওয়া $PORT (Render এ 10000)
ENV PORT=10000 APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && sed -ri 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-enabled/servername.conf \
    && printf 'upload_max_filesize=64M\npost_max_size=64M\nmemory_limit=512M\n' > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader --ignore-platform-req=php
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache database

COPY docker/start.sh /usr/local/bin/start.sh
RUN sed -i "s/\r$//" /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh
EXPOSE 10000
CMD ["/usr/local/bin/start.sh"]
