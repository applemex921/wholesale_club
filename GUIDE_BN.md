# Wholesale Club — Laravel 12 প্রজেক্ট গাইড
### Part 1: অ্যাডমিন প্যানেল + শপ ম্যানেজার প্যানেল + পুরো ব্যাকএন্ড

এই গাইড PDF ডকুমেন্টেশন (Phase 1, v1.0) এর A থেকে Z অনুসরণ করে বানানো। প্রতিটি ধাপে কোন ফোল্ডারে কোন কমান্ড চালাতে হবে, কোন ফাইল কোথায় থাকবে, আর সেই ফাইল কী কাজ করে, সব লেখা আছে। কোড ইংরেজিতে, ব্যাখ্যা বাংলায়। প্রতিটি কোড ফাইলের ভেতরেও বাংলা কমেন্ট দেওয়া আছে।

---

## ০. এক নজরে: কী তৈরি হয়েছে, কী বাকি

**এই পার্টে যা তৈরি ও টেস্ট করা হয়েছে:**

| PDF সেকশন | কী আছে |
|---|---|
| 3. রোল | `super_admin`, `shop_manager`, `shopkeeper` — role কলাম + `RoleMiddleware` + Policies |
| 5. ডাটাবেস | PDF এর সব টেবিল (country_id সহ, Phase 2-ready), টাকা DECIMAL(14,2), লেজার + balance_after |
| 5.3 লোকেশন সিডার | ৮ বিভাগ, ৬৪ জেলা, ৪৯৫ উপজেলা (বাংলা + ইংরেজি) |
| 6.1 লগইন | `/admin/login` (মোবাইল + পাসওয়ার্ড), ৫ বার ভুলে ১৫ মিনিট লক, দোকানদার approve/reject |
| 6.2 প্রোডাক্ট/স্টক | ক্যাটাগরি ও প্রোডাক্ট CRUD (ছবি resize), শপ-ভিত্তিক স্টক, stock_movements লগ |
| 6.3 অর্ডার | স্ট্যাটাস pending → confirmed → processing → delivered / cancelled, ক্যানসেলে সব অটো ফেরত, প্রিন্টযোগ্য ইনভয়েস |
| 6.4 ওয়ালেট | লেজার, অ্যাডমিন ম্যানুয়াল জমা/কর্তন (কারণ + অডিট লগ) |
| 6.5 ক্রেডিট ও কিস্তি | লিমিট, available_credit, কিস্তি হিসাব (শেষ কিস্তি = বাকি অংশ), পুরনো কিস্তি থেকে পেমেন্ট অ্যালোকেশন, overdue + অটো ব্লক/আনব্লক |
| 6.6 ভাউচার | mPDF দিয়ে বাংলা A4 PDF (ছবি, সিগনেচার, কথায় টাকা, স্ট্যাম্প ডিজাইন, QR, SHA-256), private storage, immutable ভার্সন, পাবলিক `/verify/{voucher_no}` |
| 6.7 পেমেন্ট | SSLCommerz init + IPN + validation API, idempotency, amount mismatch → failed, ম্যানুয়াল ক্যাশ এন্ট্রি |
| 6.8 SMS | Provider-agnostic SmsService (log / BulkSMSBD / Greenweb / SSL Wireless), queue + sms_logs |
| 6.9 প্যানেল | PDF এর টেবিলের সব পেজ, অ্যাডমিন সব শপ / ম্যানেজার শুধু নিজের শপ |
| 6.10 রিপোর্ট | সেলস, দৈনিক কালেকশন, বকেয়া, ক্রেডিট এক্সপোজার, শপ পারফরম্যান্স, ওয়ালেট স্টেটমেন্ট — CSV/Excel এক্সপোর্ট |
| 8. সিকিউরিটি | CSRF, Form Request, encrypted NID, private ফাইল, MIME/সাইজ লিমিট, rate limit, Policies (IDOR), অডিট লগ |
| 11. টেস্ট | ৭টি অটোমেটেড টেস্ট (কেস ৫, ৬, ৭, ৮, ৯, ১০, ১১, ১২, ১৩) — সব পাস |

**আমি যা চালিয়ে যাচাই করেছি:** অ্যাডমিন হিসেবে ৪৭টা পেজ খুলে সব 200 OK; শপ ম্যানেজার অন্য শপের অর্ডার/ভাউচার/প্ল্যান/দোকানদার খুললে 403; ডেমো ডাটায় PDF এর উদাহরণ হুবহু মিলেছে (৫,০০০ টাকা, দৈনিক ২০০ → ২৫ কিস্তি; ৬০০ দিলে ৩ কিস্তি paid, credit_used ৫,০০০ → ৪,৪০০); বাংলা ভাউচার PDF এ যুক্তাক্ষর ঠিক।

**পরের পার্টে (Part 2: দোকানদারের স্টোরফ্রন্ট) যা বাকি:** দোকানদার রেজিস্ট্রেশন + OTP + পাসওয়ার্ড রিসেট, প্রোডাক্ট ব্রাউজ, কার্ট, চেকআউট (ক্যামেরায় ছবি + signature_pad), ওয়ালেট টপআপ ও কিস্তি পরিশোধের পেজ, দোকানদারের হিস্ট্রি/ভাউচার পেজ। এগুলোর ব্যাকএন্ড (OrderService::place, PaymentService::initiate, otp_codes টেবিল, cart_items টেবিল) এই পার্টেই তৈরি আছে, শুধু দোকানদারের পেজ ও রুট বাকি। SMS রিমাইন্ডারের পেমেন্ট লিংক (`/pay`) Part 2 তে চালু হবে।

---

## ১. কম্পিউটারে যা লাগবে

| সফটওয়্যার | ভার্সন | চেক করার কমান্ড |
|---|---|---|
| PHP | 8.2 বা বেশি | `php -v` |
| PHP extension | gd, mbstring, intl, zip, pdo_mysql, fileinfo, openssl | `php -m` |
| Composer | 2.x | `composer -V` |
| Node.js + npm | Node 20 বা বেশি | `node -v` |
| MySQL | 8 (বা MariaDB 10.6+) | `mysql --version` |

Windows এ সহজ উপায়: **Laragon** (PHP + MySQL + Composer একসাথে) + Node.js আলাদা ইনস্টল। XAMPP ও চলবে।

---

## ২. প্রজেক্ট চালু করা (স্টেপ বাই স্টেপ)

### উপায় A (সহজ, রেকমেন্ডেড): zip থেকে

`wholesale-club.zip` আনজিপ করো, যেমন `C:\laragon\www\wholesale-club` বা `~/projects/wholesale-club`। তারপর **ওই ফোল্ডারের ভেতরে** টার্মিনাল খুলে নিচের কমান্ডগুলো একটা একটা করে চালাও:

```bash
# ১) PHP প্যাকেজ (vendor ফোল্ডার) ইনস্টল — composer.json দেখে সব নামায়
composer install

# ২) JS/CSS প্যাকেজ (node_modules) ইনস্টল
npm install

# ৩) .env ফাইল তৈরি (সব গোপন সেটিং এখানে থাকে)
cp .env.example .env          # Windows CMD হলে: copy .env.example .env

# ৪) APP_KEY তৈরি (NID এনক্রিপশন ও সেশনের জন্য জরুরি)
php artisan key:generate
```

এরপর `.env` ফাইল এডিটরে খুলে ডাটাবেস অংশ এভাবে বদলাও (MySQL এ আগে `wholesale_club` নামে একটা ডাটাবেস বানাও, collation `utf8mb4_unicode_ci`):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wholesale_club
DB_USERNAME=root
DB_PASSWORD=

APP_URL=http://127.0.0.1:8000
ADMIN_PHONE=01700000000      # প্রথম অ্যাডমিনের মোবাইল (লগইন আইডি)
ADMIN_PASSWORD=admin12345    # প্রথম লগইনের পর বদলে নিও
```

তারপর আবার একই ফোল্ডারে:

```bash
# ৫) সব টেবিল তৈরি + লোকেশন/সেটিংস/অ্যাডমিন সিড
php artisan migrate --seed

# ৬) (ঐচ্ছিক, শুধু টেস্টের জন্য) ডেমো শপ, প্রোডাক্ট, দোকানদার, অর্ডার, ভাউচার
php artisan db:seed --class=DemoSeeder

# ৭) প্রোডাক্টের ছবি দেখানোর জন্য public/storage লিংক
php artisan storage:link

# ৮) CSS/JS বিল্ড (ডিজাইন বদলালে আবার চালাতে হয়; ডেভেলপমেন্টে `npm run dev` চালু রাখলে অটো হয়)
npm run build

# ৯) সার্ভার চালু
php artisan serve
```

ব্রাউজারে যাও: **http://127.0.0.1:8000/admin/login**

| কে | মোবাইল | পাসওয়ার্ড |
|---|---|---|
| Super Admin | 01700000000 | admin12345 |
| সাভার শপ ম্যানেজার (ডেমো) | 01811111111 | manager123 |
| ধামরাই শপ ম্যানেজার (ডেমো) | 01822222222 | manager123 |

### SMS ও শিডিউলার লোকালি চালানো

SMS সরাসরি যায় না, কিউতে জমা হয়। আলাদা টার্মিনালে (একই ফোল্ডারে):

```bash
php artisan queue:work          # কিউতে থাকা SMS পাঠায় (SMS_DRIVER=log হলে storage/logs/laravel.log এ লেখে)
php artisan schedule:work       # লোকালে শিডিউলার চালু রাখে (রাত ১২:০৫, সকাল ৯টা কাজ)

# হাতে চালিয়ে দেখতে চাইলে:
php artisan installments:mark-overdue
php artisan installments:send-reminders
```

### টেস্ট চালানো

```bash
php artisan test
```

### উপায় B: একদম শূন্য থেকে নিজে বানাতে চাইলে

```bash
composer create-project laravel/laravel wholesale-club "^12.0"
cd wholesale-club
composer require mpdf/mpdf simplesoftwareio/simple-qrcode intervention/image-laravel
npm install
npm install --save-dev alpinejs signature_pad
```

তারপর নিচের "সব ফাইলের কোড" অংশের প্রতিটি ফাইল ঠিক ওই পাথে বানিয়ে কোড বসাও (যেটা আগে থেকে আছে সেটা পুরো রিপ্লেস করো), আর এগুলো zip থেকে কপি করো: `database/data/` (৩টা JSON), `resources/fonts/` (Hind Siliguri ফন্ট)। Laravel এর `resources/views/welcome.blade.php` আর `tests/*/ExampleTest.php` মুছে দাও। এরপর উপায় A এর ধাপ ৩ থেকে চালাও।

---

## ৩. ফোল্ডার ম্যাপ: কোন ফোল্ডার কী কাজ করে

```
wholesale-club/
├── app/
│   ├── Console/Commands/     ← শিডিউলড কাজ (overdue মার্ক, রিমাইন্ডার SMS)
│   ├── Exceptions/           ← BusinessException (বাংলা এরর মেসেজ)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/        ← অ্যাডমিন ও শপ ম্যানেজার প্যানেলের সব পেজ
│   │   │   ├── Auth/         ← লগইন/লগআউট
│   │   │   └── Payment/      ← SSLCommerz IPN/রিডাইরেক্ট
│   │   ├── Middleware/       ← RoleMiddleware (রোল চেক)
│   │   └── Requests/Admin/   ← ফর্ম ভ্যালিডেশন রুল
│   ├── Jobs/                 ← কিউ জব (SMS পাঠানো)
│   ├── Models/               ← টেবিলের মডেল ও রিলেশন
│   ├── Policies/             ← কে কোন রেকর্ড দেখতে পারবে
│   ├── Services/             ← ★ টাকা, ক্রেডিট, কিস্তি, অর্ডার, ভাউচার, পেমেন্ট, SMS, রিপোর্টের সব লজিক
│   └── Support/              ← Money (টাকার হিসাব), BanglaNumber (বাংলা অঙ্ক/কথায়)
├── bootstrap/app.php         ← মিডলওয়্যার, CSRF বাদ, এরর হ্যান্ডলিং
├── config/wholesale.php      ← SSLCommerz ও SMS কনফিগ
├── database/
│   ├── data/                 ← বিভাগ/জেলা/উপজেলা JSON
│   ├── migrations/           ← টেবিলের গঠন
│   └── seeders/              ← প্রাথমিক ডাটা
├── lang/bn/status.php        ← স্ট্যাটাসের বাংলা নাম
├── resources/
│   ├── css/app.css           ← Tailwind ও কমন ডিজাইন ক্লাস
│   ├── fonts/                ← ভাউচার PDF এর বাংলা ফন্ট
│   ├── js/app.js             ← Alpine.js, লোকেশন ড্রপডাউন
│   └── views/
│       ├── layouts/admin     ← প্যানেলের লেআউট + সাইডবার মেনু
│       ├── components/       ← <x-status>, <x-money>
│       ├── admin/            ← প্যানেলের সব পেজ (ফিচার অনুযায়ী ফোল্ডার)
│       ├── voucher/          ← ভাউচার PDF ডিজাইন + ভেরিফাই পেজ
│       └── payment/          ← পেমেন্ট রেজাল্ট পেজ
├── routes/
│   ├── web.php               ← সব URL
│   └── console.php           ← শিডিউল (কখন কোন কমান্ড চলবে)
├── storage/app/private/      ← দোকানদারের ছবি, NID, সিগনেচার, ভাউচার PDF (পাবলিক না)
├── storage/app/public/       ← প্রোডাক্টের ছবি (পাবলিক)
└── tests/Feature/            ← অটোমেটেড টেস্ট
```

## ৪. "এটা বদলাতে চাই — কোন ফাইলে যাব?"

| বদলাতে চাও | ফাইল |
|---|---|
| সাইডবারে মেনু যোগ/বাদ | `resources/views/layouts/admin.blade.php` এর `$menu` অ্যারে |
| বাটন/ইনপুট/কার্ডের ডিজাইন সব জায়গায় একসাথে | `resources/css/app.css` এর `@layer components` (তারপর `npm run build`) |
| স্ট্যাটাসের বাংলা নাম | `lang/bn/status.php` |
| স্ট্যাটাস ব্যাজের রং | `resources/views/components/status.blade.php` |
| নতুন সেটিং যোগ | `app/Models/Setting.php` (`DEFAULTS`) + `app/Http/Requests/Admin/SettingRequest.php` + `resources/views/admin/settings/edit.blade.php` |
| কিস্তির হিসাব / পেমেন্ট অ্যালোকেশন | `app/Services/InstallmentService.php` |
| ক্রেডিট লিমিট/ব্লকের নিয়ম | `app/Services/CreditService.php` |
| অর্ডার ক্যানসেলে কী ফেরত যাবে | `app/Services/OrderService.php` → `cancel()` |
| অর্ডার স্ট্যাটাসের ধাপ | `app/Models/Order.php` → `TRANSITIONS` |
| ভাউচারের ডিজাইন/লেখা | `resources/views/voucher/pdf.blade.php` |
| ভাউচারের শর্তাবলী | প্যানেলের সেটিংস পেজ (কোড বদলাতে হবে না) |
| ভাউচার নম্বরের ফরম্যাট | `app/Services/VoucherService.php` → `nextNumber()` |
| SMS এর লেখা | যে Service এ `$this->sms->send(...)` আছে (OrderService, InstallmentService, PaymentService, ShopkeeperController) |
| SMS প্রোভাইডার বদল | `.env` এ `SMS_DRIVER`, নতুন প্রোভাইডার হলে `app/Services/Sms/` এ নতুন ড্রাইভার |
| overdue/রিমাইন্ডারের সময় | `routes/console.php` |
| কে কোন পেজে ঢুকতে পারবে | `routes/web.php` (`role:` মিডলওয়্যার) ও `app/Policies/` |
| নতুন রিপোর্ট | `app/Services/ReportService.php` + `ReportController::REPORTS` + `routes/web.php` এর `whereIn` |
| লগইন লক কতবার/কত মিনিট | `app/Http/Controllers/Auth/AdminLoginController.php` |

## ৫. গুরুত্বপূর্ণ লজিক সহজ ভাষায়

**টাকা কোথায় বদলায়?** শুধু Services এ। যেমন ওয়ালেটে টাকা যোগ: `WalletService::credit()` → ইউজারের রো লক (`lockForUpdate`) → নতুন ব্যালেন্স হিসাব → নেগেটিভ হলে থামাও → `users.wallet_balance` আপডেট → `wallet_transactions` এ এন্ট্রি (balance_after সহ)। সব একটা `DB::transaction` এর ভেতরে, তাই মাঝপথে কিছু ভুল হলে কিছুই সেভ হয় না।

**ক্রেডিট অর্ডারের পুরো পথ (OrderService::place):** স্টক আছে কিনা → ছবি/সিগনেচার/সম্মতি আছে কিনা → `CreditService::assertCanUse` (approved? অ্যাকাউন্ট active? টোটাল ≤ available?) → অর্ডার তৈরি → স্টক রিজার্ভ → `credit_used += total` → কিস্তি প্ল্যান + সব কিস্তির রো → ভাউচার PDF → SMS।

**কিস্তির হিসাব:** `total_payable = total + service_charge`, কিস্তি সংখ্যা = `ceil(total_payable / daily)`, শেষ কিস্তি = বাকি অংশ। কিস্তির তারিখ শুরু হয় ডেলিভারির পরের দিন (সেটিংয়ে "কনফার্মের দিন" করা যায়) — অর্ডার ডেলিভারড হলে `InstallmentService::reschedule()` তারিখ ঠিক করে দেয়।

**পেমেন্ট অ্যালোকেশন:** টাকা সবচেয়ে পুরনো অপরিশোধিত কিস্তি থেকে ক্রমানুসারে বসে; বেশি দিলে পরের কিস্তিতে যায়। `credit_used` কমে আসল অংশ অনুযায়ী (`পরিশোধ × principal ÷ total_payable`)। সব শোধ হলে প্ল্যান completed + SMS।

**Overdue:** রাত ১২:০৫-এ due_date পার হওয়া কিস্তি overdue। সবচেয়ে পুরনো বকেয়া কিস্তি `overdue_block_days` (ডিফল্ট ৩) দিনের বেশি পুরনো হলে ক্রেডিট অটো ব্লক; পরিশোধ করলে অটো চালু। অ্যাডমিন হাতে ব্লক করলে অটো চালু হয় না।

**SSLCommerz:** টাকা যোগ হয় শুধু IPN এ, আর তাও validation API দিয়ে যাচাই করার পর (tran_id, amount, currency মিলিয়ে)। success/fail পেজে টাকা যোগ হয় না। একই tran_id দুবার এলে `status === success` দেখে কিছু করে না।

**শপ ম্যানেজার কী দেখে:** `AdminController::scopeShop()` / `currentShopFilter()` সব কুয়েরি তার শপে সীমাবদ্ধ করে; আর Policy প্রতিটি রেকর্ড খোলার সময় আবার চেক করে, তাই URL এ অন্য id বসালেও 403।

**একটা ছোট পরিবর্তন যা PDF এ সরাসরি ছিল না:** বর্তমান ওয়ালেট ব্যালেন্স রাখার জন্য `users.wallet_balance` কলাম যোগ করা হয়েছে (লেজার `wallet_transactions` এ থাকে, PDF অনুযায়ী)। ভাউচারের ফন্ট Noto Sans Bengali এর বদলে **Hind Siliguri** — কারণ Noto এর নতুন ভার্সন mPDF এ লোড হয় না (এরর দেয়); Hind Siliguri তে বাংলা যুক্তাক্ষর ঠিকঠাক আসে (যাচাই করা)। DomPDF ব্যবহার করা হয়নি।

---

## ৬. সব ফাইলের কোড (ধাপ অনুযায়ী)

> নোট: Laravel এর নিজের যে ফাইলগুলো বদলানো হয়নি (যেমন `cache`/`jobs` মাইগ্রেশন, `AppServiceProvider.php`, `resources/js/bootstrap.js`) সেগুলো এখানে নেই — ওগুলো যেমন আছে তেমন থাকবে। `config/app.php` এ শুধু একটা লাইন বদলানো: `'timezone' => env('APP_TIMEZONE', 'Asia/Dhaka'),`


### ধাপ ৩: কনফিগারেশন

প্রজেক্টের নিজস্ব সেটিং ও অ্যাপ বুটস্ট্র্যাপ।

#### 📄 `config/wholesale.php`

SSLCommerz ও SMS এর কনফিগ। মান আসে .env থেকে, কোডে পাসওয়ার্ড লেখা নেই।

```php
<?php

/*
| প্রজেক্টের নিজস্ব কনফিগ। আসল মান .env ফাইল থেকে আসে — কোডে কখনো
| পাসওয়ার্ড/API key হার্ডকোড করবে না। ব্যবহার: config('wholesale.sslcommerz.store_id')
*/

return [
    'sslcommerz' => [
        'store_id' => env('SSLC_STORE_ID'),
        'store_password' => env('SSLC_STORE_PASSWORD'),
        'sandbox' => env('SSLC_SANDBOX', true),
        'success_url' => env('SSLC_SUCCESS_URL', env('APP_URL') . '/payment/success'),
        'fail_url' => env('SSLC_FAIL_URL', env('APP_URL') . '/payment/fail'),
        'cancel_url' => env('SSLC_CANCEL_URL', env('APP_URL') . '/payment/cancel'),
        'ipn_url' => env('SSLC_IPN_URL', env('APP_URL') . '/payment/ipn'),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),   // log / bulksmsbd / greenweb / sslwireless
        'api_key' => env('SMS_API_KEY'),
        'sender_id' => env('SMS_SENDER_ID'),
        'bulksmsbd_url' => env('SMS_BULKSMSBD_URL', 'http://bulksmsbd.net/api/smsapi'),
        'greenweb_url' => env('SMS_GREENWEB_URL', 'https://api.greenweb.com.bd/api.php'),
        'sslwireless_url' => env('SMS_SSLWIRELESS_URL', 'https://smsplus.sslwireless.com/api/v3/send-sms'),
    ],

    // ছবি আপলোড লিমিট (KB)। PDF: ছবি ≤ ৩ MB
    'max_image_kb' => 3072,
];
```

#### 📄 `bootstrap/app.php`

মিডলওয়্যার alias (`role`), পেমেন্ট রুট CSRF থেকে বাদ, BusinessException ধরে বাংলা এরর মেসেজ দেখানো।

```php
<?php

use App\Exceptions\BusinessException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 'role:super_admin' এভাবে রুটে ব্যবহার করার জন্য alias
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // SSLCommerz সার্ভার থেকে POST আসে, তাই এই রুটগুলো CSRF চেক থেকে বাদ।
        // (IPN এ validation API ছাড়া কিছু বিশ্বাস করা হয় না — PaymentService দেখো)
        $middleware->validateCsrfTokens(except: [
            'payment/ipn',
            'payment/success',
            'payment/fail',
            'payment/cancel',
        ]);

        // লগইন না করা অবস্থায় প্যানেলে ঢুকলে কোথায় পাঠাবে
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin*') ? route('admin.login') : route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // বিজনেস রুল ভাঙা কোনো বাগ না, তাই লগ ফাইলে error হিসেবে লেখা হবে না
        $exceptions->dontReport(BusinessException::class);

        // বিজনেস রুল ভাঙলে আগের পেজে ফেরত গিয়ে লাল মেসেজ দেখাবে
        $exceptions->render(function (BusinessException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
```


### ধাপ ৪: ডাটাবেস মাইগ্রেশন (টেবিল তৈরি)

`database/migrations/` ফোল্ডার। `php artisan migrate` চালালে ফাইলের নামের ক্রমে টেবিল তৈরি হয়। PDF Section 5.3 এর সব টেবিল এখানে।

#### 📄 `database/migrations/0001_00_00_000000_create_location_tables.php`

countries, divisions, districts, upazilas।

```php
<?php

/*
|--------------------------------------------------------------------------
| লোকেশন টেবিল: countries → divisions → districts → upazilas
|--------------------------------------------------------------------------
| Phase 2-ready: countries টেবিলে আপাতত শুধু BD থাকবে (Section 5.2)।
| এই ফাইলের নাম 0001_00_... তাই users টেবিলের আগেই রান হবে
| (users.country_id এর foreign key এর জন্য)।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5)->unique();          // BD
            $table->string('currency_code', 5);           // BDT
            $table->string('currency_symbol', 5);         // ৳
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained();
            $table->string('name');
            $table->string('name_bn');
            $table->timestamps();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained();
            $table->string('name');
            $table->string('name_bn');
            $table->timestamps();
        });

        Schema::create('upazilas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained();
            $table->string('name');
            $table->string('name_bn');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upazilas');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('countries');
    }
};
```

#### 📄 `database/migrations/0001_01_01_000000_create_users_table.php`

users (role, phone, status, wallet_balance), sessions, password reset।

```php
<?php

/*
| users টেবিল: তিন ধরনের ইউজার একই টেবিলে, role কলাম দিয়ে আলাদা:
|   super_admin  = কোম্পানি মালিক / মূল অ্যাডমিন
|   shop_manager = প্রতিটি শপের ম্যানেজার
|   shopkeeper   = দোকানদার (কাস্টমার)
| wallet_balance: বর্তমান ওয়ালেট ব্যালেন্স। এটা শুধু WalletService বদলায়,
| প্রতিটি পরিবর্তনের লেজার wallet_transactions টেবিলে থাকে।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->string('role', 20)->default('shopkeeper')->index();
            $table->string('name');
            $table->string('phone', 20)->unique();
            $table->string('email')->nullable()->unique();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('password');
            $table->string('status', 20)->default('pending')->index(); // pending/active/blocked
            $table->decimal('wallet_balance', 14, 2)->default(0);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
```

#### 📄 `database/migrations/2026_12_10_000001_create_shops_and_profiles_tables.php`

shops ও shopkeeper_profiles।

```php
<?php

/*
| shops: এলাকাভিত্তিক শপ (প্রতি উপজেলায় ১–২টা)। manager_user_id = শপ ম্যানেজার।
| shopkeeper_profiles: দোকানদারের ব্যবসার তথ্য, ডকুমেন্ট ও ভেরিফিকেশন।
|   nid_no Laravel encrypted cast দিয়ে এনক্রিপ্ট হয়ে সেভ হয় (তাই text কলাম)।
|   photo_path / nid_photo_path → storage/app/private এ থাকে, public এ না।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->foreignId('upazila_id')->constrained();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->foreignId('manager_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_default')->default(false); // একই উপজেলায় ২টা শপ থাকলে কোনটা ডিফল্ট
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('shopkeeper_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('business_name');
            $table->string('owner_name');
            $table->text('nid_no')->nullable();                 // encrypted
            $table->string('trade_license_no')->nullable();
            $table->string('address')->nullable();
            $table->foreignId('division_id')->nullable()->constrained();
            $table->foreignId('district_id')->nullable()->constrained();
            $table->foreignId('upazila_id')->nullable()->constrained();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->string('nid_photo_path')->nullable();
            $table->string('verification_status', 20)->default('pending')->index(); // pending/approved/rejected
            $table->string('rejection_reason')->nullable();
            $table->boolean('manager_recommended')->default(false); // শপ ম্যানেজারের "ভেরিফাই সুপারিশ"
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopkeeper_profiles');
        Schema::dropIfExists('shops');
    }
};
```

#### 📄 `database/migrations/2026_12_10_000002_create_catalog_tables.php`

categories, products, shop_stocks, stock_movements।

```php
<?php

/*
| ক্যাটালগ ও ইনভেন্টরি:
|   categories      → প্রোডাক্ট ক্যাটাগরি (parent_id দিয়ে সাব-ক্যাটাগরি)
|   products        → প্রোডাক্ট (দাম সবার জন্য এক)
|   shop_stocks     → কোন শপে কোন প্রোডাক্ট কতটা আছে (shop_id+product_id unique)
|   stock_movements → স্টকের প্রতিটি পরিবর্তনের লগ (in/out/adjust)
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->foreignId('category_id')->constrained();
            $table->string('name');
            $table->string('sku')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();          // storage/app/public/products (পাবলিক ছবি)
            $table->decimal('price', 14, 2);
            $table->string('unit', 30)->default('pcs');   // pcs, kg, box, carton ...
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('shop_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();
            $table->unique(['shop_id', 'product_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_stock_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                    // in / out / adjust
            $table->integer('qty');                        // adjust হলে +/− হতে পারে
            $table->integer('balance_after');
            $table->nullableMorphs('reference');           // reference_type, reference_id (যেমন Order)
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('shop_stocks');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
```

#### 📄 `database/migrations/2026_12_10_000003_create_order_tables.php`

cart_items, orders, order_items।

```php
<?php

/*
| কার্ট ও অর্ডার:
|   cart_items  → দোকানদারের কার্ট (DB ভিত্তিক)
|   orders      → অর্ডার। payment_type: wallet / gateway / credit
|                 status: pending → confirmed → processing → delivered | cancelled
|   order_items → অর্ডারের লাইন; product_name_snapshot রাখা হয় যাতে পরে প্রোডাক্টের
|                 নাম/দাম বদলালেও পুরনো অর্ডার ঠিক থাকে।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('qty');
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no')->unique();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->foreignId('shopkeeper_id')->constrained('users');
            $table->foreignId('shop_id')->constrained();
            $table->string('payment_type', 20);            // wallet / gateway / credit
            $table->string('payment_status', 20)->default('unpaid'); // unpaid / paid / credit / refunded
            $table->decimal('subtotal', 14, 2);
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->string('status', 20)->default('pending')->index();
            $table->json('address_snapshot')->nullable();
            $table->string('photo_path')->nullable();      // ক্রেডিট অর্ডারে তোলা ছবি (private)
            $table->string('signature_path')->nullable();  // ডিজিটাল সিগনেচার PNG (private)
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->string('product_name_snapshot');
            $table->decimal('unit_price', 14, 2);
            $table->integer('qty');
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
    }
};
```

#### 📄 `database/migrations/2026_12_10_000004_create_finance_tables.php`

wallet/credit লেজার, installment_plans, installments, payments, vouchers।

```php
<?php

/*
| টাকা-পয়সার টেবিল (সব টাকার কলাম DECIMAL(14,2), কখনো float না):
|   wallet_transactions → ওয়ালেট লেজার (প্রতি এন্ট্রিতে balance_after)
|   credit_accounts     → দোকানদারের ক্রেডিট লিমিট ও ব্যবহার
|   credit_transactions → ক্রেডিট লেজার (reserve/release/consume/repay/adjust)
|   installment_plans   → ক্রেডিট অর্ডারের কিস্তি প্ল্যান
|   installments        → প্রতিদিনের কিস্তির রো
|   payments            → SSLCommerz / ম্যানুয়াল পেমেন্ট (tran_id unique = idempotency)
|   vouchers            → ক্রেডিট ভাউচার PDF (immutable, version সহ)
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('type', 10);                    // credit / debit
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->string('reason', 30);                  // topup / order / refund / admin_adjust
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('credit_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->decimal('credit_used', 14, 2)->default(0);
            $table->string('status', 20)->default('active'); // active / blocked
            $table->string('blocked_reason')->nullable();   // overdue / admin
            $table->timestamps();
        });

        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('type', 20);                    // reserve / release / consume / repay / adjust
            $table->decimal('amount', 14, 2);
            $table->decimal('used_after', 14, 2);
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('installment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained();
            $table->foreignId('user_id')->constrained();
            $table->decimal('principal', 14, 2);
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('total_payable', 14, 2);
            $table->decimal('daily_amount', 14, 2);
            $table->integer('total_installments');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('active')->index(); // active/completed/defaulted/cancelled
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('installment_plans')->cascadeOnDelete();
            $table->integer('sequence');
            $table->date('due_date')->index();
            $table->decimal('amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('pending')->index(); // pending/partial/paid/overdue
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('purpose', 30);                 // wallet_topup / installment / order
            $table->foreignId('plan_id')->nullable()->constrained('installment_plans');
            $table->foreignId('order_id')->nullable()->constrained();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 5)->default('BDT');
            $table->string('gateway', 20);                 // sslcommerz / manual
            $table->string('tran_id')->unique();
            $table->string('val_id')->nullable();
            $table->string('status', 20)->default('initiated')->index(); // initiated/success/failed/cancelled
            $table->string('receipt_no')->nullable();      // ম্যানুয়াল ক্যাশ রিসিপ্ট নং
            $table->json('raw_response')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no')->unique();        // WC-YYYYMM-000123
            $table->foreignId('order_id')->constrained();
            $table->foreignId('plan_id')->nullable()->constrained('installment_plans');
            $table->integer('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->string('pdf_path');
            $table->string('hash', 64);                    // SHA-256
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('installments');
        Schema::dropIfExists('installment_plans');
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('credit_accounts');
        Schema::dropIfExists('wallet_transactions');
    }
};
```

#### 📄 `database/migrations/2026_12_10_000005_create_system_tables.php`

sms_logs, settings, activity_logs, otp_codes।

```php
<?php

/*
| সিস্টেম টেবিল:
|   sms_logs      → পাঠানো সব SMS এর লগ
|   settings      → key/value সেটিংস (service_charge_percent, min_daily_installment ...)
|   activity_logs → অ্যাডমিন অ্যাকশনের অডিট (কে, কখন, কী বদলালো)
|   otp_codes     → রেজিস্ট্রেশন/পাসওয়ার্ড রিসেট OTP
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->text('message');
            $table->string('type', 40);
            $table->string('status', 20)->default('queued'); // queued / sent / failed
            $table->text('provider_response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->nullableMorphs('subject');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('purpose', 20);                 // register / reset
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('sms_logs');
    }
};
```


### ধাপ ৫: মডেল (Models)

`app/Models/` — প্রতিটি টেবিলের জন্য একটা PHP ক্লাস। রিলেশন (কোন টেবিল কোনটার সাথে যুক্ত) ও cast এখানে।

#### 📄 `app/Models/User.php`

সব ইউজার; রোল চেক (`isSuperAdmin()`, `isShopManager()`), রিলেশন।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * সব ইউজার (অ্যাডমিন, শপ ম্যানেজার, দোকানদার)।
 * role কলাম দেখে বোঝা যায় কে কোন ধরনের ইউজার।
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_SHOP_MANAGER = 'shop_manager';
    public const ROLE_SHOPKEEPER = 'shopkeeper';

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = [
        'country_id', 'role', 'name', 'phone', 'email', 'password', 'status', 'phone_verified_at', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'wallet_balance' => 'decimal:2',
        ];
    }

    // ---------- রোল চেক ----------
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isShopManager(): bool
    {
        return $this->role === self::ROLE_SHOP_MANAGER;
    }

    public function isShopkeeper(): bool
    {
        return $this->role === self::ROLE_SHOPKEEPER;
    }

    // ---------- রিলেশন ----------
    public function profile()
    {
        return $this->hasOne(ShopkeeperProfile::class);
    }

    /** শপ ম্যানেজার হলে তার শপ */
    public function managedShop()
    {
        return $this->hasOne(Shop::class, 'manager_user_id');
    }

    public function creditAccount()
    {
        return $this->hasOne(CreditAccount::class);
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function creditTransactions()
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'shopkeeper_id');
    }

    public function installmentPlans()
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    /** শপ ম্যানেজার হলে তার শপের id, নাহলে null */
    public function managedShopId(): ?int
    {
        return $this->isShopManager() ? $this->managedShop?->id : null;
    }
}
```

#### 📄 `app/Models/ShopkeeperProfile.php`

দোকানদারের প্রোফাইল; NID এনক্রিপ্টেড, `maskedNid()`।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** দোকানদারের প্রোফাইল ও ভেরিফিকেশন তথ্য। */
class ShopkeeperProfile extends Model
{
    protected $fillable = [
        'user_id', 'business_name', 'owner_name', 'nid_no', 'trade_license_no', 'address',
        'division_id', 'district_id', 'upazila_id', 'shop_id', 'photo_path', 'nid_photo_path',
        'verification_status', 'rejection_reason', 'manager_recommended', 'credit_limit', 'verified_by', 'verified_at',
    ];

    protected $casts = [
        'nid_no' => 'encrypted',          // NID ডাটাবেসে এনক্রিপ্ট হয়ে থাকে
        'credit_limit' => 'decimal:2',
        'verified_at' => 'datetime',
        'manager_recommended' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function upazila()
    {
        return $this->belongsTo(Upazila::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isApproved(): bool
    {
        return $this->verification_status === 'approved';
    }

    /** NID এর শুধু শেষ ৪ ডিজিট দেখাও, বাকিটা মাস্ক (ভাউচার/লিস্টে) */
    public function maskedNid(): string
    {
        $nid = (string) $this->nid_no;
        if (strlen($nid) <= 4) {
            return $nid;
        }

        return str_repeat('*', strlen($nid) - 4) . substr($nid, -4);
    }
}
```

