# Wholesale Club (Phase 1)

Credit / installment wholesale platform — Laravel 12, MySQL, Blade + Tailwind.

**পুরো বাংলা গাইড: [GUIDE_BN.md](GUIDE_BN.md)** (সেটআপ কমান্ড, ফোল্ডার ম্যাপ, প্রতিটি ফাইলের কোড ও ব্যাখ্যা, cPanel ডিপ্লয়)।

Quick start:

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
# set DB_* in .env
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder   # optional demo data
php artisan storage:link && npm run build
php artisan serve   # http://127.0.0.1:8000/admin/login  (01700000000 / admin12345)
```
