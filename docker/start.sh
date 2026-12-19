#!/usr/bin/env bash
# কন্টেইনার চালু হলে: .env, ডাটাবেস (sqlite), প্রথমবার ডেমো ডাটা, তারপর Apache
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env
# হোস্টিং এর Environment এ APP_KEY দিলে সেটাই (base64: ছাড়া দিলে যোগ করে নেয়), না দিলে নতুন
if [ -n "$APP_KEY" ] && [[ "$APP_KEY" != base64:* ]]; then export APP_KEY="base64:$APP_KEY"; fi
# key ঠিক ৩২ বাইট না হলে বাদ দিয়ে নতুন key বানায় (ভুল key তে সাইট 500 দেয়)
[ -n "$APP_KEY" ] || unset APP_KEY
if [ -n "$APP_KEY" ] && [ "$(php -r 'echo strlen(base64_decode(substr(getenv("APP_KEY"), 7), true) ?: "");')" != "32" ]; then unset APP_KEY; fi
if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64' .env; then php artisan key:generate --force; fi

# DB_CONNECTION না দিলে sqlite (ফ্রি হোস্টিং এর জন্য সবচেয়ে সহজ)
if [ -z "$DB_CONNECTION" ] || [ "$DB_CONNECTION" = "sqlite" ]; then
    export DB_CONNECTION=sqlite
    export DB_DATABASE=/var/www/html/database/database.sqlite
    touch "$DB_DATABASE"
fi
export APP_ENV="${APP_ENV:-production}" APP_DEBUG="${APP_DEBUG:-false}" LOG_CHANNEL="${LOG_CHANNEL:-stderr}" QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"

php artisan migrate --force
if [ "$(php artisan tinker --execute='echo App\Models\User::count();' 2>/dev/null | tail -n1)" = "0" ]; then
    php artisan db:seed --force
    if [ "${DEMO_DATA:-1}" = "1" ]; then php artisan db:seed --class=DemoSeeder --force || echo "Demo data skipped"; fi
fi
php artisan storage:link 2>/dev/null || true
php artisan optimize:clear >/dev/null
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database

# অটো কাজ (প্রফিট, কিস্তি, সাপ্লায়ার হিসাব) — প্রতি মিনিটে schedule:run
( while true; do php artisan schedule:run >/dev/null 2>&1; sleep 60; done ) &

exec apache2-foreground