#### 📄 `app/Models/Shop.php`

শপ।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** এলাকাভিত্তিক শপ। প্রতিটি শপ একটি উপজেলার, একজন ম্যানেজার থাকে। */
class Shop extends Model
{
    use SoftDeletes;

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = ['country_id', 'upazila_id', 'name', 'address', 'phone', 'manager_user_id', 'is_default', 'status'];

    protected $casts = ['is_default' => 'boolean'];

    public function upazila()
    {
        return $this->belongsTo(Upazila::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    public function stocks()
    {
        return $this->hasMany(ShopStock::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function shopkeepers()
    {
        return $this->hasMany(ShopkeeperProfile::class);
    }
}
```

#### 📄 `app/Models/Country.php`

দেশ।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** দেশ (Phase 1-এ শুধু BD)। */
class Country extends Model
{
    protected $fillable = ['name', 'code', 'currency_code', 'currency_symbol', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function divisions()
    {
        return $this->hasMany(Division::class);
    }
}
```

#### 📄 `app/Models/Division.php`

বিভাগ।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** বিভাগ (৮টি)। */
class Division extends Model
{
    protected $fillable = ['id', 'country_id', 'name', 'name_bn'];

    public function districts()
    {
        return $this->hasMany(District::class);
    }
}
```

#### 📄 `app/Models/District.php`

জেলা।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** জেলা (৬৪টি)। */
class District extends Model
{
    protected $fillable = ['id', 'division_id', 'name', 'name_bn'];

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function upazilas()
    {
        return $this->hasMany(Upazila::class);
    }
}
```

#### 📄 `app/Models/Upazila.php`

উপজেলা।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** উপজেলা/থানা (৪৯৫টি)। শপ এলাকা নির্ধারণ হয় উপজেলা দিয়ে। */
class Upazila extends Model
{
    protected $fillable = ['id', 'district_id', 'name', 'name_bn'];

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function shops()
    {
        return $this->hasMany(Shop::class);
    }

    /** "উপজেলা, জেলা" আকারে পুরো নাম */
    public function getFullNameBnAttribute(): string
    {
        return $this->name_bn . ', ' . ($this->district?->name_bn ?? '');
    }
}
```

#### 📄 `app/Models/Category.php`

ক্যাটাগরি।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** প্রোডাক্ট ক্যাটাগরি। parent_id থাকলে সেটা সাব-ক্যাটাগরি। */
class Category extends Model
{
    use SoftDeletes;

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = ['country_id', 'name', 'slug', 'parent_id', 'status'];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
```

#### 📄 `app/Models/Product.php`

প্রোডাক্ট।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/** প্রোডাক্ট। দাম সব দোকানদারের জন্য এক (ক্রেডিটেও একই দাম)। */
class Product extends Model
{
    use SoftDeletes;

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = ['country_id', 'category_id', 'name', 'sku', 'description', 'image', 'price', 'unit', 'status'];

    protected $casts = ['price' => 'decimal:2'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stocks()
    {
        return $this->hasMany(ShopStock::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
```

#### 📄 `app/Models/ShopStock.php`

শপের স্টক।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একটি শপে একটি প্রোডাক্টের স্টক। পরিবর্তন শুধু StockService দিয়ে। */
class ShopStock extends Model
{
    protected $fillable = ['shop_id', 'product_id', 'quantity'];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
```

#### 📄 `app/Models/StockMovement.php`

স্টক লগ।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** স্টকের প্রতিটি পরিবর্তনের লগ। */
class StockMovement extends Model
{
    protected $fillable = ['shop_stock_id', 'type', 'qty', 'balance_after', 'reference_type', 'reference_id', 'note', 'created_by'];

    public function shopStock()
    {
        return $this->belongsTo(ShopStock::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
```

#### 📄 `app/Models/CartItem.php`

কার্ট আইটেম (স্টোরফ্রন্টে লাগবে)।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** দোকানদারের কার্টের আইটেম। */
class CartItem extends Model
{
    protected $fillable = ['user_id', 'product_id', 'qty'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
```

#### 📄 `app/Models/Order.php`

অর্ডার; কোন স্ট্যাটাস থেকে কোনটায় যাওয়া যাবে (`TRANSITIONS`)।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** অর্ডার। স্ট্যাটাস বদলানো/ক্যানসেল শুধু OrderService দিয়ে। */
class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'processing', 'delivered', 'cancelled'];

    /** কোন স্ট্যাটাস থেকে কোন স্ট্যাটাসে যাওয়া যাবে */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = [
        'order_no', 'country_id', 'shopkeeper_id', 'shop_id', 'payment_type', 'payment_status', 'subtotal',
        'service_charge', 'total', 'status', 'address_snapshot', 'photo_path', 'signature_path', 'terms_accepted_at',
        'placed_at', 'confirmed_at', 'processing_at', 'delivered_at', 'cancelled_at', 'cancel_reason',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'service_charge' => 'decimal:2',
        'total' => 'decimal:2',
        'address_snapshot' => 'array',
        'terms_accepted_at' => 'datetime',
        'placed_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'processing_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function shopkeeper()
    {
        return $this->belongsTo(User::class, 'shopkeeper_id');
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function plan()
    {
        return $this->hasOne(InstallmentPlan::class);
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function currentVoucher()
    {
        return $this->hasOne(Voucher::class)->where('is_current', true);
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true);
    }
}
```

#### 📄 `app/Models/OrderItem.php`

অর্ডার আইটেম।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'product_name_snapshot', 'unit_price', 'qty', 'line_total'];

    protected $casts = ['unit_price' => 'decimal:2', 'line_total' => 'decimal:2'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
```

#### 📄 `app/Models/WalletTransaction.php`

ওয়ালেট লেজার।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ওয়ালেট লেজারের একটি এন্ট্রি। কখনো এডিট/ডিলিট করা হয় না। */
class WalletTransaction extends Model
{
    protected $fillable = ['user_id', 'type', 'amount', 'balance_after', 'reason', 'reference_type', 'reference_id', 'note', 'created_by'];

    protected $casts = ['amount' => 'decimal:2', 'balance_after' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
```

#### 📄 `app/Models/CreditAccount.php`

ক্রেডিট অ্যাকাউন্ট; `available()` = limit − used।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** দোকানদারের ক্রেডিট অ্যাকাউন্ট। available = limit − used। */
class CreditAccount extends Model
{
    protected $fillable = ['user_id', 'credit_limit', 'credit_used', 'status', 'blocked_reason'];

    protected $casts = ['credit_limit' => 'decimal:2', 'credit_used' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function available(): string
    {
        return \App\Support\Money::sub($this->credit_limit, $this->credit_used);
    }
}
```

#### 📄 `app/Models/CreditTransaction.php`

ক্রেডিট লেজার।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ক্রেডিট লেজারের একটি এন্ট্রি। */
class CreditTransaction extends Model
{
    protected $fillable = ['user_id', 'type', 'amount', 'used_after', 'reference_type', 'reference_id', 'note', 'created_by'];

    protected $casts = ['amount' => 'decimal:2', 'used_after' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
```

#### 📄 `app/Models/InstallmentPlan.php`

কিস্তি প্ল্যান; `remaining()`।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ক্রেডিট অর্ডারের কিস্তি প্ল্যান। */
class InstallmentPlan extends Model
{
    protected $fillable = [
        'order_id', 'user_id', 'principal', 'service_charge', 'total_payable', 'daily_amount', 'total_installments',
        'start_date', 'end_date', 'paid_amount', 'status', 'completed_at',
    ];

    protected $casts = [
        'principal' => 'decimal:2',
        'service_charge' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'daily_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function installments()
    {
        return $this->hasMany(Installment::class, 'plan_id')->orderBy('sequence');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'plan_id');
    }

    public function remaining(): string
    {
        return \App\Support\Money::sub($this->total_payable, $this->paid_amount);
    }
}
```

#### 📄 `app/Models/Installment.php`

একটি কিস্তি; `due()`।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একদিনের কিস্তি। */
class Installment extends Model
{
    protected $fillable = ['plan_id', 'sequence', 'due_date', 'amount', 'paid_amount', 'status', 'paid_at'];

    protected $casts = [
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(InstallmentPlan::class, 'plan_id');
    }

    public function due(): string
    {
        return \App\Support\Money::sub($this->amount, $this->paid_amount);
    }
}
```

#### 📄 `app/Models/Payment.php`

পেমেন্ট।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একটি পেমেন্ট (SSLCommerz বা ম্যানুয়াল ক্যাশ)। */
class Payment extends Model
{
    protected $fillable = [
        'user_id', 'purpose', 'plan_id', 'order_id', 'amount', 'currency', 'gateway', 'tran_id', 'val_id', 'status',
        'receipt_no', 'raw_response', 'note', 'collected_by', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'raw_response' => 'array',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(InstallmentPlan::class, 'plan_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }
}
```

#### 📄 `app/Models/Voucher.php`

ভাউচার।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ক্রেডিট ভাউচার। একবার তৈরি হলে বদলানো যায় না; নতুন version হয়। */
class Voucher extends Model
{
    protected $fillable = ['voucher_no', 'order_id', 'plan_id', 'version', 'is_current', 'pdf_path', 'hash', 'generated_at'];

    protected $casts = ['generated_at' => 'datetime', 'is_current' => 'boolean'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function plan()
    {
        return $this->belongsTo(InstallmentPlan::class, 'plan_id');
    }
}
```

#### 📄 `app/Models/Setting.php`

সেটিংস + সব ডিফল্ট মান (`DEFAULTS`)।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * key/value সেটিংস। ব্যবহার:
 *   Setting::get('min_daily_installment', 100)
 *   Setting::set('service_charge_percent', 5)
 * সব মান ক্যাশে থাকে, set() করলে ক্যাশ মুছে যায়।
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** সব সেটিংস ও তাদের ডিফল্ট মান (PDF Section 14 অনুযায়ী) */
    public const DEFAULTS = [
        'company_name' => 'Wholesale Club',
        'company_phone' => '',
        'company_address' => '',
        'company_representative' => 'অনুমোদিত প্রতিনিধি',
        'service_charge_type' => 'percent',     // percent / fixed
        'service_charge_percent' => '0',
        'service_charge_fixed' => '0',
        'min_daily_installment' => '100',
        'max_daily_installment' => '5000',
        'daily_installment_presets' => '100,200,300,500',
        'overdue_block_days' => '3',
        'installment_start' => 'after_delivery', // after_delivery / on_confirm
        'late_fee_enabled' => '0',
        'late_fee_amount' => '0',
        'trade_license_required' => '0',
        'allow_wallet_before_approval' => '1',
        'voucher_terms' => "১. দোকানদার প্রতিদিন নির্ধারিত কিস্তি পরিশোধ করতে বাধ্য থাকবেন।\n২. কিস্তি বকেয়া থাকলে নতুন ক্রেডিট অর্ডার বন্ধ থাকবে।\n৩. পণ্য বুঝে পাওয়ার পর কোনো অভিযোগ গ্রহণযোগ্য নয়।\n৪. এই ভাউচার কোম্পানি ও দোকানদারের মধ্যে ক্রেডিট লেনদেনের ডিজিটাল প্রমাণ।",
    ];

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }
}
```

#### 📄 `app/Models/ActivityLog.php`

অডিট লগ।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** অ্যাডমিন অ্যাকশনের অডিট লগ। */
class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'old_values', 'new_values', 'ip', 'created_at'];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subject()
    {
        return $this->morphTo();
    }
}
```

#### 📄 `app/Models/SmsLog.php`

SMS লগ।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    protected $fillable = ['user_id', 'phone', 'message', 'type', 'status', 'provider_response', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
```

#### 📄 `app/Models/OtpCode.php`

OTP।

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    protected $fillable = ['phone', 'purpose', 'code_hash', 'attempts', 'expires_at', 'used_at'];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];
}
```


### ধাপ ৬: হেল্পার ও Services (ব্যবসার মূল লজিক)

PDF এর নিয়ম: টাকা-পয়সার সব লজিক শুধু Services এ। Controller শুধু Service কল করে। টাকা বদলের প্রতিটি কাজ `DB::transaction()` + `lockForUpdate()` দিয়ে।

#### 📄 `app/Support/Money.php`

টাকার নিরাপদ হিসাব (পয়সায় integer)। float এর ভুল এড়াতে।

```php
<?php

namespace App\Support;

/**
 * টাকার হিসাব নিরাপদে করার হেল্পার।
 * float দিয়ে হিসাব করলে ০.১ + ০.২ ≠ ০.৩ এর মতো ভুল হয়, তাই সব হিসাব
 * পয়সায় (integer) করা হয়, তারপর আবার টাকায় (2 decimal string) ফেরত।
 *
 *   Money::toPaisa('200.50')  → 20050
 *   Money::fromPaisa(20050)   → '200.50'
 *   Money::sub('5000', '600') → '4400.00'
 */
class Money
{
    public static function toPaisa($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromPaisa(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }

    public static function add($a, $b): string
    {
        return self::fromPaisa(self::toPaisa($a) + self::toPaisa($b));
    }

    public static function sub($a, $b): string
    {
        return self::fromPaisa(self::toPaisa($a) - self::toPaisa($b));
    }

    public static function cmp($a, $b): int
    {
        return self::toPaisa($a) <=> self::toPaisa($b);
    }

    /** দেখানোর জন্য: ৳ 5,000.00 */
    public static function format($amount): string
    {
        return '৳ ' . number_format((float) $amount, 2);
    }
}
```

#### 📄 `app/Support/BanglaNumber.php`

বাংলা অঙ্ক ও "কথায় টাকা" (ভাউচারের জন্য)।

```php
<?php

namespace App\Support;

/**
 * বাংলা সংখ্যা হেল্পার:
 *   BanglaNumber::digits('2026-12-10') → '২০২৬-১২-১০'
 *   BanglaNumber::toWords(5250)        → 'পাঁচ হাজার দুই শত পঞ্চাশ'
 * ভাউচারে "ক্রেডিটের মোট পরিমাণ (কথায়)" লিখতে ব্যবহার হয়।
 */
class BanglaNumber
{
    private const DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    private const WORDS = [
        'শূন্য', 'এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়',
        'দশ', 'এগারো', 'বারো', 'তেরো', 'চৌদ্দ', 'পনেরো', 'ষোল', 'সতেরো', 'আঠারো', 'উনিশ',
        'বিশ', 'একুশ', 'বাইশ', 'তেইশ', 'চব্বিশ', 'পঁচিশ', 'ছাব্বিশ', 'সাতাশ', 'আটাশ', 'ঊনত্রিশ',
        'ত্রিশ', 'একত্রিশ', 'বত্রিশ', 'তেত্রিশ', 'চৌত্রিশ', 'পঁয়ত্রিশ', 'ছত্রিশ', 'সাঁইত্রিশ', 'আটত্রিশ', 'ঊনচল্লিশ',
        'চল্লিশ', 'একচল্লিশ', 'বিয়াল্লিশ', 'তেতাল্লিশ', 'চুয়াল্লিশ', 'পঁয়তাল্লিশ', 'ছেচল্লিশ', 'সাতচল্লিশ', 'আটচল্লিশ', 'ঊনপঞ্চাশ',
        'পঞ্চাশ', 'একান্ন', 'বায়ান্ন', 'তিপ্পান্ন', 'চুয়ান্ন', 'পঞ্চান্ন', 'ছাপ্পান্ন', 'সাতান্ন', 'আটান্ন', 'ঊনষাট',
        'ষাট', 'একষট্টি', 'বাষট্টি', 'তেষট্টি', 'চৌষট্টি', 'পঁয়ষট্টি', 'ছেষট্টি', 'সাতষট্টি', 'আটষট্টি', 'ঊনসত্তর',
        'সত্তর', 'একাত্তর', 'বাহাত্তর', 'তিয়াত্তর', 'চুয়াত্তর', 'পঁচাত্তর', 'ছিয়াত্তর', 'সাতাত্তর', 'আটাত্তর', 'ঊনআশি',
        'আশি', 'একাশি', 'বিরাশি', 'তিরাশি', 'চুরাশি', 'পঁচাশি', 'ছিয়াশি', 'সাতাশি', 'আটাশি', 'ঊননব্বই',
        'নব্বই', 'একানব্বই', 'বিরানব্বই', 'তিরানব্বই', 'চুরানব্বই', 'পঁচানব্বই', 'ছিয়ানব্বই', 'সাতানব্বই', 'আটানব্বই', 'নিরানব্বই',
    ];

    public static function digits($value): string
    {
        return strtr((string) $value, array_combine(range(0, 9), self::DIGITS));
    }

    /** টাকা দেখানো বাংলা অঙ্কে: ৳ ৫,২৫০.০০ */
    public static function money($amount): string
    {
        return '৳ ' . self::digits(number_format((float) $amount, 2));
    }

    public static function toWords(int $n): string
    {
        if ($n === 0) {
            return self::WORDS[0];
        }

        $parts = [];
        foreach ([[10000000, 'কোটি'], [100000, 'লক্ষ'], [1000, 'হাজার'], [100, 'শত']] as [$unit, $label]) {
            if ($n >= $unit) {
                $count = intdiv($n, $unit);
                $parts[] = ($unit === 10000000 ? self::toWords($count) : self::WORDS[$count]) . ' ' . $label;
                $n %= $unit;
            }
        }
        if ($n > 0) {
            $parts[] = self::WORDS[$n];
        }

        return implode(' ', $parts);
    }

    /** "পাঁচ হাজার দুই শত পঞ্চাশ টাকা মাত্র" (পয়সা থাকলে "... টাকা পঞ্চাশ পয়সা মাত্র") */
    public static function takaInWords($amount): string
    {
        $paisa = Money::toPaisa($amount);
        $taka = intdiv($paisa, 100);
        $rest = $paisa % 100;
        $text = self::toWords($taka) . ' টাকা';
        if ($rest > 0) {
            $text .= ' ' . self::WORDS[$rest] . ' পয়সা';
        }

        return $text . ' মাত্র';
    }
}
```

#### 📄 `app/Exceptions/BusinessException.php`

বিজনেস রুল ভাঙলে এই এক্সেপশন; মেসেজ সরাসরি ইউজার দেখে।

```php
<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * বিজনেস রুল ভাঙলে এই এক্সেপশন ছোড়া হয় (যেমন: ব্যালেন্স কম, স্টক কম,
 * ক্রেডিট লিমিট পার)। মেসেজটা বাংলায় থাকে এবং সরাসরি ইউজারকে দেখানো হয়।
 * bootstrap/app.php এ এটাকে ধরে "back()->with('error', ...)" করা হয়েছে।
 */
class BusinessException extends RuntimeException
{
}
```

#### 📄 `app/Services/ActivityLogService.php`

অ্যাডমিন অ্যাকশনের অডিট লগ।

```php
<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * অ্যাডমিন অ্যাকশনের অডিট লগ লেখে (activity_logs টেবিলে)।
 * উদাহরণ: ActivityLogService::log('credit_limit.updated', $profile, ['limit'=>0], ['limit'=>5000]);
 */
class ActivityLogService
{
    public static function log(string $action, ?Model $subject = null, array $old = [], array $new = []): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
```

#### 📄 `app/Services/StockService.php`

স্টক ইন/অ্যাডজাস্ট/রিজার্ভ/ফেরত।

```php
<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Models\ShopStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * শপ-ভিত্তিক স্টকের সব পরিবর্তন এখানে হয়। প্রতিটি পরিবর্তন stock_movements এ লগ হয়।
 *   stockIn()          → নতুন মাল ঢুকলো (type=in)
 *   adjust()           → গণনা করে ঠিক করা (+/−) (type=adjust)
 *   reserveForOrder()  → অর্ডার প্লেসের সময় স্টক কমানো (type=out)
 *   returnForOrder()   → অর্ডার ক্যানসেলে স্টক ফেরত (type=in)
 */
class StockService
{
    public function stockIn(int $shopId, int $productId, int $qty, ?string $note = null): StockMovement
    {
        if ($qty <= 0) {
            throw new BusinessException('পরিমাণ ০ এর বেশি হতে হবে।');
        }

        return $this->change($shopId, $productId, 'in', $qty, $note);
    }

    public function adjust(int $shopId, int $productId, int $delta, string $note): StockMovement
    {
        if ($delta === 0) {
            throw new BusinessException('অ্যাডজাস্টমেন্ট ০ হতে পারে না।');
        }

        return $this->change($shopId, $productId, 'adjust', $delta, $note);
    }

    public function reserveForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->change($order->shop_id, $item->product_id, 'out', -$item->qty, 'অর্ডার ' . $order->order_no, $order);
        }
    }

    public function returnForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->change($order->shop_id, $item->product_id, 'in', $item->qty, 'ক্যানসেল: ' . $order->order_no, $order);
        }
    }

    /** আসল কাজ: লক করে স্টক বদলানো + মুভমেন্ট লগ। স্টক কখনো নেগেটিভ হবে না। */
    private function change(int $shopId, int $productId, string $type, int $delta, ?string $note, $reference = null): StockMovement
    {
        return DB::transaction(function () use ($shopId, $productId, $type, $delta, $note, $reference) {
            ShopStock::firstOrCreate(['shop_id' => $shopId, 'product_id' => $productId], ['quantity' => 0]);
            $stock = ShopStock::where('shop_id', $shopId)->where('product_id', $productId)->lockForUpdate()->firstOrFail();

            $newQty = $stock->quantity + $delta;
            if ($newQty < 0) {
                $name = $stock->product?->name ?? '';
                throw new BusinessException("স্টক যথেষ্ট নেই ({$name}: আছে {$stock->quantity})।");
            }

            $stock->update(['quantity' => $newQty]);

            return StockMovement::create([
                'shop_stock_id' => $stock->id,
                'type' => $type,
                'qty' => $delta,
                'balance_after' => $newQty,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'created_by' => auth()->id(),
            ]);
        });
    }
}
```

#### 📄 `app/Services/WalletService.php`

ওয়ালেট জমা/খরচ (লেজার + balance_after)।

```php
<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * ওয়ালেটের সব জমা/খরচ শুধু এখান দিয়ে হবে (Controller থেকে সরাসরি ব্যালেন্স বদলানো নিষেধ)।
 *   credit() → ওয়ালেটে টাকা জমা (topup / refund / admin_adjust)
 *   debit()  → ওয়ালেট থেকে টাকা কাটা (order / admin_adjust)
 * প্রতিটি কাজ DB::transaction + lockForUpdate দিয়ে হয়, তাই একসাথে দুটো
 * রিকোয়েস্ট এলেও ব্যালেন্স ভুল হবে না এবং কখনো নেগেটিভ হবে না।
 */
class WalletService
{
    public function credit(User $user, $amount, string $reason, ?Model $reference = null, ?string $note = null): WalletTransaction
    {
        return $this->move($user, 'credit', $amount, $reason, $reference, $note);
    }

    public function debit(User $user, $amount, string $reason, ?Model $reference = null, ?string $note = null): WalletTransaction
    {
        return $this->move($user, 'debit', $amount, $reason, $reference, $note);
    }

    private function move(User $user, string $type, $amount, string $reason, ?Model $reference, ?string $note): WalletTransaction
    {
        $paisa = Money::toPaisa($amount);
        if ($paisa <= 0) {
            throw new BusinessException('টাকার পরিমাণ ০ এর বেশি হতে হবে।');
        }

        return DB::transaction(function () use ($user, $type, $paisa, $reason, $reference, $note) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $balance = Money::toPaisa($locked->wallet_balance);
            $newBalance = $type === 'credit' ? $balance + $paisa : $balance - $paisa;

            if ($newBalance < 0) {
                throw new BusinessException('ওয়ালেটে যথেষ্ট ব্যালেন্স নেই। বর্তমান ব্যালেন্স: ' . Money::format($locked->wallet_balance));
            }

            $locked->forceFill(['wallet_balance' => Money::fromPaisa($newBalance)])->save();
            $user->wallet_balance = $locked->wallet_balance;

            return WalletTransaction::create([
                'user_id' => $user->id,
                'type' => $type,
                'amount' => Money::fromPaisa($paisa),
                'balance_after' => Money::fromPaisa($newBalance),
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'created_by' => auth()->id(),
            ]);
        });
    }
}
```

#### 📄 `app/Services/CreditService.php`

ক্রেডিট লিমিট, রিজার্ভ, রিলিজ, ব্লক/আনব্লক, overdue দিন।

```php
<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CreditAccount;
use App\Models\CreditTransaction;
use App\Models\Installment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * ক্রেডিট লিমিট ও ক্রেডিট ব্যবহারের সব লজিক।
 *   setLimit()        → অ্যাডমিন লিমিট সেট করে
 *   assertCanUse()    → ক্রেডিট অর্ডারের আগে সব রুল চেক (approved, active, available)
 *   reserve()         → অর্ডার প্লেস হলে credit_used += total
 *   release()         → অর্ডার ক্যানসেল হলে ক্রেডিট ফেরত
 *   repay()           → কিস্তি পেমেন্টে আসল অংশ অনুযায়ী credit_used কমে
 *   block()/unblock() → overdue বা অ্যাডমিন সিদ্ধান্তে ক্রেডিট বন্ধ/চালু
 *   refreshOverdueBlock() → overdue দিন গুনে অটো ব্লক/আনব্লক
 */
class CreditService
{
    public function account(User $user): CreditAccount
    {
        return CreditAccount::firstOrCreate(['user_id' => $user->id], [
            'credit_limit' => $user->profile?->credit_limit ?? 0,
            'credit_used' => 0,
            'status' => 'active',
        ]);
    }

    public function setLimit(User $user, $limit, ?string $note = null): CreditAccount
    {
        return DB::transaction(function () use ($user, $limit, $note) {
            $this->account($user);
            $account = CreditAccount::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            if (Money::cmp($limit, $account->credit_used) < 0) {
                throw new BusinessException('লিমিট বর্তমান ব্যবহৃত ক্রেডিটের (' . Money::format($account->credit_used) . ') চেয়ে কম হতে পারে না।');
            }

            $old = $account->credit_limit;
            $account->update(['credit_limit' => Money::fromPaisa(Money::toPaisa($limit))]);
            $user->profile?->update(['credit_limit' => $account->credit_limit]);

            CreditTransaction::create([
                'user_id' => $user->id,
                'type' => 'adjust',
                'amount' => $account->credit_limit,
                'used_after' => $account->credit_used,
                'note' => trim("লিমিট {$old} → {$account->credit_limit}. " . ($note ?? '')),
                'created_by' => auth()->id(),
            ]);
            ActivityLogService::log('credit_limit.updated', $account, ['credit_limit' => $old], ['credit_limit' => $account->credit_limit, 'note' => $note]);

            return $account;
        });
    }

    /** ক্রেডিটে কেনার আগে সব বিজনেস রুল (Section 9: rule 1, 2, 9) */
    public function assertCanUse(User $user, $amount): void
    {
        if ($user->status !== 'active' || ! $user->profile?->isApproved()) {
            throw new BusinessException('ক্রেডিটে কিনতে অ্যাকাউন্ট অনুমোদিত (approved) হতে হবে।');
        }
        $account = $this->account($user);
        if ($account->status !== 'active') {
            throw new BusinessException('আপনার ক্রেডিট অ্যাকাউন্ট বন্ধ আছে (বকেয়া কিস্তি পরিশোধ করুন)।');
        }
        if (Money::cmp($amount, $account->available()) > 0) {
            throw new BusinessException('অর্ডারের টাকা আপনার ব্যবহারযোগ্য ক্রেডিটের (' . Money::format($account->available()) . ') চেয়ে বেশি।');
        }
    }

    public function reserve(User $user, $amount, Model $reference): CreditTransaction
    {
        return DB::transaction(function () use ($user, $amount, $reference) {
            $this->account($user);
            $account = CreditAccount::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            if ($account->status !== 'active') {
                throw new BusinessException('ক্রেডিট অ্যাকাউন্ট বন্ধ।');
            }
            $newUsed = Money::toPaisa($account->credit_used) + Money::toPaisa($amount);
            if ($newUsed > Money::toPaisa($account->credit_limit)) {
                throw new BusinessException('ক্রেডিট লিমিট পার হয়ে যাচ্ছে।');
            }

            return $this->write($account, 'reserve', $amount, $newUsed, $reference, null);
        });
    }

    /** ক্যানসেলে ফেরত (type=release) বা কিস্তি পরিশোধে কমানো (type=repay) */
    public function release(User $user, $amount, ?Model $reference, string $type = 'release', ?string $note = null): ?CreditTransaction
    {
        if (Money::toPaisa($amount) <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $amount, $reference, $type, $note) {
            $this->account($user);
            $account = CreditAccount::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            // credit_used কখনো নেগেটিভ হবে না
            $newUsed = max(0, Money::toPaisa($account->credit_used) - Money::toPaisa($amount));

            return $this->write($account, $type, $amount, $newUsed, $reference, $note);
        });
    }

    public function repay(User $user, $amount, ?Model $reference): ?CreditTransaction
    {
        return $this->release($user, $amount, $reference, 'repay');
    }

    public function block(User $user, string $reason = 'admin'): void
    {
        $account = $this->account($user);
        $account->update(['status' => 'blocked', 'blocked_reason' => $reason]);
        if ($reason === 'admin') {
            ActivityLogService::log('credit.blocked', $account);
        }
    }

    public function unblock(User $user, bool $byAdmin = false): void
    {
        $account = $this->account($user);
        $account->update(['status' => 'active', 'blocked_reason' => null]);
        if ($byAdmin) {
            ActivityLogService::log('credit.unblocked', $account);
        }
    }

    /** দোকানদারের সবচেয়ে পুরনো বকেয়া কিস্তি কত দিন আগের */
    public function overdueDays(User $user): int
    {
        $oldest = Installment::whereHas('plan', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->whereDate('due_date', '<', today())
            ->min('due_date');

        return $oldest ? (int) \Carbon\Carbon::parse($oldest)->diffInDays(today()) : 0;
    }

    /** overdue দিন > overdue_block_days হলে ব্লক; পরিশোধ করলে (অটো-ব্লক হলে) আবার চালু */
    public function refreshOverdueBlock(User $user): void
    {
        $account = $this->account($user);
        $days = $this->overdueDays($user);
        $limit = (int) Setting::get('overdue_block_days', 3);

        if ($days > $limit && $account->status === 'active') {
            $this->block($user, 'overdue');
        } elseif ($days <= $limit && $account->status === 'blocked' && $account->blocked_reason === 'overdue') {
            $this->unblock($user);
        }
    }

    private function write(CreditAccount $account, string $type, $amount, int $newUsedPaisa, ?Model $reference, ?string $note): CreditTransaction
    {
        $account->update(['credit_used' => Money::fromPaisa($newUsedPaisa)]);

        return CreditTransaction::create([
            'user_id' => $account->user_id,
            'type' => $type,
            'amount' => Money::fromPaisa(Money::toPaisa($amount)),
            'used_after' => Money::fromPaisa($newUsedPaisa),
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'created_by' => auth()->id(),
        ]);
    }
}
```

#### 📄 `app/Services/InstallmentService.php`

কিস্তি ইঞ্জিন: হিসাব, প্ল্যান তৈরি, পেমেন্ট অ্যালোকেশন, overdue।

```php
<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * কিস্তি ইঞ্জিন (PDF Section 6.5 — সবচেয়ে গুরুত্বপূর্ণ অংশ)।
 *   calculate()        → সার্ভিস চার্জ, মোট দেনা, কিস্তি সংখ্যা ও প্রতিটি কিস্তির পরিমাণ হিসাব
 *   createPlan()       → ক্রেডিট অর্ডারের জন্য plan + সব installments রো তৈরি
 *   reschedule()       → ডেলিভারি/কনফার্মের পর কিস্তির তারিখ ঠিক করা
 *   applyPayment()     → পেমেন্ট পুরনো কিস্তি থেকে ক্রমানুসারে মেটানো + credit_used কমানো
 *   markOverdue()      → রাতের কমান্ড: due_date পার হওয়া কিস্তি overdue
 *   cancelPlan()       → অর্ডার ক্যানসেলে প্ল্যান বাতিল
 */
class InstallmentService
{
    public function __construct(private CreditService $credit, private SmsService $sms)
    {
    }

    /** সেটিং অনুযায়ী সার্ভিস চার্জ (ডিফল্ট ০) */
    public function serviceCharge($total): string
    {
        if (Setting::get('service_charge_type') === 'fixed') {
            return Money::fromPaisa(Money::toPaisa(Setting::get('service_charge_fixed', 0)));
        }
        $percent = (float) Setting::get('service_charge_percent', 0);

        return Money::fromPaisa((int) round(Money::toPaisa($total) * $percent / 100));
    }

    /** দৈনিক কিস্তি ≥ min এবং ≤ max এবং ≤ অর্ডার টোটাল (Business rule 4) */
    public function validateDailyAmount($daily, $total): void
    {
        $min = Setting::get('min_daily_installment', 100);
        $max = Setting::get('max_daily_installment', 5000);
        if (Money::cmp($daily, $min) < 0) {
            throw new BusinessException("দৈনিক কিস্তি কমপক্ষে {$min} টাকা হতে হবে।");
        }
        if (Money::cmp($daily, $max) > 0) {
            throw new BusinessException("দৈনিক কিস্তি সর্বোচ্চ {$max} টাকা হতে পারে।");
        }
        if (Money::cmp($daily, $total) > 0) {
            throw new BusinessException('দৈনিক কিস্তি অর্ডার টোটালের চেয়ে বেশি হতে পারে না।');
        }
    }

    /**
     * উদাহরণ: total=5000, daily=200, charge=250 → payable=5250 → ২৭ কিস্তি (২৬×২০০ + শেষটা ৫০)
     *
     * @return array{service_charge:string,total_payable:string,count:int,amounts:array<int,string>}
     */
    public function calculate($total, $daily): array
    {
        $charge = $this->serviceCharge($total);
        $payable = Money::toPaisa($total) + Money::toPaisa($charge);
        $dailyP = Money::toPaisa($daily);
        $count = (int) ceil($payable / $dailyP);

        $amounts = [];
        for ($i = 1; $i <= $count; $i++) {
            $amounts[] = Money::fromPaisa($i < $count ? $dailyP : $payable - $dailyP * ($count - 1));
        }

        return ['service_charge' => $charge, 'total_payable' => Money::fromPaisa($payable), 'count' => $count, 'amounts' => $amounts];
    }

    public function createPlan(Order $order, $daily): InstallmentPlan
    {
        $this->validateDailyAmount($daily, $order->total);
        $calc = $this->calculate($order->total, $daily);
        // আসল শুরুর তারিখ ডেলিভারি/কনফার্মের সময় reschedule() দিয়ে ঠিক হবে। আপাতত আগামীকাল।
        $start = today()->addDay();

        return DB::transaction(function () use ($order, $daily, $calc, $start) {
            $plan = InstallmentPlan::create([
                'order_id' => $order->id,
                'user_id' => $order->shopkeeper_id,
                'principal' => $order->total,
                'service_charge' => $calc['service_charge'],
                'total_payable' => $calc['total_payable'],
                'daily_amount' => Money::fromPaisa(Money::toPaisa($daily)),
                'total_installments' => $calc['count'],
                'start_date' => $start,
                'end_date' => $start->copy()->addDays($calc['count'] - 1),
                'status' => 'active',
            ]);

            foreach ($calc['amounts'] as $i => $amount) {
                $plan->installments()->create([
                    'sequence' => $i + 1,
                    'due_date' => $start->copy()->addDays($i),
                    'amount' => $amount,
                    'status' => 'pending',
                ]);
            }

            return $plan;
        });
    }

    /** কিস্তির তারিখগুলো নতুন শুরুর দিন থেকে আবার সাজায় (সব দিনই কিস্তির দিন) */
    public function reschedule(InstallmentPlan $plan, Carbon $start): void
    {
        DB::transaction(function () use ($plan, $start) {
            foreach ($plan->installments()->get() as $i => $inst) {
                $data = ['due_date' => $start->copy()->addDays($i)];
                if ($inst->status === 'overdue') {
                    $data['status'] = Money::toPaisa($inst->paid_amount) > 0 ? 'partial' : 'pending';
                }
                $inst->update($data);
            }
            $plan->update(['start_date' => $start, 'end_date' => $start->copy()->addDays($plan->total_installments - 1)]);
        });
    }

    /** অর্ডার স্ট্যাটাস বদলালে OrderService এটা কল করে */
    public function onOrderStatusChanged(Order $order): void
    {
        $plan = $order->plan;
        if (! $plan || $plan->status !== 'active') {
            return;
        }
        $mode = Setting::get('installment_start', 'after_delivery');
        if ($mode === 'on_confirm' && $order->status === 'confirmed') {
            $this->reschedule($plan, $order->confirmed_at->copy()->startOfDay());
        }
        if ($mode === 'after_delivery' && $order->status === 'delivered') {
            $this->reschedule($plan, $order->delivered_at->copy()->startOfDay()->addDay());
        }
    }

    /**
     * পেমেন্ট অ্যালোকেশন: সবচেয়ে পুরনো অপরিশোধিত কিস্তি থেকে ক্রমানুসারে মেটানো।
     * বেশি দিলে পরের কিস্তিতে অ্যাডভান্স। credit_used আসল (principal) অংশ অনুযায়ী কমে।
     * উদাহরণ: ৫০০০ টাকা, দৈনিক ২০০ → ৬০০ দিলে ৩টা কিস্তি paid, credit_used ৫০০০ → ৪৪০০।
     */
    public function applyPayment(InstallmentPlan $plan, $amount, ?Payment $payment = null): InstallmentPlan
    {
        return DB::transaction(function () use ($plan, $amount, $payment) {
            $plan = InstallmentPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            if ($plan->status !== 'active') {
                throw new BusinessException('এই কিস্তি প্ল্যানটি সক্রিয় নেই।');
            }

            $pay = Money::toPaisa($amount);
            $remaining = Money::toPaisa($plan->remaining());
            if ($pay <= 0) {
                throw new BusinessException('পেমেন্টের পরিমাণ ০ এর বেশি হতে হবে।');
            }
            if ($pay > $remaining) {
                throw new BusinessException('পেমেন্ট বাকি টাকার (' . Money::format($plan->remaining()) . ') চেয়ে বেশি।');
            }

            $left = $pay;
            $installments = $plan->installments()->where('status', '!=', 'paid')->orderBy('sequence')->lockForUpdate()->get();
            foreach ($installments as $inst) {
                if ($left <= 0) {
                    break;
                }
                $due = Money::toPaisa($inst->due());
                $take = min($due, $left);
                $left -= $take;
                $newPaid = Money::toPaisa($inst->paid_amount) + $take;
                $isPaid = $newPaid >= Money::toPaisa($inst->amount);
                $inst->update([
                    'paid_amount' => Money::fromPaisa($newPaid),
                    'status' => $isPaid ? 'paid' : ($inst->status === 'overdue' ? 'overdue' : 'partial'),
                    'paid_at' => $isPaid ? now() : $inst->paid_at,
                ]);
            }

            // আসল (principal) অংশ হিসাব: মোট পরিশোধ × principal / total_payable
            $oldPaid = Money::toPaisa($plan->paid_amount);
            $newPaid = $oldPaid + $pay;
            $principal = Money::toPaisa($plan->principal);
            $payable = Money::toPaisa($plan->total_payable);
            $completed = $newPaid >= $payable;
            $principalBefore = (int) round($oldPaid * $principal / $payable);
            $principalAfter = $completed ? $principal : (int) round($newPaid * $principal / $payable);

            $plan->update([
                'paid_amount' => Money::fromPaisa($newPaid),
                'status' => $completed ? 'completed' : 'active',
                'completed_at' => $completed ? now() : null,
            ]);

            $user = $plan->user;
            $this->credit->repay($user, Money::fromPaisa($principalAfter - $principalBefore), $payment ?? $plan);
            $this->credit->refreshOverdueBlock($user);

            if ($completed) {
                $this->sms->send($user->phone, 'সব কিস্তি শোধ হয়েছে, ধন্যবাদ। - ' . Setting::get('company_name'), 'plan_completed', $user->id);
            }

            return $plan->fresh();
        });
    }

    /**
     * রাতের কমান্ড (00:05): due_date < আজ এবং অপরিশোধিত কিস্তি → overdue।
     * তারপর প্রতিটি দোকানদারের overdue দিন গুনে ক্রেডিট ব্লক এবং সতর্কবার্তা SMS।
     *
     * @return int কতটা কিস্তি নতুন করে overdue হলো
     */
    public function markOverdue(?Carbon $today = null): int
    {
        $today ??= today();
        $count = Installment::whereIn('status', ['pending', 'partial'])
            ->whereDate('due_date', '<', $today)
            ->whereHas('plan', fn ($q) => $q->where('status', 'active'))
            ->update(['status' => 'overdue']);

        $users = User::whereHas('installmentPlans', fn ($q) => $q->where('status', 'active')
            ->whereHas('installments', fn ($i) => $i->where('status', 'overdue')))->get();

        foreach ($users as $user) {
            $this->credit->refreshOverdueBlock($user);
            $overdueCount = $this->overdueInstallments($user)->count();
            $this->sms->send($user->phone, "আপনার {$overdueCount}টি কিস্তি বাকি আছে। দ্রুত পরিশোধ করুন।", 'overdue_warning', $user->id);
        }

        return $count;
    }

    public function overdueInstallments(User $user): Collection
    {
        return Installment::where('status', 'overdue')
            ->whereHas('plan', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))->get();
    }

    /** অর্ডার ক্যানসেল হলে প্ল্যান বাতিল (ক্রেডিট ফেরত OrderService করে) */
    public function cancelPlan(InstallmentPlan $plan): void
    {
        $plan->update(['status' => 'cancelled']);
    }

    /** আসল অংশের কতটা এখনো ক্রেডিটে আটকে আছে (ক্যানসেলের সময় এটা release হয়) */
    public function outstandingPrincipal(InstallmentPlan $plan): string
    {
        $principal = Money::toPaisa($plan->principal);
        $repaid = (int) round(Money::toPaisa($plan->paid_amount) * $principal / max(1, Money::toPaisa($plan->total_payable)));

        return Money::fromPaisa(max(0, $principal - $repaid));
    }
}
```

#### 📄 `app/Services/OrderService.php`

অর্ডার প্লেস, স্ট্যাটাস বদল, ক্যানসেল (সব ফেরত)।

```php
<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShopStock;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * অর্ডারের পুরো লাইফসাইকেল:
 *   place()        → অর্ডার তৈরি (স্টক রিজার্ভ, ওয়ালেট ডেবিট / ক্রেডিট রিজার্ভ + কিস্তি প্ল্যান + ভাউচার)
 *   changeStatus() → pending → confirmed → processing → delivered (শপ ম্যানেজার/অ্যাডমিন)
 *   cancel()       → স্টক ফেরত, ওয়ালেট রিফান্ড, ক্রেডিট রিলিজ, প্ল্যান cancelled
 */
class OrderService
{
    public function __construct(
        private StockService $stock,
        private WalletService $wallet,
        private CreditService $credit,
        private InstallmentService $installments,
        private VoucherService $vouchers,
        private SmsService $sms,
    ) {
    }

    /**
     * @param array<int,int> $items  [product_id => qty]
     * @param array{daily_amount?:float,photo_path?:string,signature_path?:string,terms_accepted?:bool,address?:array} $extra
     */
    public function place(User $shopkeeper, array $items, string $paymentType, array $extra = []): Order
    {
        $profile = $shopkeeper->profile;
        if (! $profile?->shop_id) {
            throw new BusinessException('আপনার এলাকার কোনো শপ নির্ধারিত নেই।');
        }
        if (! in_array($paymentType, ['wallet', 'gateway', 'credit'], true)) {
            throw new BusinessException('পেমেন্ট মেথড সঠিক নয়।');
        }
        if ($paymentType === 'credit' && (empty($extra['photo_path']) || empty($extra['signature_path']) || empty($extra['terms_accepted']))) {
            // Business rule 3: ছবি + সিগনেচার + সম্মতি ছাড়া ক্রেডিট অর্ডার হবে না
            throw new BusinessException('ক্রেডিট অর্ডারে ছবি, সিগনেচার ও শর্তাবলীতে সম্মতি বাধ্যতামূলক।');
        }

        $order = DB::transaction(function () use ($shopkeeper, $profile, $items, $paymentType, $extra) {
            $lines = [];
            $subtotal = 0;
            foreach ($items as $productId => $qty) {
                $qty = (int) $qty;
                $product = Product::where('status', 'active')->findOrFail($productId);
                // Business rule 10: শুধু নিজের শপে স্টক থাকা প্রোডাক্ট
                $inShop = ShopStock::where('shop_id', $profile->shop_id)->where('product_id', $productId)->exists();
                if (! $inShop || $qty <= 0) {
                    throw new BusinessException("{$product->name} আপনার শপে পাওয়া যায় না।");
                }
                $line = Money::toPaisa($product->price) * $qty;
                $subtotal += $line;
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'unit_price' => $product->price,
                    'qty' => $qty,
                    'line_total' => Money::fromPaisa($line),
                ];
            }
            $total = Money::fromPaisa($subtotal);

            if ($paymentType === 'credit') {
                $this->credit->assertCanUse($shopkeeper, $total);
            }

            $order = Order::create([
                'order_no' => $this->nextOrderNo(),
                'country_id' => $shopkeeper->country_id,
                'shopkeeper_id' => $shopkeeper->id,
                'shop_id' => $profile->shop_id,
                'payment_type' => $paymentType,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'service_charge' => 0,
                'total' => $total,
                'status' => 'pending',
                'address_snapshot' => $extra['address'] ?? [
                    'business_name' => $profile->business_name,
                    'address' => $profile->address,
                    'upazila' => $profile->upazila?->name_bn,
                    'phone' => $shopkeeper->phone,
                ],
                'photo_path' => $extra['photo_path'] ?? null,
                'signature_path' => $extra['signature_path'] ?? null,
                'terms_accepted_at' => ! empty($extra['terms_accepted']) ? now() : null,
                'placed_at' => now(),
            ]);
            $order->items()->createMany($lines);
            $order->load('items');

            // স্টক রিজার্ভ (কম থাকলে BusinessException → পুরো ট্রানজ্যাকশন বাতিল)
            $this->stock->reserveForOrder($order);

            if ($paymentType === 'wallet') {
                $this->wallet->debit($shopkeeper, $total, 'order', $order, 'অর্ডার ' . $order->order_no);
                $order->update(['payment_status' => 'paid']);
            }

            if ($paymentType === 'credit') {
                $this->credit->reserve($shopkeeper, $total, $order);
                $plan = $this->installments->createPlan($order, $extra['daily_amount'] ?? 0);
                $order->update(['payment_status' => 'credit', 'service_charge' => $plan->service_charge]);
            }

            return $order;
        });

        // DB কমিট হওয়ার পরে ভাউচার PDF ও SMS
        if ($paymentType === 'credit') {
            $voucher = $this->vouchers->generate($order->fresh());
            $this->sms->send($shopkeeper->phone, "ভাউচার নং {$voucher->voucher_no}। দৈনিক কিস্তি {$order->plan->daily_amount} টাকা।", 'voucher_created', $shopkeeper->id);
        }
        $this->sms->send($shopkeeper->phone, "অর্ডার #{$order->order_no} গ্রহণ করা হয়েছে। মোট {$order->total} টাকা।", 'order_placed', $shopkeeper->id);
        if ($order->shop->phone) {
            $this->sms->send($order->shop->phone, "নতুন অর্ডার #{$order->order_no} ({$order->total} টাকা)", 'order_placed_shop');
        }

        return $order;
    }

    public function changeStatus(Order $order, string $status): Order
    {
        if ($status === 'cancelled') {
            throw new BusinessException('ক্যানসেলের জন্য ক্যানসেল বাটন ব্যবহার করুন।');
        }
        if (! $order->canTransitionTo($status)) {
            throw new BusinessException("'{$order->status}' থেকে '{$status}' এ নেওয়া যাবে না।");
        }
        if ($order->payment_type === 'gateway' && $order->payment_status !== 'paid') {
            throw new BusinessException('অনলাইন পেমেন্ট এখনো সম্পন্ন হয়নি, অর্ডার কনফার্ম করা যাবে না।');
        }

        $old = $order->status;
        $order->update(['status' => $status, $status . '_at' => now()]);
        $this->installments->onOrderStatusChanged($order->fresh());
        ActivityLogService::log('order.status_changed', $order, ['status' => $old], ['status' => $status]);

        $labels = ['confirmed' => 'কনফার্ম', 'processing' => 'প্রসেসিং', 'delivered' => 'ডেলিভারড'];
        $this->sms->send($order->shopkeeper->phone, "অর্ডার #{$order->order_no} {$labels[$status]} হয়েছে।", 'order_status', $order->shopkeeper_id);

        return $order;
    }

    /** Business rule 7 & 8: ডেলিভারির আগে ক্যানসেল; স্টক/ওয়ালেট/ক্রেডিট সব ফেরত */
    public function cancel(Order $order, string $reason): Order
    {
        DB::transaction(function () use ($order, $reason) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $order->isCancellable()) {
                throw new BusinessException('ডেলিভারি/প্রসেসিং শুরু হওয়ার পর অর্ডার ক্যানসেল করা যাবে না।');
            }
            $order->load('items', 'plan', 'shopkeeper');

            $this->stock->returnForOrder($order);

            if ($order->payment_status === 'paid') {
                $this->wallet->credit($order->shopkeeper, $order->total, 'refund', $order, 'ক্যানসেল রিফান্ড ' . $order->order_no);
            }

            if ($order->payment_type === 'credit' && $order->plan) {
                $plan = $order->plan;
                $this->credit->release($order->shopkeeper, $this->installments->outstandingPrincipal($plan), $order, 'release', 'অর্ডার ক্যানসেল');
                if (Money::toPaisa($plan->paid_amount) > 0) {
                    // ইতিমধ্যে দেওয়া কিস্তির টাকা ওয়ালেটে ফেরত
                    $this->wallet->credit($order->shopkeeper, $plan->paid_amount, 'refund', $order, 'ক্যানসেল: কিস্তির টাকা ফেরত');
                }
                $this->installments->cancelPlan($plan);
            }

            $order->update([
                'status' => 'cancelled',
                'payment_status' => $order->payment_status === 'unpaid' ? 'unpaid' : 'refunded',
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);
            ActivityLogService::log('order.cancelled', $order, [], ['reason' => $reason]);
        });

        $order->refresh();
        $this->sms->send($order->shopkeeper->phone, "অর্ডার #{$order->order_no} বাতিল হয়েছে।", 'order_status', $order->shopkeeper_id);

        return $order;
    }

    private function nextOrderNo(): string
    {
        return 'ORD-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
    }
}
```

#### 📄 `app/Services/VoucherService.php`

mPDF দিয়ে বাংলা ক্রেডিট ভাউচার PDF + QR + SHA-256।

```php
<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * ক্রেডিট ভাউচার PDF তৈরি (mPDF + Noto Sans Bengali, তাই বাংলা যুক্তাক্ষর ঠিক থাকে)।
 * ডিজাইন: resources/views/voucher/pdf.blade.php
 * ফাইল সেভ: storage/app/private/vouchers/  (পাবলিক না)
 * ভাউচার immutable: একবার তৈরি হলে বদলায় না; generate() আবার কল করলে নতুন version হয়,
 * পুরনোটা is_current=false হয়ে রেকর্ডে থাকে।
 */
class VoucherService
{
    public function generate(Order $order): Voucher
    {
        $order->loadMissing('items', 'shop', 'plan', 'shopkeeper.profile.upazila.district');

        return DB::transaction(function () use ($order) {
            $previous = Voucher::where('order_id', $order->id)->lockForUpdate()->orderByDesc('version')->first();
            $version = $previous ? $previous->version + 1 : 1;
            $base = $previous ? explode('-V', $previous->voucher_no)[0] : $this->nextNumber();
            $voucherNo = $version > 1 ? "{$base}-V{$version}" : $base;

            $verifyUrl = route('voucher.verify', $voucherNo);
            $qrSvg = (string) QrCode::format('svg')->size(110)->margin(0)->generate($verifyUrl);

            $html = view('voucher.pdf', [
                'order' => $order,
                'plan' => $order->plan,
                'profile' => $order->shopkeeper->profile,
                'user' => $order->shopkeeper,
                'voucherNo' => $voucherNo,
                'version' => $version,
                'qrSvg' => $qrSvg,
                'photo' => $this->dataUri($order->photo_path),
                'signature' => $this->dataUri($order->signature_path),
                'company' => Setting::get('company_name'),
                'terms' => Setting::get('voucher_terms'),
            ])->render();

            $binary = $this->render($html, $voucherNo);

            $path = "vouchers/{$voucherNo}.pdf";
            Storage::disk('local')->put($path, $binary);

            if ($previous) {
                Voucher::where('order_id', $order->id)->update(['is_current' => false]);
            }

            return Voucher::create([
                'voucher_no' => $voucherNo,
                'order_id' => $order->id,
                'plan_id' => $order->plan?->id,
                'version' => $version,
                'is_current' => true,
                'pdf_path' => $path,
                'hash' => hash('sha256', $binary),
                'generated_at' => now(),
            ]);
        });
    }

    /** WC-YYYYMM-000123 */
    private function nextNumber(): string
    {
        $prefix = 'WC-' . now()->format('Ym') . '-';
        $count = Voucher::where('voucher_no', 'like', $prefix . '%')->where('version', 1)->count();

        return $prefix . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
    }

    /**
     * HTML → PDF বাইনারি।
     * নতুন Noto ফন্টে কিছু glyph এর unicode ম্যাপিং নেই, mPDF তখন "Undefined array key" warning দেয়
     * (রেন্ডারিং এ কোনো সমস্যা হয় না)। Laravel warning কে exception বানায়, তাই শুধু mPDF এর ভেতরের
     * warning গুলো এখানে চুপ করানো হয়েছে।
     */
    private function render(string $html, string $voucherNo): string
    {
        set_error_handler(function (int $no, string $msg, string $file) {
            return str_contains($file, DIRECTORY_SEPARATOR . 'mpdf' . DIRECTORY_SEPARATOR) && in_array($no, [E_WARNING, E_NOTICE, E_DEPRECATED], true);
        });
        try {
            $pdf = $this->mpdf();
            $pdf->SetTitle('Credit Voucher ' . $voucherNo);
            $pdf->WriteHTML($html);

            return $pdf->Output('', 'S');
        } finally {
            restore_error_handler();
        }
    }

    private function mpdf(): Mpdf
    {
        File::ensureDirectoryExists(storage_path('app/mpdf')); // mPDF এর টেম্প ফোল্ডার
        $fontDirs = (new ConfigVariables())->getDefaults()['fontDir'];
        $fontData = (new FontVariables())->getDefaults()['fontdata'];

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => storage_path('app/mpdf'),
            'fontDir' => array_merge($fontDirs, [resource_path('fonts')]),
            'fontdata' => $fontData + [
                'hindsiliguri' => [
                    'R' => 'HindSiliguri-Regular.ttf',
                    'B' => 'HindSiliguri-Bold.ttf',
                    'useOTL' => 0xFF,   // বাংলা যুক্তাক্ষরের জন্য OpenType layout চালু
                ],
            ],
            'default_font' => 'hindsiliguri',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 12,
            'margin_right' => 12,
        ]);
    }

    /** private ছবিকে PDF এ বসানোর জন্য base64 data URI */
    private function dataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }
        $mime = Storage::disk('local')->mimeType($path) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('local')->get($path));
    }
}
```

#### 📄 `app/Services/PaymentService.php`

SSLCommerz init/IPN/validation + ম্যানুয়াল ক্যাশ এন্ট্রি।

```php
<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * পেমেন্ট (PDF Section 6.7):
 *   initiate()      → payments রো (initiated) তৈরি + SSLCommerz session → GatewayPageURL
 *   handleIpn()     → SSLCommerz IPN (server-to-server)। validation API দিয়ে যাচাই করে তবেই টাকা যোগ।
 *   recordManual()  → শপে হাতে ক্যাশ নিলে ম্যানুয়াল কিস্তি এন্ট্রি (gateway=manual)
 * success/fail/cancel রিডাইরেক্ট শুধু UI এর জন্য, সেখানে কখনো টাকা যোগ হয় না।
 * Idempotency: একই tran_id দুবার এলেও status চেক + lockForUpdate এর জন্য টাকা একবারই যোগ হয়।
 */
class PaymentService
{
    public function __construct(
        private WalletService $wallet,
        private InstallmentService $installments,
        private SmsService $sms,
    ) {
    }

