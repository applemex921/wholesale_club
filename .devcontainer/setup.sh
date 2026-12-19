#!/usr/bin/env bash
# Codespaces এ প্রথমবার একবার চলে: PHP এর gd/zip এক্সটেনশন, composer, .env (sqlite), ডাটাবেস + ডেমো ডাটা
set -e
cd "$(dirname "$0")/.."

echo "==> PHP gd + zip"
sudo apt-get update -y
sudo apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libzip-dev
sudo -E docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp
sudo -E docker-php-ext-install -j"$(nproc)" gd zip
# xdebug বন্ধ (সাইট দ্রুত চলবে)
sudo rm -f /usr/local/etc/php/conf.d/xdebug.ini || true

echo "==> composer install"
composer install --no-interaction --prefer-dist

echo "==> .env (sqlite)"
[ -f .env ] || cp .env.example .env
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/; s/^DB_DATABASE=.*/# DB_DATABASE=/' .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
touch database/database.sqlite

echo "==> database"
php artisan migrate --force
if [ "$(php artisan tinker --execute='echo App\Models\User::count();' 2>/dev/null | tail -n1)" = "0" ]; then
    php artisan db:seed --force
    php artisan db:seed --class=DemoSeeder --force
fi
php artisan storage:link || true
php artisan optimize:clear

echo "==> সব প্রস্তুত। লগইন: 01700000000 / admin12345"