    public function initiate(User $user, string $purpose, $amount, ?InstallmentPlan $plan = null, ?Order $order = null): string
    {
        $payment = Payment::create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'plan_id' => $plan?->id,
            'order_id' => $order?->id,
            'amount' => Money::fromPaisa(Money::toPaisa($amount)),
            'currency' => 'BDT',
            'gateway' => 'sslcommerz',
            'tran_id' => 'WC' . now()->format('ymdHis') . strtoupper(Str::random(6)),
            'status' => 'initiated',
        ]);

        $cfg = config('wholesale.sslcommerz');
        $res = Http::asForm()->timeout(30)->post($this->baseUrl() . '/gwprocess/v4/api.php', [
            'store_id' => $cfg['store_id'],
            'store_passwd' => $cfg['store_password'],
            'total_amount' => $payment->amount,
            'currency' => 'BDT',
            'tran_id' => $payment->tran_id,
            'success_url' => $cfg['success_url'],
            'fail_url' => $cfg['fail_url'],
            'cancel_url' => $cfg['cancel_url'],
            'ipn_url' => $cfg['ipn_url'],
            'cus_name' => $user->name,
            'cus_phone' => $user->phone,
            'cus_email' => $user->email ?: 'noemail@example.com',
            'cus_add1' => $user->profile?->address ?: 'Bangladesh',
            'cus_city' => $user->profile?->district?->name ?: 'Dhaka',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => $purpose,
            'product_category' => 'wholesale',
            'product_profile' => 'general',
        ]);

        $url = $res->json('GatewayPageURL');
        if (! $res->successful() || ! $url) {
            $payment->update(['status' => 'failed', 'raw_response' => $res->json() ?? ['body' => $res->body()]]);
            throw new BusinessException('পেমেন্ট গেটওয়ে চালু করা যায়নি। পরে চেষ্টা করুন।');
        }

        return $url;
    }

    /** IPN হ্যান্ডলার — টাকার মূল সোর্স */
    public function handleIpn(array $data): ?Payment
    {
        $tranId = $data['tran_id'] ?? null;
        $valId = $data['val_id'] ?? null;
        if (! $tranId) {
            return null;
        }

        return DB::transaction(function () use ($tranId, $valId, $data) {
            $payment = Payment::where('tran_id', $tranId)->lockForUpdate()->first();
            if (! $payment || $payment->status === 'success') {
                return $payment; // অজানা বা আগেই প্রসেস হয়েছে → কিছু করবে না (idempotent)
            }

            if (! $valId || ! in_array($data['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
                $payment->update(['status' => in_array($data['status'] ?? '', ['CANCELLED']) ? 'cancelled' : 'failed', 'raw_response' => $data]);

                return $payment;
            }

            $validation = $this->validate($valId);
            $ok = in_array($validation['status'] ?? '', ['VALID', 'VALIDATED'], true)
                && ($validation['tran_id'] ?? null) === $payment->tran_id
                && ($validation['currency_type'] ?? $validation['currency'] ?? null) === 'BDT'
                && Money::cmp($validation['currency_amount'] ?? $validation['amount'] ?? 0, $payment->amount) === 0;

            if (! $ok) {
                $payment->update(['status' => 'failed', 'val_id' => $valId, 'raw_response' => ['ipn' => $data, 'validation' => $validation]]);
                Log::alert('SSLCommerz amount/tran mismatch', ['tran_id' => $payment->tran_id]);
                ActivityLogService::log('payment.mismatch', $payment, [], ['validation' => $validation]);

                return $payment;
            }

            $payment->update(['status' => 'success', 'val_id' => $valId, 'raw_response' => ['ipn' => $data, 'validation' => $validation], 'paid_at' => now()]);
            $this->applySuccessfulPayment($payment);

            return $payment;
        });
    }

    /** শপ ম্যানেজার/অ্যাডমিন হাতে ক্যাশ নিলে কিস্তিতে এন্ট্রি */
    public function recordManual(InstallmentPlan $plan, $amount, ?string $receiptNo, ?string $note): Payment
    {
        return DB::transaction(function () use ($plan, $amount, $receiptNo, $note) {
            $payment = Payment::create([
                'user_id' => $plan->user_id,
                'purpose' => 'installment',
                'plan_id' => $plan->id,
                'amount' => Money::fromPaisa(Money::toPaisa($amount)),
                'currency' => 'BDT',
                'gateway' => 'manual',
                'tran_id' => 'MAN' . now()->format('ymdHis') . strtoupper(Str::random(6)),
                'status' => 'success',
                'receipt_no' => $receiptNo,
                'note' => $note,
                'collected_by' => auth()->id(),
                'paid_at' => now(),
            ]);
            $this->applySuccessfulPayment($payment);
            ActivityLogService::log('payment.manual', $payment, [], ['amount' => $payment->amount, 'plan_id' => $plan->id]);

            return $payment;
        });
    }

    private function applySuccessfulPayment(Payment $payment): void
    {
        $user = $payment->user;
        if ($payment->purpose === 'wallet_topup') {
            $this->wallet->credit($user, $payment->amount, 'topup', $payment, 'ওয়ালেট টপআপ');
            $this->sms->send($user->phone, "{$payment->amount} টাকা পেয়েছি। ওয়ালেট ব্যালেন্স {$user->fresh()->wallet_balance} টাকা।", 'payment_success', $user->id);
        } elseif ($payment->purpose === 'installment') {
            $plan = $this->installments->applyPayment($payment->plan, $payment->amount, $payment);
            $this->sms->send($user->phone, "{$payment->amount} টাকা পেয়েছি। বাকি {$plan->remaining()} টাকা।", 'payment_success', $user->id);
        } elseif ($payment->purpose === 'order' && $payment->order) {
            $payment->order->update(['payment_status' => 'paid']);
            $this->sms->send($user->phone, "অর্ডার #{$payment->order->order_no} এর {$payment->amount} টাকা পেয়েছি।", 'payment_success', $user->id);
        }
    }

    private function validate(string $valId): array
    {
        $cfg = config('wholesale.sslcommerz');
        $res = Http::timeout(30)->get($this->baseUrl() . '/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => $cfg['store_id'],
            'store_passwd' => $cfg['store_password'],
            'format' => 'json',
        ]);

        return $res->json() ?? [];
    }

    private function baseUrl(): string
    {
        return config('wholesale.sslcommerz.sandbox') ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }
}
```

#### 📄 `app/Services/SmsService.php`

SMS কিউতে পাঠানো ও ড্রাইভার বাছাই।

```php
<?php

namespace App\Services;

use App\Jobs\SendSmsJob;
use App\Models\SmsLog;
use App\Services\Sms\BulkSmsBdDriver;
use App\Services\Sms\GreenwebDriver;
use App\Services\Sms\LogDriver;
use App\Services\Sms\SmsDriver;
use App\Services\Sms\SslWirelessDriver;

/**
 * SMS পাঠানোর একমাত্র জায়গা। send() সাথে সাথে SMS পাঠায় না —
 * sms_logs এ "queued" এন্ট্রি করে SendSmsJob কিউতে দেয়। queue:work চললে পাঠানো হয়।
 * কোন প্রোভাইডার ব্যবহার হবে তা .env এর SMS_DRIVER ঠিক করে (log/bulksmsbd/greenweb/sslwireless)।
 */
class SmsService
{
    public function send(string $phone, string $message, string $type, ?int $userId = null): bool
    {
        $log = SmsLog::create([
            'user_id' => $userId,
            'phone' => $phone,
            'message' => $message,
            'type' => $type,
            'status' => 'queued',
        ]);
        SendSmsJob::dispatch($log->id);

        return true;
    }

    public function driver(): SmsDriver
    {
        return match (config('wholesale.sms.driver')) {
            'bulksmsbd' => new BulkSmsBdDriver(),
            'greenweb' => new GreenwebDriver(),
            'sslwireless' => new SslWirelessDriver(),
            default => new LogDriver(),
        };
    }
}
```

#### 📄 `app/Services/Sms/SmsDriver.php`

SMS ড্রাইভার ইন্টারফেস।

```php
<?php

namespace App\Services\Sms;

/**
 * সব SMS প্রোভাইডারের জন্য কমন ইন্টারফেস। নতুন প্রোভাইডার যোগ করতে
 * এই ইন্টারফেস implement করে একটা ক্লাস বানাও এবং SmsService::driver() এ যোগ করো।
 */
interface SmsDriver
{
    /** @return array{0:bool,1:string} [সফল কিনা, প্রোভাইডারের রেসপন্স] */
    public function send(string $phone, string $message): array;
}
```

#### 📄 `app/Services/Sms/LogDriver.php`

ডেভেলপমেন্ট: SMS লগ ফাইলে লেখে।

```php
<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** ডেভেলপমেন্টের জন্য: আসল SMS না পাঠিয়ে storage/logs/laravel.log এ লিখে রাখে। */
class LogDriver implements SmsDriver
{
    public function send(string $phone, string $message): array
    {
        Log::info("[SMS] {$phone}: {$message}");

        return [true, 'logged'];
    }
}
```

#### 📄 `app/Services/Sms/BulkSmsBdDriver.php`

BulkSMSBD ড্রাইভার।

```php
<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/** BulkSMSBD (bulksmsbd.net)। API ডিটেইল প্রোভাইডারের ড্যাশবোর্ড থেকে মিলিয়ে নিও। */
class BulkSmsBdDriver implements SmsDriver
{
    public function send(string $phone, string $message): array
    {
        $res = Http::timeout(20)->asForm()->post(config('wholesale.sms.bulksmsbd_url'), [
            'api_key' => config('wholesale.sms.api_key'),
            'senderid' => config('wholesale.sms.sender_id'),
            'number' => $phone,
            'message' => $message,
            'type' => 'unicode', // বাংলা SMS এর জন্য Unicode
        ]);

        return [$res->successful() && str_contains($res->body(), '202'), $res->body()];
    }
}
```

#### 📄 `app/Services/Sms/GreenwebDriver.php`

Greenweb ড্রাইভার।

```php
<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/** Greenweb (greenweb.com.bd)। */
class GreenwebDriver implements SmsDriver
{
    public function send(string $phone, string $message): array
    {
        $res = Http::timeout(20)->asForm()->post(config('wholesale.sms.greenweb_url'), [
            'token' => config('wholesale.sms.api_key'),
            'to' => $phone,
            'message' => $message,
        ]);

        return [$res->successful() && str_contains(strtolower($res->body()), 'ok'), $res->body()];
    }
}
```

#### 📄 `app/Services/Sms/SslWirelessDriver.php`

SSL Wireless ড্রাইভার।

```php
<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** SSL Wireless (smsplus)। */
class SslWirelessDriver implements SmsDriver
{
    public function send(string $phone, string $message): array
    {
        $res = Http::timeout(20)->acceptJson()->post(config('wholesale.sms.sslwireless_url'), [
            'api_token' => config('wholesale.sms.api_key'),
            'sid' => config('wholesale.sms.sender_id'),
            'msisdn' => $phone,
            'sms' => $message,
            'csms_id' => Str::random(20),
        ]);

        return [$res->successful() && $res->json('status') === 'SUCCESS', $res->body()];
    }
}
```

#### 📄 `app/Jobs/SendSmsJob.php`

কিউ থেকে SMS পাঠানোর জব।

```php
<?php

namespace App\Jobs;

use App\Models\SmsLog;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** কিউ থেকে একটা SMS পাঠায় এবং sms_logs আপডেট করে। ব্যর্থ হলে ৩ বার চেষ্টা। */
class SendSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $smsLogId)
    {
    }

    public function handle(SmsService $sms): void
    {
        $log = SmsLog::find($this->smsLogId);
        if (! $log || $log->status === 'sent') {
            return;
        }
        try {
            [$ok, $response] = $sms->driver()->send($log->phone, $log->message);
        } catch (Throwable $e) {
            [$ok, $response] = [false, $e->getMessage()];
        }
        $log->update([
            'status' => $ok ? 'sent' : 'failed',
            'provider_response' => mb_substr((string) $response, 0, 2000),
            'sent_at' => $ok ? now() : null,
        ]);
    }
}
```

#### 📄 `app/Services/ReportService.php`

সব রিপোর্টের ডাটা।

```php
<?php

namespace App\Services;

use App\Models\CreditAccount;
use App\Models\CreditTransaction;
use App\Models\Installment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\User;
use App\Models\WalletTransaction;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * সব রিপোর্টের ডাটা (PDF 6.10)। প্রতিটি মেথড একই আকারে ফেরত দেয়:
 *   ['title' => ..., 'columns' => [...], 'rows' => [[...], ...]]
 * তাই একটাই ভিউ (admin/reports/show) আর একটাই CSV এক্সপোর্টার সব রিপোর্টের জন্য কাজ করে।
 * $shopId দিলে শুধু ওই শপের ডাটা (শপ ম্যানেজারের জন্য)।
 */
class ReportService
{
    public function build(string $report, array $f, ?int $shopId): array
    {
        $from = $f['from'] ?? today()->startOfMonth()->toDateString();
        $to = $f['to'] ?? today()->toDateString();

        return match ($report) {
            'sales' => $this->sales($from, $to, $f['group'] ?? 'date', $shopId),
            'collection' => $this->collection($from, $to, $shopId),
            'overdue' => $this->overdue($shopId),
            'credit-exposure' => $this->creditExposure($shopId),
            'shop-performance' => $this->shopPerformance($from, $to, $shopId),
            'wallet-statement' => $this->walletStatement((int) ($f['user_id'] ?? 0), $from, $to, $shopId),
        };
    }

    /** সেলস রিপোর্ট — তারিখ / শপ / প্রোডাক্ট অনুযায়ী */
    private function sales(string $from, string $to, string $group, ?int $shopId): array
    {
        $orders = fn () => Order::where('status', '!=', 'cancelled')
            ->whereDate('placed_at', '>=', $from)->whereDate('placed_at', '<=', $to)
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId));

        if ($group === 'product') {
            $rows = OrderItem::whereIn('order_id', $orders()->select('id'))
                ->select('product_name_snapshot', DB::raw('SUM(qty) as qty'), DB::raw('SUM(line_total) as amount'), DB::raw('COUNT(DISTINCT order_id) as orders'))
                ->groupBy('product_name_snapshot')->orderByDesc('amount')->get()
                ->map(fn ($r) => [$r->product_name_snapshot, $r->orders, $r->qty, $r->amount])->all();

            return ['title' => 'সেলস রিপোর্ট (প্রোডাক্ট অনুযায়ী)', 'columns' => ['প্রোডাক্ট', 'অর্ডার', 'পরিমাণ', 'টাকা'], 'rows' => $rows];
        }

        if ($group === 'shop') {
            $rows = $orders()->select('shop_id', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as amount'),
                DB::raw("SUM(CASE WHEN payment_type='credit' THEN total ELSE 0 END) as credit_amount"))
                ->groupBy('shop_id')->get()->map(fn ($r) => [Shop::find($r->shop_id)?->name, $r->orders, $r->amount, $r->credit_amount])->all();

            return ['title' => 'সেলস রিপোর্ট (শপ অনুযায়ী)', 'columns' => ['শপ', 'অর্ডার', 'মোট বিক্রি', 'ক্রেডিটে বিক্রি'], 'rows' => $rows];
        }

        $rows = $orders()->select(DB::raw('DATE(placed_at) as d'), DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as amount'),
            DB::raw("SUM(CASE WHEN payment_type='wallet' THEN total ELSE 0 END) as wallet"),
            DB::raw("SUM(CASE WHEN payment_type='gateway' THEN total ELSE 0 END) as gateway"),
            DB::raw("SUM(CASE WHEN payment_type='credit' THEN total ELSE 0 END) as credit"))
            ->groupBy('d')->orderBy('d')->get()
            ->map(fn ($r) => [$r->d, $r->orders, $r->wallet, $r->gateway, $r->credit, $r->amount])->all();

        return ['title' => 'সেলস রিপোর্ট (তারিখ অনুযায়ী)', 'columns' => ['তারিখ', 'অর্ডার', 'ওয়ালেট', 'অনলাইন', 'ক্রেডিট', 'মোট'], 'rows' => $rows];
    }

    /** দৈনিক কালেকশন — কত ডিউ ছিল, কত আদায়, কত বাকি */
    private function collection(string $from, string $to, ?int $shopId): array
    {
        $rows = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $date = $day->toDateString();
            $due = Installment::whereDate('due_date', $date)
                ->whereHas('plan', fn ($q) => $q->whereIn('status', ['active', 'completed'])
                    ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))))
                ->get();
            $dueAmount = $due->sum(fn ($i) => (float) $i->amount);
            $unpaid = $due->sum(fn ($i) => (float) $i->due());
            $collected = Payment::where('status', 'success')->where('purpose', 'installment')->whereDate('paid_at', $date)
                ->when($shopId, fn ($q) => $q->whereHas('plan.order', fn ($o) => $o->where('shop_id', $shopId)))
                ->selectRaw("SUM(amount) as total, SUM(CASE WHEN gateway='manual' THEN amount ELSE 0 END) as manual")->first();
            $rows[] = [$date, number_format($dueAmount, 2, '.', ''), (float) $collected->total, (float) $collected->manual, number_format($unpaid, 2, '.', '')];
        }

        return ['title' => 'দৈনিক কালেকশন রিপোর্ট', 'columns' => ['তারিখ', 'ডিউ ছিল', 'মোট আদায়', 'এর মধ্যে ক্যাশ (ম্যানুয়াল)', 'ঐ দিনের ডিউ থেকে বাকি'], 'rows' => $rows];
    }

    /** বকেয়া/Overdue — দোকানদারভিত্তিক, কত দিন ধরে বাকি */
    private function overdue(?int $shopId): array
    {
        $rows = Installment::with('plan.user.profile.shop')->where('status', 'overdue')
            ->whereHas('plan', fn ($q) => $q->where('status', 'active')
                ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))))
            ->get()->groupBy(fn ($i) => $i->plan->user_id)
            ->map(function ($items) {
                $user = $items->first()->plan->user;
                $oldest = $items->min('due_date');

                return [
                    $user->name, $user->profile?->business_name, $user->phone, $user->profile?->shop?->name,
                    $items->count(), number_format($items->sum(fn ($i) => (float) $i->due()), 2, '.', ''),
                    $oldest->toDateString(), (int) $oldest->diffInDays(today()),
                ];
            })->sortByDesc(fn ($r) => $r[7])->values()->all();

        return ['title' => 'বকেয়া / Overdue রিপোর্ট', 'columns' => ['নাম', 'দোকান', 'মোবাইল', 'শপ', 'বকেয়া কিস্তি', 'বকেয়া টাকা', 'প্রথম বকেয়া', 'দিন'], 'rows' => $rows];
    }

    /** ক্রেডিট এক্সপোজার — মোট দেওয়া ক্রেডিট, ব্যবহৃত, ফেরত */
    private function creditExposure(?int $shopId): array
    {
        $rows = CreditAccount::with('user.profile.shop')
            ->when($shopId, fn ($q) => $q->whereHas('user.profile', fn ($p) => $p->where('shop_id', $shopId)))
            ->get()->map(function ($a) {
                $tx = CreditTransaction::where('user_id', $a->user_id);
                $given = (clone $tx)->where('type', 'reserve')->sum('amount');
                $returned = (clone $tx)->whereIn('type', ['repay', 'release'])->sum('amount');

                return [$a->user->name, $a->user->profile?->shop?->name, $a->credit_limit, $a->credit_used, $a->available(), $given, $returned, $a->status];
            })->all();

        $totals = ['মোট', '', ...array_map(fn ($i) => number_format(array_sum(array_column($rows, $i)), 2, '.', ''), [2, 3, 4, 5, 6]), ''];
        $rows[] = $totals;

        return ['title' => 'ক্রেডিট এক্সপোজার রিপোর্ট', 'columns' => ['দোকানদার', 'শপ', 'লিমিট', 'ব্যবহৃত', 'বাকি লিমিট', 'মোট দেওয়া ক্রেডিট', 'ফেরত/পরিশোধ', 'স্ট্যাটাস'], 'rows' => $rows];
    }

    /** শপ-ওয়াইজ পারফরম্যান্স */
    private function shopPerformance(string $from, string $to, ?int $shopId): array
    {
        $rows = Shop::when($shopId, fn ($q) => $q->whereKey($shopId))->orderBy('name')->get()->map(function ($shop) use ($from, $to) {
            $orders = Order::where('shop_id', $shop->id)->where('status', '!=', 'cancelled')
                ->whereDate('placed_at', '>=', $from)->whereDate('placed_at', '<=', $to);
            $collected = Payment::where('status', 'success')->where('purpose', 'installment')
                ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)
                ->whereHas('plan.order', fn ($o) => $o->where('shop_id', $shop->id))->sum('amount');
            $outstanding = Installment::where('status', '!=', 'paid')
                ->whereHas('plan', fn ($q) => $q->where('status', 'active')->whereHas('order', fn ($o) => $o->where('shop_id', $shop->id)))
                ->get()->sum(fn ($i) => (float) $i->due());
            $overdue = Installment::where('status', 'overdue')
                ->whereHas('plan', fn ($q) => $q->where('status', 'active')->whereHas('order', fn ($o) => $o->where('shop_id', $shop->id)))->count();

            return [
                $shop->name, $shop->shopkeepers()->count(), (clone $orders)->count(), (clone $orders)->sum('total'),
                (clone $orders)->where('payment_type', 'credit')->sum('total'), $collected,
                number_format($outstanding, 2, '.', ''), $overdue,
            ];
        })->all();

        return ['title' => 'শপ-ওয়াইজ পারফরম্যান্স', 'columns' => ['শপ', 'দোকানদার', 'অর্ডার', 'বিক্রি', 'ক্রেডিট বিক্রি', 'কিস্তি আদায়', 'মোট বকেয়া', 'overdue কিস্তি'], 'rows' => $rows];
    }

    /** ওয়ালেট স্টেটমেন্ট (প্রতি ইউজার) */
    private function walletStatement(int $userId, string $from, string $to, ?int $shopId): array
    {
        $user = User::with('profile')->find($userId);
        if (! $user || ($shopId && $user->profile?->shop_id !== $shopId)) {
            return ['title' => 'ওয়ালেট স্টেটমেন্ট — উপরে দোকানদার বাছাই করুন', 'columns' => [], 'rows' => [], 'needs_user' => true];
        }
        $rows = WalletTransaction::where('user_id', $userId)
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)
            ->orderBy('id')->get()
            ->map(fn ($t) => [$t->created_at->format('Y-m-d H:i'), $t->type === 'credit' ? 'জমা' : 'খরচ', $t->reason,
                $t->type === 'credit' ? $t->amount : '', $t->type === 'debit' ? $t->amount : '', $t->balance_after, $t->note])->all();

        return ['title' => "ওয়ালেট স্টেটমেন্ট — {$user->name} ({$user->phone})", 'columns' => ['তারিখ', 'ধরন', 'কারণ', 'জমা', 'খরচ', 'ব্যালেন্স', 'নোট'], 'rows' => $rows, 'needs_user' => true];
    }
}
```


### ধাপ ৭: রুট, মিডলওয়্যার ও পলিসি (কে কোথায় ঢুকতে পারবে)

#### 📄 `routes/web.php`

সব URL। কোন URL কোন Controller এর কোন মেথডে যাবে।

```php
<?php

/*
|--------------------------------------------------------------------------
| ওয়েব রুট
|--------------------------------------------------------------------------
| ১. পাবলিক রুট (ভাউচার ভেরিফাই, লোকেশন ড্রপডাউন, পেমেন্ট IPN)
| ২. /admin/* — অ্যাডমিন ও শপ ম্যানেজার প্যানেল
|    - role:super_admin,shop_manager → দুজনেই ঢুকতে পারে (ডাটা কন্ট্রোলারে শপ অনুযায়ী ফিল্টার হয়)
|    - role:super_admin               → শুধু মালিক/মূল অ্যাডমিন
| দোকানদারের স্টোরফ্রন্ট রুট (রেজিস্ট্রেশন, কার্ট, চেকআউট) পরের ধাপে এই ফাইলে যোগ হবে।
*/

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\Payment\SslCommerzController;
use App\Http\Controllers\VoucherVerifyController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.login'));

// ---------- পাবলিক ----------
Route::get('/verify/{voucherNo}', [VoucherVerifyController::class, 'show'])->name('voucher.verify');
Route::get('/locations/districts/{division}', [LocationController::class, 'districts'])->name('locations.districts');
Route::get('/locations/upazilas/{district}', [LocationController::class, 'upazilas'])->name('locations.upazilas');

// ---------- SSLCommerz (CSRF মুক্ত, bootstrap/app.php দেখো) ----------
Route::post('/payment/ipn', [SslCommerzController::class, 'ipn'])->name('payment.ipn');
Route::match(['get', 'post'], '/payment/success', [SslCommerzController::class, 'success'])->name('payment.success');
Route::match(['get', 'post'], '/payment/fail', [SslCommerzController::class, 'fail'])->name('payment.fail');
Route::match(['get', 'post'], '/payment/cancel', [SslCommerzController::class, 'cancel'])->name('payment.cancel');

// ---------- অ্যাডমিন / শপ ম্যানেজার ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'show'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth', 'role:super_admin,shop_manager'])->group(function () {
        Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // দোকানদার: তালিকা, ভেরিফিকেশন, ক্রেডিট
        Route::get('/shopkeepers', [Admin\ShopkeeperController::class, 'index'])->name('shopkeepers.index');
        Route::get('/shopkeepers/{user}', [Admin\ShopkeeperController::class, 'show'])->name('shopkeepers.show');
        Route::post('/shopkeepers/{user}/approve', [Admin\ShopkeeperController::class, 'approve'])->name('shopkeepers.approve');
        Route::post('/shopkeepers/{user}/reject', [Admin\ShopkeeperController::class, 'reject'])->name('shopkeepers.reject');
        Route::post('/shopkeepers/{user}/recommend', [Admin\ShopkeeperController::class, 'recommend'])->name('shopkeepers.recommend');
        Route::get('/files/{type}/{id}', [Admin\PrivateFileController::class, 'show'])->name('files.show');

        // প্রোডাক্ট/ক্যাটাগরি (ম্যানেজার শুধু দেখতে পারে)
        Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::get('/products', [Admin\ProductController::class, 'index'])->name('products.index');

        // স্টক
        Route::get('/stocks', [Admin\StockController::class, 'index'])->name('stocks.index');
        Route::post('/stocks/in', [Admin\StockController::class, 'stockIn'])->name('stocks.in');
        Route::post('/stocks/adjust', [Admin\StockController::class, 'adjust'])->name('stocks.adjust');
        Route::get('/stocks/movements', [Admin\StockController::class, 'movements'])->name('stocks.movements');

        // অর্ডার
        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');

        // কিস্তি / ডিউ লিস্ট / ম্যানুয়াল কালেকশন
        Route::get('/installments', [Admin\InstallmentController::class, 'index'])->name('installments.index');
        Route::get('/plans', [Admin\InstallmentController::class, 'plans'])->name('plans.index');
        Route::get('/plans/{plan}', [Admin\InstallmentController::class, 'show'])->name('plans.show');
        Route::post('/plans/{plan}/manual-payment', [Admin\InstallmentController::class, 'manualPayment'])
            ->middleware('throttle:20,1')->name('plans.manual-payment');

        // পেমেন্ট ও ওয়ালেট লেনদেন
        Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('/wallet-transactions', [Admin\PaymentController::class, 'walletTransactions'])->name('wallet.index');

        // ভাউচার
        Route::get('/vouchers', [Admin\VoucherController::class, 'index'])->name('vouchers.index');
        Route::get('/vouchers/{voucher}/download', [Admin\VoucherController::class, 'download'])->name('vouchers.download');

        // রিপোর্ট (?export=csv দিলে CSV ডাউনলোড)
        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [Admin\ReportController::class, 'show'])
            ->whereIn('report', ['sales', 'collection', 'overdue', 'credit-exposure', 'shop-performance', 'wallet-statement'])
            ->name('reports.show');

        // ---------- শুধু super_admin ----------
        Route::middleware('role:super_admin')->group(function () {
            Route::post('/shopkeepers/{user}/credit-limit', [Admin\ShopkeeperController::class, 'updateCreditLimit'])->name('shopkeepers.credit-limit');
            Route::post('/shopkeepers/{user}/credit-status', [Admin\ShopkeeperController::class, 'toggleCreditStatus'])->name('shopkeepers.credit-status');
            Route::post('/shopkeepers/{user}/account-status', [Admin\ShopkeeperController::class, 'toggleAccountStatus'])->name('shopkeepers.account-status');
            Route::post('/shopkeepers/{user}/assign-shop', [Admin\ShopkeeperController::class, 'assignShop'])->name('shopkeepers.assign-shop');
            Route::post('/shopkeepers/{user}/wallet-adjust', [Admin\PaymentController::class, 'walletAdjust'])->name('shopkeepers.wallet-adjust');

            Route::resource('categories', Admin\CategoryController::class)->except(['index', 'show']);
            Route::resource('products', Admin\ProductController::class)->except(['index', 'show']);
            Route::resource('shops', Admin\ShopController::class)->except(['show']);
            Route::resource('managers', Admin\ManagerController::class)->except(['show']);

            Route::post('/vouchers/{voucher}/regenerate', [Admin\VoucherController::class, 'regenerate'])->name('vouchers.regenerate');

            Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::get('/activity-logs', [Admin\ActivityLogController::class, 'index'])->name('activity-logs.index');
            Route::get('/sms-logs', [Admin\ActivityLogController::class, 'sms'])->name('sms-logs.index');
        });
    });
});
```

#### 📄 `routes/console.php`

শিডিউলার: রাত ১২:০৫ overdue, সকাল ৯টা রিমাইন্ডার।

```php
<?php

/*
| শিডিউলার (cPanel cron প্রতি মিনিটে `php artisan schedule:run` চালাবে)।
| টাইমজোন: config/app.php → 'timezone' => 'Asia/Dhaka'
*/

use Illuminate\Support\Facades\Schedule;

// প্রতিদিন রাত ১২:০৫ — মিস হওয়া কিস্তি overdue + ক্রেডিট ব্লক + সতর্কবার্তা SMS
Schedule::command('installments:mark-overdue')->dailyAt('00:05')->withoutOverlapping();

// প্রতিদিন সকাল ৯:০০ — যাদের আজ কিস্তি ডিউ তাদের রিমাইন্ডার SMS
Schedule::command('installments:send-reminders')->dailyAt('09:00')->withoutOverlapping();

// কিউতে থাকা SMS পাঠানো (cPanel এ আলাদা queue worker না থাকলে)
Schedule::command('queue:work --stop-when-empty --tries=3')->everyMinute()->withoutOverlapping();
```

#### 📄 `app/Http/Middleware/RoleMiddleware.php`

রোল চেক মিডলওয়্যার।

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * রুটে রোল চেক। ব্যবহার: ->middleware('role:super_admin,shop_manager')
 * রোল না মিললে 403। ব্লক করা ইউজার হলে লগআউট করে দেয়।
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('admin.login');
        }
        if ($user->status !== 'active') {
            auth()->logout();

            return redirect()->route('admin.login')->withErrors(['phone' => 'আপনার অ্যাকাউন্ট সক্রিয় নয়।']);
        }
        if (! in_array($user->role, $roles, true)) {
            abort(403, 'এই পেজ দেখার অনুমতি নেই।');
        }
        // শপ ম্যানেজারের শপ না থাকলে প্যানেল চলবে না
        if ($user->isShopManager() && ! $user->managedShop) {
            auth()->logout();

            return redirect()->route('admin.login')->withErrors(['phone' => 'আপনাকে কোনো শপে অ্যাসাইন করা হয়নি।']);
        }

        return $next($request);
    }
}
```

#### 📄 `app/Policies/OrderPolicy.php`

অর্ডার দেখা/ম্যানেজের অনুমতি (IDOR প্রতিরোধ)।

```php
<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/** কে কোন অর্ডার দেখতে/ম্যানেজ করতে পারবে (Laravel নিজে Order মডেলের সাথে এটা জুড়ে দেয়)। */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return match ($user->role) {
            User::ROLE_SUPER_ADMIN => true,
            User::ROLE_SHOP_MANAGER => $order->shop_id === $user->managedShopId(),
            default => $order->shopkeeper_id === $user->id,
        };
    }

    /** স্ট্যাটাস বদলানো/ক্যানসেল: অ্যাডমিন বা ওই শপের ম্যানেজার */
    public function manage(User $user, Order $order): bool
    {
        return $user->isSuperAdmin() || ($user->isShopManager() && $order->shop_id === $user->managedShopId());
    }
}
```

#### 📄 `app/Policies/InstallmentPlanPolicy.php`

কিস্তি প্ল্যান দেখা/কালেকশনের অনুমতি।

```php
<?php

namespace App\Policies;

use App\Models\InstallmentPlan;
use App\Models\User;

class InstallmentPlanPolicy
{
    public function view(User $user, InstallmentPlan $plan): bool
    {
        return match ($user->role) {
            User::ROLE_SUPER_ADMIN => true,
            User::ROLE_SHOP_MANAGER => $plan->order->shop_id === $user->managedShopId(),
            default => $plan->user_id === $user->id,
        };
    }

    /** ম্যানুয়াল ক্যাশ কালেকশন এন্ট্রি */
    public function collect(User $user, InstallmentPlan $plan): bool
    {
        return $user->isSuperAdmin() || ($user->isShopManager() && $plan->order->shop_id === $user->managedShopId());
    }
}
```

#### 📄 `app/Policies/VoucherPolicy.php`

ভাউচার ডাউনলোডের অনুমতি।

```php
<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Voucher;

/** ভাউচার ডাউনলোড: মালিক দোকানদার, ওই শপের ম্যানেজার, অ্যাডমিন। অন্য কেউ → 403 */
class VoucherPolicy
{
    public function view(User $user, Voucher $voucher): bool
    {
        $order = $voucher->order;

        return match ($user->role) {
            User::ROLE_SUPER_ADMIN => true,
            User::ROLE_SHOP_MANAGER => $order->shop_id === $user->managedShopId(),
            default => $order->shopkeeper_id === $user->id,
        };
    }
}
```

#### 📄 `app/Policies/UserPolicy.php`

দোকানদার প্রোফাইল দেখার অনুমতি।

```php
<?php

namespace App\Policies;

use App\Models\User;

/** দোকানদারের প্রোফাইল দেখা/ভেরিফাই করা কে পারবে। */
class UserPolicy
{
    public function viewShopkeeper(User $user, User $shopkeeper): bool
    {
        if (! $shopkeeper->isShopkeeper()) {
            return false;
        }

        return $user->isSuperAdmin()
            || ($user->isShopManager() && $shopkeeper->profile?->shop_id === $user->managedShopId());
    }
}
```


### ধাপ ৮: কন্ট্রোলার ও ফর্ম ভ্যালিডেশন

`app/Http/Controllers/` — রিকোয়েস্ট নেয়, ভ্যালিডেট করে, Service কল করে, ভিউ দেখায়। `app/Http/Requests/Admin/` — ফর্মের ভ্যালিডেশন রুল।

#### 📄 `app/Http/Controllers/Controller.php`

বেস কন্ট্রোলার (`authorize()` এর জন্য)।

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // $this->authorize('view', $order) ব্যবহারের জন্য (app/Policies দেখো)
    use AuthorizesRequests;
}
```

#### 📄 `app/Http/Controllers/Admin/AdminController.php`

সব অ্যাডমিন কন্ট্রোলারের প্যারেন্ট; শপ-স্কোপ হেল্পার।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;

/**
 * সব অ্যাডমিন কন্ট্রোলারের প্যারেন্ট। এখানে শপ-স্কোপ হেল্পার আছে:
 * super_admin সব শপের ডাটা দেখে, shop_manager শুধু নিজের শপের।
 */
abstract class AdminController extends Controller
{
    /** শপ ম্যানেজার হলে কুয়েরি নিজের শপে সীমাবদ্ধ করে (IDOR প্রতিরোধ) */
    protected function scopeShop(Builder $query, string $column = 'shop_id'): Builder
    {
        $user = auth()->user();
        if ($user->isShopManager()) {
            $query->where($column, $user->managedShopId());
        }

        return $query;
    }

    /** শপ ম্যানেজার হলে তার শপ id, নাহলে রিকোয়েস্টের shop_id ফিল্টার (অ্যাডমিন) */
    protected function currentShopFilter(): ?int
    {
        $user = auth()->user();

        return $user->isShopManager() ? $user->managedShopId() : (request()->integer('shop_id') ?: null);
    }

    protected function authorizeShop(?int $shopId): void
    {
        $user = auth()->user();
        if ($user->isShopManager() && $shopId !== $user->managedShopId()) {
            abort(403);
        }
    }
}
```

#### 📄 `app/Http/Controllers/Auth/AdminLoginController.php`

লগইন/লগআউট; ৫ বার ভুলে ১৫ মিনিট লক।

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * অ্যাডমিন ও শপ ম্যানেজারের লগইন (/admin/login)।
 * লগইন থ্রটলিং: ৫ বার ভুল হলে ১৫ মিনিট লক (PDF 6.1)।
 */
class AdminLoginController extends Controller
{
    public function show()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ]);

        $key = 'admin-login:' . Str::lower($data['phone']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages(['phone' => "অনেকবার ভুল চেষ্টা। {$minutes} মিনিট পর আবার চেষ্টা করুন।"]);
        }

        $credentials = [
            'phone' => $data['phone'],
            'password' => $data['password'],
            'status' => 'active',
            fn ($q) => $q->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_SHOP_MANAGER]),
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 15 * 60); // ১৫ মিনিট
            throw ValidationException::withMessages(['phone' => 'মোবাইল নম্বর বা পাসওয়ার্ড ভুল।']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
```

#### 📄 `app/Http/Controllers/Admin/DashboardController.php`

ড্যাশবোর্ডের সংখ্যা।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Models\Installment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ShopkeeperProfile;

/**
 * ড্যাশবোর্ড: আজকের অর্ডার, আজকের কালেকশন, মোট বকেয়া, overdue সংখ্যা।
 * অ্যাডমিন সব শপের, শপ ম্যানেজার শুধু নিজের শপের সংখ্যা দেখে।
 */
class DashboardController extends AdminController
{
    public function index()
    {
        $shopId = auth()->user()->isShopManager() ? auth()->user()->managedShopId() : null;

        $orders = Order::query()->when($shopId, fn ($q) => $q->where('shop_id', $shopId));
        $installments = Installment::query()
            ->whereHas('plan', fn ($q) => $q->where('status', 'active')
                ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))));

        $todayCollection = Payment::where('status', 'success')->whereIn('purpose', ['installment'])
            ->whereDate('paid_at', today())
            ->when($shopId, fn ($q) => $q->whereHas('plan.order', fn ($o) => $o->where('shop_id', $shopId)))
            ->sum('amount');

        $stats = [
            'today_orders' => (clone $orders)->whereDate('placed_at', today())->count(),
            'today_sales' => (clone $orders)->whereDate('placed_at', today())->where('status', '!=', 'cancelled')->sum('total'),
            'pending_orders' => (clone $orders)->where('status', 'pending')->count(),
            'today_collection' => $todayCollection,
            'today_due' => (clone $installments)->whereDate('due_date', today())->get()->sum(fn ($i) => (float) $i->due()),
            'total_outstanding' => (clone $installments)->where('status', '!=', 'paid')->get()->sum(fn ($i) => (float) $i->due()),
            'overdue_count' => (clone $installments)->where('status', 'overdue')->count(),
            'pending_verifications' => ShopkeeperProfile::where('verification_status', 'pending')
                ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))->count(),
        ];

        $recentOrders = (clone $orders)->with('shopkeeper', 'shop')->latest('id')->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'recentOrders'));
    }
}
```

#### 📄 `app/Http/Controllers/Admin/ShopkeeperController.php`

দোকানদার তালিকা, approve/reject, ক্রেডিট লিমিট, ব্লক।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Models\Shop;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\CreditService;
use App\Services\SmsService;
use Illuminate\Http\Request;

/**
 * দোকানদার তালিকা, ডকুমেন্ট দেখে approve/reject, ক্রেডিট লিমিট সেট, ব্লক/আনব্লক।
 * শপ ম্যানেজার শুধু নিজের এলাকার দোকানদার দেখে এবং "ভেরিফাই সুপারিশ" করতে পারে;
 * approve/reject অ্যাডমিন ও ম্যানেজার দুজনেই পারে (PDF 6.1), ক্রেডিট লিমিট শুধু অ্যাডমিন।
 */
class ShopkeeperController extends AdminController
{
    public function __construct(private CreditService $credit, private SmsService $sms)
    {
    }

    public function index(Request $request)
    {
        $shopkeepers = User::query()
            ->where('role', User::ROLE_SHOPKEEPER)
            ->with('profile.shop', 'profile.upazila', 'creditAccount')
            ->whereHas('profile', function ($q) use ($request) {
                $this->scopeShop($q);
                $q->when($request->status, fn ($q, $s) => $q->where('verification_status', $s))
                    ->when(! auth()->user()->isShopManager() && $request->shop_id, fn ($q) => $q->where('shop_id', $request->shop_id));
            })
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%")
                ->orWhereHas('profile', fn ($p) => $p->where('business_name', 'like', "%{$s}%"))))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $shops = Shop::orderBy('name')->get(['id', 'name']);

        return view('admin.shopkeepers.index', compact('shopkeepers', 'shops'));
    }

    public function show(User $user)
    {
        $this->authorize('viewShopkeeper', $user);
        $user->load('profile.shop', 'profile.division', 'profile.district', 'profile.upazila', 'profile.verifier');
        $account = $this->credit->account($user);
        $plans = $user->installmentPlans()->with('order')->latest('id')->get();
        $orders = $user->orders()->with('shop')->latest('id')->limit(10)->get();
        $walletTx = $user->walletTransactions()->latest('id')->limit(10)->get();
        $creditTx = $user->creditTransactions()->latest('id')->limit(10)->get();
        $overdueDays = $this->credit->overdueDays($user);
        $shops = Shop::where('status', 'active')->with('upazila')->orderBy('name')->get();

        return view('admin.shopkeepers.show', compact('user', 'account', 'plans', 'orders', 'walletTx', 'creditTx', 'overdueDays', 'shops'));
    }

    public function approve(User $user)
    {
        $this->authorize('viewShopkeeper', $user);
        $profile = $user->profile;
        $old = $profile->only('verification_status');
        $profile->update(['verification_status' => 'approved', 'rejection_reason' => null, 'verified_by' => auth()->id(), 'verified_at' => now()]);
        $user->update(['status' => 'active']);
        $this->credit->account($user);
        ActivityLogService::log('shopkeeper.approved', $profile, $old, ['verification_status' => 'approved']);
        $this->sms->send($user->phone, 'আপনার অ্যাকাউন্ট অনুমোদিত হয়েছে।', 'account_approved', $user->id);

        return back()->with('success', 'দোকানদার অনুমোদিত হয়েছে।');
    }

    public function reject(Request $request, User $user)
    {
        $this->authorize('viewShopkeeper', $user);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $profile = $user->profile;
        $old = $profile->only('verification_status');
        $profile->update(['verification_status' => 'rejected', 'rejection_reason' => $data['reason'], 'verified_by' => auth()->id(), 'verified_at' => now()]);
        ActivityLogService::log('shopkeeper.rejected', $profile, $old, ['verification_status' => 'rejected', 'reason' => $data['reason']]);
        $this->sms->send($user->phone, 'আপনার অ্যাকাউন্ট অনুমোদন হয়নি। কারণ: ' . $data['reason'], 'account_rejected', $user->id);

        return back()->with('success', 'দোকানদার রিজেক্ট করা হয়েছে।');
    }

    /** শপ ম্যানেজারের "ভেরিফাই সুপারিশ" */
    public function recommend(User $user)
    {
        $this->authorize('viewShopkeeper', $user);
        $user->profile->update(['manager_recommended' => true]);
        ActivityLogService::log('shopkeeper.recommended', $user->profile);

        return back()->with('success', 'ভেরিফিকেশনের জন্য সুপারিশ করা হয়েছে।');
    }

    public function updateCreditLimit(Request $request, User $user)
    {
        $data = $request->validate([
            'credit_limit' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        if (! $user->profile?->isApproved()) {
            return back()->with('error', 'আগে দোকানদারকে approve করুন।');
        }
        $this->credit->setLimit($user, $data['credit_limit'], $data['note'] ?? null);

        return back()->with('success', 'ক্রেডিট লিমিট আপডেট হয়েছে।');
    }

    public function toggleCreditStatus(User $user)
    {
        $account = $this->credit->account($user);
        $account->status === 'active' ? $this->credit->block($user, 'admin') : $this->credit->unblock($user, true);

        return back()->with('success', 'ক্রেডিট স্ট্যাটাস বদলানো হয়েছে।');
    }

    public function toggleAccountStatus(User $user)
    {
        abort_unless($user->isShopkeeper(), 404);
        $new = $user->status === 'blocked' ? 'active' : 'blocked';
        ActivityLogService::log('shopkeeper.account_status', $user, ['status' => $user->status], ['status' => $new]);
        $user->update(['status' => $new]);

        return back()->with('success', 'অ্যাকাউন্ট স্ট্যাটাস বদলানো হয়েছে।');
    }

    /** একই উপজেলায় ২টা শপ থাকলে অ্যাডমিন হাতে শপ বদলাতে পারে */
    public function assignShop(Request $request, User $user)
    {
        $data = $request->validate(['shop_id' => ['required', 'exists:shops,id']]);
        $old = $user->profile->shop_id;
        $user->profile->update(['shop_id' => $data['shop_id']]);
        ActivityLogService::log('shopkeeper.shop_assigned', $user->profile, ['shop_id' => $old], $data);

        return back()->with('success', 'শপ অ্যাসাইন করা হয়েছে।');
    }
}
```

#### 📄 `app/Http/Controllers/Admin/PrivateFileController.php`

প্রাইভেট ছবি/সিগনেচার অনুমতি দেখে দেখানো।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\ShopkeeperProfile;
use Illuminate\Support\Facades\Storage;

/**
 * storage/app/private এর ফাইল (দোকানদারের ছবি, NID ছবি, অর্ডারের ছবি/সিগনেচার)
 * শুধু অনুমতি থাকলে দেখায়। এই ফাইলগুলো public ফোল্ডারে নেই, তাই সরাসরি URL দিয়ে খোলা যায় না।
 */
class PrivateFileController extends AdminController
{
    public function show(string $type, int $id)
    {
        [$path, $shopId] = match ($type) {
            'photo', 'nid' => (function () use ($type, $id) {
                $p = ShopkeeperProfile::findOrFail($id);

                return [$type === 'photo' ? $p->photo_path : $p->nid_photo_path, $p->shop_id];
            })(),
            'order-photo', 'signature' => (function () use ($type, $id) {
                $o = Order::findOrFail($id);

                return [$type === 'order-photo' ? $o->photo_path : $o->signature_path, $o->shop_id];
            })(),
            default => abort(404),
        };

        $this->authorizeShop($shopId);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
```

#### 📄 `app/Http/Controllers/Admin/CategoryController.php`

ক্যাটাগরি CRUD।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** ক্যাটাগরি CRUD (তৈরি/এডিট/ডিলিট শুধু অ্যাডমিন; ম্যানেজার শুধু তালিকা দেখে) */
class CategoryController extends AdminController
{
    public function index(Request $request)
    {
        $categories = Category::with('parent')->withCount('products')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['status' => 'active']), 'parents' => Category::orderBy('name')->get()]);
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? null) ?: $this->uniqueSlug($data['name']);
        $category = Category::create($data);
        ActivityLogService::log('category.created', $category, [], $data);

        return redirect()->route('admin.categories.index')->with('success', 'ক্যাটাগরি তৈরি হয়েছে।');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', ['category' => $category, 'parents' => Category::where('id', '!=', $category->id)->orderBy('name')->get()]);
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? null) ?: $this->uniqueSlug($data['name'], $category->id);
        $old = $category->only(array_keys($data));
        $category->update($data);
        ActivityLogService::log('category.updated', $category, $old, $data);

        return redirect()->route('admin.categories.index')->with('success', 'ক্যাটাগরি আপডেট হয়েছে।');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'এই ক্যাটাগরিতে প্রোডাক্ট আছে, আগে সেগুলো সরান।');
        }
        $category->delete();
        ActivityLogService::log('category.deleted', $category);

        return back()->with('success', 'ক্যাটাগরি ডিলিট হয়েছে।');
    }

    private function uniqueSlug(string $name, ?int $ignore = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::withTrashed()->where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
```

#### 📄 `app/Http/Controllers/Admin/ProductController.php`

প্রোডাক্ট CRUD + ছবি resize/compress।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * প্রোডাক্ট CRUD। ছবি resize (সর্বোচ্চ ১০০০px) ও compress করে
 * storage/app/public/products এ সেভ হয় (প্রোডাক্টের ছবি পাবলিক, তাই public ডিস্ক)।
 */
class ProductController extends AdminController
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")))
            ->when($request->category_id, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->paginate(20)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['status' => 'active', 'unit' => 'pcs']), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(ProductRequest $request)
    {
        $data = $request->safe()->except('image');
        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request->file('image'));
        }
        $product = Product::create($data);
        ActivityLogService::log('product.created', $product, [], $data);

        return redirect()->route('admin.products.index')->with('success', 'প্রোডাক্ট তৈরি হয়েছে।');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        $data = $request->safe()->except('image');
        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $this->storeImage($request->file('image'));
        }
        $old = $product->only(array_keys($data));
        $product->update($data);
        ActivityLogService::log('product.updated', $product, $old, $data);

        return redirect()->route('admin.products.index')->with('success', 'প্রোডাক্ট আপডেট হয়েছে।');
    }

    public function destroy(Product $product)
    {
        $product->delete(); // soft delete — পুরনো অর্ডারে নাম/দাম snapshot থাকে
        ActivityLogService::log('product.deleted', $product);

        return back()->with('success', 'প্রোডাক্ট ডিলিট হয়েছে।');
    }

    /** র‍্যান্ডম নাম + resize + webp compress */
    private function storeImage(UploadedFile $file): string
    {
        $path = 'products/' . Str::uuid() . '.webp';
        $image = Image::decodePath($file->getRealPath())
            ->scaleDown(width: 1000, height: 1000)
            ->encode(new WebpEncoder(quality: 80));
        Storage::disk('public')->put($path, (string) $image);

        return $path;
    }
}
```

#### 📄 `app/Http/Controllers/Admin/StockController.php`

স্টক তালিকা, ইন, অ্যাডজাস্ট, মুভমেন্ট।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopStock;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;

/**
 * শপ-ভিত্তিক স্টক। অ্যাডমিন সব শপ, শপ ম্যানেজার শুধু নিজের শপ।
 * স্টক ইন / অ্যাডজাস্ট সব StockService দিয়ে হয় এবং stock_movements এ লগ থাকে।
 */
class StockController extends AdminController
{
    public function __construct(private StockService $stock)
    {
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $stocks = ShopStock::with('product.category', 'shop')
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->when($request->q, fn ($q, $s) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")))
            ->when($request->boolean('low'), fn ($q) => $q->where('quantity', '<=', 10))
            ->orderBy('shop_id')->orderBy('product_id')->paginate(30)->withQueryString();

        $shops = auth()->user()->isShopManager() ? Shop::whereKey($shopId)->get() : Shop::orderBy('name')->get();
        $products = Product::where('status', 'active')->orderBy('name')->get(['id', 'name', 'sku', 'unit']);

        return view('admin.stocks.index', compact('stocks', 'shops', 'products', 'shopId'));
    }

    public function stockIn(Request $request)
    {
        $data = $request->validate([
            'shop_id' => ['required', 'exists:shops,id'],
            'product_id' => ['required', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $this->authorizeShop((int) $data['shop_id']);
        $this->stock->stockIn($data['shop_id'], $data['product_id'], $data['qty'], $data['note'] ?? 'স্টক ইন');

        return back()->with('success', 'স্টক যোগ হয়েছে।');
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'shop_id' => ['required', 'exists:shops,id'],
            'product_id' => ['required', 'exists:products,id'],
            'delta' => ['required', 'integer', 'not_in:0'],
            'note' => ['required', 'string', 'max:200'],
        ]);
        $this->authorizeShop((int) $data['shop_id']);
        $this->stock->adjust($data['shop_id'], $data['product_id'], $data['delta'], $data['note']);

        return back()->with('success', 'স্টক অ্যাডজাস্ট হয়েছে।');
    }

    public function movements(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $movements = StockMovement::with('shopStock.product', 'shopStock.shop', 'creator')
            ->when($shopId, fn ($q) => $q->whereHas('shopStock', fn ($s) => $s->where('shop_id', $shopId)))
            ->when($request->product_id, fn ($q, $p) => $q->whereHas('shopStock', fn ($s) => $s->where('product_id', $p)))
            ->latest('id')->paginate(40)->withQueryString();
        $shops = auth()->user()->isShopManager() ? Shop::whereKey($shopId)->get() : Shop::orderBy('name')->get();

        return view('admin.stocks.movements', compact('movements', 'shops', 'shopId'));
    }
}
```

#### 📄 `app/Http/Controllers/Admin/OrderController.php`

অর্ডার তালিকা, বিস্তারিত, স্ট্যাটাস, ক্যানসেল, ইনভয়েস।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\Shop;
use App\Services\OrderService;
use Illuminate\Http\Request;

/**
 * অর্ডার ম্যানেজমেন্ট: তালিকা (ফিল্টারসহ), বিস্তারিত, স্ট্যাটাস বদল, ক্যানসেল, প্রিন্টযোগ্য ইনভয়েস।
 * শপ ম্যানেজার অন্য শপের অর্ডার খুললে OrderPolicy → 403।
 */
class OrderController extends AdminController
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $orders = Order::with('shopkeeper.profile', 'shop')
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->payment_type, fn ($q, $p) => $q->where('payment_type', $p))
            ->when($request->from, fn ($q, $d) => $q->whereDate('placed_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('placed_at', '<=', $d))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('order_no', 'like', "%{$s}%")
                ->orWhereHas('shopkeeper', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))))
            ->latest('id')->paginate(25)->withQueryString();
        $shops = Shop::orderBy('name')->get(['id', 'name']);

        return view('admin.orders.index', compact('orders', 'shops'));
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('items', 'shop', 'shopkeeper.profile', 'plan.installments', 'vouchers');

        return view('admin.orders.show', compact('order'));
    }

    public function invoice(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('items', 'shop.upazila', 'shopkeeper.profile');

        return view('admin.orders.invoice', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->authorize('manage', $order);
        $data = $request->validate(['status' => ['required', 'in:confirmed,processing,delivered']]);
        $this->orders->changeStatus($order, $data['status']);

        return back()->with('success', 'অর্ডার স্ট্যাটাস আপডেট হয়েছে।');
    }

    public function cancel(Request $request, Order $order)
    {
        $this->authorize('manage', $order);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->orders->cancel($order, $data['reason']);

        return back()->with('success', 'অর্ডার ক্যানসেল হয়েছে। স্টক/টাকা/ক্রেডিট ফেরত গেছে।');
    }
}
```

#### 📄 `app/Http/Controllers/Admin/InstallmentController.php`

ডিউ লিস্ট, প্ল্যান, ম্যানুয়াল কালেকশন।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ManualPaymentRequest;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * কিস্তি/ডিউ লিস্ট:
 *   index()         → আজকের ডিউ / overdue / আসন্ন (tab দিয়ে)
 *   plans()         → সব কিস্তি প্ল্যান
 *   show()          → একটি প্ল্যানের সব কিস্তি + পেমেন্ট + ম্যানুয়াল কালেকশন ফর্ম
 *   manualPayment() → শপে হাতে ক্যাশ নিলে এন্ট্রি
 */
class InstallmentController extends AdminController
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'today');
        $shopId = $this->currentShopFilter();

        $installments = Installment::with('plan.user.profile', 'plan.order.shop')
            ->whereHas('plan', fn ($q) => $q->where('status', 'active')
                ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))))
            ->when($tab === 'today', fn ($q) => $q->whereDate('due_date', today())->where('status', '!=', 'paid'))
            ->when($tab === 'overdue', fn ($q) => $q->where('status', 'overdue'))
            ->when($tab === 'upcoming', fn ($q) => $q->whereDate('due_date', '>', today())->whereDate('due_date', '<=', today()->addDays(7))->where('status', '!=', 'paid'))
            ->when($request->q, fn ($q, $s) => $q->whereHas('plan.user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->orderBy('due_date')->paginate(40)->withQueryString();

        return view('admin.installments.index', compact('installments', 'tab'));
    }

    public function plans(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $plans = InstallmentPlan::with('user.profile', 'order.shop')
            ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId)))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.installments.plans', compact('plans'));
    }

    public function show(InstallmentPlan $plan)
    {
        $this->authorize('view', $plan);
        $plan->load('installments', 'payments.collector', 'order.shop', 'order.currentVoucher', 'user.profile');

        return view('admin.installments.show', compact('plan'));
    }

    public function manualPayment(ManualPaymentRequest $request, InstallmentPlan $plan, PaymentService $payments)
    {
        $data = $request->validated();
        $payments->recordManual($plan, $data['amount'], $data['receipt_no'], $data['note'] ?? null);

        return back()->with('success', 'ক্যাশ কালেকশন এন্ট্রি হয়েছে।');
    }
}
```

#### 📄 `app/Http/Controllers/Admin/PaymentController.php`

পেমেন্ট ও ওয়ালেট লেনদেন, ওয়ালেট অ্যাডজাস্ট।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\WalletAdjustRequest;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\ActivityLogService;
use App\Services\WalletService;
use Illuminate\Http\Request;

/**
 * পেমেন্ট ও ওয়ালেট লেনদেন তালিকা, এবং অ্যাডমিনের ম্যানুয়াল ওয়ালেট অ্যাডজাস্টমেন্ট।
 */
class PaymentController extends AdminController
{
    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $payments = Payment::with('user', 'plan.order', 'collector')
            ->when($shopId, fn ($q) => $q->whereHas('user.profile', fn ($p) => $p->where('shop_id', $shopId)))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->gateway, fn ($q, $g) => $q->where('gateway', $g))
            ->when($request->purpose, fn ($q, $p) => $q->where('purpose', $p))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('tran_id', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('phone', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%"))))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.payments.index', compact('payments'));
    }

    public function walletTransactions(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $transactions = WalletTransaction::with('user', 'creator')
            ->when($shopId, fn ($q) => $q->whereHas('user.profile', fn ($p) => $p->where('shop_id', $shopId)))
            ->when($request->reason, fn ($q, $r) => $q->where('reason', $r))
            ->when($request->user_id, fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')->paginate(40)->withQueryString();

        return view('admin.payments.wallet', compact('transactions'));
    }

    /** শুধু super_admin: ওয়ালেটে ম্যানুয়াল জমা/কর্তন, কারণসহ, অডিট লগে যায় */
    public function walletAdjust(WalletAdjustRequest $request, User $user, WalletService $wallet)
    {
        abort_unless($user->isShopkeeper(), 404);
        $data = $request->validated();
        $before = $user->wallet_balance;
        $tx = $data['type'] === 'credit'
            ? $wallet->credit($user, $data['amount'], 'admin_adjust', null, $data['note'])
            : $wallet->debit($user, $data['amount'], 'admin_adjust', null, $data['note']);
        ActivityLogService::log('wallet.admin_adjust', $tx, ['balance' => $before], ['balance' => $tx->balance_after, 'type' => $data['type'], 'amount' => $data['amount'], 'note' => $data['note']]);

        return back()->with('success', 'ওয়ালেট অ্যাডজাস্ট হয়েছে।');
    }
}
```

#### 📄 `app/Http/Controllers/Admin/VoucherController.php`

ভাউচার তালিকা, ডাউনলোড, নতুন ভার্সন।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Models\Voucher;
use App\Services\ActivityLogService;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** ভাউচার তালিকা, অথরাইজড ডাউনলোড, এবং (অ্যাডমিন) নতুন ভার্সন জেনারেট। */
class VoucherController extends AdminController
{
    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $vouchers = Voucher::with('order.shopkeeper', 'order.shop', 'plan')
            ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId)))
            ->when($request->q, fn ($q, $s) => $q->where('voucher_no', 'like', "%{$s}%"))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function download(Voucher $voucher)
    {
        $this->authorize('view', $voucher);
        abort_unless(Storage::disk('local')->exists($voucher->pdf_path), 404);

        return Storage::disk('local')->download($voucher->pdf_path, $voucher->voucher_no . '.pdf');
    }

    /** ভুল হলে নতুন ভার্সন; পুরনোটা রেকর্ডে থাকে (immutable) */
    public function regenerate(Voucher $voucher, VoucherService $service)
    {
        $new = $service->generate($voucher->order);
        ActivityLogService::log('voucher.regenerated', $new, ['voucher_no' => $voucher->voucher_no], ['voucher_no' => $new->voucher_no]);

        return back()->with('success', "নতুন ভাউচার {$new->voucher_no} তৈরি হয়েছে।");
    }
}
```

#### 📄 `app/Http/Controllers/Admin/ReportController.php`

রিপোর্ট + CSV এক্সপোর্ট।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Models\Shop;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;

/**
 * রিপোর্ট পেজ ও CSV এক্সপোর্ট। ?export=csv দিলে ফাইল ডাউনলোড হয়।
 * CSV এর শুরুতে UTF-8 BOM দেওয়া আছে, তাই Excel এ খুললে বাংলা ঠিক দেখায়।
 */
class ReportController extends AdminController
{
    public const REPORTS = [
        'sales' => 'সেলস রিপোর্ট',
        'collection' => 'দৈনিক কালেকশন রিপোর্ট',
        'overdue' => 'বকেয়া / Overdue রিপোর্ট',
        'credit-exposure' => 'ক্রেডিট এক্সপোজার',
        'shop-performance' => 'শপ-ওয়াইজ পারফরম্যান্স',
        'wallet-statement' => 'ওয়ালেট স্টেটমেন্ট',
    ];

    public function index()
    {
        return view('admin.reports.index', ['reports' => self::REPORTS]);
    }

    public function show(Request $request, string $report, ReportService $service)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'group' => ['nullable', 'in:date,shop,product'],
            'user_id' => ['nullable', 'integer'],
            'shop_id' => ['nullable', 'integer'],
        ]);
        $shopId = $this->currentShopFilter();
        $data = $service->build($report, $filters, $shopId);

        if ($request->get('export') === 'csv') {
            return response()->streamDownload(function () use ($data) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // Excel এ বাংলার জন্য BOM
                fputcsv($out, $data['columns']);
                foreach ($data['rows'] as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $report . '-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $shops = Shop::orderBy('name')->get(['id', 'name']);
        $shopkeepers = ! empty($data['needs_user'])
            ? User::where('role', 'shopkeeper')->when($shopId, fn ($q) => $q->whereHas('profile', fn ($p) => $p->where('shop_id', $shopId)))->orderBy('name')->get(['id', 'name', 'phone'])
            : collect();

        return view('admin.reports.show', compact('data', 'report', 'shops', 'shopkeepers') + ['reports' => self::REPORTS]);
    }
}
```

#### 📄 `app/Http/Controllers/Admin/ShopController.php`

শপ CRUD।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ShopRequest;
use App\Models\Division;
use App\Models\Shop;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

/** শপ তৈরি/এডিট (শুধু অ্যাডমিন)। প্রতিটি শপ একটি উপজেলার; একজন ম্যানেজার অ্যাসাইন করা যায়। */
class ShopController extends AdminController
{
    public function index(Request $request)
    {
        $shops = Shop::with('upazila.district', 'manager')->withCount('shopkeepers')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.shops.index', compact('shops'));
    }

    public function create()
    {
        return view('admin.shops.form', $this->formData(new Shop(['status' => 'active'])));
    }

    public function store(ShopRequest $request)
    {
        $data = $request->safe()->except(['division_id', 'district_id']);
        $data['is_default'] = $request->boolean('is_default');
        $shop = Shop::create($data);
        ActivityLogService::log('shop.created', $shop, [], $data);

        return redirect()->route('admin.shops.index')->with('success', 'শপ তৈরি হয়েছে।');
    }

    public function edit(Shop $shop)
    {
        $shop->load('upazila.district');

        return view('admin.shops.form', $this->formData($shop));
    }

    public function update(ShopRequest $request, Shop $shop)
    {
        $data = $request->safe()->except(['division_id', 'district_id']);
        $data['is_default'] = $request->boolean('is_default');
        $old = $shop->only(array_keys($data));
        $shop->update($data);
        ActivityLogService::log('shop.updated', $shop, $old, $data);

        return redirect()->route('admin.shops.index')->with('success', 'শপ আপডেট হয়েছে।');
    }

    public function destroy(Shop $shop)
    {
        if ($shop->orders()->exists()) {
            return back()->with('error', 'এই শপে অর্ডার আছে; ডিলিট না করে inactive করুন।');
        }
        $shop->delete();
        ActivityLogService::log('shop.deleted', $shop);

        return back()->with('success', 'শপ ডিলিট হয়েছে।');
    }

    private function formData(Shop $shop): array
    {
        return [
            'shop' => $shop,
            'divisions' => Division::orderBy('name')->get(),
            'managers' => User::where('role', User::ROLE_SHOP_MANAGER)->orderBy('name')->get(),
        ];
    }
}
```

#### 📄 `app/Http/Controllers/Admin/ManagerController.php`

শপ ম্যানেজার CRUD।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ManagerRequest;
use App\Models\User;
use App\Services\ActivityLogService;

/** শপ ম্যানেজার ইউজার তৈরি/এডিট (শুধু অ্যাডমিন)। শপে অ্যাসাইন হয় শপ ফর্ম থেকে। */
class ManagerController extends AdminController
{
    public function index()
    {
        $managers = User::where('role', User::ROLE_SHOP_MANAGER)->with('managedShop')->orderBy('name')->paginate(25);

        return view('admin.managers.index', compact('managers'));
    }

    public function create()
    {
        return view('admin.managers.form', ['manager' => new User(['status' => 'active'])]);
    }

    public function store(ManagerRequest $request)
    {
        $data = $request->validated();
        $manager = User::create($data + ['role' => User::ROLE_SHOP_MANAGER, 'phone_verified_at' => now()]);
        ActivityLogService::log('manager.created', $manager, [], ['phone' => $manager->phone]);

        return redirect()->route('admin.managers.index')->with('success', 'শপ ম্যানেজার তৈরি হয়েছে। এখন শপ এডিট করে তাকে অ্যাসাইন করুন।');
    }

    public function edit(User $manager)
    {
        abort_unless($manager->isShopManager(), 404);

        return view('admin.managers.form', compact('manager'));
    }

    public function update(ManagerRequest $request, User $manager)
    {
        abort_unless($manager->isShopManager(), 404);
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $old = $manager->only(['name', 'phone', 'email', 'status']);
        $manager->update($data);
        ActivityLogService::log('manager.updated', $manager, $old, collect($data)->except('password')->all());

        return redirect()->route('admin.managers.index')->with('success', 'ম্যানেজার আপডেট হয়েছে।');
    }

    public function destroy(User $manager)
    {
        abort_unless($manager->isShopManager(), 404);
        $manager->managedShop?->update(['manager_user_id' => null]);
        $manager->update(['status' => 'blocked']);
        $manager->delete();
        ActivityLogService::log('manager.deleted', $manager);

        return back()->with('success', 'ম্যানেজার মুছে ফেলা হয়েছে।');
    }
}
```

#### 📄 `app/Http/Controllers/Admin/SettingController.php`

সেটিংস।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use App\Services\ActivityLogService;

/** সিস্টেম সেটিংস (সার্ভিস চার্জ, কিস্তির min/max, overdue ব্লক দিন, ভাউচারের শর্তাবলী ইত্যাদি) */
class SettingController extends AdminController
{
    public function edit()
    {
        $settings = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)]);

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(SettingRequest $request)
    {
        $data = $request->validated();
        foreach (['late_fee_enabled', 'trade_license_required', 'allow_wallet_before_approval'] as $bool) {
            $data[$bool] = $request->boolean($bool) ? '1' : '0';
        }
        $old = [];
        foreach ($data as $key => $value) {
            $current = Setting::get($key);
            if ((string) $current !== (string) $value) {
                $old[$key] = $current;
                Setting::set($key, $value);
            }
        }
        if ($old) {
            ActivityLogService::log('settings.updated', null, $old, array_intersect_key($data, $old));
        }

        return back()->with('success', 'সেটিংস সেভ হয়েছে।');
    }
}
```

#### 📄 `app/Http/Controllers/Admin/ActivityLogController.php`

অ্যাক্টিভিটি ও SMS লগ।

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\SmsLog;
use Illuminate\Http\Request;

/** অ্যাক্টিভিটি লগ (অডিট) ও SMS লগ দেখা — শুধু অ্যাডমিন */
class ActivityLogController extends AdminController
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->action, fn ($q, $a) => $q->where('action', 'like', "%{$a}%"))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.logs.activity', compact('logs'));
    }

    public function sms(Request $request)
    {
        $logs = SmsLog::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where('phone', 'like', "%{$s}%"))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.logs.sms', compact('logs'));
    }
}
```

#### 📄 `app/Http/Controllers/LocationController.php`

বিভাগ→জেলা→উপজেলা AJAX।

```php
<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Upazila;

/** বিভাগ → জেলা → উপজেলা dependent dropdown এর AJAX (JSON) রুট। */
class LocationController extends Controller
{
    public function districts(int $division)
    {
        return District::where('division_id', $division)->orderBy('name')->get(['id', 'name', 'name_bn']);
    }

    public function upazilas(int $district)
    {
        return Upazila::where('district_id', $district)->orderBy('name')->get(['id', 'name', 'name_bn']);
    }
}
```

#### 📄 `app/Http/Controllers/VoucherVerifyController.php`

পাবলিক ভাউচার ভেরিফাই।

```php
<?php

namespace App\Http\Controllers;

use App\Models\Voucher;

/**
 * পাবলিক /verify/{voucher_no} পেজ (QR কোড স্ক্যান করলে এখানে আসে)।
 * শুধু ভাউচার সত্যি কিনা, আংশিক মাস্ক করা নাম, পরিমাণ ও তারিখ দেখায় — ব্যক্তিগত তথ্য না।
 */
class VoucherVerifyController extends Controller
{
    public function show(string $voucherNo)
    {
        $voucher = Voucher::with('order.shopkeeper', 'plan')->where('voucher_no', $voucherNo)->first();

        $maskedName = null;
        if ($voucher) {
            $name = $voucher->order->shopkeeper->name;
            $maskedName = mb_substr($name, 0, 2) . str_repeat('*', max(0, mb_strlen($name) - 2));
        }

        return view('voucher.verify', compact('voucher', 'voucherNo', 'maskedName'));
    }
}
```

#### 📄 `app/Http/Controllers/Payment/SslCommerzController.php`

SSLCommerz IPN ও রিডাইরেক্ট।

```php
<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * SSLCommerz কলব্যাক।
 *   ipn()     → SSLCommerz সার্ভার থেকে আসে; এখানেই PaymentService যাচাই করে টাকা যোগ করে।
 *   success/fail/cancel → দোকানদারের ব্রাউজার ফেরত আসে; শুধু মেসেজ দেখায়, টাকা যোগ করে না।
 */
class SslCommerzController extends Controller
{
    public function ipn(Request $request, PaymentService $payments)
    {
        $payments->handleIpn($request->all());

        return response('OK');
    }

    public function success(Request $request)
    {
        return $this->result($request, 'পেমেন্ট গ্রহণ করা হয়েছে। যাচাই শেষে ব্যালেন্স আপডেট হবে।', 'success');
    }

    public function fail(Request $request)
    {
        return $this->result($request, 'পেমেন্ট ব্যর্থ হয়েছে।', 'error');
    }

    public function cancel(Request $request)
    {
        return $this->result($request, 'পেমেন্ট বাতিল করা হয়েছে।', 'error');
    }

    private function result(Request $request, string $message, string $type)
    {
        $payment = Payment::where('tran_id', $request->input('tran_id'))->first();

        return view('payment.result', compact('message', 'type', 'payment'));
    }
}
```

#### 📄 `app/Http/Requests/Admin/CategoryRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ক্যাটাগরি তৈরি/এডিট ফর্মের ভ্যালিডেশন */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($id)],
            'parent_id' => ['nullable', 'exists:categories,id', Rule::notIn([$id])],
            'status' => ['required', 'in:active,inactive'],
        ];
    }
}
```

#### 📄 `app/Http/Requests/Admin/ProductRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** প্রোডাক্ট ফর্ম। ছবি: শুধু jpg/png/webp, সর্বোচ্চ ৩ MB */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:190'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'unit' => ['required', 'string', 'max:30'],
            'status' => ['required', 'in:active,inactive'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . config('wholesale.max_image_kb')],
        ];
    }
}
```

#### 📄 `app/Http/Requests/Admin/ShopRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('shop')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'division_id' => ['required', 'exists:divisions,id'],
            'district_id' => ['required', 'exists:districts,id'],
            'upazila_id' => ['required', 'exists:upazilas,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'manager_user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', 'shop_manager'),
                Rule::unique('shops', 'manager_user_id')->ignore($id)->whereNull('deleted_at'),
            ],
            'is_default' => ['nullable', 'boolean'],
            'status' => ['required', 'in:active,inactive'],
        ];
    }

    public function messages(): array
    {
        return ['manager_user_id.unique' => 'এই ম্যানেজার ইতিমধ্যে অন্য শপে আছে।'];
    }
}
```

#### 📄 `app/Http/Requests/Admin/ManagerRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ManagerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('manager')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($id)],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($id)],
            'password' => [$id ? 'nullable' : 'required', Password::min(8)],
            'status' => ['required', 'in:active,blocked'],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।'];
    }
}
```

#### 📄 `app/Http/Requests/Admin/SettingRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:120'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_representative' => ['nullable', 'string', 'max:120'],
            'service_charge_type' => ['required', 'in:percent,fixed'],
            'service_charge_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_charge_fixed' => ['required', 'numeric', 'min:0'],
            'min_daily_installment' => ['required', 'numeric', 'min:1'],
            'max_daily_installment' => ['required', 'numeric', 'gte:min_daily_installment'],
            'daily_installment_presets' => ['required', 'regex:/^\d+(,\d+)*$/'],
            'overdue_block_days' => ['required', 'integer', 'min:0', 'max:365'],
            'installment_start' => ['required', 'in:after_delivery,on_confirm'],
            'late_fee_enabled' => ['nullable', 'boolean'],
            'late_fee_amount' => ['required', 'numeric', 'min:0'],
            'trade_license_required' => ['nullable', 'boolean'],
            'allow_wallet_before_approval' => ['nullable', 'boolean'],
            'voucher_terms' => ['required', 'string', 'max:3000'],
        ];
    }
}
```

#### 📄 `app/Http/Requests/Admin/ManualPaymentRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** শপে হাতে ক্যাশ নিলে কিস্তি এন্ট্রি (রিসিপ্ট নং বাধ্যতামূলক) */
class ManualPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('collect', $this->route('plan'));
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1'],
            'receipt_no' => ['required', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
```

#### 📄 `app/Http/Requests/Admin/WalletAdjustRequest.php`

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** অ্যাডমিন ম্যানুয়ালি ওয়ালেটে জমা/কর্তন (কারণ বাধ্যতামূলক) */
class WalletAdjustRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'note' => ['required', 'string', 'max:255'],
        ];
    }
}
```


### ধাপ ৯: শিডিউলড কমান্ড

`app/Console/Commands/` — `php artisan ...` দিয়ে চালানো যায়, শিডিউলার নিজে চালায়।

#### 📄 `app/Console/Commands/MarkOverdueInstallments.php`

রাত ১২:০৫: overdue মার্ক + ক্রেডিট ব্লক + SMS।

```php
<?php

namespace App\Console\Commands;

use App\Services\InstallmentService;
use Illuminate\Console\Command;

/**
 * php artisan installments:mark-overdue
 * প্রতিদিন রাত ১২:০৫-এ চলে (routes/console.php)। due_date পার হওয়া অপরিশোধিত কিস্তি overdue,
 * overdue_block_days পার হলে ক্রেডিট ব্লক, এবং দোকানদারকে সতর্কবার্তা SMS।
 */
class MarkOverdueInstallments extends Command
{
    protected $signature = 'installments:mark-overdue';

    protected $description = 'Mark unpaid past-due installments as overdue, block credit, send warnings';

    public function handle(InstallmentService $service): int
    {
        $count = $service->markOverdue();
        $this->info("{$count} installment(s) marked overdue.");

        return self::SUCCESS;
    }
}
```

#### 📄 `app/Console/Commands/SendInstallmentReminders.php`

সকাল ৯টা: আজকের কিস্তির রিমাইন্ডার SMS।

```php
<?php

namespace App\Console\Commands;

use App\Models\Installment;
use App\Services\SmsService;
use Illuminate\Console\Command;

/**
 * php artisan installments:send-reminders
 * প্রতিদিন সকাল ৯টায় চলে। যাদের আজ কিস্তি ডিউ তাদের SMS (পরিমাণ + পেমেন্ট লিংক)।
 */
class SendInstallmentReminders extends Command
{
    protected $signature = 'installments:send-reminders';

    protected $description = 'Send SMS reminders for installments due today';

    public function handle(SmsService $sms): int
    {
        $due = Installment::with('plan.user')
            ->whereDate('due_date', today())
            ->whereIn('status', ['pending', 'partial'])
            ->whereHas('plan', fn ($q) => $q->where('status', 'active'))
            ->get()
            ->groupBy(fn ($i) => $i->plan->user_id);

        foreach ($due as $items) {
            $user = $items->first()->plan->user;
            $amount = $items->sum(fn ($i) => (float) $i->due());
            $link = url('/pay');  // দোকানদারের পেমেন্ট পেজ (স্টোরফ্রন্ট পার্টে তৈরি হবে)
            $sms->send($user->phone, "আজ কিস্তি {$amount} টাকা। পেমেন্ট লিংক: {$link}", 'due_reminder', $user->id);
        }
        $this->info($due->count() . ' reminder(s) queued.');

        return self::SUCCESS;
    }
}
```


### ধাপ ১০: সিডার (প্রাথমিক ডাটা)

`database/seeders/` ও `database/data/*.json` (৮ বিভাগ, ৬৪ জেলা, ৪৯৫ উপজেলা — বাংলা ও ইংরেজি নাম; JSON ফাইলগুলো zip এ আছে)।

#### 📄 `database/seeders/DatabaseSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * php artisan db:seed চালালে এই ক্লাস রান হয়।
 * লাইভ সার্ভারে শুধু এগুলোই চালাবে। ডেমো ডাটা চাইলে আলাদা:
 *   php artisan db:seed --class=DemoSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LocationSeeder::class,   // দেশ + ৮ বিভাগ + ৬৪ জেলা + ৪৯৫ উপজেলা
            SettingSeeder::class,    // ডিফল্ট সেটিংস
            AdminSeeder::class,      // প্রথম super_admin
        ]);
    }
}
```

#### 📄 `database/seeders/LocationSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** database/data/*.json থেকে বাংলাদেশের সব বিভাগ/জেলা/উপজেলা (বাংলা + ইংরেজি) সিড করে। */
class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $bd = Country::updateOrCreate(['code' => 'BD'], [
            'name' => 'Bangladesh', 'currency_code' => 'BDT', 'currency_symbol' => '৳', 'is_active' => true,
        ]);

        $load = fn (string $file) => json_decode(file_get_contents(database_path("data/{$file}.json")), true);
        $now = now();

        foreach ($load('divisions') as $d) {
            DB::table('divisions')->updateOrInsert(['id' => $d['id']], [
                'country_id' => $bd->id, 'name' => $d['name'], 'name_bn' => $d['bn_name'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach ($load('districts') as $d) {
            DB::table('districts')->updateOrInsert(['id' => $d['id']], [
                'division_id' => $d['division_id'], 'name' => $d['name'], 'name_bn' => $d['bn_name'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach (array_chunk($load('upazilas'), 100) as $chunk) {
            foreach ($chunk as $u) {
                DB::table('upazilas')->updateOrInsert(['id' => $u['id']], [
                    'district_id' => $u['district_id'], 'name' => $u['name'], 'name_bn' => $u['bn_name'], 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }
}
```

#### 📄 `database/seeders/SettingSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Setting::DEFAULTS এর সব মান settings টেবিলে বসায় (আগে থাকলে বদলায় না)। */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
```

#### 📄 `database/seeders/AdminSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * প্রথম super_admin তৈরি। লগইন: /admin/login
 * ফোন ও পাসওয়ার্ড .env এর ADMIN_PHONE / ADMIN_PASSWORD থেকে নেয়।
 * লাইভে প্রথম লগইনের পর অবশ্যই পাসওয়ার্ড বদলাবে।
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['phone' => env('ADMIN_PHONE', '01700000000')], [
            'name' => 'Super Admin',
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => env('ADMIN_PASSWORD', 'admin12345'),
            'status' => 'active',
            'phone_verified_at' => now(),
        ]);
    }
}
```

#### 📄 `database/seeders/DemoSeeder.php`

শুধু টেস্টের জন্য ডেমো ডাটা।

```php
<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\Upazila;
use App\Models\User;
use App\Services\CreditService;
use App\Services\InstallmentService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\StockService;
use App\Services\WalletService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * ডেমো/টেস্ট ডাটা (শুধু লোকাল/স্টেজিং এ চালাও, লাইভে না):
 *   php artisan db:seed --class=DemoSeeder
 *
 * তৈরি হয়: ২টা শপ + ২ জন ম্যানেজার, ক্যাটাগরি/প্রোডাক্ট/স্টক, ৩ জন দোকানদার
 * (২ জন approved, ১ জন pending), একটা ওয়ালেট অর্ডার, একটা ৫,০০০ টাকার ক্রেডিট অর্ডার
 * (দৈনিক ২০০ → ২৫ কিস্তি + ভাউচার PDF), এবং ৬০০ টাকা ক্যাশ কালেকশন (৩ কিস্তি paid,
 * credit_used ৫০০০ → ৪৪০০) — PDF এর উদাহরণ হুবহু।
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        auth()->login($admin); // অডিট লগে "কে" হিসেবে অ্যাডমিন থাকবে

        // ----- শপ ও ম্যানেজার -----
        $savar = Upazila::where('name', 'like', 'Savar%')->first() ?? Upazila::first();
        $dhamrai = Upazila::where('name', 'like', 'Dhamrai%')->first() ?? Upazila::skip(1)->first();

        $m1 = User::firstOrCreate(['phone' => '01811111111'], ['name' => 'রহিম (ম্যানেজার)', 'role' => 'shop_manager', 'password' => 'manager123', 'status' => 'active']);
        $m2 = User::firstOrCreate(['phone' => '01822222222'], ['name' => 'করিম (ম্যানেজার)', 'role' => 'shop_manager', 'password' => 'manager123', 'status' => 'active']);
        $shop1 = Shop::firstOrCreate(['name' => 'সাভার শপ'], ['upazila_id' => $savar->id, 'manager_user_id' => $m1->id, 'phone' => '01811111111', 'address' => 'সাভার বাজার', 'is_default' => true]);
        $shop2 = Shop::firstOrCreate(['name' => 'ধামরাই শপ'], ['upazila_id' => $dhamrai->id, 'manager_user_id' => $m2->id, 'phone' => '01822222222', 'address' => 'ধামরাই বাজার', 'is_default' => true]);

        // ----- ক্যাটাগরি ও প্রোডাক্ট -----
        $food = Category::firstOrCreate(['slug' => 'grocery'], ['name' => 'মুদি পণ্য']);
        $care = Category::firstOrCreate(['slug' => 'personal-care'], ['name' => 'পার্সোনাল কেয়ার']);
        $products = [
            ['RICE-50', 'মিনিকেট চাল (৫০ কেজি বস্তা)', $food, 2500, 'bag'],
            ['OIL-5L', 'সয়াবিন তেল ৫ লিটার', $food, 900, 'pcs'],
            ['SUGAR-1', 'চিনি ১ কেজি', $food, 130, 'kg'],
            ['SOAP-BOX', 'সাবান (১২ পিস বক্স)', $care, 480, 'box'],
            ['PASTE-CTN', 'টুথপেস্ট (কার্টন)', $care, 1500, 'carton'],
        ];
        $stock = app(StockService::class);
        foreach ($products as [$sku, $name, $cat, $price, $unit]) {
            $p = Product::firstOrCreate(['sku' => $sku], ['name' => $name, 'category_id' => $cat->id, 'price' => $price, 'unit' => $unit]);
            if (! $p->stocks()->exists()) {
                $stock->stockIn($shop1->id, $p->id, 100, 'ওপেনিং স্টক');
                $stock->stockIn($shop2->id, $p->id, 50, 'ওপেনিং স্টক');
            }
        }

        // ----- দোকানদার -----
        $sk1 = $this->shopkeeper('01911111111', 'আবুল কালাম', 'কালাম স্টোর', $savar, $shop1, 'approved', '1990123456789');
        $sk2 = $this->shopkeeper('01922222222', 'জসিম উদ্দিন', 'জসিম ট্রেডার্স', $dhamrai, $shop2, 'approved', '1985987654321');
        $this->shopkeeper('01933333333', 'নতুন দোকানদার', 'নতুন স্টোর', $savar, $shop1, 'pending', '1999111122223');

        if ($sk1->orders()->exists()) {
            return; // আগে একবার চালানো হয়েছে
        }

        $credit = app(CreditService::class);
        $credit->setLimit($sk1, 10000, 'ডেমো');
        $credit->setLimit($sk2, 5000, 'ডেমো');

        // ওয়ালেটে ৫,০০০ জমা → ওয়ালেট দিয়ে অর্ডার
        app(WalletService::class)->credit($sk1, 5000, 'admin_adjust', null, 'ডেমো টপআপ');
        $orders = app(OrderService::class);
        $orders->place($sk1, [Product::where('sku', 'OIL-5L')->value('id') => 2, Product::where('sku', 'SUGAR-1')->value('id') => 10], 'wallet');

        // ক্রেডিট অর্ডার: ৫,০০০ টাকা (চাল ২ বস্তা), দৈনিক ২০০
        [$photo, $sign] = $this->fakePhotoAndSignature();
        $creditOrder = $orders->place($sk1, [Product::where('sku', 'RICE-50')->value('id') => 2], 'credit', [
            'daily_amount' => 200, 'photo_path' => $photo, 'signature_path' => $sign, 'terms_accepted' => true,
        ]);
        $orders->changeStatus($creditOrder, 'confirmed');
        $orders->changeStatus($creditOrder->fresh(), 'processing');
        $orders->changeStatus($creditOrder->fresh(), 'delivered');

        // ৬০০ টাকা ক্যাশ কালেকশন → ৩ কিস্তি paid, credit_used ৪,৪০০
        app(PaymentService::class)->recordManual($creditOrder->fresh()->plan, 600, 'R-0001', 'ডেমো ক্যাশ');

        // দ্বিতীয় দোকানদারের একটা pending ক্রেডিট অর্ডার (শপ ম্যানেজার কনফার্ম করবে)
        [$photo2, $sign2] = $this->fakePhotoAndSignature();
        $orders->place($sk2, [Product::where('sku', 'SOAP-BOX')->value('id') => 5], 'credit', [
            'daily_amount' => 100, 'photo_path' => $photo2, 'signature_path' => $sign2, 'terms_accepted' => true,
        ]);

        auth()->logout();
    }

    private function shopkeeper(string $phone, string $name, string $business, Upazila $upazila, Shop $shop, string $status, string $nid): User
    {
        $user = User::firstOrCreate(['phone' => $phone], [
            'name' => $name, 'role' => 'shopkeeper', 'password' => 'shop12345',
            'status' => $status === 'approved' ? 'active' : 'pending', 'phone_verified_at' => now(),
        ]);
        ShopkeeperProfile::firstOrCreate(['user_id' => $user->id], [
            'business_name' => $business, 'owner_name' => $name, 'nid_no' => $nid, 'address' => 'বাজার রোড',
            'division_id' => $upazila->district->division_id, 'district_id' => $upazila->district_id, 'upazila_id' => $upazila->id,
            'shop_id' => $shop->id, 'verification_status' => $status,
            'verified_at' => $status === 'approved' ? now() : null,
        ]);
        if ($status === 'approved') {
            app(CreditService::class)->account($user);
        }

        return $user->fresh();
    }

    /** ডেমোর জন্য GD দিয়ে একটা নকল ছবি ও সিগনেচার PNG বানায় (storage/app/private এ) */
    private function fakePhotoAndSignature(): array
    {
        $img = imagecreatetruecolor(300, 340);
        imagefill($img, 0, 0, imagecolorallocate($img, 209, 250, 229));
        imagefilledellipse($img, 150, 120, 140, 160, imagecolorallocate($img, 120, 113, 108));
        imagefilledellipse($img, 150, 330, 260, 220, imagecolorallocate($img, 6, 95, 70));
        ob_start(); imagepng($img); $photo = ob_get_clean();

        $sig = imagecreatetruecolor(400, 120);
        imagesavealpha($sig, true);
        imagefill($sig, 0, 0, imagecolorallocatealpha($sig, 255, 255, 255, 127));
        $ink = imagecolorallocate($sig, 17, 24, 39);
        imagesetthickness($sig, 3);
        $prev = [20, 80];
        for ($x = 20; $x <= 380; $x += 12) {
            $y = (int) (60 + 30 * sin($x / 25) * cos($x / 70));
            imageline($sig, $prev[0], $prev[1], $x, $y, $ink);
            $prev = [$x, $y];
        }
        ob_start(); imagepng($sig); $signature = ob_get_clean();

        $id = uniqid();
        Storage::disk('local')->put("orders/photos/{$id}.png", $photo);
        Storage::disk('local')->put("orders/signatures/{$id}.png", $signature);

        return ["orders/photos/{$id}.png", "orders/signatures/{$id}.png"];
    }
}
```


### ধাপ ১১: ডিজাইন — CSS, JS, বাংলা লেবেল

#### 📄 `resources/css/app.css`

Tailwind + প্যানেলের কমন ক্লাস (btn, input, card, tbl)।

```css
/*
| Tailwind CSS (v4)। `npm run build` চালালে public/build এ কম্পাইল হয়।
| নিচের @layer components এ প্যানেলে বারবার ব্যবহৃত ক্লাস (btn, input, card, tbl) বানানো আছে —
| ডিজাইন বদলাতে চাইলে এখানে বদলালেই সব পেজে বদলে যাবে।
*/
@import 'tailwindcss';

@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../storage/framework/views/*.php';
@source '../**/*.blade.php';
@source '../**/*.js';

@theme {
    --font-sans: 'Hind Siliguri', ui-sans-serif, system-ui, sans-serif;
}

@layer components {
    .card { @apply bg-white rounded-xl shadow-sm border border-gray-200 p-4; }
    .btn { @apply inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg text-sm font-medium border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 cursor-pointer; }
    .btn-primary { @apply inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg text-sm font-medium bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer; }
    .btn-danger { @apply inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg text-sm font-medium bg-red-600 text-white hover:bg-red-700 cursor-pointer; }
    .btn-sm { @apply px-2 py-1 text-xs; }
    .input { @apply w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none; }
    .label { @apply block text-sm font-medium text-gray-700 mb-1; }
    .tbl { @apply w-full text-sm; }
    .tbl th { @apply text-left font-semibold text-gray-600 bg-gray-50 px-3 py-2 border-b whitespace-nowrap; }
    .tbl td { @apply px-3 py-2 border-b border-gray-100 align-top; }
    .nav-link { @apply flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-emerald-50 hover:bg-emerald-700; }
    .nav-link.active { @apply bg-emerald-800 font-semibold; }
    .err { @apply text-xs text-red-600 mt-1; }
}
```

#### 📄 `resources/js/app.js`

Alpine.js + লোকেশন ড্রপডাউন।

```javascript
/*
| প্যানেলের জাভাস্ক্রিপ্ট। Alpine.js দিয়ে ছোট ইন্টারঅ্যাকশন (মোবাইল মেনু, মোডাল, ড্রপডাউন)।
*/
import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * বিভাগ → জেলা → উপজেলা dependent dropdown (AJAX)।
 * ব্যবহার: <div x-data="locationPicker({division: 1, district: 2, upazila: 3})"> ... </div>
 */
Alpine.data('locationPicker', (initial = {}) => ({
    division: initial.division || '',
    district: initial.district || '',
    upazila: initial.upazila || '',
    districts: [],
    upazilas: [],
    async init() {
        if (this.division) await this.loadDistricts(false);
        if (this.district) await this.loadUpazilas(false);
    },
    async loadDistricts(reset = true) {
        if (reset) { this.district = ''; this.upazila = ''; this.upazilas = []; }
        this.districts = this.division ? await (await fetch(`/locations/districts/${this.division}`)).json() : [];
    },
    async loadUpazilas(reset = true) {
        if (reset) { this.upazila = ''; }
        this.upazilas = this.district ? await (await fetch(`/locations/upazilas/${this.district}`)).json() : [];
    },
}));

Alpine.start();
```

#### 📄 `lang/bn/status.php`

স্ট্যাটাসের বাংলা নাম।

```php
<?php

/*
| স্ট্যাটাসের বাংলা নাম। ব্যবহার: __('status.pending') বা <x-status :value="$order->status" />
| নতুন স্ট্যাটাস যোগ হলে এখানে বাংলা নাম দাও।
*/

return [
    'pending' => 'অপেক্ষমাণ',
    'confirmed' => 'কনফার্মড',
    'processing' => 'প্রসেসিং',
    'delivered' => 'ডেলিভারড',
    'cancelled' => 'বাতিল',
    'active' => 'সক্রিয়',
    'inactive' => 'নিষ্ক্রিয়',
    'blocked' => 'ব্লকড',
    'approved' => 'অনুমোদিত',
    'rejected' => 'বাতিল',
    'completed' => 'সম্পন্ন',
    'defaulted' => 'খেলাপি',
    'partial' => 'আংশিক',
    'paid' => 'পরিশোধিত',
    'overdue' => 'বকেয়া',
    'unpaid' => 'অপরিশোধিত',
    'refunded' => 'ফেরত',
    'credit' => 'ক্রেডিট',
    'initiated' => 'শুরু',
    'success' => 'সফল',
    'failed' => 'ব্যর্থ',
    'queued' => 'কিউতে',
    'sent' => 'পাঠানো',
    'wallet' => 'ওয়ালেট',
    'gateway' => 'অনলাইন',
    'manual' => 'ক্যাশ (ম্যানুয়াল)',
    'sslcommerz' => 'SSLCommerz',
    'topup' => 'টপআপ',
    'order' => 'অর্ডার',
    'refund' => 'রিফান্ড',
    'admin_adjust' => 'অ্যাডমিন অ্যাডজাস্ট',
    'installment' => 'কিস্তি',
    'wallet_topup' => 'ওয়ালেট টপআপ',
    'in' => 'ইন',
    'out' => 'আউট',
    'adjust' => 'অ্যাডজাস্ট',
    'reserve' => 'রিজার্ভ',
    'release' => 'রিলিজ',
    'repay' => 'পরিশোধ',
    'consume' => 'ব্যবহার',
];
```


### ধাপ ১২: ভিউ (Blade পেজ)

`resources/views/` — যা ব্রাউজারে দেখা যায়।

#### 📄 `resources/views/layouts/admin.blade.php`

প্যানেলের মূল লেআউট ও সাইডবার মেনু।

```blade
{{--
| অ্যাডমিন / শপ ম্যানেজার প্যানেলের মূল লেআউট।
| বাম পাশে সাইডবার মেনু (মোবাইলে ☰ বাটনে খোলে), উপরে টাইটেল বার, মাঝে @yield('content')।
| নতুন মেনু যোগ করতে নিচের $menu অ্যারেতে একটা লাইন যোগ করো।
--}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ড্যাশবোর্ড') — {{ \App\Models\Setting::get('company_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-800 font-sans" x-data="{ menu: false }">
@php
    $u = auth()->user();
    $isAdmin = $u->isSuperAdmin();
    // [route name, লেবেল, আইকন, শুধু অ্যাডমিন?]
    $menu = [
        ['admin.dashboard', 'ড্যাশবোর্ড', '🏠', false],
        ['admin.shopkeepers.index', 'দোকানদার', '🧑‍💼', false],
        ['admin.orders.index', 'অর্ডার', '🧾', false],
        ['admin.installments.index', 'কিস্তি / ডিউ', '📅', false],
        ['admin.plans.index', 'কিস্তি প্ল্যান', '📑', false],
        ['admin.payments.index', 'পেমেন্ট', '💳', false],
        ['admin.wallet.index', 'ওয়ালেট লেনদেন', '👛', false],
        ['admin.vouchers.index', 'ভাউচার', '📄', false],
        ['admin.stocks.index', 'স্টক', '📦', false],
        ['admin.products.index', 'প্রোডাক্ট', '🛒', false],
        ['admin.categories.index', 'ক্যাটাগরি', '🗂️', false],
        ['admin.reports.index', 'রিপোর্ট', '📊', false],
        ['admin.shops.index', 'শপ', '🏪', true],
        ['admin.managers.index', 'শপ ম্যানেজার', '👤', true],
        ['admin.settings.edit', 'সেটিংস', '⚙️', true],
        ['admin.activity-logs.index', 'অ্যাক্টিভিটি লগ', '🕵️', true],
        ['admin.sms-logs.index', 'SMS লগ', '✉️', true],
    ];
@endphp

<div class="min-h-screen flex">
    {{-- সাইডবার --}}
    <aside class="fixed inset-y-0 left-0 z-30 w-64 bg-emerald-900 text-white transform transition-transform lg:translate-x-0 lg:static"
           :class="menu ? 'translate-x-0' : '-translate-x-full'">
        <div class="p-4 border-b border-emerald-800">
            <div class="text-lg font-bold">{{ \App\Models\Setting::get('company_name') }}</div>
            <div class="text-xs text-emerald-200">{{ $isAdmin ? 'অ্যাডমিন প্যানেল' : 'শপ ম্যানেজার: ' . $u->managedShop?->name }}</div>
        </div>
        <nav class="p-2 space-y-1 overflow-y-auto" style="max-height: calc(100vh - 80px)">
            @foreach ($menu as [$route, $label, $icon, $adminOnly])
                @continue($adminOnly && ! $isAdmin)
                <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($route) || ($route !== 'admin.dashboard' && request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.') . '.*')) ? 'active' : '' }}">
                    <span>{{ $icon }}</span><span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
    </aside>
    <div class="fixed inset-0 z-20 bg-black/40 lg:hidden" x-show="menu" x-cloak @click="menu=false"></div>

    {{-- মূল অংশ --}}
    <div class="flex-1 min-w-0">
        <header class="bg-white border-b px-4 py-3 flex items-center justify-between sticky top-0 z-10">
            <div class="flex items-center gap-3">
                <button class="lg:hidden btn btn-sm" @click="menu=true">☰</button>
                <h1 class="text-lg font-semibold">@yield('title', 'ড্যাশবোর্ড')</h1>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <span class="hidden sm:inline text-gray-500">{{ $u->name }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn btn-sm">লগআউট</button></form>
            </div>
        </header>

        <main class="p-4 space-y-4">
            @if (session('success'))
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
                    <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<style>[x-cloak]{display:none!important}</style>
</body>
</html>
```

#### 📄 `resources/views/components/status.blade.php`

স্ট্যাটাস ব্যাজ কম্পোনেন্ট।

```blade
{{-- স্ট্যাটাস ব্যাজ: <x-status :value="$order->status" /> — রং ও বাংলা নাম এখানে ঠিক হয় --}}
@props(['value'])
@php
    $colors = [
        'pending' => 'bg-amber-100 text-amber-800', 'initiated' => 'bg-amber-100 text-amber-800', 'queued' => 'bg-amber-100 text-amber-800',
        'confirmed' => 'bg-blue-100 text-blue-800', 'processing' => 'bg-indigo-100 text-indigo-800', 'partial' => 'bg-blue-100 text-blue-800',
        'delivered' => 'bg-emerald-100 text-emerald-800', 'approved' => 'bg-emerald-100 text-emerald-800', 'active' => 'bg-emerald-100 text-emerald-800',
        'paid' => 'bg-emerald-100 text-emerald-800', 'success' => 'bg-emerald-100 text-emerald-800', 'completed' => 'bg-emerald-100 text-emerald-800', 'sent' => 'bg-emerald-100 text-emerald-800',
        'cancelled' => 'bg-gray-200 text-gray-700', 'inactive' => 'bg-gray-200 text-gray-700', 'refunded' => 'bg-gray-200 text-gray-700',
        'rejected' => 'bg-red-100 text-red-800', 'blocked' => 'bg-red-100 text-red-800', 'overdue' => 'bg-red-100 text-red-800',
        'failed' => 'bg-red-100 text-red-800', 'defaulted' => 'bg-red-100 text-red-800',
    ];
@endphp
<span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium {{ $colors[$value] ?? 'bg-gray-100 text-gray-700' }}">{{ __('status.' . $value) }}</span>
```

#### 📄 `resources/views/components/money.blade.php`

টাকা দেখানোর কম্পোনেন্ট।

```blade
{{-- টাকা দেখানো: <x-money :amount="$order->total" /> → ৳ 5,000.00 --}}
@props(['amount'])
<span class="whitespace-nowrap">৳ {{ number_format((float) $amount, 2) }}</span>
```

#### 📄 `resources/views/admin/auth/login.blade.php`

```blade
{{-- অ্যাডমিন ও শপ ম্যানেজার লগইন পেজ (/admin/login) --}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>অ্যাডমিন লগইন — {{ \App\Models\Setting::get('company_name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-emerald-900 min-h-screen flex items-center justify-center p-4 font-sans">
    <form method="POST" action="{{ route('admin.login.submit') }}" class="card w-full max-w-sm space-y-4">
        @csrf
        <div class="text-center">
            <div class="text-2xl font-bold text-emerald-800">{{ \App\Models\Setting::get('company_name') }}</div>
            <div class="text-sm text-gray-500">অ্যাডমিন / শপ ম্যানেজার লগইন</div>
        </div>
        <div>
            <label class="label">মোবাইল নম্বর</label>
            <input name="phone" value="{{ old('phone') }}" class="input" placeholder="01XXXXXXXXX" required autofocus>
            @error('phone')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">পাসওয়ার্ড</label>
            <input type="password" name="password" class="input" required>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> মনে রাখো</label>
        <button class="btn-primary w-full">লগইন</button>
    </form>
</body>
</html>
```

#### 📄 `resources/views/admin/dashboard.blade.php`

```blade
{{-- ড্যাশবোর্ড: DashboardController@index থেকে $stats ও $recentOrders আসে --}}
@extends('layouts.admin')
@section('title', 'ড্যাশবোর্ড')
@section('content')
@php
    $cards = [
        ['আজকের অর্ডার', $stats['today_orders'], null, 'admin.orders.index'],
        ['আজকের বিক্রি', null, $stats['today_sales'], 'admin.orders.index'],
        ['অপেক্ষমাণ অর্ডার', $stats['pending_orders'], null, 'admin.orders.index'],
        ['আজকের কালেকশন', null, $stats['today_collection'], 'admin.payments.index'],
        ['আজকের ডিউ (বাকি)', null, $stats['today_due'], 'admin.installments.index'],
        ['মোট বকেয়া', null, $stats['total_outstanding'], 'admin.plans.index'],
        ['Overdue কিস্তি', $stats['overdue_count'], null, 'admin.installments.index'],
        ['ভেরিফিকেশন বাকি', $stats['pending_verifications'], null, 'admin.shopkeepers.index'],
    ];
@endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    @foreach ($cards as [$label, $count, $money, $route])
        <a href="{{ route($route) }}" class="card hover:border-emerald-400">
            <div class="text-xs text-gray-500">{{ $label }}</div>
            <div class="text-xl font-bold mt-1">
                @if (! is_null($money)) <x-money :amount="$money" /> @else {{ $count }} @endif
            </div>
        </a>
    @endforeach
</div>

<div class="card overflow-x-auto">
    <div class="flex items-center justify-between mb-2">
        <h2 class="font-semibold">সাম্প্রতিক অর্ডার</h2>
        <a href="{{ route('admin.orders.index') }}" class="text-sm text-emerald-700">সব দেখুন →</a>
    </div>
    <table class="tbl">
        <thead><tr><th>অর্ডার নং</th><th>দোকানদার</th><th>শপ</th><th>পেমেন্ট</th><th>মোট</th><th>স্ট্যাটাস</th></tr></thead>
        <tbody>
        @forelse ($recentOrders as $o)
            <tr>
                <td><a class="text-emerald-700" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td>
                <td>{{ $o->shopkeeper->name }}</td>
                <td>{{ $o->shop->name }}</td>
                <td><x-status :value="$o->payment_type" /></td>
                <td><x-money :amount="$o->total" /></td>
                <td><x-status :value="$o->status" /></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-gray-500">কোনো অর্ডার নেই</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
```

#### 📄 `resources/views/admin/shopkeepers/index.blade.php`

```blade
{{-- দোকানদার তালিকা (ShopkeeperController@index)। ফিল্টার: স্ট্যাটাস, শপ, সার্চ --}}
@extends('layouts.admin')
@section('title', 'দোকানদার')
@section('content')
<form class="card grid grid-cols-1 sm:grid-cols-4 gap-2">
    <input name="q" value="{{ request('q') }}" class="input" placeholder="নাম / মোবাইল / দোকানের নাম">
    <select name="status" class="input">
        <option value="">সব ভেরিফিকেশন</option>
        @foreach (['pending', 'approved', 'rejected'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>
        @endforeach
    </select>
    @if (auth()->user()->isSuperAdmin())
        <select name="shop_id" class="input">
            <option value="">সব শপ</option>
            @foreach ($shops as $s)<option value="{{ $s->id }}" @selected(request('shop_id') == $s->id)>{{ $s->name }}</option>@endforeach
        </select>
    @endif
    <button class="btn-primary">খুঁজুন</button>
</form>

<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>নাম / দোকান</th><th>মোবাইল</th><th>এলাকা / শপ</th><th>ভেরিফিকেশন</th><th>ক্রেডিট (ব্যবহৃত/লিমিট)</th><th>ওয়ালেট</th><th></th></tr></thead>
        <tbody>
        @forelse ($shopkeepers as $u)
            <tr>
                <td><div class="font-medium">{{ $u->name }}</div><div class="text-xs text-gray-500">{{ $u->profile->business_name }}</div></td>
                <td>{{ $u->phone }}</td>
                <td><div>{{ $u->profile->upazila?->name_bn }}</div><div class="text-xs text-gray-500">{{ $u->profile->shop?->name ?? '— শপ নেই —' }}</div></td>
                <td>
                    <x-status :value="$u->profile->verification_status" />
                    @if ($u->profile->manager_recommended && $u->profile->verification_status === 'pending')<div class="text-xs text-blue-700">ম্যানেজার সুপারিশ করেছে</div>@endif
                    @if ($u->status === 'blocked')<x-status value="blocked" />@endif
                </td>
                <td>
                    @if ($u->creditAccount)
                        <x-money :amount="$u->creditAccount->credit_used" /> / <x-money :amount="$u->creditAccount->credit_limit" />
                        @if ($u->creditAccount->status === 'blocked') <x-status value="blocked" /> @endif
                    @else — @endif
                </td>
                <td><x-money :amount="$u->wallet_balance" /></td>
                <td><a href="{{ route('admin.shopkeepers.show', $u) }}" class="btn btn-sm">বিস্তারিত</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-gray-500">কোনো দোকানদার নেই</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $shopkeepers->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/shopkeepers/show.blade.php`

```blade
{{--
| দোকানদারের বিস্তারিত (ShopkeeperController@show):
| প্রোফাইল ও ডকুমেন্ট, approve/reject, ক্রেডিট লিমিট, ওয়ালেট অ্যাডজাস্ট, কিস্তি প্ল্যান, লেনদেন।
--}}
@extends('layouts.admin')
@section('title', 'দোকানদার: ' . $user->name)
@section('content')
@php $p = $user->profile; $isAdmin = auth()->user()->isSuperAdmin(); @endphp
<div class="grid lg:grid-cols-3 gap-4">
    {{-- প্রোফাইল --}}
    <div class="card lg:col-span-2 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-lg">{{ $p->business_name }}</h2>
            <div class="flex gap-1"><x-status :value="$p->verification_status" /> <x-status :value="$user->status" /></div>
        </div>
        <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
            <div><dt class="text-gray-500">মালিকের নাম</dt><dd>{{ $p->owner_name }}</dd></div>
            <div><dt class="text-gray-500">মোবাইল</dt><dd>{{ $user->phone }} @if($user->phone_verified_at)<span class="text-emerald-600">✔ OTP</span>@endif</dd></div>
            <div><dt class="text-gray-500">NID নম্বর</dt><dd>{{ $isAdmin ? $p->nid_no : $p->maskedNid() }}</dd></div>
            <div><dt class="text-gray-500">ট্রেড লাইসেন্স</dt><dd>{{ $p->trade_license_no ?: '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-gray-500">ঠিকানা</dt><dd>{{ $p->address }}, {{ $p->upazila?->name_bn }}, {{ $p->district?->name_bn }}, {{ $p->division?->name_bn }}</dd></div>
            <div><dt class="text-gray-500">শপ</dt><dd>{{ $p->shop?->name ?? '— শপ নেই —' }}</dd></div>
            <div><dt class="text-gray-500">রেজিস্ট্রেশন</dt><dd>{{ $user->created_at->format('d M Y') }}</dd></div>
            @if ($p->verified_at)
                <div><dt class="text-gray-500">ভেরিফাই করেছেন</dt><dd>{{ $p->verifier?->name }} ({{ $p->verified_at->format('d M Y') }})</dd></div>
            @endif
            @if ($p->rejection_reason)
                <div><dt class="text-gray-500">রিজেক্টের কারণ</dt><dd class="text-red-700">{{ $p->rejection_reason }}</dd></div>
            @endif
        </dl>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <div class="text-xs text-gray-500 mb-1">দোকানদারের ছবি</div>
                @if ($p->photo_path)<a target="_blank" href="{{ route('admin.files.show', ['photo', $p->id]) }}"><img src="{{ route('admin.files.show', ['photo', $p->id]) }}" class="rounded-lg border max-h-48"></a>@else<div class="text-sm text-gray-400">নেই</div>@endif
            </div>
            <div>
                <div class="text-xs text-gray-500 mb-1">NID ছবি</div>
                @if ($p->nid_photo_path)<a target="_blank" href="{{ route('admin.files.show', ['nid', $p->id]) }}"><img src="{{ route('admin.files.show', ['nid', $p->id]) }}" class="rounded-lg border max-h-48"></a>@else<div class="text-sm text-gray-400">নেই</div>@endif
            </div>
        </div>

        {{-- ভেরিফিকেশন অ্যাকশন --}}
        <div class="flex flex-wrap gap-2 pt-2 border-t" x-data="{ reject: false }">
            @if ($p->verification_status !== 'approved')
                <form method="POST" action="{{ route('admin.shopkeepers.approve', $user) }}">@csrf<button class="btn-primary">✔ Approve</button></form>
            @endif
            @if ($p->verification_status !== 'rejected')
                <button type="button" class="btn-danger" @click="reject = !reject">✖ Reject</button>
            @endif
            @if (! $isAdmin && ! $p->manager_recommended && $p->verification_status === 'pending')
                <form method="POST" action="{{ route('admin.shopkeepers.recommend', $user) }}">@csrf<button class="btn">ভেরিফাই সুপারিশ</button></form>
            @endif
            @if ($isAdmin)
                <form method="POST" action="{{ route('admin.shopkeepers.account-status', $user) }}">@csrf
                    <button class="btn" onclick="return confirm('নিশ্চিত?')">{{ $user->status === 'blocked' ? 'অ্যাকাউন্ট চালু করুন' : 'অ্যাকাউন্ট ব্লক করুন' }}</button>
                </form>
            @endif
            <form x-show="reject" x-cloak method="POST" action="{{ route('admin.shopkeepers.reject', $user) }}" class="w-full flex gap-2">@csrf
                <input name="reason" class="input" placeholder="রিজেক্টের কারণ লিখুন" required>
                <button class="btn-danger">পাঠান</button>
            </form>
        </div>
    </div>

    {{-- ক্রেডিট ও ওয়ালেট --}}
    <div class="space-y-4">
        <div class="card space-y-2">
            <div class="flex justify-between items-center"><h3 class="font-semibold">ক্রেডিট</h3><x-status :value="$account->status" /></div>
            <div class="text-sm grid grid-cols-2 gap-1">
                <span class="text-gray-500">লিমিট</span><span class="text-right"><x-money :amount="$account->credit_limit" /></span>
                <span class="text-gray-500">ব্যবহৃত</span><span class="text-right"><x-money :amount="$account->credit_used" /></span>
                <span class="text-gray-500">বাকি লিমিট</span><span class="text-right font-semibold"><x-money :amount="$account->available()" /></span>
                <span class="text-gray-500">Overdue দিন</span><span class="text-right {{ $overdueDays ? 'text-red-600 font-semibold' : '' }}">{{ $overdueDays }}</span>
            </div>
            @if ($account->blocked_reason)<div class="text-xs text-red-600">ব্লকের কারণ: {{ $account->blocked_reason === 'overdue' ? 'কিস্তি বকেয়া (অটো)' : 'অ্যাডমিন' }}</div>@endif
            @if ($isAdmin)
                <form method="POST" action="{{ route('admin.shopkeepers.credit-limit', $user) }}" class="space-y-2 pt-2 border-t">@csrf
                    <label class="label">নতুন ক্রেডিট লিমিট (৳)</label>
                    <input type="number" step="0.01" min="0" name="credit_limit" value="{{ $account->credit_limit }}" class="input" required>
                    <input name="note" class="input" placeholder="নোট (ঐচ্ছিক)">
                    <button class="btn-primary w-full">লিমিট সেভ</button>
                </form>
                <form method="POST" action="{{ route('admin.shopkeepers.credit-status', $user) }}">@csrf
                    <button class="btn w-full" onclick="return confirm('নিশ্চিত?')">{{ $account->status === 'active' ? 'ক্রেডিট ব্লক করুন' : 'ক্রেডিট চালু করুন' }}</button>
                </form>
            @endif
        </div>

        <div class="card space-y-2">
            <div class="flex justify-between"><h3 class="font-semibold">ওয়ালেট</h3><span class="font-bold"><x-money :amount="$user->wallet_balance" /></span></div>
            @if ($isAdmin)
                <form method="POST" action="{{ route('admin.shopkeepers.wallet-adjust', $user) }}" class="space-y-2 pt-2 border-t">@csrf
                    <label class="label">ম্যানুয়াল অ্যাডজাস্টমেন্ট</label>
                    <select name="type" class="input"><option value="credit">জমা (+)</option><option value="debit">কর্তন (−)</option></select>
                    <input type="number" step="0.01" min="1" name="amount" class="input" placeholder="টাকা" required>
                    <input name="note" class="input" placeholder="কারণ (বাধ্যতামূলক)" required>
                    <button class="btn-primary w-full" onclick="return confirm('ওয়ালেট অ্যাডজাস্ট নিশ্চিত?')">সেভ</button>
                </form>
            @endif
            <a href="{{ route('admin.reports.show', ['wallet-statement', 'user_id' => $user->id]) }}" class="text-sm text-emerald-700">পুরো স্টেটমেন্ট →</a>
        </div>

        @if ($isAdmin)
            <div class="card">
                <form method="POST" action="{{ route('admin.shopkeepers.assign-shop', $user) }}" class="space-y-2">@csrf
                    <label class="label">শপ অ্যাসাইন</label>
                    <select name="shop_id" class="input">
                        @foreach ($shops as $s)<option value="{{ $s->id }}" @selected($p->shop_id === $s->id)>{{ $s->name }} ({{ $s->upazila->name_bn }})</option>@endforeach
                    </select>
                    <button class="btn w-full">সেভ</button>
                </form>
            </div>
        @endif
    </div>
</div>

<div class="card overflow-x-auto">
    <h3 class="font-semibold mb-2">কিস্তি প্ল্যান</h3>
    <table class="tbl">
        <thead><tr><th>অর্ডার</th><th>মোট দেনা</th><th>দৈনিক</th><th>পরিশোধ</th><th>বাকি</th><th>সময়কাল</th><th>স্ট্যাটাস</th></tr></thead>
        <tbody>
        @forelse ($plans as $plan)
            <tr>
                <td><a class="text-emerald-700" href="{{ route('admin.plans.show', $plan) }}">{{ $plan->order->order_no }}</a></td>
                <td><x-money :amount="$plan->total_payable" /></td>
                <td><x-money :amount="$plan->daily_amount" /></td>
                <td><x-money :amount="$plan->paid_amount" /></td>
                <td><x-money :amount="$plan->remaining()" /></td>
                <td class="text-xs">{{ $plan->start_date->format('d/m/Y') }} – {{ $plan->end_date->format('d/m/Y') }}</td>
                <td><x-status :value="$plan->status" /></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-gray-500">কোনো প্ল্যান নেই</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid lg:grid-cols-3 gap-4">
    <div class="card overflow-x-auto">
        <h3 class="font-semibold mb-2">সাম্প্রতিক অর্ডার</h3>
        <table class="tbl"><tbody>
        @forelse ($orders as $o)
            <tr><td><a class="text-emerald-700" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td><td><x-money :amount="$o->total" /></td><td><x-status :value="$o->status" /></td></tr>
        @empty <tr><td class="text-gray-500">নেই</td></tr> @endforelse
        </tbody></table>
    </div>
    <div class="card overflow-x-auto">
        <h3 class="font-semibold mb-2">ওয়ালেট লেনদেন</h3>
        <table class="tbl"><tbody>
        @forelse ($walletTx as $t)
            <tr><td class="text-xs">{{ $t->created_at->format('d/m H:i') }}</td><td><x-status :value="$t->reason" /></td>
                <td class="{{ $t->type === 'credit' ? 'text-emerald-700' : 'text-red-700' }}">{{ $t->type === 'credit' ? '+' : '−' }}{{ $t->amount }}</td><td>{{ $t->balance_after }}</td></tr>
        @empty <tr><td class="text-gray-500">নেই</td></tr> @endforelse
        </tbody></table>
    </div>
    <div class="card overflow-x-auto">
        <h3 class="font-semibold mb-2">ক্রেডিট লেনদেন</h3>
        <table class="tbl"><tbody>
        @forelse ($creditTx as $t)
            <tr><td class="text-xs">{{ $t->created_at->format('d/m H:i') }}</td><td><x-status :value="$t->type" /></td><td>{{ $t->amount }}</td><td class="text-xs">ব্যবহৃত: {{ $t->used_after }}</td></tr>
        @empty <tr><td class="text-gray-500">নেই</td></tr> @endforelse
        </tbody></table>
    </div>
</div>
@endsection
```

#### 📄 `resources/views/admin/categories/index.blade.php`

```blade
{{-- ক্যাটাগরি তালিকা --}}
@extends('layouts.admin')
@section('title', 'ক্যাটাগরি')
@section('content')
<div class="flex flex-wrap gap-2 justify-between">
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="নাম দিয়ে খুঁজুন"><button class="btn">খুঁজুন</button></form>
    @if (auth()->user()->isSuperAdmin())<a href="{{ route('admin.categories.create') }}" class="btn-primary">+ নতুন ক্যাটাগরি</a>@endif
</div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>নাম</th><th>Slug</th><th>প্যারেন্ট</th><th>প্রোডাক্ট</th><th>স্ট্যাটাস</th><th></th></tr></thead>
        <tbody>
        @forelse ($categories as $c)
            <tr>
                <td>{{ $c->name }}</td><td class="text-xs text-gray-500">{{ $c->slug }}</td><td>{{ $c->parent?->name ?? '—' }}</td>
                <td>{{ $c->products_count }}</td><td><x-status :value="$c->status" /></td>
                <td class="whitespace-nowrap">
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.categories.edit', $c) }}" class="btn btn-sm">এডিট</a>
                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="inline">@csrf @method('DELETE')
                            <button class="btn btn-sm text-red-600" onclick="return confirm('ডিলিট করবেন?')">ডিলিট</button></form>
                    @endif
                </td>
            </tr>
        @empty <tr><td colspan="6" class="text-center text-gray-500">কোনো ক্যাটাগরি নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $categories->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/categories/form.blade.php`

```blade
{{-- ক্যাটাগরি তৈরি/এডিট ফর্ম (একই ফাইল দুই কাজে: $category->exists হলে এডিট) --}}
@extends('layouts.admin')
@section('title', $category->exists ? 'ক্যাটাগরি এডিট' : 'নতুন ক্যাটাগরি')
@section('content')
<form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card max-w-xl space-y-3">
    @csrf @if ($category->exists) @method('PUT') @endif
    <div><label class="label">নাম *</label><input name="name" value="{{ old('name', $category->name) }}" class="input" required></div>
    <div><label class="label">Slug (খালি রাখলে অটো)</label><input name="slug" value="{{ old('slug', $category->slug) }}" class="input"></div>
    <div><label class="label">প্যারেন্ট ক্যাটাগরি</label>
        <select name="parent_id" class="input"><option value="">— নেই —</option>
            @foreach ($parents as $p)<option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>{{ $p->name }}</option>@endforeach
        </select></div>
    <div><label class="label">স্ট্যাটাস</label>
        <select name="status" class="input">
            <option value="active" @selected(old('status', $category->status) === 'active')>সক্রিয়</option>
            <option value="inactive" @selected(old('status', $category->status) === 'inactive')>নিষ্ক্রিয়</option>
        </select></div>
    <div class="flex gap-2"><button class="btn-primary">সেভ</button><a href="{{ route('admin.categories.index') }}" class="btn">বাতিল</a></div>
</form>
@endsection
```

#### 📄 `resources/views/admin/products/index.blade.php`

```blade
{{-- প্রোডাক্ট তালিকা (সার্চ, ক্যাটাগরি ফিল্টার, পেজিনেশন) --}}
@extends('layouts.admin')
@section('title', 'প্রোডাক্ট')
@section('content')
<div class="flex flex-wrap gap-2 justify-between">
    <form class="flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" class="input w-48" placeholder="নাম / SKU">
        <select name="category_id" class="input w-44"><option value="">সব ক্যাটাগরি</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <select name="status" class="input w-36"><option value="">সব স্ট্যাটাস</option><option value="active" @selected(request('status')==='active')>সক্রিয়</option><option value="inactive" @selected(request('status')==='inactive')>নিষ্ক্রিয়</option></select>
        <button class="btn">খুঁজুন</button>
    </form>
    @if (auth()->user()->isSuperAdmin())<a href="{{ route('admin.products.create') }}" class="btn-primary">+ নতুন প্রোডাক্ট</a>@endif
</div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>ছবি</th><th>নাম</th><th>SKU</th><th>ক্যাটাগরি</th><th>দাম</th><th>ইউনিট</th><th>স্ট্যাটাস</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr>
                <td>@if ($p->image)<img src="{{ $p->imageUrl() }}" class="w-12 h-12 object-cover rounded">@else<div class="w-12 h-12 bg-gray-100 rounded"></div>@endif</td>
                <td>{{ $p->name }}</td><td class="text-xs">{{ $p->sku }}</td><td>{{ $p->category?->name }}</td>
                <td><x-money :amount="$p->price" /></td><td>{{ $p->unit }}</td><td><x-status :value="$p->status" /></td>
                <td class="whitespace-nowrap">
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm">এডিট</a>
                        <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="inline">@csrf @method('DELETE')
                            <button class="btn btn-sm text-red-600" onclick="return confirm('ডিলিট করবেন?')">ডিলিট</button></form>
                    @endif
                </td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-gray-500">কোনো প্রোডাক্ট নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $products->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/products/form.blade.php`

```blade
{{-- প্রোডাক্ট তৈরি/এডিট ফর্ম। ছবি আপলোডের জন্য enctype="multipart/form-data" জরুরি --}}
@extends('layouts.admin')
@section('title', $product->exists ? 'প্রোডাক্ট এডিট' : 'নতুন প্রোডাক্ট')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="card max-w-2xl grid sm:grid-cols-2 gap-3">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="sm:col-span-2"><label class="label">নাম *</label><input name="name" value="{{ old('name', $product->name) }}" class="input" required></div>
    <div><label class="label">SKU *</label><input name="sku" value="{{ old('sku', $product->sku) }}" class="input" required></div>
    <div><label class="label">ক্যাটাগরি *</label>
        <select name="category_id" class="input" required><option value="">— বাছাই করুন —</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div><label class="label">দাম (৳) *</label><input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" class="input" required></div>
    <div><label class="label">ইউনিট *</label><input name="unit" value="{{ old('unit', $product->unit) }}" class="input" placeholder="pcs / kg / box / carton" required></div>
    <div class="sm:col-span-2"><label class="label">বিবরণ</label><textarea name="description" rows="3" class="input">{{ old('description', $product->description) }}</textarea></div>
    <div><label class="label">ছবি (jpg/png/webp, ≤ ৩MB)</label><input type="file" name="image" accept="image/*" class="input">
        @if ($product->image)<img src="{{ $product->imageUrl() }}" class="mt-2 w-24 rounded">@endif</div>
    <div><label class="label">স্ট্যাটাস</label>
        <select name="status" class="input">
            <option value="active" @selected(old('status', $product->status) === 'active')>সক্রিয়</option>
            <option value="inactive" @selected(old('status', $product->status) === 'inactive')>নিষ্ক্রিয়</option>
        </select></div>
    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">সেভ</button><a href="{{ route('admin.products.index') }}" class="btn">বাতিল</a></div>
</form>
@endsection
```

#### 📄 `resources/views/admin/stocks/index.blade.php`

```blade
{{-- শপ-ভিত্তিক স্টক তালিকা + স্টক ইন / অ্যাডজাস্ট ফর্ম --}}
@extends('layouts.admin')
@section('title', 'স্টক')
@section('content')
<div class="grid lg:grid-cols-2 gap-4">
    <form method="POST" action="{{ route('admin.stocks.in') }}" class="card grid grid-cols-2 gap-2">@csrf
        <h3 class="col-span-2 font-semibold">➕ স্টক ইন (নতুন মাল)</h3>
        <select name="shop_id" class="input" required>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select>
        <select name="product_id" class="input" required><option value="">প্রোডাক্ট</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>@endforeach</select>
        <input type="number" name="qty" min="1" class="input" placeholder="পরিমাণ" required>
        <input name="note" class="input" placeholder="নোট (চালান নং ইত্যাদি)">
        <button class="btn-primary col-span-2">স্টক যোগ</button>
    </form>
    <form method="POST" action="{{ route('admin.stocks.adjust') }}" class="card grid grid-cols-2 gap-2">@csrf
        <h3 class="col-span-2 font-semibold">⚖️ স্টক অ্যাডজাস্ট (গণনা করে ঠিক করা)</h3>
        <select name="shop_id" class="input" required>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select>
        <select name="product_id" class="input" required><option value="">প্রোডাক্ট</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>@endforeach</select>
        <input type="number" name="delta" class="input" placeholder="+৫ বা −৩" required>
        <input name="note" class="input" placeholder="কারণ (বাধ্যতামূলক)" required>
        <button class="btn col-span-2">অ্যাডজাস্ট</button>
    </form>
</div>

<form class="card flex flex-wrap gap-2">
    @if (auth()->user()->isSuperAdmin())
        <select name="shop_id" class="input w-48"><option value="">সব শপ</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select>
    @endif
    <input name="q" value="{{ request('q') }}" class="input w-48" placeholder="প্রোডাক্ট / SKU">
    <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="low" value="1" @checked(request('low'))> কম স্টক (≤১০)</label>
    <button class="btn">ফিল্টার</button>
    <a href="{{ route('admin.stocks.movements', ['shop_id' => $shopId]) }}" class="btn ml-auto">স্টক মুভমেন্ট লগ →</a>
</form>

<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>শপ</th><th>প্রোডাক্ট</th><th>SKU</th><th>ক্যাটাগরি</th><th>স্টক</th><th>আপডেট</th></tr></thead>
        <tbody>
        @forelse ($stocks as $st)
            <tr>
                <td>{{ $st->shop->name }}</td><td>{{ $st->product->name }}</td><td class="text-xs">{{ $st->product->sku }}</td>
                <td>{{ $st->product->category?->name }}</td>
                <td class="font-semibold {{ $st->quantity <= 10 ? 'text-red-600' : '' }}">{{ $st->quantity }} {{ $st->product->unit }}</td>
                <td class="text-xs text-gray-500">{{ $st->updated_at->diffForHumans() }}</td>
            </tr>
        @empty <tr><td colspan="6" class="text-center text-gray-500">কোনো স্টক নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $stocks->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/stocks/movements.blade.php`

```blade
{{-- stock_movements লগ: প্রতিটি স্টক পরিবর্তন কে, কখন, কেন --}}
@extends('layouts.admin')
@section('title', 'স্টক মুভমেন্ট')
@section('content')
@if (auth()->user()->isSuperAdmin())
<form class="card flex gap-2">
    <select name="shop_id" class="input w-48"><option value="">সব শপ</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select>
    <button class="btn">ফিল্টার</button>
</form>
@endif
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>সময়</th><th>শপ</th><th>প্রোডাক্ট</th><th>ধরন</th><th>পরিমাণ</th><th>পরে স্টক</th><th>নোট</th><th>কে</th></tr></thead>
        <tbody>
        @forelse ($movements as $m)
            <tr>
                <td class="text-xs">{{ $m->created_at->format('d/m/Y H:i') }}</td><td>{{ $m->shopStock->shop->name }}</td><td>{{ $m->shopStock->product->name }}</td>
                <td><x-status :value="$m->type" /></td>
                <td class="{{ $m->qty > 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</td>
                <td>{{ $m->balance_after }}</td><td class="text-xs">{{ $m->note }}</td><td class="text-xs">{{ $m->creator?->name ?? 'সিস্টেম' }}</td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-gray-500">কোনো রেকর্ড নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $movements->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/orders/index.blade.php`

```blade
{{-- অর্ডার তালিকা: স্ট্যাটাস/পেমেন্ট/তারিখ/শপ ফিল্টার --}}
@extends('layouts.admin')
@section('title', 'অর্ডার')
@section('content')
<form class="card grid grid-cols-2 lg:grid-cols-7 gap-2">
    <input name="q" value="{{ request('q') }}" class="input lg:col-span-2" placeholder="অর্ডার নং / নাম / মোবাইল">
    <select name="status" class="input"><option value="">সব স্ট্যাটাস</option>
        @foreach (\App\Models\Order::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <select name="payment_type" class="input"><option value="">সব পেমেন্ট</option>
        @foreach (['wallet', 'gateway', 'credit'] as $s)<option value="{{ $s }}" @selected(request('payment_type') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input">
    <input type="date" name="to" value="{{ request('to') }}" class="input">
    @if (auth()->user()->isSuperAdmin())
        <select name="shop_id" class="input"><option value="">সব শপ</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected(request('shop_id') == $s->id)>{{ $s->name }}</option>@endforeach</select>
    @endif
    <button class="btn-primary">ফিল্টার</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>অর্ডার নং</th><th>তারিখ</th><th>দোকানদার</th><th>শপ</th><th>পেমেন্ট</th><th>মোট</th><th>স্ট্যাটাস</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td class="font-medium">{{ $o->order_no }}</td><td class="text-xs">{{ $o->placed_at?->format('d/m/Y H:i') }}</td>
                <td>{{ $o->shopkeeper->name }}<div class="text-xs text-gray-500">{{ $o->shopkeeper->phone }}</div></td>
                <td>{{ $o->shop->name }}</td>
                <td><x-status :value="$o->payment_type" /> <x-status :value="$o->payment_status" /></td>
                <td><x-money :amount="$o->total" /></td><td><x-status :value="$o->status" /></td>
                <td><a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm">খুলুন</a></td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-gray-500">কোনো অর্ডার নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/orders/show.blade.php`

```blade
{{--
| অর্ডারের বিস্তারিত: আইটেম, দোকানদার, স্ট্যাটাস বাটন (কনফার্ম → প্রসেস → ডেলিভারড), ক্যানসেল,
| ক্রেডিট অর্ডার হলে ছবি + সিগনেচার + কিস্তি প্ল্যান + ভাউচার।
--}}
@extends('layouts.admin')
@section('title', 'অর্ডার ' . $order->order_no)
@section('content')
@php
    $next = ['pending' => ['confirmed', 'কনফার্ম করুন'], 'confirmed' => ['processing', 'প্রসেসিং শুরু'], 'processing' => ['delivered', 'ডেলিভারড']][$order->status] ?? null;
    $canManage = auth()->user()->can('manage', $order);
@endphp
<div class="card flex flex-wrap items-center gap-2 justify-between">
    <div class="space-x-1"><x-status :value="$order->status" /> <x-status :value="$order->payment_type" /> <x-status :value="$order->payment_status" /></div>
    <div class="flex flex-wrap gap-2" x-data="{ cancel: false }">
        @if ($canManage && $next)
            <form method="POST" action="{{ route('admin.orders.status', $order) }}">@csrf
                <input type="hidden" name="status" value="{{ $next[0] }}"><button class="btn-primary">{{ $next[1] }} →</button></form>
        @endif
        @if ($canManage && $order->isCancellable())
            <button type="button" class="btn-danger" @click="cancel = !cancel">ক্যানসেল</button>
        @endif
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn">🖨️ ইনভয়েস</a>
        <form x-show="cancel" x-cloak method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="w-full flex gap-2">@csrf
            <input name="reason" class="input" placeholder="ক্যানসেলের কারণ" required>
            <button class="btn-danger" onclick="return confirm('ক্যানসেল করলে স্টক, টাকা ও ক্রেডিট ফেরত যাবে। নিশ্চিত?')">নিশ্চিত</button>
        </form>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-4">
    <div class="card lg:col-span-2 overflow-x-auto">
        <h3 class="font-semibold mb-2">আইটেম</h3>
        <table class="tbl">
            <thead><tr><th>প্রোডাক্ট</th><th>দাম</th><th>পরিমাণ</th><th class="text-right">মোট</th></tr></thead>
            <tbody>
            @foreach ($order->items as $it)
                <tr><td>{{ $it->product_name_snapshot }}</td><td><x-money :amount="$it->unit_price" /></td><td>{{ $it->qty }}</td><td class="text-right"><x-money :amount="$it->line_total" /></td></tr>
            @endforeach
            <tr><td colspan="3" class="text-right font-semibold">মোট</td><td class="text-right font-bold"><x-money :amount="$order->total" /></td></tr>
            </tbody>
        </table>
    </div>
    <div class="card text-sm space-y-1">
        <h3 class="font-semibold mb-2">দোকানদার ও টাইমলাইন</h3>
        <div><a class="text-emerald-700" href="{{ route('admin.shopkeepers.show', $order->shopkeeper) }}">{{ $order->shopkeeper->name }}</a> — {{ $order->shopkeeper->phone }}</div>
        <div class="text-gray-600">{{ $order->address_snapshot['business_name'] ?? '' }}, {{ $order->address_snapshot['address'] ?? '' }}, {{ $order->address_snapshot['upazila'] ?? '' }}</div>
        <div>শপ: {{ $order->shop->name }}</div>
        <hr class="my-2">
        @foreach (['placed_at' => 'প্লেস', 'confirmed_at' => 'কনফার্ম', 'processing_at' => 'প্রসেসিং', 'delivered_at' => 'ডেলিভারড', 'cancelled_at' => 'বাতিল'] as $f => $l)
            @if ($order->$f)<div class="flex justify-between"><span class="text-gray-500">{{ $l }}</span><span>{{ $order->$f->format('d/m/Y H:i') }}</span></div>@endif
        @endforeach
        @if ($order->cancel_reason)<div class="text-red-700">কারণ: {{ $order->cancel_reason }}</div>@endif
    </div>
</div>

@if ($order->payment_type === 'credit')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card">
        <h3 class="font-semibold mb-2">ছবি ও সিগনেচার</h3>
        <div class="grid grid-cols-2 gap-2">
            @if ($order->photo_path)<img src="{{ route('admin.files.show', ['order-photo', $order->id]) }}" class="rounded border">@endif
            @if ($order->signature_path)<img src="{{ route('admin.files.show', ['signature', $order->id]) }}" class="rounded border bg-white">@endif
        </div>
        <div class="text-xs text-gray-500 mt-2">শর্তে সম্মতি: {{ $order->terms_accepted_at?->format('d/m/Y H:i') ?? '—' }}</div>
    </div>
    <div class="card text-sm space-y-1">
        <h3 class="font-semibold mb-2">কিস্তি প্ল্যান</h3>
        @if ($p = $order->plan)
            <div class="flex justify-between"><span>আসল</span><x-money :amount="$p->principal" /></div>
            <div class="flex justify-between"><span>সার্ভিস চার্জ</span><x-money :amount="$p->service_charge" /></div>
            <div class="flex justify-between font-semibold"><span>মোট দেনা</span><x-money :amount="$p->total_payable" /></div>
            <div class="flex justify-between"><span>দৈনিক কিস্তি</span><x-money :amount="$p->daily_amount" /></div>
            <div class="flex justify-between"><span>কিস্তি সংখ্যা</span><span>{{ $p->total_installments }}</span></div>
            <div class="flex justify-between"><span>পরিশোধ</span><x-money :amount="$p->paid_amount" /></div>
            <div class="flex justify-between"><span>স্ট্যাটাস</span><x-status :value="$p->status" /></div>
            <a href="{{ route('admin.plans.show', $p) }}" class="btn w-full mt-2">কিস্তির বিস্তারিত →</a>
        @endif
    </div>
    <div class="card text-sm">
        <h3 class="font-semibold mb-2">ভাউচার</h3>
        @forelse ($order->vouchers->sortByDesc('version') as $v)
            <div class="flex items-center justify-between py-1 border-b">
                <div>{{ $v->voucher_no }} @if ($v->is_current)<span class="text-xs text-emerald-700">(বর্তমান)</span>@endif
                    <div class="text-xs text-gray-500">{{ $v->generated_at->format('d/m/Y H:i') }}</div></div>
                <a href="{{ route('admin.vouchers.download', $v) }}" class="btn btn-sm">PDF</a>
            </div>
        @empty <div class="text-gray-500">ভাউচার নেই</div> @endforelse
    </div>
</div>
@endif
@endsection
```

#### 📄 `resources/views/admin/orders/invoice.blade.php`

```blade
{{-- প্রিন্টযোগ্য ইনভয়েস/স্লিপ (ব্রাউজারের Print → PDF বা প্রিন্টার) --}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <title>ইনভয়েস {{ $order->order_no }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; max-width: 780px; margin: 20px auto; color: #222; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        .r { text-align: right; } .muted { color: #666; font-size: 13px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<button class="no-print" onclick="window.print()">🖨️ প্রিন্ট</button>
<h2 style="margin-bottom:0">{{ \App\Models\Setting::get('company_name') }}</h2>
<div class="muted">{{ \App\Models\Setting::get('company_address') }} {{ \App\Models\Setting::get('company_phone') }}</div>
<hr>
<table style="border:none">
    <tr style="border:none">
        <td style="border:none"><b>ইনভয়েস:</b> {{ $order->order_no }}<br><b>তারিখ:</b> {{ $order->placed_at?->format('d/m/Y') }}<br><b>পেমেন্ট:</b> {{ __('status.' . $order->payment_type) }} ({{ __('status.' . $order->payment_status) }})</td>
        <td style="border:none" class="r"><b>{{ $order->shopkeeper->profile?->business_name }}</b><br>{{ $order->shopkeeper->name }} — {{ $order->shopkeeper->phone }}<br>{{ $order->address_snapshot['address'] ?? '' }}, {{ $order->address_snapshot['upazila'] ?? '' }}<br>শপ: {{ $order->shop->name }}</td>
    </tr>
</table>
<table>
    <thead><tr><th>#</th><th>প্রোডাক্ট</th><th class="r">দাম</th><th class="r">পরিমাণ</th><th class="r">মোট</th></tr></thead>
    <tbody>
    @foreach ($order->items as $i => $it)
        <tr><td>{{ $i + 1 }}</td><td>{{ $it->product_name_snapshot }}</td><td class="r">{{ number_format($it->unit_price, 2) }}</td><td class="r">{{ $it->qty }}</td><td class="r">{{ number_format($it->line_total, 2) }}</td></tr>
    @endforeach
    <tr><td colspan="4" class="r"><b>মোট</b></td><td class="r"><b>৳ {{ number_format($order->total, 2) }}</b></td></tr>
    </tbody>
</table>
<p style="margin-top:50px; display:flex; justify-content:space-between"><span>গ্রাহকের স্বাক্ষর ____________</span><span>শপের স্বাক্ষর ____________</span></p>
</body>
</html>
```

#### 📄 `resources/views/admin/installments/index.blade.php`

```blade
{{-- কিস্তি / ডিউ লিস্ট: আজকের ডিউ, overdue, আগামী ৭ দিন --}}
@extends('layouts.admin')
@section('title', 'কিস্তি / ডিউ লিস্ট')
@section('content')
<div class="flex flex-wrap gap-2">
    @foreach (['today' => 'আজকের ডিউ', 'overdue' => 'Overdue', 'upcoming' => 'আগামী ৭ দিন'] as $k => $l)
        <a href="{{ route('admin.installments.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'btn-primary' : 'btn' }}">{{ $l }}</a>
    @endforeach
    <form class="flex gap-2 ml-auto"><input type="hidden" name="tab" value="{{ $tab }}"><input name="q" value="{{ request('q') }}" class="input" placeholder="নাম / মোবাইল"><button class="btn">খুঁজুন</button></form>
</div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>ডিউ তারিখ</th><th>দোকানদার</th><th>শপ</th><th>কিস্তি #</th><th>পরিমাণ</th><th>পরিশোধ</th><th>বাকি</th><th>স্ট্যাটাস</th><th></th></tr></thead>
        <tbody>
        @forelse ($installments as $i)
            <tr>
                <td>{{ $i->due_date->format('d/m/Y') }}</td>
                <td>{{ $i->plan->user->name }}<div class="text-xs text-gray-500">{{ $i->plan->user->phone }}</div></td>
                <td>{{ $i->plan->order->shop->name }}</td>
                <td>{{ $i->sequence }}/{{ $i->plan->total_installments }}</td>
                <td><x-money :amount="$i->amount" /></td><td><x-money :amount="$i->paid_amount" /></td>
                <td class="font-semibold"><x-money :amount="$i->due()" /></td><td><x-status :value="$i->status" /></td>
                <td><a href="{{ route('admin.plans.show', $i->plan_id) }}" class="btn btn-sm">কালেকশন</a></td>
            </tr>
        @empty <tr><td colspan="9" class="text-center text-gray-500">কিছু নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $installments->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/installments/plans.blade.php`

```blade
{{-- সব কিস্তি প্ল্যান --}}
@extends('layouts.admin')
@section('title', 'কিস্তি প্ল্যান')
@section('content')
<form class="card flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" class="input w-56" placeholder="নাম / মোবাইল">
    <select name="status" class="input w-44"><option value="">সব স্ট্যাটাস</option>
        @foreach (['active', 'completed', 'defaulted', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <button class="btn">ফিল্টার</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>দোকানদার</th><th>অর্ডার</th><th>শপ</th><th>মোট দেনা</th><th>দৈনিক</th><th>পরিশোধ</th><th>বাকি</th><th>সময়কাল</th><th>স্ট্যাটাস</th></tr></thead>
        <tbody>
        @forelse ($plans as $p)
            <tr>
                <td><a class="text-emerald-700" href="{{ route('admin.plans.show', $p) }}">{{ $p->user->name }}</a><div class="text-xs text-gray-500">{{ $p->user->phone }}</div></td>
                <td>{{ $p->order->order_no }}</td><td>{{ $p->order->shop->name }}</td>
                <td><x-money :amount="$p->total_payable" /></td><td><x-money :amount="$p->daily_amount" /></td>
                <td><x-money :amount="$p->paid_amount" /></td><td class="font-semibold"><x-money :amount="$p->remaining()" /></td>
                <td class="text-xs">{{ $p->start_date->format('d/m/Y') }} – {{ $p->end_date->format('d/m/Y') }}</td><td><x-status :value="$p->status" /></td>
            </tr>
        @empty <tr><td colspan="9" class="text-center text-gray-500">কিছু নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $plans->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/installments/show.blade.php`

```blade
{{-- একটি কিস্তি প্ল্যানের সব কিস্তি, পেমেন্ট হিস্ট্রি, এবং ম্যানুয়াল ক্যাশ কালেকশন ফর্ম --}}
@extends('layouts.admin')
@section('title', 'কিস্তি প্ল্যান — ' . $plan->user->name)
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card text-sm space-y-1">
        <div class="flex justify-between"><span>দোকানদার</span><a class="text-emerald-700" href="{{ route('admin.shopkeepers.show', $plan->user) }}">{{ $plan->user->name }}</a></div>
        <div class="flex justify-between"><span>অর্ডার</span><a class="text-emerald-700" href="{{ route('admin.orders.show', $plan->order) }}">{{ $plan->order->order_no }}</a></div>
        <div class="flex justify-between"><span>ভাউচার</span>@if ($plan->order->currentVoucher)<a class="text-emerald-700" href="{{ route('admin.vouchers.download', $plan->order->currentVoucher) }}">{{ $plan->order->currentVoucher->voucher_no }}</a>@else — @endif</div>
        <div class="flex justify-between"><span>আসল</span><x-money :amount="$plan->principal" /></div>
        <div class="flex justify-between"><span>সার্ভিস চার্জ</span><x-money :amount="$plan->service_charge" /></div>
        <div class="flex justify-between font-semibold"><span>মোট দেনা</span><x-money :amount="$plan->total_payable" /></div>
        <div class="flex justify-between"><span>দৈনিক কিস্তি</span><x-money :amount="$plan->daily_amount" /></div>
        <div class="flex justify-between"><span>পরিশোধ</span><x-money :amount="$plan->paid_amount" /></div>
        <div class="flex justify-between font-bold text-red-700"><span>বাকি</span><x-money :amount="$plan->remaining()" /></div>
        <div class="flex justify-between"><span>স্ট্যাটাস</span><x-status :value="$plan->status" /></div>
    </div>

    @if ($plan->status === 'active' && auth()->user()->can('collect', $plan))
    <form method="POST" action="{{ route('admin.plans.manual-payment', $plan) }}" class="card space-y-2">@csrf
        <h3 class="font-semibold">💵 ক্যাশ কালেকশন এন্ট্রি</h3>
        <p class="text-xs text-gray-500">শপে হাতে টাকা নিলে এখানে এন্ট্রি দিন। টাকা সবচেয়ে পুরনো বাকি কিস্তি থেকে ক্রমানুসারে কাটবে।</p>
        <input type="number" step="0.01" min="1" max="{{ $plan->remaining() }}" name="amount" class="input" placeholder="টাকা" required>
        <input name="receipt_no" class="input" placeholder="রিসিপ্ট নং" required>
        <input name="note" class="input" placeholder="নোট (ঐচ্ছিক)">
        <button class="btn-primary w-full" onclick="return confirm('এন্ট্রি নিশ্চিত?')">এন্ট্রি দিন</button>
    </form>
    @endif

    <div class="card overflow-x-auto">
        <h3 class="font-semibold mb-2">পেমেন্ট হিস্ট্রি</h3>
        <table class="tbl"><tbody>
        @forelse ($plan->payments->sortByDesc('id') as $pm)
            <tr><td class="text-xs">{{ $pm->created_at->format('d/m H:i') }}</td><td><x-money :amount="$pm->amount" /></td><td><x-status :value="$pm->gateway" /></td><td><x-status :value="$pm->status" /></td>
                <td class="text-xs">{{ $pm->receipt_no }} {{ $pm->collector?->name }}</td></tr>
        @empty <tr><td class="text-gray-500">কোনো পেমেন্ট নেই</td></tr> @endforelse
        </tbody></table>
    </div>
</div>

<div class="card overflow-x-auto">
    <h3 class="font-semibold mb-2">সব কিস্তি</h3>
    <table class="tbl">
        <thead><tr><th>#</th><th>ডিউ তারিখ</th><th>পরিমাণ</th><th>পরিশোধ</th><th>বাকি</th><th>স্ট্যাটাস</th><th>পরিশোধের সময়</th></tr></thead>
        <tbody>
        @foreach ($plan->installments as $i)
            <tr class="{{ $i->status === 'overdue' ? 'bg-red-50' : '' }}">
                <td>{{ $i->sequence }}</td><td>{{ $i->due_date->format('d/m/Y') }}</td><td><x-money :amount="$i->amount" /></td>
                <td><x-money :amount="$i->paid_amount" /></td><td><x-money :amount="$i->due()" /></td><td><x-status :value="$i->status" /></td>
                <td class="text-xs">{{ $i->paid_at?->format('d/m/Y H:i') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
```

#### 📄 `resources/views/admin/payments/index.blade.php`

```blade
{{-- পেমেন্ট তালিকা (SSLCommerz + ম্যানুয়াল ক্যাশ) --}}
@extends('layouts.admin')
@section('title', 'পেমেন্ট')
@section('content')
<form class="card grid grid-cols-2 lg:grid-cols-7 gap-2">
    <input name="q" value="{{ request('q') }}" class="input lg:col-span-2" placeholder="tran_id / নাম / মোবাইল">
    <select name="status" class="input"><option value="">সব স্ট্যাটাস</option>@foreach (['initiated', 'success', 'failed', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <select name="gateway" class="input"><option value="">সব গেটওয়ে</option>@foreach (['sslcommerz', 'manual'] as $s)<option value="{{ $s }}" @selected(request('gateway') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <select name="purpose" class="input"><option value="">সব উদ্দেশ্য</option>@foreach (['wallet_topup', 'installment', 'order'] as $s)<option value="{{ $s }}" @selected(request('purpose') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input"><input type="date" name="to" value="{{ request('to') }}" class="input">
    <button class="btn-primary">ফিল্টার</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>সময়</th><th>tran_id</th><th>দোকানদার</th><th>উদ্দেশ্য</th><th>টাকা</th><th>গেটওয়ে</th><th>স্ট্যাটাস</th><th>কালেক্টর / রিসিপ্ট</th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr>
                <td class="text-xs">{{ $p->created_at->format('d/m/Y H:i') }}</td><td class="text-xs">{{ $p->tran_id }}</td>
                <td>{{ $p->user->name }}<div class="text-xs text-gray-500">{{ $p->user->phone }}</div></td>
                <td><x-status :value="$p->purpose" /> @if ($p->plan)<a class="text-xs text-emerald-700" href="{{ route('admin.plans.show', $p->plan) }}">{{ $p->plan->order->order_no }}</a>@endif</td>
                <td><x-money :amount="$p->amount" /></td><td><x-status :value="$p->gateway" /></td><td><x-status :value="$p->status" /></td>
                <td class="text-xs">{{ $p->collector?->name }} {{ $p->receipt_no }}</td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-gray-500">কিছু নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $payments->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/payments/wallet.blade.php`

```blade
{{-- সব ওয়ালেট লেনদেন (লেজার) --}}
@extends('layouts.admin')
@section('title', 'ওয়ালেট লেনদেন')
@section('content')
<form class="card flex flex-wrap gap-2">
    <select name="reason" class="input w-44"><option value="">সব কারণ</option>@foreach (['topup', 'order', 'refund', 'admin_adjust'] as $s)<option value="{{ $s }}" @selected(request('reason') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input w-40"><input type="date" name="to" value="{{ request('to') }}" class="input w-40">
    <button class="btn">ফিল্টার</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>সময়</th><th>দোকানদার</th><th>কারণ</th><th>জমা</th><th>খরচ</th><th>ব্যালেন্স</th><th>নোট</th><th>কে</th></tr></thead>
        <tbody>
        @forelse ($transactions as $t)
            <tr>
                <td class="text-xs">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                <td><a class="text-emerald-700" href="{{ route('admin.shopkeepers.show', $t->user) }}">{{ $t->user->name }}</a></td>
                <td><x-status :value="$t->reason" /></td>
                <td class="text-emerald-700">{{ $t->type === 'credit' ? $t->amount : '' }}</td><td class="text-red-700">{{ $t->type === 'debit' ? $t->amount : '' }}</td>
                <td>{{ $t->balance_after }}</td><td class="text-xs">{{ $t->note }}</td><td class="text-xs">{{ $t->creator?->name ?? 'সিস্টেম' }}</td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-gray-500">কিছু নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $transactions->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/vouchers/index.blade.php`

```blade
{{-- ভাউচার তালিকা: ডাউনলোড, পাবলিক ভেরিফাই লিংক, (অ্যাডমিন) নতুন ভার্সন --}}
@extends('layouts.admin')
@section('title', 'ভাউচার')
@section('content')
<form class="card flex gap-2"><input name="q" value="{{ request('q') }}" class="input w-64" placeholder="ভাউচার নং"><button class="btn">খুঁজুন</button></form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>ভাউচার নং</th><th>তারিখ</th><th>দোকানদার</th><th>অর্ডার</th><th>ক্রেডিট</th><th>ভার্সন</th><th>SHA-256</th><th></th></tr></thead>
        <tbody>
        @forelse ($vouchers as $v)
            <tr class="{{ $v->is_current ? '' : 'opacity-60' }}">
                <td class="font-medium">{{ $v->voucher_no }}</td><td class="text-xs">{{ $v->generated_at->format('d/m/Y H:i') }}</td>
                <td>{{ $v->order->shopkeeper->name }}</td><td><a class="text-emerald-700" href="{{ route('admin.orders.show', $v->order) }}">{{ $v->order->order_no }}</a></td>
                <td><x-money :amount="$v->order->total" /></td>
                <td>v{{ $v->version }} @if (! $v->is_current)<span class="text-xs">(পুরনো)</span>@endif</td>
                <td class="text-[10px] text-gray-500 break-all max-w-[140px]">{{ $v->hash }}</td>
                <td class="whitespace-nowrap">
                    <a href="{{ route('admin.vouchers.download', $v) }}" class="btn btn-sm">PDF</a>
                    <a href="{{ route('voucher.verify', $v->voucher_no) }}" target="_blank" class="btn btn-sm">ভেরিফাই</a>
                    @if (auth()->user()->isSuperAdmin() && $v->is_current)
                        <form method="POST" action="{{ route('admin.vouchers.regenerate', $v) }}" class="inline">@csrf
                            <button class="btn btn-sm" onclick="return confirm('নতুন ভার্সন তৈরি হবে, পুরনোটা রেকর্ডে থাকবে। নিশ্চিত?')">নতুন ভার্সন</button></form>
                    @endif
                </td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-gray-500">কোনো ভাউচার নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $vouchers->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/shops/index.blade.php`

```blade
{{-- শপ তালিকা (শুধু অ্যাডমিন) --}}
@extends('layouts.admin')
@section('title', 'শপ')
@section('content')
<div class="flex justify-between gap-2">
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="শপের নাম"><button class="btn">খুঁজুন</button></form>
    <a href="{{ route('admin.shops.create') }}" class="btn-primary">+ নতুন শপ</a>
</div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>নাম</th><th>উপজেলা / জেলা</th><th>ফোন</th><th>ম্যানেজার</th><th>দোকানদার</th><th>স্ট্যাটাস</th><th></th></tr></thead>
        <tbody>
        @forelse ($shops as $s)
            <tr>
                <td>{{ $s->name }} @if ($s->is_default)<span class="text-xs text-emerald-700">(ডিফল্ট)</span>@endif</td>
                <td>{{ $s->upazila->name_bn }}, {{ $s->upazila->district->name_bn }}</td><td>{{ $s->phone }}</td>
                <td>{{ $s->manager?->name ?? '—' }}</td><td>{{ $s->shopkeepers_count }}</td><td><x-status :value="$s->status" /></td>
                <td class="whitespace-nowrap"><a href="{{ route('admin.shops.edit', $s) }}" class="btn btn-sm">এডিট</a>
                    <form method="POST" action="{{ route('admin.shops.destroy', $s) }}" class="inline">@csrf @method('DELETE')<button class="btn btn-sm text-red-600" onclick="return confirm('ডিলিট?')">ডিলিট</button></form></td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-gray-500">কোনো শপ নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $shops->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/shops/form.blade.php`

```blade
{{-- শপ তৈরি/এডিট। বিভাগ → জেলা → উপজেলা dependent dropdown (resources/js/app.js এর locationPicker) --}}
@extends('layouts.admin')
@section('title', $shop->exists ? 'শপ এডিট' : 'নতুন শপ')
@section('content')
<form method="POST" action="{{ $shop->exists ? route('admin.shops.update', $shop) : route('admin.shops.store') }}" class="card max-w-2xl grid sm:grid-cols-2 gap-3"
      x-data="locationPicker({ division: '{{ old('division_id', $shop->upazila?->district?->division_id) }}', district: '{{ old('district_id', $shop->upazila?->district_id) }}', upazila: '{{ old('upazila_id', $shop->upazila_id) }}' })">
    @csrf @if ($shop->exists) @method('PUT') @endif
    <div class="sm:col-span-2"><label class="label">শপের নাম *</label><input name="name" value="{{ old('name', $shop->name) }}" class="input" required></div>
    <div><label class="label">বিভাগ *</label>
        <select name="division_id" x-model="division" @change="loadDistricts()" class="input" required><option value="">— বাছাই —</option>
            @foreach ($divisions as $d)<option value="{{ $d->id }}">{{ $d->name_bn }} ({{ $d->name }})</option>@endforeach</select></div>
    <div><label class="label">জেলা *</label>
        <select name="district_id" x-model="district" @change="loadUpazilas()" class="input" required><option value="">— বাছাই —</option>
            <template x-for="d in districts" :key="d.id"><option :value="d.id" x-text="d.name_bn + ' (' + d.name + ')'" :selected="d.id == district"></option></template></select></div>
    <div><label class="label">উপজেলা / থানা *</label>
        <select name="upazila_id" x-model="upazila" class="input" required><option value="">— বাছাই —</option>
            <template x-for="u in upazilas" :key="u.id"><option :value="u.id" x-text="u.name_bn + ' (' + u.name + ')'" :selected="u.id == upazila"></option></template></select></div>
    <div><label class="label">ফোন</label><input name="phone" value="{{ old('phone', $shop->phone) }}" class="input"></div>
    <div class="sm:col-span-2"><label class="label">ঠিকানা</label><input name="address" value="{{ old('address', $shop->address) }}" class="input"></div>
    <div><label class="label">শপ ম্যানেজার</label>
        <select name="manager_user_id" class="input"><option value="">— নেই —</option>
            @foreach ($managers as $m)<option value="{{ $m->id }}" @selected(old('manager_user_id', $shop->manager_user_id) == $m->id)>{{ $m->name }} ({{ $m->phone }})</option>@endforeach</select></div>
    <div><label class="label">স্ট্যাটাস</label>
        <select name="status" class="input"><option value="active" @selected(old('status', $shop->status) === 'active')>সক্রিয়</option><option value="inactive" @selected(old('status', $shop->status) === 'inactive')>নিষ্ক্রিয়</option></select></div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $shop->is_default))> এই উপজেলার ডিফল্ট শপ (একই উপজেলায় ২টা শপ থাকলে নতুন দোকানদার এখানে যাবে)</label>
    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">সেভ</button><a href="{{ route('admin.shops.index') }}" class="btn">বাতিল</a></div>
</form>
@endsection
```

#### 📄 `resources/views/admin/managers/index.blade.php`

```blade
{{-- শপ ম্যানেজার তালিকা --}}
@extends('layouts.admin')
@section('title', 'শপ ম্যানেজার')
@section('content')
<div class="flex justify-end"><a href="{{ route('admin.managers.create') }}" class="btn-primary">+ নতুন ম্যানেজার</a></div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>নাম</th><th>মোবাইল</th><th>ইমেইল</th><th>শপ</th><th>স্ট্যাটাস</th><th>শেষ লগইন</th><th></th></tr></thead>
        <tbody>
        @forelse ($managers as $m)
            <tr>
                <td>{{ $m->name }}</td><td>{{ $m->phone }}</td><td>{{ $m->email }}</td><td>{{ $m->managedShop?->name ?? '— অ্যাসাইন হয়নি —' }}</td>
                <td><x-status :value="$m->status" /></td><td class="text-xs">{{ $m->last_login_at?->diffForHumans() ?? '—' }}</td>
                <td class="whitespace-nowrap"><a href="{{ route('admin.managers.edit', $m) }}" class="btn btn-sm">এডিট</a>
                    <form method="POST" action="{{ route('admin.managers.destroy', $m) }}" class="inline">@csrf @method('DELETE')<button class="btn btn-sm text-red-600" onclick="return confirm('মুছে ফেলবেন?')">ডিলিট</button></form></td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-gray-500">কোনো ম্যানেজার নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $managers->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/managers/form.blade.php`

```blade
{{-- শপ ম্যানেজার তৈরি/এডিট। এডিটে পাসওয়ার্ড খালি রাখলে আগেরটাই থাকে --}}
@extends('layouts.admin')
@section('title', $manager->exists ? 'ম্যানেজার এডিট' : 'নতুন শপ ম্যানেজার')
@section('content')
<form method="POST" action="{{ $manager->exists ? route('admin.managers.update', $manager) : route('admin.managers.store') }}" class="card max-w-xl space-y-3">
    @csrf @if ($manager->exists) @method('PUT') @endif
    <div><label class="label">নাম *</label><input name="name" value="{{ old('name', $manager->name) }}" class="input" required></div>
    <div><label class="label">মোবাইল (লগইন আইডি) *</label><input name="phone" value="{{ old('phone', $manager->phone) }}" class="input" placeholder="01XXXXXXXXX" required></div>
    <div><label class="label">ইমেইল</label><input type="email" name="email" value="{{ old('email', $manager->email) }}" class="input"></div>
    <div><label class="label">পাসওয়ার্ড {{ $manager->exists ? '(বদলাতে চাইলে)' : '*' }}</label><input type="password" name="password" class="input" {{ $manager->exists ? '' : 'required' }}></div>
    <div><label class="label">স্ট্যাটাস</label>
        <select name="status" class="input"><option value="active" @selected(old('status', $manager->status) === 'active')>সক্রিয়</option><option value="blocked" @selected(old('status', $manager->status) === 'blocked')>ব্লকড</option></select></div>
    <div class="flex gap-2"><button class="btn-primary">সেভ</button><a href="{{ route('admin.managers.index') }}" class="btn">বাতিল</a></div>
</form>
@endsection
```

#### 📄 `resources/views/admin/settings/edit.blade.php`

```blade
{{-- সিস্টেম সেটিংস (settings টেবিল)। নতুন সেটিং যোগ: Setting::DEFAULTS + SettingRequest + এই ফর্ম --}}
@extends('layouts.admin')
@section('title', 'সেটিংস')
@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4 max-w-3xl">
    @csrf @method('PUT')
    <div class="card grid sm:grid-cols-2 gap-3">
        <h3 class="sm:col-span-2 font-semibold">🏢 কোম্পানি</h3>
        <div><label class="label">কোম্পানির নাম</label><input name="company_name" value="{{ old('company_name', $settings['company_name']) }}" class="input" required></div>
        <div><label class="label">ফোন</label><input name="company_phone" value="{{ old('company_phone', $settings['company_phone']) }}" class="input"></div>
        <div class="sm:col-span-2"><label class="label">ঠিকানা</label><input name="company_address" value="{{ old('company_address', $settings['company_address']) }}" class="input"></div>
        <div class="sm:col-span-2"><label class="label">ভাউচারে কোম্পানি প্রতিনিধির নাম</label><input name="company_representative" value="{{ old('company_representative', $settings['company_representative']) }}" class="input"></div>
    </div>

    <div class="card grid sm:grid-cols-2 gap-3">
        <h3 class="sm:col-span-2 font-semibold">💳 ক্রেডিট ও কিস্তি</h3>
        <div><label class="label">সার্ভিস চার্জের ধরন</label>
            <select name="service_charge_type" class="input">
                <option value="percent" @selected($settings['service_charge_type'] === 'percent')>শতকরা (%)</option>
                <option value="fixed" @selected($settings['service_charge_type'] === 'fixed')>ফিক্সড (৳)</option></select></div>
        <div><label class="label">সার্ভিস চার্জ %</label><input type="number" step="0.01" name="service_charge_percent" value="{{ old('service_charge_percent', $settings['service_charge_percent']) }}" class="input"></div>
        <div><label class="label">সার্ভিস চার্জ ফিক্সড (৳)</label><input type="number" step="0.01" name="service_charge_fixed" value="{{ old('service_charge_fixed', $settings['service_charge_fixed']) }}" class="input"></div>
        <div><label class="label">কিস্তি শুরু</label>
            <select name="installment_start" class="input">
                <option value="after_delivery" @selected($settings['installment_start'] === 'after_delivery')>ডেলিভারির পরের দিন</option>
                <option value="on_confirm" @selected($settings['installment_start'] === 'on_confirm')>অর্ডার কনফার্মের দিন</option></select></div>
        <div><label class="label">দৈনিক কিস্তি সর্বনিম্ন (৳)</label><input type="number" name="min_daily_installment" value="{{ old('min_daily_installment', $settings['min_daily_installment']) }}" class="input"></div>
        <div><label class="label">দৈনিক কিস্তি সর্বোচ্চ (৳)</label><input type="number" name="max_daily_installment" value="{{ old('max_daily_installment', $settings['max_daily_installment']) }}" class="input"></div>
        <div><label class="label">প্রিসেট অপশন (কমা দিয়ে)</label><input name="daily_installment_presets" value="{{ old('daily_installment_presets', $settings['daily_installment_presets']) }}" class="input"></div>
        <div><label class="label">কত দিন overdue হলে ক্রেডিট বন্ধ</label><input type="number" name="overdue_block_days" value="{{ old('overdue_block_days', $settings['overdue_block_days']) }}" class="input"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="late_fee_enabled" value="1" @checked($settings['late_fee_enabled'])> লেট ফি চালু (Phase 1-এ ডিফল্ট বন্ধ)</label>
        <div><label class="label">লেট ফি (৳)</label><input type="number" step="0.01" name="late_fee_amount" value="{{ old('late_fee_amount', $settings['late_fee_amount']) }}" class="input"></div>
    </div>

    <div class="card grid sm:grid-cols-2 gap-3">
        <h3 class="sm:col-span-2 font-semibold">🧑‍💼 রেজিস্ট্রেশন</h3>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="trade_license_required" value="1" @checked($settings['trade_license_required'])> ট্রেড লাইসেন্স বাধ্যতামূলক</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_wallet_before_approval" value="1" @checked($settings['allow_wallet_before_approval'])> approve এর আগে ওয়ালেট/ক্যাশে কেনা যাবে</label>
    </div>

    <div class="card space-y-2">
        <h3 class="font-semibold">📄 ভাউচারের শর্তাবলী</h3>
        <textarea name="voucher_terms" rows="6" class="input">{{ old('voucher_terms', $settings['voucher_terms']) }}</textarea>
        <p class="text-xs text-gray-500">প্রতিটি শর্ত নতুন লাইনে। চূড়ান্ত টেক্সট আইনজীবীর পরামর্শে বসান।</p>
    </div>
    <button class="btn-primary">সেভ করুন</button>
</form>
@endsection
```

#### 📄 `resources/views/admin/logs/activity.blade.php`

```blade
{{-- অ্যাক্টিভিটি লগ (অডিট): ক্রেডিট লিমিট বদল, ওয়ালেট অ্যাডজাস্ট, অর্ডার ক্যানসেল ইত্যাদি --}}
@extends('layouts.admin')
@section('title', 'অ্যাক্টিভিটি লগ')
@section('content')
<form class="card flex gap-2"><input name="action" value="{{ request('action') }}" class="input w-64" placeholder="অ্যাকশন (যেমন credit_limit)"><button class="btn">খুঁজুন</button></form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>সময়</th><th>কে</th><th>অ্যাকশন</th><th>বিষয়</th><th>আগে</th><th>পরে</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr>
                <td class="text-xs whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td><td>{{ $l->user?->name ?? 'সিস্টেম' }}</td>
                <td class="font-medium">{{ $l->action }}</td><td class="text-xs">{{ class_basename($l->subject_type) }} #{{ $l->subject_id }}</td>
                <td class="text-xs break-all max-w-xs">{{ $l->old_values ? json_encode($l->old_values, JSON_UNESCAPED_UNICODE) : '' }}</td>
                <td class="text-xs break-all max-w-xs">{{ $l->new_values ? json_encode($l->new_values, JSON_UNESCAPED_UNICODE) : '' }}</td>
                <td class="text-xs">{{ $l->ip }}</td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-gray-500">কিছু নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/logs/sms.blade.php`

```blade
{{-- SMS লগ: সব পাঠানো/ব্যর্থ SMS --}}
@extends('layouts.admin')
@section('title', 'SMS লগ')
@section('content')
<form class="card flex gap-2">
    <input name="q" value="{{ request('q') }}" class="input w-48" placeholder="মোবাইল">
    <select name="status" class="input w-40"><option value="">সব</option>@foreach (['queued', 'sent', 'failed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <button class="btn">ফিল্টার</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>সময়</th><th>মোবাইল</th><th>ধরন</th><th>বার্তা</th><th>স্ট্যাটাস</th><th>রেসপন্স</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr><td class="text-xs whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td><td>{{ $l->phone }}</td><td class="text-xs">{{ $l->type }}</td>
                <td class="text-sm">{{ $l->message }}</td><td><x-status :value="$l->status" /></td><td class="text-xs break-all max-w-xs">{{ \Illuminate\Support\Str::limit($l->provider_response, 80) }}</td></tr>
        @empty <tr><td colspan="6" class="text-center text-gray-500">কিছু নেই</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
```

#### 📄 `resources/views/admin/reports/index.blade.php`

```blade
{{-- রিপোর্টের তালিকা --}}
@extends('layouts.admin')
@section('title', 'রিপোর্ট')
@section('content')
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
    @foreach ($reports as $key => $label)
        <a href="{{ route('admin.reports.show', $key) }}" class="card hover:border-emerald-400">
            <div class="font-semibold">📊 {{ $label }}</div><div class="text-xs text-gray-500 mt-1">দেখুন ও CSV/Excel এ এক্সপোর্ট করুন</div>
        </a>
    @endforeach
</div>
@endsection
```

#### 📄 `resources/views/admin/reports/show.blade.php`

```blade
{{-- সব রিপোর্টের জন্য একটাই ভিউ: ReportService থেকে title/columns/rows আসে --}}
@extends('layouts.admin')
@section('title', $data['title'])
@section('content')
<form class="card flex flex-wrap gap-2 items-end">
    @if (! in_array($report, ['overdue', 'credit-exposure']))
        <div><label class="label">শুরু</label><input type="date" name="from" value="{{ request('from', today()->startOfMonth()->toDateString()) }}" class="input"></div>
        <div><label class="label">শেষ</label><input type="date" name="to" value="{{ request('to', today()->toDateString()) }}" class="input"></div>
    @endif
    @if ($report === 'sales')
        <div><label class="label">গ্রুপ</label><select name="group" class="input">
            @foreach (['date' => 'তারিখ', 'shop' => 'শপ', 'product' => 'প্রোডাক্ট'] as $k => $l)<option value="{{ $k }}" @selected(request('group', 'date') === $k)>{{ $l }}</option>@endforeach</select></div>
    @endif
    @if ($report === 'wallet-statement')
        <div><label class="label">দোকানদার</label><select name="user_id" class="input" required><option value="">— বাছাই —</option>
            @foreach ($shopkeepers as $s)<option value="{{ $s->id }}" @selected(request('user_id') == $s->id)>{{ $s->name }} ({{ $s->phone }})</option>@endforeach</select></div>
    @endif
    @if (auth()->user()->isSuperAdmin())
        <div><label class="label">শপ</label><select name="shop_id" class="input"><option value="">সব শপ</option>
            @foreach ($shops as $s)<option value="{{ $s->id }}" @selected(request('shop_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    @endif
    <button class="btn-primary">দেখুন</button>
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn">⬇️ CSV / Excel</a>
    <a href="{{ route('admin.reports.index') }}" class="btn ml-auto">← সব রিপোর্ট</a>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr>@foreach ($data['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($data['rows'] as $row)
            <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty <tr><td colspan="{{ max(1, count($data['columns'])) }}" class="text-center text-gray-500">কোনো ডাটা নেই</td></tr> @endforelse
        </tbody>
    </table>
</div>
@endsection
```

#### 📄 `resources/views/voucher/pdf.blade.php`

ক্রেডিট ভাউচারের PDF ডিজাইন।

```blade
{{--
| ক্রেডিট ভাউচার PDF এর ডিজাইন (mPDF রেন্ডার করে — VoucherService দেখো)।
| mPDF সাধারণ HTML টেবিল ও সীমিত CSS বোঝে; flex/grid কাজ করে না, তাই টেবিল দিয়ে লেআউট।
| অংশগুলো: হেডার, দোকানদারের তথ্য, অর্ডার, ক্রেডিট, শর্তাবলী, স্ট্যাম্প ব্লক, সিগনেচার, QR ভেরিফিকেশন।
--}}
@php
    use App\Support\BanglaNumber as BN;
    $schedule = $plan ? $plan->installments()->orderBy('sequence')->get() : collect();
@endphp
<html>
<head>
<style>
    body { font-family: hindsiliguri; font-size: 10.5pt; color: #1f2937; }
    .head td { vertical-align: middle; }
    .title { font-size: 20pt; font-weight: bold; color: #065f46; }
    .badge { background: #065f46; color: #fff; padding: 4px 10px; font-size: 13pt; font-weight: bold; }
    h3 { font-size: 11.5pt; color: #065f46; margin: 10px 0 4px; border-bottom: 1px solid #a7f3d0; padding-bottom: 2px; }
    table.grid { width: 100%; border-collapse: collapse; }
    table.grid th { background: #ecfdf5; border: 1px solid #d1d5db; padding: 4px; text-align: left; font-size: 9.5pt; }
    table.grid td { border: 1px solid #d1d5db; padding: 4px; font-size: 9.5pt; }
    .r { text-align: right; }
    .muted { color: #6b7280; font-size: 8.5pt; }
    .stamp { border: 3px double #b45309; padding: 10px; text-align: center; color: #92400e; background-color: #fffbeb; }
    .stamp-amt { font-size: 15pt; font-weight: bold; }
</style>
</head>
<body>

{{-- ===== হেডার ===== --}}
<table width="100%" class="head">
    <tr>
        <td width="60%">
            <div class="title">{{ $company }}</div>
            <div class="muted">{{ \App\Models\Setting::get('company_address') }} {{ \App\Models\Setting::get('company_phone') }}</div>
        </td>
        <td width="40%" class="r">
            <span class="badge">ক্রেডিট ভাউচার</span><br><br>
            ভাউচার নং: <b>{{ $voucherNo }}</b><br>
            তারিখ: {{ BN::digits(now()->format('d/m/Y')) }}
            @if ($version > 1)<br><span class="muted">সংশোধিত ভার্সন {{ BN::digits($version) }}</span>@endif
        </td>
    </tr>
</table>

{{-- ===== দোকানদারের তথ্য ===== --}}
<h3>দোকানদারের তথ্য</h3>
<table width="100%">
    <tr>
        <td width="78%" style="vertical-align: top">
            <table class="grid">
                <tr><th width="30%">নাম</th><td>{{ $user->name }}</td></tr>
                <tr><th>দোকানের নাম</th><td>{{ $profile->business_name }}</td></tr>
                <tr><th>মোবাইল</th><td>{{ BN::digits($user->phone) }}</td></tr>
                <tr><th>ঠিকানা</th><td>{{ $profile->address }}, {{ $profile->upazila?->name_bn }}, {{ $profile->upazila?->district?->name_bn }}</td></tr>
                <tr><th>NID</th><td>{{ $profile->maskedNid() }}</td></tr>
            </table>
        </td>
        <td width="22%" style="text-align: center; vertical-align: top">
            @if ($photo)<img src="{{ $photo }}" style="width: 110px; height: 120px; border: 1px solid #9ca3af;">@endif
            <div class="muted">অর্ডারের সময় তোলা ছবি</div>
        </td>
    </tr>
</table>

{{-- ===== অর্ডার তথ্য ===== --}}
<h3>অর্ডার তথ্য — অর্ডার নং {{ $order->order_no }} | শপ: {{ $order->shop->name }}</h3>
<table class="grid">
    <tr><th>#</th><th>প্রোডাক্ট</th><th class="r">পরিমাণ</th><th class="r">দাম</th><th class="r">মোট</th></tr>
    @foreach ($order->items as $i => $it)
        <tr><td>{{ BN::digits($i + 1) }}</td><td>{{ $it->product_name_snapshot }}</td><td class="r">{{ BN::digits($it->qty) }}</td>
            <td class="r">{{ BN::money($it->unit_price) }}</td><td class="r">{{ BN::money($it->line_total) }}</td></tr>
    @endforeach
    <tr><td colspan="4" class="r"><b>মোট</b></td><td class="r"><b>{{ BN::money($order->total) }}</b></td></tr>
</table>

{{-- ===== ক্রেডিট তথ্য ===== --}}
<h3>ক্রেডিট তথ্য</h3>
<table class="grid">
    <tr><th width="35%">ক্রেডিটের মোট পরিমাণ</th><td><b>{{ BN::money($plan->total_payable) }}</b> ({{ BN::takaInWords($plan->total_payable) }})</td></tr>
    @if ((float) $plan->service_charge > 0)
        <tr><th>এর মধ্যে সার্ভিস চার্জ</th><td>{{ BN::money($plan->service_charge) }}</td></tr>
    @endif
    <tr><th>দৈনিক কিস্তি</th><td>{{ BN::money($plan->daily_amount) }}</td></tr>
    <tr><th>মোট কিস্তি সংখ্যা</th><td>{{ BN::digits($plan->total_installments) }} টি @if ($schedule->count() && (float) $schedule->last()->amount != (float) $plan->daily_amount)(শেষ কিস্তি {{ BN::money($schedule->last()->amount) }})@endif</td></tr>
    <tr><th>শুরুর তারিখ (আনুমানিক)</th><td>{{ BN::digits($plan->start_date->format('d/m/Y')) }}</td></tr>
    <tr><th>শেষ তারিখ (আনুমানিক)</th><td>{{ BN::digits($plan->end_date->format('d/m/Y')) }}</td></tr>
</table>
<div class="muted">* কিস্তি শুরু হবে পণ্য ডেলিভারির পরের দিন থেকে; ডেলিভারির তারিখ অনুযায়ী তারিখ সমন্বয় হতে পারে।</div>

{{-- ===== শর্তাবলী + স্ট্যাম্প ===== --}}
<table width="100%" style="margin-top: 6px">
    <tr>
        <td width="65%" style="vertical-align: top">
            <h3>শর্তাবলী</h3>
            <div style="font-size: 9.5pt">{!! nl2br(e($terms)) !!}</div>
        </td>
        <td width="35%" style="vertical-align: top; padding-left: 10px">
            <table width="100%" style="border-collapse: collapse"><tr>
                <td class="stamp">
                    গণপ্রজাতন্ত্রী বাংলাদেশ<br>
                    <span class="stamp-amt">১০০ টাকা</span><br>
                    মূল্যমানের স্ট্যাম্প<br>
                    <span style="font-size: 8pt">(ডিজাইন)</span>
                </td>
            </tr></table>
            <div class="muted" style="text-align: center">ডিজিটাল ভাউচার; সরকারি ই-স্ট্যাম্প নয়</div>
        </td>
    </tr>
</table>

{{-- ===== সিগনেচার ===== --}}
<table width="100%" style="margin-top: 14px">
    <tr>
        <td width="50%" style="text-align: center; vertical-align: bottom">
            @if ($signature)<img src="{{ $signature }}" style="height: 55px;">@endif
            <div style="border-top: 1px solid #374151; width: 70%; margin: 0 auto">দোকানদারের স্বাক্ষর</div>
            <div class="muted">{{ $user->name }} — {{ BN::digits($order->terms_accepted_at?->format('d/m/Y H:i') ?? '') }}</div>
        </td>
        <td width="50%" style="text-align: center; vertical-align: bottom">
            <div style="height: 55px; color: #065f46; font-weight: bold; padding-top: 18px">{{ $company }}</div>
            <div style="border-top: 1px solid #374151; width: 70%; margin: 0 auto">কোম্পানি প্রতিনিধি / সিল</div>
            <div class="muted">{{ \App\Models\Setting::get('company_representative') }}</div>
        </td>
    </tr>
</table>

{{-- ===== QR ভেরিফিকেশন ===== --}}
<table width="100%" style="margin-top: 14px; border-top: 1px dashed #9ca3af">
    <tr>
        <td width="18%" style="padding-top: 6px"><img src="data:image/svg+xml;base64,{{ base64_encode($qrSvg) }}" style="width: 95px; height: 95px"></td>
        <td style="vertical-align: middle" class="muted">
            QR কোড স্ক্যান করে ভাউচারটি সঠিক কিনা যাচাই করুন:<br>
            <b>{{ route('voucher.verify', $voucherNo) }}</b><br>
            এই PDF এর SHA-256 হ্যাশ সিস্টেমে সংরক্ষিত আছে; ফাইলে কোনো পরিবর্তন করলে তা ধরা পড়বে।
        </td>
    </tr>
</table>
</body>
</html>
```

#### 📄 `resources/views/voucher/verify.blade.php`

পাবলিক ভেরিফাই পেজ।

```blade
{{-- পাবলিক ভাউচার ভেরিফিকেশন পেজ (/verify/{voucher_no})। ব্যক্তিগত তথ্য দেখায় না। --}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ভাউচার যাচাই — {{ $voucherNo }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4 font-sans">
<div class="card max-w-md w-full text-center space-y-3">
    <div class="text-xl font-bold">{{ \App\Models\Setting::get('company_name') }}</div>
    @if ($voucher)
        <div class="text-5xl">✅</div>
        <div class="text-lg font-semibold text-emerald-700">এই ভাউচারটি সঠিক</div>
        <div class="text-sm text-left space-y-1 bg-gray-50 rounded p-3">
            <div class="flex justify-between"><span>ভাউচার নং</span><b>{{ $voucher->voucher_no }}</b></div>
            <div class="flex justify-between"><span>দোকানদার</span><span>{{ $maskedName }}</span></div>
            <div class="flex justify-between"><span>ক্রেডিটের পরিমাণ</span><span>৳ {{ number_format($voucher->order->total, 2) }}</span></div>
            <div class="flex justify-between"><span>তারিখ</span><span>{{ $voucher->generated_at->format('d/m/Y') }}</span></div>
            @if (! $voucher->is_current)<div class="text-amber-700">⚠ এটা পুরনো ভার্সন; নতুন ভার্সন ইস্যু করা হয়েছে।</div>@endif
        </div>
    @else
        <div class="text-5xl">❌</div>
        <div class="text-lg font-semibold text-red-700">এই নম্বরে কোনো ভাউচার পাওয়া যায়নি</div>
    @endif
    <p class="text-xs text-gray-500">ডিজিটাল ভাউচার; সরকারি ই-স্ট্যাম্প নয়।</p>
</div>
</body>
</html>
```

#### 📄 `resources/views/payment/result.blade.php`

পেমেন্ট শেষে মেসেজ পেজ।

```blade
{{-- SSLCommerz থেকে ফেরত আসার পর দোকানদারকে দেখানো মেসেজ (এখানে টাকা যোগ হয় না, শুধু UI) --}}
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>পেমেন্ট</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
<div class="card max-w-md w-full text-center space-y-3">
    <div class="text-5xl">{{ $type === 'success' ? '✅' : '❌' }}</div>
    <div class="text-lg font-semibold">{{ $message }}</div>
    @if ($payment)<div class="text-sm text-gray-500">ট্রানজ্যাকশন: {{ $payment->tran_id }} — ৳ {{ number_format($payment->amount, 2) }}</div>@endif
    <a href="{{ url('/') }}" class="btn-primary">হোমে ফিরুন</a>
</div>
</body>
</html>
```


### ধাপ ১৩: অটোমেটেড টেস্ট

#### 📄 `tests/Feature/CreditFlowTest.php`

PDF Section 11 এর টাকা/ক্রেডিট/কিস্তি টেস্ট কেস।

```php
<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\User;
use App\Services\CreditService;
use App\Services\InstallmentService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\StockService;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PDF Section 11 এর গুরুত্বপূর্ণ টেস্ট কেসগুলো (টাকা/ক্রেডিট/কিস্তি)।
 * চালাও: php artisan test
 */
class CreditFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $shopkeeper;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([LocationSeeder::class, SettingSeeder::class]);

        $shop = Shop::create(['name' => 'Test Shop', 'upazila_id' => 1]);
        $cat = Category::create(['name' => 'Cat', 'slug' => 'cat']);
        $this->product = Product::create(['category_id' => $cat->id, 'name' => 'চাল', 'sku' => 'R1', 'price' => 2500]);
        app(StockService::class)->stockIn($shop->id, $this->product->id, 10);

        $this->shopkeeper = User::create(['name' => 'Test', 'phone' => '01911111111', 'password' => 'x', 'role' => 'shopkeeper', 'status' => 'active']);
        ShopkeeperProfile::create(['user_id' => $this->shopkeeper->id, 'business_name' => 'B', 'owner_name' => 'O', 'upazila_id' => 1, 'shop_id' => $shop->id, 'verification_status' => 'approved']);
        app(CreditService::class)->setLimit($this->shopkeeper, 10000);
    }

    private function creditOrder(int $qty = 2, int $daily = 200)
    {
        Storage::disk('local')->put('p.png', 'x');

        return app(OrderService::class)->place($this->shopkeeper, [$this->product->id => $qty], 'credit', [
            'daily_amount' => $daily, 'photo_path' => 'p.png', 'signature_path' => 'p.png', 'terms_accepted' => true,
        ]);
    }

    public function test_installment_calculation_with_service_charge(): void
    {
        Setting::set('service_charge_percent', 5);
        $calc = app(InstallmentService::class)->calculate(5000, 200);
        $this->assertSame('5250.00', $calc['total_payable']);
        $this->assertSame(27, $calc['count']);
        $this->assertSame('50.00', end($calc['amounts']));
    }

    /** Test case 5 + 8: ৫,০০০ ক্রেডিট, দৈনিক ২০০ → ২৫ কিস্তি; ৬০০ দিলে ৩টা paid, used ৪,৪০০ */
    public function test_credit_order_and_payment_allocation(): void
    {
        $order = $this->creditOrder();
        $plan = $order->plan;
        $this->assertSame(25, $plan->total_installments);
        $this->assertSame('5000.00', $this->shopkeeper->creditAccount->fresh()->credit_used);
        $this->assertNotNull($order->currentVoucher);

        app(PaymentService::class)->recordManual($plan, 600, 'R1', null);
        $this->assertSame(3, $plan->installments()->where('status', 'paid')->count());
        $this->assertSame('4400.00', $this->shopkeeper->creditAccount->fresh()->credit_used);
    }

    /** Test case 6: লিমিটের বেশি অর্ডার বাধা পায় */
    public function test_order_over_credit_limit_is_blocked(): void
    {
        $this->expectException(BusinessException::class);
        $this->creditOrder(5); // 12,500 > 10,000
    }

    /** Test case 7: ছবি/সিগনেচার ছাড়া বাধা */
    public function test_credit_order_needs_photo_and_signature(): void
    {
        $this->expectException(BusinessException::class);
        app(OrderService::class)->place($this->shopkeeper, [$this->product->id => 1], 'credit', ['daily_amount' => 200]);
    }

    /** Test case 13: ক্যানসেলে স্টক ও ক্রেডিট ফেরত */
    public function test_cancel_returns_stock_and_credit(): void
    {
        $order = $this->creditOrder();
        app(OrderService::class)->cancel($order, 'test');
        $this->assertSame('0.00', $this->shopkeeper->creditAccount->fresh()->credit_used);
        $this->assertSame(10, $this->product->stocks()->first()->quantity);
        $this->assertSame('cancelled', $order->plan->fresh()->status);
    }

    /** Test case 9 + 10: একই IPN দুবার → টাকা একবার; ভুল amount → failed */
    public function test_ipn_is_idempotent_and_checks_amount(): void
    {
        $pay = Payment::create(['user_id' => $this->shopkeeper->id, 'purpose' => 'wallet_topup', 'amount' => 500, 'gateway' => 'sslcommerz', 'tran_id' => 'T1']);
        Http::fake(['*' => Http::response(['status' => 'VALID', 'tran_id' => 'T1', 'currency_type' => 'BDT', 'currency_amount' => '500.00'])]);
        $svc = app(PaymentService::class);
        $svc->handleIpn(['tran_id' => 'T1', 'val_id' => 'V1', 'status' => 'VALID']);
        $svc->handleIpn(['tran_id' => 'T1', 'val_id' => 'V1', 'status' => 'VALID']);
        $this->assertSame('500.00', $this->shopkeeper->fresh()->wallet_balance);
        $this->assertSame('success', $pay->fresh()->status);

        Payment::create(['user_id' => $this->shopkeeper->id, 'purpose' => 'wallet_topup', 'amount' => 900, 'gateway' => 'sslcommerz', 'tran_id' => 'T2']);
        Http::fake(['*' => Http::response(['status' => 'VALID', 'tran_id' => 'T2', 'currency_type' => 'BDT', 'currency_amount' => '9.00'])]);
        $svc->handleIpn(['tran_id' => 'T2', 'val_id' => 'V2', 'status' => 'VALID']);
        $this->assertSame('failed', Payment::where('tran_id', 'T2')->value('status'));
        $this->assertSame('500.00', $this->shopkeeper->fresh()->wallet_balance);
    }

    /** Test case 11 + 12: overdue মার্ক ও সীমা পার হলে ক্রেডিট বন্ধ */
    public function test_overdue_blocks_credit(): void
    {
        $order = $this->creditOrder();
        $this->travel(6)->days();
        app(InstallmentService::class)->markOverdue();
        $this->assertGreaterThan(0, $order->plan->installments()->where('status', 'overdue')->count());
        $this->assertSame('blocked', $this->shopkeeper->creditAccount->fresh()->status);
    }
}
```


---

## ৭. cPanel এ লাইভ করা (PDF Section 12)

```bash
# নিজের কম্পিউটারে, প্রজেক্ট ফোল্ডারে:
composer install --optimize-autoloader --no-dev
npm run build
```

1. পুরো প্রজেক্ট (vendor ও public/build সহ, node_modules ছাড়া) zip করে cPanel এ `/home/USER/wholesale-club` এ আপলোড ও এক্সট্রাক্ট করো।
2. ডোমেইনের **Document Root** সেট করো `/home/USER/wholesale-club/public` — বাকি ফাইল ওয়েব থেকে দেখা যাবে না।
3. cPanel → MySQL Databases এ ডাটাবেস ও ইউজার বানাও; `.env` এ বসাও। সাথে: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://তোমার-ডোমেইন`, SSLCommerz ও SMS এর আসল মান।
4. cPanel Terminal (বা SSH) এ প্রজেক্ট ফোল্ডারে:
   ```bash
   php artisan key:generate        # শুধু প্রথমবার
   php artisan migrate --force
   php artisan db:seed --force     # লোকেশন + সেটিংস + অ্যাডমিন (DemoSeeder লাইভে চালাবে না)
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   chmod -R 775 storage bootstrap/cache
   ```
5. cPanel → Cron Jobs → প্রতি মিনিটে:
   ```
   * * * * * /usr/local/bin/php /home/USER/wholesale-club/artisan schedule:run >> /dev/null 2>&1
   ```
   (`routes/console.php` এ queue:work প্রতি মিনিটে চালানো আছে, তাই আলাদা কিউ cron লাগবে না।)
6. AutoSSL / Let's Encrypt চালু করে HTTPS রিডাইরেক্ট দাও।
7. SSLCommerz মার্চেন্ট প্যানেলে IPN URL সেট করো: `https://তোমার-ডোমেইন/payment/ipn`। Sandbox এ সব টেস্ট শেষে `.env` এ `SSLC_SANDBOX=false` আর live Store ID/Password।
8. দৈনিক ডাটাবেস ব্যাকআপ: cPanel Backup বা একটা cron এ `mysqldump`।

`.env` বদলানোর পর সবসময় `php artisan config:cache` আবার চালাবে।

## ৮. Git (PDF Section 16)

zip এর ভেতরে Git রিপো আগে থেকেই আছে (`main` ব্রাঞ্চ, প্রথম কমিট)। `.env`, `vendor`, `node_modules` কমিট হয় না (`.gitignore`)। কাজ শুরুর আগে:

```bash
git checkout -b develop
git remote add origin <তোমার GitHub রিপো URL>
git push -u origin main develop
```

## ৯. ক্লায়েন্টের কাছ থেকে যা লাগবে / কনফার্ম করার বিষয়

সব Section 14 এর ডিফল্ট ধরে বানানো এবং **সেটিংস পেজ থেকে বদলানো যায়**: সার্ভিস চার্জ ০%, জরিমানা নেই, ৩ দিনের বেশি overdue হলে ক্রেডিট বন্ধ, সর্বনিম্ন দৈনিক কিস্তি ১০০, ট্রেড লাইসেন্স ঐচ্ছিক, শপে ক্যাশ কালেকশন চালু, কিস্তি ডেলিভারির পরের দিন থেকে, সব দিনই কিস্তির দিন, এক দাম।

ভাউচারের "১০০ টাকা স্ট্যাম্প" শুধু ডিজাইন; PDF এ "ডিজিটাল ভাউচার; সরকারি ই-স্ট্যাম্প নয়" লেখা আছে। শর্তাবলী আইনজীবীর পরামর্শে সেটিংস থেকে বসাতে হবে।
