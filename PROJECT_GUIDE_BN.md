# Wholesale Club — পুরো প্রজেক্ট গাইড (A to Z)

এই গাইডে আছে প্রজেক্টটা কী করে, কীভাবে ইনস্টল করবেন, কোন ফোল্ডারে আর কোন ফাইলে কী আছে, কোন কমান্ড কেন চালানো হয়, আর কিছু বদলাতে চাইলে কোন ফাইলে যাবেন। প্রজেক্টটা "Wholesale Club Developer Documentation (Phase 1)" PDF অনুযায়ী বানানো।

**নতুন আপডেট (UI v2):** নতুন ডিজাইন, বাংলা/English/हिंदी, ডার্ক মোড, সাপোর্ট টিকেট, ফিচার পারমিশন আর আসল OTP SMS যোগ হয়েছে। এগুলোর বিস্তারিত, আর **UI বদলাতে কোন ফাইলে যাবেন**, তা আছে গাইডের শেষের "পার্ট ২" অংশে (১৭ থেকে ২৬ নম্বর)। ১ থেকে ১৬ নম্বর অংশ আগের মতোই, শুধু পুরনো ফাইল তালিকায় নতুন ফাইলগুলো নেই (সেগুলো ১৯ নম্বরে)।

**নতুন আপডেট (v3.0, PDF v1.1):** তিনটা ড্যাশবোর্ড নতুন ডিজাইনে (স্লাইডার ব্যানার, লোগো, 3D আইকন), Buy Now ও নতুন চেকআউট, একবার ব্যবহারযোগ্য কুপন, বিকাশ/নগদ/রকেট/ব্যাংক পেমেন্ট (TrxID + প্রুফ, সুপার অ্যাডমিন যাচাই), বিকাশ API ও SMS API সেটআপ পেজ, অ্যাপ ডাউনলোড (APK + Play Store), ডেলিভারি OTP সহ PDF v1.1 এর সব নতুন নিয়ম। বিস্তারিত "পার্ট ৩" অংশে (২৭ থেকে ৩৬ নম্বর)।

**নতুন আপডেট (v3.1):** সাইট প্রথমে ইংরেজিতে (পরে বাংলা/हिन्दी), রেজিস্ট্রেশনে সবার আগে দেশ, OTP শুধু ফোনে, নতুন লোগো, প্রোডাক্টে ছাড় % আর যত খুশি ছবি (হোভার/সোয়াইপে স্লাইড), বিকাশ + নগদ + SSLCommerz + aamarPay + shurjoPay + যত খুশি ব্যাংক কার্ড গেটওয়ে, সব SMS প্রোভাইডারের ঘর, আর ল্যাপটপ/APK/Play Store অ্যাপ ডাউনলোড (অ্যাপের ভেতরে বাটন লুকানো)। বিস্তারিত "পার্ট ৪" অংশে (৩৭ থেকে ৪৬ নম্বর)।

**নতুন আপডেট (v4.0):** ফিল্ড অফিসারের যাচাই ও অ্যাডমিন অনুমোদন ছাড়া ক্রেডিট নয়, আগের বকেয়া থাকলে নতুন ক্রেডিট বন্ধ, নতুন রোল (অ্যাডমিন, ফিল্ড ম্যানেজার, ফিল্ড অফিসার), প্রতিটা কেনায় ভাউচার, সার্ভিস ও ডেলিভারি চার্জ, শিপড/ট্র্যাকিং, ক্যাশব্যাক, মেইন ব্যালেন্সে প্রফিট, গেটওয়ের চার্জ/লিমিট/লোগো ও Stripe, অ্যাডভান্সড ড্যাশবোর্ড, আর ৬৪ জেলার শপ ম্যানেজারদের মাসিক প্রিন্টযোগ্য রিপোর্ট। বিস্তারিত "পার্ট ৫" অংশে (৪৭ থেকে ৫৯ নম্বর)।

**গাইডটা কীভাবে পড়বেন:** VS Code-এ এই `.md` ফাইল খুলে `Ctrl+Shift+V` চাপুন, সুন্দর করে সাজানো দেখাবে। অথবা একই নামের `.html` ফাইলটা ডাবল-ক্লিক করে ব্রাউজারে খুলুন।

## সূচিপত্র

1. এক নজরে: সিস্টেম কী করে
2. zip থেকে ইনস্টল (XAMPP, Windows)
3. লগইন তথ্য
4. প্রতিদিনের কমান্ড (কোনটা কখন, কেন)
5. প্রজেক্ট কীভাবে বানানো হয়েছিল (ব্যবহৃত সব কমান্ড)
6. ফোল্ডার ম্যাপ: কোন ফোল্ডারে কী
7. ফাইল-বাই-ফাইল তালিকা: প্রতিটা ফাইল কী করে
8. সব URL (পেজ) আর কে ঢুকতে পারে
9. ডাটাবেস টেবিল
10. মূল কাজগুলো কীভাবে চলে (রেজিস্ট্রেশন থেকে কিস্তি পর্যন্ত)
11. "এটা বদলাতে চাই, কোথায় যাব?"
12. নতুন পেজ বা ফিচার যোগ করার নিয়ম
13. এরর এলে কী করবেন
14. অটোমেটেড টেস্ট
15. cPanel-এ লাইভ করা
16. PHP 8.2 নোট (যারা ৩০ মেসেজের সিরিজ ধরে বানিয়েছেন)

**পার্ট ২: নতুন ডিজাইন ও ফিচার**

17. আগের প্রজেক্ট থেকে আপডেট করবেন কীভাবে
18. নতুন লগইন তথ্য ও কোথায় কী দেখবেন
19. UI বদলাতে চাইলে কোন ফাইলে যাবেন
20. ভাষা: বাংলা / English / हिंदी
21. ডার্ক মোড
22. সাপোর্ট সিস্টেম
23. ফিচার পারমিশন (Super Admin-এর অন/অফ সুইচ)
24. OTP যেন সত্যিই মোবাইলে যায় (SMS সেটআপ)
25. নতুন যা যা যোগ হয়েছে
26. কিছু ভাঙলে দ্রুত সমাধান

**পার্ট ৩: v3.0 (PDF v1.1)**

27. v2 থেকে v3 তে আপডেট
28. তিনটা ড্যাশবোর্ড
29. ব্যানার স্লাইডার ও নোটিশ
30. "অ্যাপ নিন" বাটন
31. Buy Now ও নতুন চেকআউট
32. কুপন
33. বিকাশ / নগদ / রকেট / ব্যাংক / কার্ড পেমেন্ট
34. SMS API (আসল OTP)
35. PDF v1.1 এর বাকি নতুন ফিচার
36. টেস্ট ও দ্রুত সমাধান

**পার্ট ৪: v3.1**

37. v3.0 থেকে v3.1 এ আপডেট
38. ভাষা: প্রথমে ইংরেজি
39. রেজিস্ট্রেশন: সবার আগে দেশ
40. OTP শুধু ফোনে
41. নতুন লোগো
42. প্রোডাক্ট: ছাড় % আর যত খুশি ছবি
43. পেমেন্ট গেটওয়ে: বিকাশ, নগদ, SSLCommerz, aamarPay, shurjoPay, সব ব্যাংক
44. SMS API: সব প্রোভাইডার
45. অ্যাপ ডাউনলোড: ল্যাপটপ, APK, Play Store
46. টেস্ট ও দ্রুত সমাধান (v3.1)

* * *

## ১. এক নজরে: সিস্টেম কী করে

বাংলাদেশের দোকানদারদের জন্য একটা পাইকারি প্ল্যাটফর্ম। দোকানদার নগদে কেনেন, ওয়ালেট বা অনলাইনে দেন, অথবা **ক্রেডিটে (বাকিতে)** কেনেন। বাকির টাকা দৈনিক কিস্তিতে শোধ হয়।

| কে | কী করতে পারে |
|---|---|
| **Super Admin** (`super_admin`) | সবকিছু: শপ, শপ ম্যানেজার, ক্যাটাগরি, প্রোডাক্ট, সব শপের স্টক/অর্ডার, দোকানদার approve/reject, ক্রেডিট লিমিট, ওয়ালেট অ্যাডজাস্ট, সেটিংস, রিপোর্ট, লগ |
| **Shop Manager** (`shop_manager`) | শুধু নিজের শপ: স্টক ইন/অ্যাডজাস্ট, অর্ডার কনফার্ম → প্রসেসিং → ডেলিভারড, ক্যাশ কিস্তি জমা, দোকানদার approve-এর সুপারিশ, নিজের শপের রিপোর্ট |
| **Shopkeeper** (`shopkeeper`, দোকানদার) | রেজিস্ট্রেশন + OTP, নিজের এলাকার শপের প্রোডাক্ট দেখা, কার্ট, চেকআউট (ওয়ালেট / অনলাইন / ক্রেডিট), ক্রেডিটে ছবি + সিগনেচার, ভাউচার PDF ডাউনলোড, কিস্তি দেখা ও পরিশোধ, ওয়ালেট টপআপ, প্রোফাইল |

**মূল ফিচার (PDF সেকশন অনুযায়ী):**
- **লোকেশন (5.3):** ৮ বিভাগ, ৬৪ জেলা, ৪৯৫ উপজেলা। দোকানদারের উপজেলা দেখে নিজে থেকে কাছের শপ ঠিক হয়। উপজেলায় শপ না থাকলে জেলার শপ।
- **লগইন (6.1):** মোবাইল + পাসওয়ার্ড। ৫ বার ভুল দিলে ১৫ মিনিট লক। অ্যাডমিন/ম্যানেজারের লগইন `/admin/login`, দোকানদারের `/login`।
- **OTP:** ৬ ডিজিট, ৫ মিনিট মেয়াদ, ৫ বার চেষ্টা, ৬০ সেকেন্ড পরে আবার পাঠানো যায়। ডাটাবেসে hash হয়ে থাকে।
- **প্রোডাক্ট ও স্টক (6.2):** ক্যাটাগরি, প্রোডাক্ট (ছবি নিজে থেকে ছোট হয়ে webp হয়), প্রতিটা শপের আলাদা স্টক, প্রতিটা পরিবর্তনের লগ।
- **অর্ডার (6.3):** pending → confirmed → processing → delivered, অথবা cancelled। ক্যানসেল করলে স্টক, ওয়ালেটের টাকা আর ক্রেডিট নিজে থেকে ফেরত যায়।
- **ওয়ালেট (6.4):** প্রতিটা লেনদেনের লেজার, অ্যাডমিন কারণসহ জমা/কর্তন করতে পারে।
- **ক্রেডিট ও কিস্তি (6.5):** ক্রেডিট লিমিট, দৈনিক কিস্তির হিসাব (শেষ কিস্তিতে বাকি অংশ), টাকা দিলে আগে পুরনো কিস্তি শোধ হয়, বকেয়া হলে overdue আর নির্দিষ্ট দিন পার হলে নতুন ক্রেডিট নিজে থেকে বন্ধ।
- **ভাউচার (6.6):** mPDF দিয়ে বাংলা A4 PDF: দোকানদারের ছবি, সিগনেচার, কথায় টাকা, স্ট্যাম্প ডিজাইন, QR কোড, SHA-256 হ্যাশ। পাবলিক যাচাই পেজ `/verify/ভাউচার-নম্বর`।
- **পেমেন্ট (6.7):** SSLCommerz। টাকা যোগ হয় শুধু IPN থেকে, একই IPN দুবার এলেও টাকা একবার যোগ হয়, টাকার অঙ্ক না মিললে failed।
- **SMS (6.8):** log / BulkSMSBD / Greenweb / SSL Wireless, কিউতে পাঠায়, সব SMS-এর লগ থাকে।
- **রিপোর্ট (6.10):** সেলস, দৈনিক কালেকশন, বকেয়া, ক্রেডিট এক্সপোজার, শপ পারফরম্যান্স, ওয়ালেট স্টেটমেন্ট। CSV/Excel এক্সপোর্ট।
- **সিকিউরিটি (8):** CSRF, Form Request ভ্যালিডেশন, NID এনক্রিপ্ট করা, ছবি/ভাউচার private ফোল্ডারে, আপলোডের টাইপ/সাইজ লিমিট, rate limit, Policy (অন্যের ডাটা দেখা যায় না), অডিট লগ।
- **শিডিউলার:** রাত ১২:০৫-এ overdue মার্ক, সকাল ৯টায় কিস্তির রিমাইন্ডার SMS, প্রতি মিনিটে SMS কিউ।

**টেকনোলজি:** Laravel 12, PHP 8.2 বা বেশি, MySQL/MariaDB, Blade + Tailwind CSS v4 (Vite), Alpine.js, signature_pad, mPDF 8, simple-qrcode, Intervention Image v3।

* * *

## ২. zip থেকে ইনস্টল (XAMPP, Windows)

zip-এ সব আছে: `vendor` (Composer প্যাকেজ) আর `public/build` (কম্পাইল করা CSS/JS)। তাই শুধু চালানোর জন্য `composer install` বা `npm install` লাগবে না। একটা `.env`-ও আগে থেকে XAMPP-এর জন্য সাজানো আছে।

### ২.১ যা লাগবে
- **XAMPP** (PHP 8.2 বা বেশি + MySQL)। Composer আর Node.js শুধু তখন লাগবে যখন নতুন প্যাকেজ যোগ করবেন বা CSS/JS বদলাবেন।

### ২.২ PHP extension চালু করা (একবারই)
1. XAMPP Control Panel → **Apache**-এর লাইনে **Config** → **PHP (php.ini)**।
2. `Ctrl+F` দিয়ে নিচের লাইনগুলো খুঁজুন। শুরুতে `;` থাকলে শুধু `;` মুছে দিন:
```ini
extension=gd
extension=zip
extension=fileinfo
extension=mbstring
extension=pdo_mysql
extension=pdo_sqlite
extension=sqlite3
```
3. সেভ করুন। XAMPP-এ Apache **Stop** করে আবার **Start** করুন। VS Code-এর টার্মিনাল বন্ধ করে নতুন টার্মিনাল খুলুন।
4. যাচাই: `php -m` চালিয়ে লিস্টে `gd`, `mbstring`, `pdo_mysql` আছে কিনা দেখুন।

### ২.৩ zip খোলা
1. `wholesale-club.zip`-এ রাইট-ক্লিক → **Extract All...** → যেকোনো জায়গা, যেমন `C:\Projects`। ভেতরে `wholesale-club` ফোল্ডার হবে।
   - ⚠️ পাথে বাংলা অক্ষর বা খুব লম্বা পাথ না রাখাই ভালো। `C:\Projects\wholesale-club` ঠিক আছে।
2. VS Code → **File → Open Folder...** → `wholesale-club` ফোল্ডার সিলেক্ট করুন।
3. **Terminal → New Terminal** (শর্টকাট `` Ctrl+` ``)। নিচের সব কমান্ড এই টার্মিনালে, প্রজেক্ট ফোল্ডারে চলবে।

### ২.৪ ডাটাবেস বানানো
1. XAMPP-এ **MySQL** Start করুন।
2. ব্রাউজারে `http://localhost/phpmyadmin` → বাম পাশে **New** → নাম `wholesale_club`, Collation `utf8mb4_unicode_ci` → **Create**।
3. `.env` ফাইলে এগুলো আগে থেকেই আছে (MySQL-এ পাসওয়ার্ড দিয়ে থাকলে `DB_PASSWORD=`-এর পরে লিখে দিন):
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wholesale_club
DB_USERNAME=root
DB_PASSWORD=
```

### ২.৫ কমান্ড চালানো (একটা একটা করে)
```powershell
php artisan key:generate
```
→ নিজের জন্য নতুন গোপন চাবি (`APP_KEY`) বানায়। লগইন সেশন আর NID এনক্রিপশনে লাগে। **ডাটাবেসে ডাটা ঢোকানোর আগে একবারই চালাবেন**, পরে চালালে আগের এনক্রিপ্ট করা NID পড়া যাবে না।

```powershell
php artisan migrate:fresh --seed
```
→ সব টেবিল বানায়, তারপর বিভাগ/জেলা/উপজেলা, সেটিংস আর প্রথম Super Admin ঢোকায়। (`fresh` মানে আগের সব টেবিল মুছে নতুন করে বানানো।)

```powershell
php artisan db:seed --class=DemoSeeder
```
→ (ঐচ্ছিক, শুধু টেস্টের জন্য) ডেমো শপ, ম্যানেজার, প্রোডাক্ট, দোকানদার, অর্ডার, কিস্তি আর ভাউচার। লাইভ সার্ভারে চালাবেন না।

```powershell
php artisan storage:link
```
→ `public/storage` লিংক বানায়, যাতে প্রোডাক্টের ছবি ব্রাউজারে দেখা যায়।

```powershell
php artisan serve
```
→ সাইট চালু। এই টার্মিনাল খোলা রাখুন। ব্রাউজারে যান: **http://127.0.0.1:8000**

**আরেকটা টার্মিনাল খুলুন** (টার্মিনাল প্যানেলের ডান পাশে **+**) আর চালিয়ে খোলা রাখুন:
```powershell
php artisan queue:work
```
→ SMS পাঠায়। **এটা না চালালে OTP আসবে না।** এখন `SMS_DRIVER=log`, তাই SMS আসলে `storage\logs\laravel.log` ফাইলে লেখা হয়। সেখান থেকে OTP দেখে নিন।

(ঐচ্ছিক) তৃতীয় টার্মিনালে `php artisan schedule:work` চালালে রাতের/সকালের কাজগুলো লোকালেও নিজে চলবে।

### ২.৬ সব ঠিক আছে কিনা যাচাই
```powershell
php artisan test
```
শেষে **`Tests: 16 passed`** দেখালে সব ঠিক।

* * *

## ৩. লগইন তথ্য

| কে | লগইন পেজ | মোবাইল | পাসওয়ার্ড |
|---|---|---|---|
| Super Admin | http://127.0.0.1:8000/admin/login | 01700000000 | admin12345 |
| সাভার শপ ম্যানেজার (ডেমো) | http://127.0.0.1:8000/admin/login | 01811111111 | manager123 |
| ধামরাই শপ ম্যানেজার (ডেমো) | http://127.0.0.1:8000/admin/login | 01822222222 | manager123 |
| দোকানদার, অনুমোদিত (ডেমো, সাভার) | http://127.0.0.1:8000/login | 01911111111 | shop12345 |
| দোকানদার, অনুমোদিত (ডেমো, ধামরাই) | http://127.0.0.1:8000/login | 01922222222 | shop12345 |
| দোকানদার, অনুমোদনের অপেক্ষায় (ডেমো) | http://127.0.0.1:8000/login | 01933333333 | shop12345 |

Super Admin-এর মোবাইল/পাসওয়ার্ড `.env`-এর `ADMIN_PHONE` আর `ADMIN_PASSWORD` থেকে আসে (সিডার চালানোর সময়)। লাইভে যাওয়ার আগে অবশ্যই বদলাবেন। ডেমো অ্যাকাউন্টগুলো শুধু `DemoSeeder` চালালে তৈরি হয়।

* * *

## ৪. প্রতিদিনের কমান্ড (কোনটা কখন, কেন)

| কমান্ড | কখন চালাবেন | কী করে |
|---|---|---|
| `php artisan serve` | কাজ শুরু করার সময় | লোকাল সার্ভার চালু করে (http://127.0.0.1:8000) |
| `php artisan queue:work` | সাথে আরেক টার্মিনালে | কিউতে জমা SMS পাঠায় |
| `php artisan schedule:work` | (ঐচ্ছিক) | রাত ১২:০৫ আর সকাল ৯টার কাজ লোকালে চালায় |
| `npm run dev` | CSS/JS বা Blade-এ Tailwind ক্লাস বদলানোর সময় | পরিবর্তন সাথে সাথে ব্রাউজারে দেখায় |
| `npm run build` | CSS/JS বদলানো শেষে | `public/build`-এ ফাইনাল CSS/JS বানায় |
| `php artisan optimize:clear` | `.env` বা কনফিগ বদলানোর পর কিছু না বদলালে | সব ক্যাশ মুছে দেয় |
| `php artisan migrate` | নতুন মাইগ্রেশন ফাইল যোগ করলে | শুধু নতুন টেবিল/কলাম যোগ করে, পুরনো ডাটা থাকে |
| `php artisan migrate:fresh --seed` | ডাটাবেস একদম শুরু থেকে বানাতে চাইলে | ⚠️ সব ডাটা মুছে নতুন করে বানায় |
| `php artisan db:seed --class=DemoSeeder` | ডেমো ডাটা লাগলে | ডেমো শপ/ইউজার/অর্ডার |
| `php artisan test` | কোড বদলানোর পর | ১৬টা অটোমেটেড টেস্ট চালায় |
| `php artisan route:list --except-vendor` | কোন URL কোন কন্ট্রোলারে যায় দেখতে | সব রুটের তালিকা |
| `php artisan installments:mark-overdue` | হাতে overdue চেক করতে | মেয়াদ পার হওয়া কিস্তি overdue করে, দরকারে ক্রেডিট ব্লক |
| `php artisan installments:send-reminders` | হাতে রিমাইন্ডার পাঠাতে | আজকের কিস্তির SMS কিউতে দেয় |
| `composer dump-autoload` | নতুন ক্লাস যোগ/মুছলে "Class not found" এলে | ক্লাসের লিস্ট আপডেট করে |

**CSS/JS বদলাতে চাইলে প্রথমবার:** `npm install` (zip-এ `node_modules` নেই, এটা একবার চালালে ডাউনলোড হবে), তারপর `npm run dev` বা `npm run build`। `npm` চালালে "running scripts is disabled" এরর এলে একবার: `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`।

**নতুন Composer প্যাকেজ যোগ করতে চাইলে:** `composer require প্যাকেজ-নাম`। `composer.json`-এ `"platform": {"php": "8.2.12"}` দেওয়া আছে, তাই Composer এমন ভার্সন বাছবে যেটা XAMPP-এর PHP 8.2-এ চলে।

* * *

## ৫. প্রজেক্ট কীভাবে বানানো হয়েছিল (ব্যবহৃত সব কমান্ড)

শূন্য থেকে আবার বানাতে চাইলে বা বুঝতে চাইলে কোন কমান্ডে কী হয়েছিল:

```powershell
composer create-project laravel/laravel wholesale-club
```
→ নতুন Laravel 12 প্রজেক্ট (ফোল্ডার কাঠামো, `artisan`, `vendor`)।

```powershell
composer require mpdf/mpdf simplesoftwareio/simple-qrcode intervention/image-laravel:^1.5
```
→ `mpdf/mpdf`: বাংলা ভাউচার PDF। `simplesoftwareio/simple-qrcode`: ভাউচারের QR কোড। `intervention/image-laravel`: প্রোডাক্টের ছবি ছোট করে webp করা।

```powershell
npm install
npm install --save-dev alpinejs signature_pad
```
→ Tailwind v4 + Vite (Laravel-এর সাথে আসে), Alpine.js (ড্রপডাউন, কার্ট, চেকআউটের ছোট ছোট ইন্টার‍্যাকশন), signature_pad (চেকআউটে সিগনেচার আঁকা)।

```powershell
curl.exe -L -o database\data\divisions.json https://raw.githubusercontent.com/nuhil/bangladesh-geocode/master/divisions/divisions.json
curl.exe -L -o database\data\districts.json https://raw.githubusercontent.com/nuhil/bangladesh-geocode/master/districts/districts.json
curl.exe -L -o database\data\upazilas.json https://raw.githubusercontent.com/nuhil/bangladesh-geocode/master/upazilas/upazilas.json
```
→ বাংলাদেশের বিভাগ/জেলা/উপজেলার তালিকা (বাংলা + ইংরেজি)। zip-এ আগে থেকেই আছে।

ভাউচারের বাংলা ফন্ট `resources/fonts/HindSiliguri-Regular.ttf` আর `HindSiliguri-Bold.ttf` (Google Fonts থেকে)। এগুলোও zip-এ আছে।

তারপর মাইগ্রেশন, মডেল, সার্ভিস, কন্ট্রোলার, ভিউ লেখা হয়েছে (নিচের ফাইল তালিকা দেখুন), আর শেষে:
```powershell
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
php artisan test
```

* * *

## ৬. ফোল্ডার ম্যাপ: কোন ফোল্ডারে কী

```
wholesale-club/
├── app/                         ← সব PHP লজিক
│   ├── Console/Commands/        ← artisan কমান্ড (overdue মার্ক, রিমাইন্ডার)
│   ├── Exceptions/              ← BusinessException: ব্যবসার নিয়ম ভাঙলে বাংলা এরর মেসেজ
│   ├── Http/
│   │   ├── Controllers/Admin/       ← অ্যাডমিন + শপ ম্যানেজার প্যানেলের পেজ
│   │   ├── Controllers/Auth/        ← লগইন, রেজিস্ট্রেশন, OTP, পাসওয়ার্ড রিসেট
│   │   ├── Controllers/Shopkeeper/  ← দোকানদারের পেজ (ক্যাটালগ, কার্ট, চেকআউট...)
│   │   ├── Controllers/Payment/     ← SSLCommerz-এর success/fail/cancel/IPN
│   │   ├── Middleware/              ← RoleMiddleware: কে কোন পেজে ঢুকতে পারবে
│   │   └── Requests/                ← ফর্ম ভ্যালিডেশন (কোন ঘর বাধ্যতামূলক, কোন ফরম্যাট)
│   ├── Jobs/                    ← SendSmsJob (কিউতে SMS)
│   ├── Models/                  ← প্রতিটা টেবিলের মডেল আর সম্পর্ক
│   ├── Policies/                ← কে কোন রেকর্ড দেখতে/বদলাতে পারবে
│   ├── Providers/               ← অ্যাপ চালু হওয়ার সময়ের সেটআপ
│   ├── Services/                ← ব্যবসার মূল লজিক (অর্ডার, ক্রেডিট, কিস্তি, পেমেন্ট, ভাউচার, SMS...)
│   └── Support/                 ← ছোট হেল্পার (টাকার হিসাব, বাংলা সংখ্যা, private ছবি)
├── bootstrap/app.php            ← মিডলওয়্যার আর এরর হ্যান্ডলিং রেজিস্টার
├── config/                      ← কনফিগারেশন (app, auth, database, services...)
├── database/
│   ├── data/                    ← বিভাগ/জেলা/উপজেলার JSON
│   ├── migrations/              ← টেবিলের কাঠামো
│   └── seeders/                 ← শুরুর ডাটা (লোকেশন, সেটিংস, অ্যাডমিন, ডেমো)
├── lang/bn/status.php           ← স্ট্যাটাসের বাংলা নাম (pending → অপেক্ষমাণ ইত্যাদি)
├── public/                      ← ওয়েব থেকে যা সরাসরি দেখা যায় (index.php, build, storage লিংক)
├── resources/
│   ├── css/app.css              ← Tailwind আর বাটন/কার্ড/টেবিলের ডিজাইন
│   ├── js/app.js                ← Alpine.js, ক্যামেরা, সিগনেচার, কার্ট
│   ├── fonts/                   ← ভাউচারের বাংলা ফন্ট
│   └── views/                   ← সব পেজের HTML (Blade)
│       ├── layouts/             ← পেজের কাঠামো (মেনু, হেডার): admin, shop, guest
│       ├── components/          ← ছোট অংশ: টাকা দেখানো, স্ট্যাটাস ব্যাজ
│       ├── admin/               ← অ্যাডমিন/ম্যানেজার প্যানেলের পেজ
│       ├── auth/                ← লগইন, রেজিস্ট্রেশন, OTP, পাসওয়ার্ড
│       ├── shopkeeper/          ← দোকানদারের পেজ
│       ├── voucher/             ← ভাউচার PDF আর যাচাই পেজ
│       ├── payment/             ← পেমেন্টের পরের মেসেজ পেজ
│       └── welcome.blade.php    ← হোমপেজ
├── routes/
│   ├── web.php                  ← সব URL
│   └── console.php              ← কোন কাজ কখন নিজে চলবে (শিডিউল)
├── storage/
│   ├── app/private/             ← দোকানদারের ছবি, NID, সিগনেচার, ভাউচার PDF (বাইরে থেকে দেখা যায় না)
│   ├── app/public/              ← প্রোডাক্টের ছবি
│   └── logs/laravel.log         ← এরর আর (লোকালে) SMS-এর লেখা
├── tests/Feature/               ← অটোমেটেড টেস্ট
├── vendor/                      ← Composer প্যাকেজ (হাত দেবেন না)
├── .env                         ← আপনার কম্পিউটারের সেটিংস (ডাটাবেস, SMS, SSLCommerz)
├── composer.json                ← PHP প্যাকেজের তালিকা
├── package.json                 ← JS প্যাকেজের তালিকা
└── vite.config.js               ← CSS/JS বিল্ডের সেটিং
```

* * *
## ৭. ফাইল-বাই-ফাইল তালিকা: প্রতিটা ফাইল কী করে

প্রজেক্টের নিজের প্রতিটা ফাইল, ফোল্ডার অনুযায়ী সাজানো। প্রতিটা কোড ফাইলের ভেতরেও উপরে বাংলা কমেন্টে বিস্তারিত লেখা আছে।

### রুট ফোল্ডার

| ফাইল | কী করে |
|---|---|
| `.env.example` | .env-এর নমুনা (XAMPP MySQL সাজানো)। |
| `artisan` | `php artisan ...` কমান্ডের ফাইল। |
| `composer.json` | PHP প্যাকেজের তালিকা; XAMPP-এর জন্য platform php 8.2.12। |
| `composer.lock` | প্যাকেজের ঠিক কোন ভার্সন ইনস্টল হবে। |
| `package.json` | JS প্যাকেজ (Tailwind, Vite, Alpine.js, signature_pad)। |
| `phpunit.xml` | টেস্টের সেটিং (মেমরি SQLite ডাটাবেস)। |
| `vite.config.js` | CSS/JS বিল্ডের কনফিগ (Tailwind v4 + Laravel Vite)। `npm run build` এই ফাইল দেখে কাজ করে। |

### `app/Console/Commands/`

| ফাইল | কী করে |
|---|---|
| `MarkOverdueInstallments.php` | রাত ১২:০৫: তারিখ পার হওয়া কিস্তি overdue করে, বেশি দিন বকেয়া হলে ক্রেডিট ব্লক করে, SMS পাঠায়। |
| `SendInstallmentReminders.php` | সকাল ৯টা: যাদের আজ কিস্তি আছে তাদের পেমেন্ট লিংকসহ SMS। |

### `app/Exceptions/`

| ফাইল | কী করে |
|---|---|
| `BusinessException.php` | বিজনেস রুল ভাঙলে (যেমন ব্যালেন্স কম) এই এক্সেপশন দেওয়া হয়। এর বাংলা মেসেজ সরাসরি ইউজার দেখে। |

### `app/Http/Controllers/`

| ফাইল | কী করে |
|---|---|
| `Controller.php` | সব কন্ট্রোলারের বেস। এতে `authorize()` (পলিসি চেক) যোগ করা হয়েছে। |
| `LocationController.php` | বিভাগ → জেলা → উপজেলা → শপ ড্রপডাউনের AJAX (JSON)। |
| `VoucherVerifyController.php` | পাবলিক `/verify/{voucher_no}` পেজ: ভাউচার আসল কিনা দেখায়। |

### `app/Http/Controllers/Admin/`

| ফাইল | কী করে |
|---|---|
| `ActivityLogController.php` | অ্যাক্টিভিটি লগ আর SMS লগ। |
| `AdminController.php` | সব অ্যাডমিন কন্ট্রোলারের প্যারেন্ট। শপ ম্যানেজারের ডাটা তার শপে সীমিত রাখার হেল্পার এখানে। |
| `CategoryController.php` | ক্যাটাগরি যোগ/এডিট/ডিলিট। |
| `DashboardController.php` | ড্যাশবোর্ডের সংখ্যাগুলো (আজকের অর্ডার, কালেকশন, বকেয়া ইত্যাদি)। |
| `InstallmentController.php` | আজকের/বকেয়া কিস্তির তালিকা, প্ল্যান, শপে ক্যাশ নিলে ম্যানুয়াল এন্ট্রি। |
| `ManagerController.php` | শপ ম্যানেজার যোগ/এডিট/ডিলিট (শুধু super admin)। |
| `OrderController.php` | অর্ডারের তালিকা, বিস্তারিত, স্ট্যাটাস বদল, ক্যানসেল, ইনভয়েস প্রিন্ট। |
| `PaymentController.php` | পেমেন্ট আর ওয়ালেট লেনদেনের তালিকা, অ্যাডমিনের ম্যানুয়াল ওয়ালেট জমা/কর্তন। |
| `PrivateFileController.php` | দোকানদারের ছবি, NID, সিগনেচার অনুমতি চেক করে তবেই দেখায়। |
| `ProductController.php` | প্রোডাক্ট যোগ/এডিট/ডিলিট। ছবি ছোট করে webp-তে সেভ করে। |
| `ReportController.php` | সব রিপোর্ট দেখানো আর CSV (Excel) এক্সপোর্ট। |
| `SettingController.php` | সেটিংস পেজ (সার্ভিস চার্জ, কিস্তির সীমা, শর্তাবলী ইত্যাদি)। |
| `ShopController.php` | শপ যোগ/এডিট/ডিলিট (শুধু super admin)। |
| `ShopkeeperController.php` | দোকানদারের তালিকা, ডকুমেন্ট দেখে approve/reject, ক্রেডিট লিমিট, ব্লক/আনব্লক, শপ বদল। |
| `StockController.php` | শপের স্টক দেখা, স্টক ইন, অ্যাডজাস্ট, স্টকের লগ। |
| `VoucherController.php` | ভাউচারের তালিকা, ডাউনলোড, ভুল হলে নতুন ভার্সন। |

### `app/Http/Controllers/Auth/`

| ফাইল | কী করে |
|---|---|
| `AdminLoginController.php` | `/admin/login`: অ্যাডমিন ও শপ ম্যানেজারের লগইন/লগআউট। ৫ বার ভুল হলে ১৫ মিনিট লক। |
| `PasswordResetController.php` | `/forgot-password`: OTP দিয়ে পাসওয়ার্ড রিসেট। |
| `RegisterController.php` | `/register`: দোকানদার রেজিস্ট্রেশন, তারপর OTP যাচাই আর OTP আবার পাঠানো। |
| `ShopkeeperLoginController.php` | `/login`: দোকানদারের লগইন/লগআউট। মোবাইল যাচাই না হলে OTP পেজে পাঠায়। ৫ বার ভুলে ১৫ মিনিট লক। |

### `app/Http/Controllers/Payment/`

| ফাইল | কী করে |
|---|---|
| `SslCommerzController.php` | SSLCommerz-এর IPN আর success/fail/cancel রিডাইরেক্ট। |

### `app/Http/Controllers/Shopkeeper/`

| ফাইল | কী করে |
|---|---|
| `CartController.php` | কার্টে যোগ, পরিমাণ বদল, মুছে ফেলা। |
| `CatalogController.php` | প্রোডাক্ট ক্যাটালগ: শুধু নিজের শপে স্টক থাকা প্রোডাক্ট, সার্চ আর ক্যাটাগরি ফিল্টারসহ। |
| `CheckoutController.php` | চেকআউট: ওয়ালেট / অনলাইন / ক্রেডিট। ক্রেডিটে ছবি, সিগনেচার আর সম্মতি নেয়, তারপর OrderService দিয়ে অর্ডার করে। |
| `DashboardController.php` | দোকানদারের ড্যাশবোর্ড: ওয়ালেট, ক্রেডিট, আজকের কিস্তি, সাম্প্রতিক অর্ডার। |
| `HomeController.php` | পাবলিক হোমপেজ (`/`)। |
| `InstallmentController.php` | কিস্তি প্ল্যান, কিস্তির সূচি, অনলাইনে কিস্তি পরিশোধ। `/pay` লিংক (রিমাইন্ডার SMS-এ যায়) এখানে। |
| `OrderController.php` | নিজের অর্ডারের তালিকা, বিস্তারিত, ইনভয়েস, pending অর্ডার ক্যানসেল, অনলাইন পেমেন্ট আবার চেষ্টা। |
| `ProfileController.php` | প্রোফাইল দেখা আর পাসওয়ার্ড বদল। |
| `VoucherController.php` | দোকানদার নিজের ভাউচার PDF ডাউনলোড করে। |
| `WalletController.php` | ওয়ালেট ব্যালেন্স, স্টেটমেন্ট (তারিখ ফিল্টারসহ), অনলাইনে টপআপ। |

### `app/Http/Middleware/`

| ফাইল | কী করে |
|---|---|
| `RoleMiddleware.php` | রুটে `role:super_admin,shop_manager` বা `role:shopkeeper` লিখলে এটা রোল চেক করে। |

### `app/Http/Requests/Admin/`

| ফাইল | কী করে |
|---|---|
| `CategoryRequest.php` | ক্যাটাগরি ফর্মের ভ্যালিডেশন। |
| `ManagerRequest.php` | শপ ম্যানেজার ফর্মের ভ্যালিডেশন। |
| `ManualPaymentRequest.php` | ম্যানুয়াল ক্যাশ কালেকশন ফর্মের ভ্যালিডেশন। |
| `ProductRequest.php` | প্রোডাক্ট ফর্মের ভ্যালিডেশন (ছবি ≤ ৩ MB)। |
| `SettingRequest.php` | সেটিংস ফর্মের ভ্যালিডেশন। |
| `ShopRequest.php` | শপ ফর্মের ভ্যালিডেশন। |
| `WalletAdjustRequest.php` | ওয়ালেট জমা/কর্তন ফর্মের ভ্যালিডেশন। |

### `app/Http/Requests/Shopkeeper/`

| ফাইল | কী করে |
|---|---|
| `CheckoutRequest.php` | চেকআউট ফর্মের ভ্যালিডেশন (ক্রেডিটে ছবি + সিগনেচার + সম্মতি বাধ্যতামূলক)। |
| `RegisterRequest.php` | দোকানদার রেজিস্ট্রেশন ফর্মের ভ্যালিডেশন (মোবাইল, NID, ছবি ইত্যাদি)। |

### `app/Jobs/`

| ফাইল | কী করে |
|---|---|
| `SendSmsJob.php` | কিউ থেকে একটা একটা করে SMS পাঠায়, ব্যর্থ হলে ৩ বার চেষ্টা করে। |

### `app/Models/`

| ফাইল | কী করে |
|---|---|
| `ActivityLog.php` | অ্যাডমিন অ্যাকশনের অডিট লগ। |
| `CartItem.php` | দোকানদারের কার্টের আইটেম। |
| `Category.php` | প্রোডাক্টের ক্যাটাগরি। |
| `Country.php` | দেশ (এখন শুধু বাংলাদেশ, Phase 2-এর জন্য রাখা)। |
| `CreditAccount.php` | দোকানদারের ক্রেডিট অ্যাকাউন্ট; `available()` = লিমিট − ব্যবহৃত। |
| `CreditTransaction.php` | ক্রেডিটের প্রতিটা পরিবর্তন (লেজার)। |
| `District.php` | জেলা। |
| `Division.php` | বিভাগ। |
| `Installment.php` | একটা কিস্তি (তারিখ, টাকা, স্ট্যাটাস); `due()` ওই কিস্তির বাকি অংশ দেয়। |
| `InstallmentPlan.php` | একটা ক্রেডিট অর্ডারের কিস্তি প্ল্যান; `remaining()` বাকি টাকা দেয়। |
| `Order.php` | অর্ডার। `TRANSITIONS` ঠিক করে কোন স্ট্যাটাস থেকে কোনটায় যাওয়া যাবে। |
| `OrderItem.php` | অর্ডারের প্রতিটা লাইন (প্রোডাক্টের নাম ও দাম সেই সময়ের মতো সেভ থাকে)। |
| `OtpCode.php` | OTP কোড (হ্যাশ করা অবস্থায়)। |
| `Payment.php` | অনলাইন বা ক্যাশ পেমেন্ট। |
| `Product.php` | প্রোডাক্ট; `imageUrl()` ছবির লিংক দেয়। |
| `Setting.php` | সেটিংস (key/value)। `DEFAULTS`-এ সব সেটিংয়ের ডিফল্ট মান আছে। |
| `Shop.php` | শপ (প্রতি উপজেলায় ১-২টা)। |
| `ShopStock.php` | কোন শপে কোন প্রোডাক্ট কয়টা আছে। |
| `ShopkeeperProfile.php` | দোকানদারের প্রোফাইল। NID নম্বর এনক্রিপ্ট হয়ে সেভ হয়; `maskedNid()` শুধু শেষ ৪ ডিজিট দেখায়। |
| `SmsLog.php` | পাঠানো প্রতিটা SMS-এর রেকর্ড। |
| `StockMovement.php` | স্টক ইন/আউট/অ্যাডজাস্টের লগ। |
| `Upazila.php` | উপজেলা। |
| `User.php` | সব ইউজার (অ্যাডমিন, শপ ম্যানেজার, দোকানদার)। `isSuperAdmin()`, `isShopManager()`, `isShopkeeper()` দিয়ে রোল চেক হয়। |
| `Voucher.php` | ক্রেডিট ভাউচার (PDF-এর পাথ, হ্যাশ, ভার্সন)। |
| `WalletTransaction.php` | ওয়ালেটের প্রতিটা জমা/খরচ (লেজার)। |

### `app/Policies/`

| ফাইল | কী করে |
|---|---|
| `InstallmentPlanPolicy.php` | কে কোন কিস্তি প্ল্যান দেখতে আর ক্যাশ কালেকশন করতে পারবে। |
| `OrderPolicy.php` | কে কোন অর্ডার দেখতে/ম্যানেজ করতে পারবে। |
| `UserPolicy.php` | শপ ম্যানেজার শুধু নিজের শপের দোকানদার দেখতে পারবে। |
| `VoucherPolicy.php` | কে কোন ভাউচার ডাউনলোড করতে পারবে। |

### `app/Providers/`

| ফাইল | কী করে |
|---|---|
| `AppServiceProvider.php` | অ্যাপ চালু হওয়ার সময়ের সেটআপ (Laravel-এর ডিফল্ট)। |

### `app/Services/`

| ফাইল | কী করে |
|---|---|
| `ActivityLogService.php` | কে কখন কী বদলাল তার অডিট লগ লেখে। |
| `CartService.php` | কার্টের সব কাজ। শুধু নিজের শপে স্টক থাকা প্রোডাক্ট যোগ হয়, আর স্টকের বেশি নেওয়া যায় না। |
| `CreditService.php` | ক্রেডিট লিমিট সেট, অর্ডারের আগে চেক, রিজার্ভ, রিলিজ, ব্লক/আনব্লক। |
| `InstallmentService.php` | কিস্তির ইঞ্জিন: কয়টা কিস্তি হবে তার হিসাব, প্ল্যান বানানো, পেমেন্ট পুরনো কিস্তি থেকে বসানো, overdue মার্ক। |
| `OrderService.php` | অর্ডার প্লেস, স্ট্যাটাস বদল, আর ক্যানসেলে স্টক/টাকা/ক্রেডিট সব ফেরত। |
| `OtpService.php` | মোবাইল OTP: ৬ ডিজিটের কোড পাঠানো ও যাচাই। মেয়াদ ৫ মিনিট, সর্বোচ্চ ৫ বার ভুল, ১ মিনিটের আগে আবার পাঠানো যায় না। |
| `PaymentService.php` | SSLCommerz পেমেন্ট শুরু, IPN যাচাই, আর শপে ক্যাশ নিলে ম্যানুয়াল এন্ট্রি। টাকা যোগ হয় শুধু IPN যাচাইয়ের পরে। |
| `ReportService.php` | PDF-এর ৬.১০ অংশের সব রিপোর্টের ডাটা (সেলস, কালেকশন, বকেয়া, ক্রেডিট এক্সপোজার, শপ পারফরম্যান্স, ওয়ালেট স্টেটমেন্ট)। |
| `ShopLocator.php` | দোকানদারের উপজেলা অনুযায়ী শপ খোঁজে। উপজেলায় শপ না থাকলে একই জেলার শপ দেখায়। |
| `SmsService.php` | সব SMS এখান দিয়ে যায়। আগে কিউতে রাখে, তারপর `.env`-এর `SMS_DRIVER` অনুযায়ী প্রোভাইডার দিয়ে পাঠায়। |
| `StockService.php` | স্টক ইন, অ্যাডজাস্ট, অর্ডারে রিজার্ভ, ক্যানসেলে ফেরত। |
| `VoucherService.php` | mPDF দিয়ে বাংলা ক্রেডিট ভাউচারের PDF বানায় (QR কোড আর SHA-256 হ্যাশসহ)। |
| `WalletService.php` | ওয়ালেটে জমা/খরচ। ব্যালেন্স কখনো নেগেটিভ হতে দেয় না, প্রতিটা লেনদেন লেজারে লেখে। |

### `app/Services/Sms/`

| ফাইল | কী করে |
|---|---|
| `BulkSmsBdDriver.php` | BulkSMSBD প্রোভাইডার। |
| `GreenwebDriver.php` | Greenweb প্রোভাইডার। |
| `LogDriver.php` | ডেভেলপমেন্টে আসল SMS না পাঠিয়ে `storage/logs/laravel.log`-এ লেখে। OTP এখানেই দেখবেন। |
| `SmsDriver.php` | সব SMS প্রোভাইডারের কমন ইন্টারফেস। |
| `SslWirelessDriver.php` | SSL Wireless প্রোভাইডার। |

### `app/Support/`

| ফাইল | কী করে |
|---|---|
| `BanglaNumber.php` | ইংরেজি সংখ্যাকে বাংলা অঙ্কে আর "কথায় টাকা"-তে রূপান্তর (ভাউচারে লাগে)। |
| `Money.php` | টাকার নিরাপদ হিসাব। সব হিসাব পয়সায় (integer) হয়, তাই দশমিকের ভুল হয় না। |
| `PrivateImage.php` | ছবি (আপলোড বা ক্যামেরা/সিগনেচারের base64) `storage/app/private`-এ র‍্যান্ডম নামে সেভ করে। পাবলিক ফোল্ডারে কখনো না। |

### `bootstrap/`

| ফাইল | কী করে |
|---|---|
| `app.php` | অ্যাপ চালু হওয়ার সময়ের সেটিং: `role` মিডলওয়্যারের নাম রেজিস্টার, SSLCommerz-এর রুটগুলো CSRF থেকে বাদ, লগইন না থাকলে কোন পেজে পাঠাবে, আর বিজনেস রুল ভাঙলে বাংলা এরর মেসেজ দেখানো। |
| `providers.php` | কোন Service Provider লোড হবে তার তালিকা। |

### `config/`

| ফাইল | কী করে |
|---|---|
| `app.php` | অ্যাপের নাম, টাইমজোন (Asia/Dhaka), ভাষা (bn)। |
| `auth.php` | লগইনের কনফিগ। একটাই `web` guard রাখা হয়েছে, কারণ এখন সবাই `users` টেবিলে। |
| `cache.php` | ক্যাশ (database-এ)। |
| `database.php` | ডাটাবেস কানেকশন (মান আসে .env থেকে)। |
| `filesystems.php` | ফাইল কোথায় সেভ হবে: local (private), public। |
| `logging.php` | লগ ফাইল (storage/logs/laravel.log)। |
| `mail.php` | মেইল সেটিং (এই প্রজেক্টে ব্যবহার হয় না)। |
| `queue.php` | কিউ (database কিউ)। |
| `session.php` | লগইন সেশন (database-এ)। |
| `wholesale.php` | এই প্রজেক্টের নিজস্ব কনফিগ: SSLCommerz আর SMS-এর সেটিং। আসল মান `.env` থেকে আসে, তাই কোডে কোনো পাসওয়ার্ড লেখা থাকে না। কোডের যেকোনো জায়গা থেকে `config('wholesale.sms.driver')` এভাবে পড়া হয়। |

### `database/data/`

| ফাইল | কী করে |
|---|---|
| `districts.json` | ৬৪ জেলার তালিকা। |
| `divisions.json` | ৮ বিভাগের তালিকা (LocationSeeder পড়ে)। |
| `upazilas.json` | ৪৯৫ উপজেলার তালিকা। |

### `database/factories/`

| ফাইল | কী করে |
|---|---|
| `UserFactory.php` | টেস্টে নকল ইউজার বানানোর ফ্যাক্টরি (Laravel ডিফল্ট)। |

### `database/migrations/`

| ফাইল | কী করে |
|---|---|
| `0001_00_00_000000_create_location_tables.php` | দেশ, বিভাগ, জেলা, উপজেলার টেবিল। সবার আগে চলে, কারণ বাকি টেবিলগুলো এদের সাথে যুক্ত। |
| `0001_01_01_000000_create_users_table.php` | users টেবিল (role, mobile, status, wallet_balance), sessions আর password_reset_tokens। |
| `0001_01_01_000001_create_cache_table.php` | cache টেবিল (Laravel ডিফল্ট)। |
| `0001_01_01_000002_create_jobs_table.php` | jobs/failed_jobs টেবিল: SMS কিউ এখানে জমা থাকে। |
| `2026_12_10_000001_create_shops_and_profiles_tables.php` | শপ (এলাকাভিত্তিক দোকান) আর দোকানদারের প্রোফাইল (NID, ছবি, ভেরিফিকেশন)। |
| `2026_12_10_000002_create_catalog_tables.php` | ক্যাটাগরি, প্রোডাক্ট, শপের স্টক, স্টকের লগ। |
| `2026_12_10_000003_create_order_tables.php` | কার্ট, অর্ডার, অর্ডারের আইটেম। |
| `2026_12_10_000004_create_finance_tables.php` | টাকার সব টেবিল: ওয়ালেট আর ক্রেডিট লেজার, কিস্তি প্ল্যান, কিস্তি, পেমেন্ট, ভাউচার। |
| `2026_12_10_000005_create_system_tables.php` | SMS লগ, সেটিংস, অ্যাক্টিভিটি লগ, OTP কোড। |

### `database/seeders/`

| ফাইল | কী করে |
|---|---|
| `AdminSeeder.php` | প্রথম super admin (মোবাইল আর পাসওয়ার্ড `.env` থেকে)। |
| `DatabaseSeeder.php` | `php artisan db:seed` চালালে কোন কোন সিডার চলবে তা ঠিক করে। |
| `DemoSeeder.php` | ডেমো ডাটা: ২টা শপ, ২ জন ম্যানেজার, ৫টা প্রোডাক্ট, ৩ জন দোকানদার, অর্ডার আর কিস্তি। |
| `LocationSeeder.php` | ৮ বিভাগ, ৬৪ জেলা, ৪৯৫ উপজেলা (বাংলা + ইংরেজি নাম)। |
| `SettingSeeder.php` | সব সেটিংয়ের ডিফল্ট মান। |

### `lang/bn/`

| ফাইল | কী করে |
|---|---|
| `status.php` | স্ট্যাটাসের বাংলা নাম (যেমন pending → অপেক্ষমাণ)। |

### `public/`

| ফাইল | কী করে |
|---|---|
| `.htaccess` | Apache-এ সুন্দর URL-এর নিয়ম। |
| `index.php` | সব রিকোয়েস্ট এখান দিয়ে ঢোকে (হাত দেবেন না)। |

### `resources/css/`

| ফাইল | কী করে |
|---|---|
| `app.css` | Tailwind CSS আর বারবার ব্যবহৃত ক্লাস (`btn`, `btn-primary`, `input`, `card`, `tbl`)। এখানে বদলালে সব পেজে বদলে যায় (তারপর `npm run build`)। |

### `resources/fonts/`

| ফাইল | কী করে |
|---|---|
| `HindSiliguri-Bold.ttf` | ভাউচার PDF-এর বাংলা ফন্ট (বোল্ড)। |
| `HindSiliguri-Regular.ttf` | ভাউচার PDF-এর বাংলা ফন্ট (সাধারণ)। |

### `resources/js/`

| ফাইল | কী করে |
|---|---|
| `app.js` | Alpine.js কম্পোনেন্ট: লোকেশন ড্রপডাউন, ক্যামেরায় ছবি তোলা, স্ক্রিনে সিগনেচার (signature_pad), চেকআউটের কিস্তি প্রিভিউ। |
| `bootstrap.js` | axios সেটআপ (Laravel ডিফল্ট)। |

### `resources/views/`

| ফাইল | কী করে |
|---|---|
| `welcome.blade.php` | পাবলিক হোমপেজ (`/`)। ক্যাটাগরি আর প্রোডাক্ট ডাটাবেস থেকে আসে। |

### `resources/views/admin/`

| ফাইল | কী করে |
|---|---|
| `dashboard.blade.php` | প্যানেলের ড্যাশবোর্ড। |

### `resources/views/admin/auth/`

| ফাইল | কী করে |
|---|---|
| `login.blade.php` | `/admin/login` পেজ। |

### `resources/views/admin/categories/`

| ফাইল | কী করে |
|---|---|
| `form.blade.php` | ক্যাটাগরি যোগ/এডিট ফর্ম। |
| `index.blade.php` | ক্যাটাগরির তালিকা। |

### `resources/views/admin/installments/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | আজকের/বকেয়া কিস্তির তালিকা। |
| `plans.blade.php` | সব কিস্তি প্ল্যান। |
| `show.blade.php` | একটা প্ল্যানের কিস্তির সূচি আর ক্যাশ কালেকশন ফর্ম। |

### `resources/views/admin/logs/`

| ফাইল | কী করে |
|---|---|
| `activity.blade.php` | অ্যাক্টিভিটি লগ। |
| `sms.blade.php` | SMS লগ। |

### `resources/views/admin/managers/`

| ফাইল | কী করে |
|---|---|
| `form.blade.php` | শপ ম্যানেজার যোগ/এডিট ফর্ম। |
| `index.blade.php` | শপ ম্যানেজারের তালিকা। |

### `resources/views/admin/orders/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | অর্ডারের তালিকা। |
| `invoice.blade.php` | প্রিন্টযোগ্য ইনভয়েস (দোকানদারও এটাই দেখে)। |
| `show.blade.php` | অর্ডারের বিস্তারিত, স্ট্যাটাস বদল, ক্যানসেল। |

### `resources/views/admin/payments/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | পেমেন্টের তালিকা। |
| `wallet.blade.php` | ওয়ালেট লেনদেনের তালিকা। |

### `resources/views/admin/products/`

| ফাইল | কী করে |
|---|---|
| `form.blade.php` | প্রোডাক্ট যোগ/এডিট ফর্ম। |
| `index.blade.php` | প্রোডাক্টের তালিকা। |

### `resources/views/admin/reports/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | রিপোর্টের তালিকা। |
| `show.blade.php` | যেকোনো রিপোর্টের টেবিল, ফিল্টার আর CSV বাটন। |

### `resources/views/admin/settings/`

| ফাইল | কী করে |
|---|---|
| `edit.blade.php` | সেটিংস পেজ। |

### `resources/views/admin/shopkeepers/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | দোকানদারের তালিকা (ফিল্টারসহ)। |
| `show.blade.php` | একজন দোকানদারের সব তথ্য, ডকুমেন্ট, approve/reject, ক্রেডিট লিমিট, ওয়ালেট অ্যাডজাস্ট। |

### `resources/views/admin/shops/`

| ফাইল | কী করে |
|---|---|
| `form.blade.php` | শপ যোগ/এডিট ফর্ম। |
| `index.blade.php` | শপের তালিকা। |

### `resources/views/admin/stocks/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | শপের স্টক, স্টক ইন আর অ্যাডজাস্ট ফর্ম। |
| `movements.blade.php` | স্টকের লগ। |

### `resources/views/admin/vouchers/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | ভাউচারের তালিকা। |

### `resources/views/auth/`

| ফাইল | কী করে |
|---|---|
| `forgot-password.blade.php` | পাসওয়ার্ড ভুলে গেলে মোবাইল নম্বর দেওয়ার পেজ। |
| `login.blade.php` | দোকানদারের লগইন পেজ। |
| `register.blade.php` | দোকানদার রেজিস্ট্রেশন ফর্ম (বিভাগ → জেলা → উপজেলা → শপ, NID, ছবি)। |
| `reset-password.blade.php` | OTP + নতুন পাসওয়ার্ড দেওয়ার পেজ। |
| `verify-otp.blade.php` | OTP যাচাইয়ের পেজ। |

### `resources/views/components/`

| ফাইল | কী করে |
|---|---|
| `money.blade.php` | টাকা দেখানো: `<x-money :amount="$order->total" />` → ৳ 5,000.00। |
| `status.blade.php` | স্ট্যাটাস ব্যাজ: `<x-status :value="$order->status" />` লিখলে রঙিন বাংলা ব্যাজ দেখায়। |

### `resources/views/layouts/`

| ফাইল | কী করে |
|---|---|
| `admin.blade.php` | অ্যাডমিন/শপ ম্যানেজার প্যানেলের লেআউট: বাম পাশে সাইডবার মেনু, উপরে টাইটেল বার। মেনু যোগ করতে `$menu` অ্যারেতে লাইন যোগ করুন। |
| `guest.blade.php` | লগইন/রেজিস্ট্রেশন/OTP পেজের লেআউট। |
| `shop.blade.php` | দোকানদারের স্টোরফ্রন্টের লেআউট: উপরে মেনু, ওয়ালেট ব্যালেন্স আর কার্ট; মোবাইলে নিচে মেনু বার। |

### `resources/views/payment/`

| ফাইল | কী করে |
|---|---|
| `result.blade.php` | পেমেন্ট শেষে SSLCommerz থেকে ফিরে এলে মেসেজ পেজ। |

### `resources/views/shopkeeper/`

| ফাইল | কী করে |
|---|---|
| `cart.blade.php` | কার্ট। |
| `catalog.blade.php` | প্রোডাক্ট ক্যাটালগ। |
| `checkout.blade.php` | চেকআউট: পেমেন্ট মেথড, দৈনিক কিস্তি, ক্যামেরায় ছবি, সিগনেচার, শর্তাবলী। |
| `dashboard.blade.php` | দোকানদারের ড্যাশবোর্ড। |
| `profile.blade.php` | প্রোফাইল আর পাসওয়ার্ড বদল। |
| `wallet.blade.php` | ওয়ালেট আর টপআপ। |

### `resources/views/shopkeeper/installments/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | সব কিস্তি প্ল্যান। |
| `show.blade.php` | কিস্তির সূচি আর অনলাইনে পরিশোধ। |

### `resources/views/shopkeeper/orders/`

| ফাইল | কী করে |
|---|---|
| `index.blade.php` | দোকানদারের অর্ডার তালিকা। |
| `show.blade.php` | অর্ডারের বিস্তারিত, ভাউচার ডাউনলোড, ক্যানসেল। |

### `resources/views/voucher/`

| ফাইল | কী করে |
|---|---|
| `pdf.blade.php` | ক্রেডিট ভাউচারের PDF ডিজাইন (mPDF এটা থেকে PDF বানায়)। |
| `verify.blade.php` | পাবলিক ভাউচার ভেরিফাই পেজ। |

### `routes/`

| ফাইল | কী করে |
|---|---|
| `console.php` | শিডিউল: রাত ১২:০৫-এ overdue মার্ক, সকাল ৯টায় রিমাইন্ডার SMS, প্রতি মিনিটে কিউ চালানো। |
| `web.php` | সব URL: পাবলিক পেজ, দোকানদারের লগইন/রেজিস্ট্রেশন, দোকানদারের স্টোরফ্রন্ট, আর `/admin/*` প্যানেল। |

### `tests/`

| ফাইল | কী করে |
|---|---|
| `TestCase.php` | সব টেস্টের বেস ক্লাস। |

### `tests/Feature/`

| ফাইল | কী করে |
|---|---|
| `CreditFlowTest.php` | টাকা, ক্রেডিট, কিস্তি, ক্যানসেল, IPN আর overdue-এর টেস্ট। |
| `StorefrontTest.php` | দোকানদারের রেজিস্ট্রেশন, OTP, লগইন, পাসওয়ার্ড রিসেট, কার্ট, ওয়ালেট আর ক্রেডিট চেকআউট, আর অন্যের ডাটা দেখতে না পারার টেস্ট। |

* * *

## ৮. সব URL (পেজ) আর কে ঢুকতে পারে

রুট আসে `routes/web.php` থেকে। "কে" কলাম: **অ্যাডমিন** = শুধু Super Admin, **অ্যাডমিন + ম্যানেজার** = দুজনেই (ম্যানেজার শুধু নিজের শপের ডাটা দেখেন), **দোকানদার** = লগইন করা দোকানদার, **অতিথি** = লগইন ছাড়া, **সবাই** = যে কেউ।

| মেথড | URL | কন্ট্রোলার@মেথড | কে |
|---|---|---|---|
| GET | `/` | `Shopkeeper/HomeController` | সবাই |
| GET | `/admin` | `Admin/DashboardController@index` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/activity-logs` | `Admin/ActivityLogController@index` | অ্যাডমিন |
| GET | `/admin/categories` | `Admin/CategoryController@index` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/categories` | `Admin/CategoryController@store` | অ্যাডমিন |
| GET | `/admin/categories/create` | `Admin/CategoryController@create` | অ্যাডমিন |
| PUT/PATCH | `/admin/categories/{category}` | `Admin/CategoryController@update` | অ্যাডমিন |
| DELETE | `/admin/categories/{category}` | `Admin/CategoryController@destroy` | অ্যাডমিন |
| GET | `/admin/categories/{category}/edit` | `Admin/CategoryController@edit` | অ্যাডমিন |
| GET | `/admin/files/{type}/{id}` | `Admin/PrivateFileController@show` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/installments` | `Admin/InstallmentController@index` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/login` | `Auth/AdminLoginController@show` | অতিথি |
| POST | `/admin/login` | `Auth/AdminLoginController@login` | অতিথি |
| POST | `/admin/logout` | `Auth/AdminLoginController@logout` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/managers` | `Admin/ManagerController@index` | অ্যাডমিন |
| POST | `/admin/managers` | `Admin/ManagerController@store` | অ্যাডমিন |
| GET | `/admin/managers/create` | `Admin/ManagerController@create` | অ্যাডমিন |
| PUT/PATCH | `/admin/managers/{manager}` | `Admin/ManagerController@update` | অ্যাডমিন |
| DELETE | `/admin/managers/{manager}` | `Admin/ManagerController@destroy` | অ্যাডমিন |
| GET | `/admin/managers/{manager}/edit` | `Admin/ManagerController@edit` | অ্যাডমিন |
| GET | `/admin/orders` | `Admin/OrderController@index` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/orders/{order}` | `Admin/OrderController@show` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/orders/{order}/cancel` | `Admin/OrderController@cancel` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/orders/{order}/invoice` | `Admin/OrderController@invoice` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/orders/{order}/status` | `Admin/OrderController@updateStatus` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/payments` | `Admin/PaymentController@index` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/plans` | `Admin/InstallmentController@plans` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/plans/{plan}` | `Admin/InstallmentController@show` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/plans/{plan}/manual-payment` | `Admin/InstallmentController@manualPayment` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/products` | `Admin/ProductController@index` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/products` | `Admin/ProductController@store` | অ্যাডমিন |
| GET | `/admin/products/create` | `Admin/ProductController@create` | অ্যাডমিন |
| PUT/PATCH | `/admin/products/{product}` | `Admin/ProductController@update` | অ্যাডমিন |
| DELETE | `/admin/products/{product}` | `Admin/ProductController@destroy` | অ্যাডমিন |
| GET | `/admin/products/{product}/edit` | `Admin/ProductController@edit` | অ্যাডমিন |
| GET | `/admin/reports` | `Admin/ReportController@index` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/reports/{report}` | `Admin/ReportController@show` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/settings` | `Admin/SettingController@edit` | অ্যাডমিন |
| PUT | `/admin/settings` | `Admin/SettingController@update` | অ্যাডমিন |
| GET | `/admin/shopkeepers` | `Admin/ShopkeeperController@index` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/shopkeepers/{user}` | `Admin/ShopkeeperController@show` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/shopkeepers/{user}/account-status` | `Admin/ShopkeeperController@toggleAccountStatus` | অ্যাডমিন |
| POST | `/admin/shopkeepers/{user}/approve` | `Admin/ShopkeeperController@approve` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/shopkeepers/{user}/assign-shop` | `Admin/ShopkeeperController@assignShop` | অ্যাডমিন |
| POST | `/admin/shopkeepers/{user}/credit-limit` | `Admin/ShopkeeperController@updateCreditLimit` | অ্যাডমিন |
| POST | `/admin/shopkeepers/{user}/credit-status` | `Admin/ShopkeeperController@toggleCreditStatus` | অ্যাডমিন |
| POST | `/admin/shopkeepers/{user}/recommend` | `Admin/ShopkeeperController@recommend` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/shopkeepers/{user}/reject` | `Admin/ShopkeeperController@reject` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/shopkeepers/{user}/wallet-adjust` | `Admin/PaymentController@walletAdjust` | অ্যাডমিন |
| GET | `/admin/shops` | `Admin/ShopController@index` | অ্যাডমিন |
| POST | `/admin/shops` | `Admin/ShopController@store` | অ্যাডমিন |
| GET | `/admin/shops/create` | `Admin/ShopController@create` | অ্যাডমিন |
| PUT/PATCH | `/admin/shops/{shop}` | `Admin/ShopController@update` | অ্যাডমিন |
| DELETE | `/admin/shops/{shop}` | `Admin/ShopController@destroy` | অ্যাডমিন |
| GET | `/admin/shops/{shop}/edit` | `Admin/ShopController@edit` | অ্যাডমিন |
| GET | `/admin/sms-logs` | `Admin/ActivityLogController@sms` | অ্যাডমিন |
| GET | `/admin/stocks` | `Admin/StockController@index` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/stocks/adjust` | `Admin/StockController@adjust` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/stocks/in` | `Admin/StockController@stockIn` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/stocks/movements` | `Admin/StockController@movements` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/vouchers` | `Admin/VoucherController@index` | অ্যাডমিন + ম্যানেজার |
| GET | `/admin/vouchers/{voucher}/download` | `Admin/VoucherController@download` | অ্যাডমিন + ম্যানেজার |
| POST | `/admin/vouchers/{voucher}/regenerate` | `Admin/VoucherController@regenerate` | অ্যাডমিন |
| GET | `/admin/wallet-transactions` | `Admin/PaymentController@walletTransactions` | অ্যাডমিন + ম্যানেজার |
| GET | `/cart` | `Shopkeeper/CartController@index` | দোকানদার |
| POST | `/cart` | `Shopkeeper/CartController@add` | দোকানদার |
| PATCH | `/cart/{product}` | `Shopkeeper/CartController@update` | দোকানদার |
| DELETE | `/cart/{product}` | `Shopkeeper/CartController@remove` | দোকানদার |
| GET | `/checkout` | `Shopkeeper/CheckoutController@show` | দোকানদার |
| POST | `/checkout` | `Shopkeeper/CheckoutController@place` | দোকানদার |
| GET | `/dashboard` | `Shopkeeper/DashboardController` | দোকানদার |
| GET | `/forgot-password` | `Auth/PasswordResetController@requestForm` | অতিথি |
| POST | `/forgot-password` | `Auth/PasswordResetController@sendOtp` | অতিথি |
| GET | `/installments` | `Shopkeeper/InstallmentController@index` | দোকানদার |
| GET | `/installments/{plan}` | `Shopkeeper/InstallmentController@show` | দোকানদার |
| POST | `/installments/{plan}/pay` | `Shopkeeper/InstallmentController@pay` | দোকানদার |
| GET | `/locations/districts/{division}` | `LocationController@districts` | সবাই |
| GET | `/locations/shops/{upazila}` | `LocationController@shops` | সবাই |
| GET | `/locations/upazilas/{district}` | `LocationController@upazilas` | সবাই |
| GET | `/login` | `Auth/ShopkeeperLoginController@show` | অতিথি |
| POST | `/login` | `Auth/ShopkeeperLoginController@login` | অতিথি |
| POST | `/logout` | `Auth/ShopkeeperLoginController@logout` | দোকানদার |
| GET | `/orders` | `Shopkeeper/OrderController@index` | দোকানদার |
| GET | `/orders/{order}` | `Shopkeeper/OrderController@show` | দোকানদার |
| POST | `/orders/{order}/cancel` | `Shopkeeper/OrderController@cancel` | দোকানদার |
| GET | `/orders/{order}/invoice` | `Shopkeeper/OrderController@invoice` | দোকানদার |
| POST | `/orders/{order}/pay` | `Shopkeeper/OrderController@pay` | দোকানদার |
| GET | `/pay` | `Shopkeeper/InstallmentController@payLink` | দোকানদার |
| GET/POST | `/payment/cancel` | `Payment/SslCommerzController@cancel` | সবাই |
| GET/POST | `/payment/fail` | `Payment/SslCommerzController@fail` | সবাই |
| POST | `/payment/ipn` | `Payment/SslCommerzController@ipn` | সবাই |
| GET/POST | `/payment/success` | `Payment/SslCommerzController@success` | সবাই |
| GET | `/products` | `Shopkeeper/CatalogController@index` | দোকানদার |
| GET | `/profile` | `Shopkeeper/ProfileController@show` | দোকানদার |
| PUT | `/profile/password` | `Shopkeeper/ProfileController@password` | দোকানদার |
| GET | `/register` | `Auth/RegisterController@show` | অতিথি |
| POST | `/register` | `Auth/RegisterController@store` | অতিথি |
| GET | `/reset-password` | `Auth/PasswordResetController@resetForm` | অতিথি |
| POST | `/reset-password` | `Auth/PasswordResetController@reset` | অতিথি |
| GET | `/verify-otp` | `Auth/RegisterController@otpForm` | অতিথি |
| POST | `/verify-otp` | `Auth/RegisterController@verifyOtp` | অতিথি |
| POST | `/verify-otp/resend` | `Auth/RegisterController@resendOtp` | অতিথি |
| GET | `/verify/{voucherNo}` | `VoucherVerifyController@show` | সবাই |
| GET | `/vouchers/{voucher}/download` | `Shopkeeper/VoucherController@download` | দোকানদার |
| GET | `/wallet` | `Shopkeeper/WalletController@index` | দোকানদার |
| POST | `/wallet/topup` | `Shopkeeper/WalletController@topup` | দোকানদার |

* * *

## ৯. ডাটাবেস টেবিল

মাইগ্রেশন ফাইল `database/migrations/`-এ। সব টাকার কলাম `DECIMAL(14,2)`। মূল টেবিলগুলোতে (users, shops, categories/products, orders, location) `country_id` আছে (বাংলাদেশ = 1), যাতে Phase 2-এ অন্য দেশ যোগ করা যায়।

| টেবিল | কী রাখে | মাইগ্রেশন ফাইল |
|---|---|---|
| `countries`, `divisions`, `districts`, `upazilas` | দেশ, বিভাগ, জেলা, উপজেলা | `0001_00_00_000000_create_location_tables.php` |
| `users` | সব ইউজার: অ্যাডমিন, ম্যানেজার, দোকানদার (`role`), মোবাইল, স্ট্যাটাস, `wallet_balance` | `0001_01_01_000000_create_users_table.php` |
| `sessions`, `password_reset_tokens` | লগইন সেশন | একই ফাইল |
| `cache`, `cache_locks` | ক্যাশ (সেটিংস ইত্যাদি) | `0001_01_01_000001_create_cache_table.php` |
| `jobs`, `job_batches`, `failed_jobs` | SMS কিউ | `0001_01_01_000002_create_jobs_table.php` |
| `shops` | শপ (উপজেলা, ম্যানেজার, ফোন, ডিফল্ট শপ কিনা) | `2026_12_10_000001_create_shops_and_profiles_tables.php` |
| `shopkeeper_profiles` | দোকানদারের ব্যবসার নাম, ঠিকানা, উপজেলা, শপ, NID (এনক্রিপ্টেড), ছবি, ভেরিফিকেশন | একই ফাইল |
| `categories`, `products` | ক্যাটাগরি, প্রোডাক্ট (দাম, SKU, ছবি) | `2026_12_10_000002_create_catalog_tables.php` |
| `shop_stocks` | কোন শপে কোন প্রোডাক্ট কয়টা | একই ফাইল |
| `stock_movements` | প্রতিটা স্টক পরিবর্তনের লগ (কে, কখন, কেন, পরে কত) | একই ফাইল |
| `cart_items` | দোকানদারের কার্ট | `2026_12_10_000003_create_order_tables.php` |
| `orders`, `order_items` | অর্ডার (স্ট্যাটাস, পেমেন্ট টাইপ, ছবি, সিগনেচার, ঠিকানার কপি) আর আইটেম (দাম/নামের কপি) | একই ফাইল |
| `wallet_transactions` | ওয়ালেট লেজার (প্রতিটা জমা/কর্তন, পরে ব্যালেন্স কত) | `2026_12_10_000004_create_finance_tables.php` |
| `credit_accounts` | প্রতিটা দোকানদারের ক্রেডিট লিমিট, ব্যবহৃত, স্ট্যাটাস | একই ফাইল |
| `credit_transactions` | ক্রেডিটের লেজার (রিজার্ভ, ফেরত, পরিশোধ) | একই ফাইল |
| `installment_plans`, `installments` | কিস্তি প্ল্যান আর প্রতিদিনের কিস্তি | একই ফাইল |
| `payments` | সব পেমেন্ট (অনলাইন + ক্যাশ), tran_id, স্ট্যাটাস | একই ফাইল |
| `vouchers` | ভাউচার নম্বর, ভার্সন, PDF পাথ, হ্যাশ | একই ফাইল |
| `sms_logs` | পাঠানো সব SMS | `2026_12_10_000005_create_system_tables.php` |
| `settings` | সেটিংস পেজের মান | একই ফাইল |
| `activity_logs` | অডিট লগ (কে কী করল) | একই ফাইল |
| `otp_codes` | OTP (hash করা) | একই ফাইল |


* * *

## ১০. মূল কাজগুলো কীভাবে চলে (রেজিস্ট্রেশন থেকে কিস্তি পর্যন্ত)

প্রতিটা ধাপের পাশে কোন ফাইলে লজিক আছে তা লেখা। টাকা-পয়সার সব কাজ `app/Services/`-এ, `DB::transaction` আর `lockForUpdate` দিয়ে, যাতে একসাথে দুটো রিকোয়েস্ট এলেও হিসাব না ভাঙে। টাকার যোগ-বিয়োগ পয়সায় (integer) হয় `app/Support/Money.php` দিয়ে, যাতে দশমিকের ভুল না হয়।

**১. রেজিস্ট্রেশন** (`Auth/RegisterController.php`, `Requests/Shopkeeper/RegisterRequest.php`, `views/auth/register.blade.php`)
- দোকানদার বিভাগ → জেলা → উপজেলা বাছেন। ড্রপডাউনগুলো `LocationController` থেকে JSON নিয়ে আসে।
- উপজেলা বাছলে `ShopLocator` সেই উপজেলার শপ দেয়, না থাকলে জেলার শপ। অন্য এলাকার শপ বাছলে ফর্ম বাতিল হয়।
- ছবি আর NID ছবি `storage/app/private`-এ যায় (`Support/PrivateImage.php`)। NID নম্বর এনক্রিপ্ট হয়ে ডাটাবেসে থাকে।
- ইউজার `status = pending`, প্রোফাইল `verification_status = pending`। মোবাইলে OTP যায়।

**২. OTP যাচাই** (`Services/OtpService.php`, `views/auth/verify-otp.blade.php`)
- ৬ ডিজিট, hash করে রাখা, ৫ মিনিট মেয়াদ, ৫ বার ভুল দিলে বাতিল, ৬০ সেকেন্ড পরে আবার পাঠানো যায়।
- ঠিক হলে `phone_verified_at` সেট হয় আর দোকানদার লগইন অবস্থায় ড্যাশবোর্ডে যান ("যাচাইয়ের অপেক্ষায়")।

**৩. অনুমোদন** (`Admin/ShopkeeperController.php`, `views/admin/shopkeepers/show.blade.php`)
- শপ ম্যানেজার সুপারিশ করতে পারেন, approve/reject করেন অ্যাডমিন (বা নিজের শপের হলে ম্যানেজারও)।
- approve হলে ইউজার `active`, আর অ্যাডমিন ক্রেডিট লিমিট দেন (`CreditService::setLimit`)।
- অনুমোদনের আগে ক্রেডিট বন্ধ। সেটিং `allow_wallet_before_approval = 1` থাকলে ওয়ালেট/অনলাইনে কেনা যায়।

**৪. ক্যাটালগ ও কার্ট** (`Shopkeeper/CatalogController.php`, `CartController.php`, `Services/CartService.php`)
- দোকানদার শুধু নিজের শপের, স্টকে থাকা প্রোডাক্ট দেখেন। স্টকের বেশি কার্টে নেওয়া যায় না।

**৫. চেকআউট** (`Shopkeeper/CheckoutController.php`, `Requests/Shopkeeper/CheckoutRequest.php`, `Services/OrderService.php`, `views/shopkeeper/checkout.blade.php`, `resources/js/app.js`)
- **ওয়ালেট:** ব্যালেন্স কম হলে বাধা। যথেষ্ট হলে টাকা কাটে, অর্ডার `paid`।
- **অনলাইন (gateway):** অর্ডার `unpaid` থাকে, SSLCommerz-এ যায়। টাকা যোগ হয় IPN এলে।
- **ক্রেডিট:** ক্যামেরায় ছবি (না চললে ফাইল আপলোড), সিগনেচার, শর্তে সম্মতি, দৈনিক কিস্তির অঙ্ক বাধ্যতামূলক। লিমিটের বেশি হলে বাধা।
- অর্ডার হওয়ার সময় স্টক রিজার্ভ হয় (`StockService`)। ক্রেডিট হলে ক্রেডিট রিজার্ভ (`CreditService::reserve`) আর কিস্তি প্ল্যান তৈরি (`InstallmentService::createPlan`)।
- কোনো ধাপ ব্যর্থ হলে পুরোটা বাতিল, আর তোলা ছবিও মুছে যায়।
- ক্রেডিট অর্ডারের পরে ভাউচার PDF তৈরি হয় (`VoucherService`) আর SMS যায়।

**৬. কিস্তির হিসাব** (`Services/InstallmentService.php`)
- মোট পরিশোধ = অর্ডার টোটাল + সার্ভিস চার্জ (সেটিংস থেকে % বা নির্দিষ্ট টাকা)।
- কিস্তির সংখ্যা = মোট ÷ দৈনিক (উপরের দিকে রাউন্ড), শেষ কিস্তিতে যা বাকি থাকে। যেমন ৫,০০০ ÷ ২০০ = ২৫ কিস্তি।
- তারিখ শুরু হয় সেটিং অনুযায়ী: `after_delivery` (ডেলিভারির পরের দিন) বা `on_confirm`।

**৭. অর্ডারের স্ট্যাটাস** (`Admin/OrderController.php`, `OrderService::changeStatus`)
- pending → confirmed → processing → delivered। অনলাইন অর্ডার টাকা না আসা পর্যন্ত কনফার্ম হয় না।
- ক্যানসেল: pending বা confirmed অবস্থায় (দোকানদার নিজে শুধু pending)। ক্যানসেলে স্টক ফেরত, ওয়ালেটের টাকা ফেরত, ক্রেডিট ছেড়ে দেওয়া, কিস্তি প্ল্যান বাতিল।

**৮. কিস্তি পরিশোধ** (`InstallmentService::applyPayment`, `Services/PaymentService.php`)
- ক্যাশ: ম্যানেজার প্ল্যান পেজে টাকা জমা দেন। অনলাইন: দোকানদার কিস্তি পেজ বা `/pay` লিংক থেকে।
- টাকা আগে সবচেয়ে পুরনো বাকি কিস্তিতে বসে। ৬০০ দিলে (দৈনিক ২০০) ৩টা কিস্তি paid, ক্রেডিটের ব্যবহৃত অংশ ৫,০০০ থেকে ৪,৪০০।
- সব শোধ হলে প্ল্যান `completed`।

**৯. বকেয়া ও ক্রেডিট ব্লক** (`Console/Commands/MarkOverdueInstallments.php`, `CreditService::refreshOverdueBlock`)
- প্রতি রাত ১২:০৫-এ: মেয়াদ পার হওয়া কিস্তি `overdue`। সবচেয়ে পুরনো বকেয়া সেটিং `overdue_block_days`-এর (ডিফল্ট ৩) বেশি দিনের হলে নতুন ক্রেডিট নিজে থেকে বন্ধ, আর SMS যায়।
- বকেয়া শোধ হলে নিজে থেকে আবার চালু হয় (অ্যাডমিন হাতে ব্লক করলে শুধু অ্যাডমিন খুলতে পারেন)।

**১০. অনলাইন পেমেন্ট** (`Payment/SslCommerzController.php`, `PaymentService.php`)
- টাকা যোগ হয় শুধু IPN থেকে, SSLCommerz-এর validation API দিয়ে যাচাই করে। একই ট্রানজ্যাকশন দুবার এলেও একবারই যোগ হয়। টাকার অঙ্ক না মিললে `failed`।
- success/fail/cancel পেজ শুধু মেসেজ দেখায় (`views/payment/result.blade.php`)।

**১১. ভাউচার** (`Services/VoucherService.php`, `views/voucher/pdf.blade.php`, `VoucherVerifyController.php`)
- mPDF দিয়ে A4 PDF, Hind Siliguri ফন্টে। ছবি, সিগনেচার, কথায় টাকা (`Support/BanglaNumber.php`), QR, SHA-256 হ্যাশ।
- PDF `storage/app/private/vouchers`-এ থাকে। নতুন করে বানালে নতুন ভার্সন হয়, পুরনোটা মোছে না।
- QR স্ক্যান করলে `/verify/ভাউচার-নম্বর` পেজে আসল কিনা দেখা যায়।

**১২. SMS** (`Services/SmsService.php`, `Services/Sms/`, `Jobs/SendSmsJob.php`)
- সব SMS কিউতে যায়, `queue:work` পাঠায়। প্রতিটা SMS `sms_logs` টেবিলে থাকে।
- প্রোভাইডার `.env`-এর `SMS_DRIVER` দিয়ে: `log` (লোকালে ফাইলে লেখে), `bulksmsbd`, `greenweb`, `sslwireless`।

* * *

## ১১. "এটা বদলাতে চাই, কোথায় যাব?"

| বদলাতে চান | কোথায় |
|---|---|
| কোম্পানির নাম (সব পেজের টাইটেল, হেডার, ভাউচার) | প্যানেলের **সেটিংস** পেজ → কোম্পানির নাম। কোডে ডিফল্ট: `app/Models/Setting.php` → `DEFAULTS['company_name']` |
| কোম্পানির ফোন, ঠিকানা, প্রতিনিধির নাম (ভাউচারে) | প্যানেলের **সেটিংস** পেজ |
| `.env`-এর অ্যাপের নাম | `.env` → `APP_NAME` (তারপর `php artisan optimize:clear`) |
| ব্রাউজার ট্যাবের টাইটেল | প্রতিটা পেজের উপরে `@section('title', '...')`; শেষের অংশ লেআউটে: `resources/views/layouts/admin.blade.php`, `shop.blade.php`, `guest.blade.php` (`<title>` লাইন) |
| হোমপেজের লেখা, ব্যানার, ডিজাইন | `resources/views/welcome.blade.php` |
| অ্যাডমিন প্যানেলের সাইডবার মেনু | `resources/views/layouts/admin.blade.php` (`$menu`) |
| দোকানদারের উপরের/নিচের মেনু | `resources/views/layouts/shop.blade.php` (`$menu`) |
| লগইন/রেজিস্ট্রেশন পেজের কাঠামো | `resources/views/layouts/guest.blade.php` |
| রং (সবুজ থিম) | Blade ফাইলে `emerald-600` জাতীয় Tailwind ক্লাস; বাটন/কার্ড/ইনপুটের রং একসাথে `resources/css/app.css`-এ। বদলানোর পর `npm run build` |
| ফন্ট (ওয়েবসাইটে) | লেআউটের `<head>`-এর Google Fonts লিংক আর `resources/css/app.css` → `--font-sans` |
| ফন্ট (ভাউচার PDF) | `resources/fonts/` আর `app/Services/VoucherService.php` (mPDF ফন্ট সেটিং) |
| বাটন/ইনপুট/কার্ড/টেবিলের ডিজাইন সব জায়গায় একসাথে | `resources/css/app.css` (`.btn`, `.input`, `.card`, `.tbl`) → `npm run build` |
| স্ট্যাটাসের বাংলা নাম | `lang/bn/status.php` |
| স্ট্যাটাস ব্যাজের রং | `resources/views/components/status.blade.php` |
| টাকা কীভাবে দেখাবে (৳ চিহ্ন, কমা) | `resources/views/components/money.blade.php` আর `app/Support/Money.php` |
| সার্ভিস চার্জ, কিস্তির সর্বনিম্ন/সর্বোচ্চ, প্রিসেট, বকেয়ার দিন, কিস্তি কবে শুরু, ট্রেড লাইসেন্স বাধ্যতামূলক কিনা, অনুমোদনের আগে কেনা, ভাউচারের শর্তাবলী | প্যানেলের **সেটিংস** পেজ (কোড বদলাতে হবে না)। নতুন সেটিং যোগ করতে: `app/Models/Setting.php` (`DEFAULTS`), `Requests/Admin/SettingRequest.php`, `views/admin/settings/edit.blade.php` |
| কিস্তির হিসাব / পেমেন্ট কীভাবে বসবে | `app/Services/InstallmentService.php` |
| ক্রেডিট লিমিট/ব্লকের নিয়ম | `app/Services/CreditService.php` |
| অর্ডার প্লেস ও ক্যানসেলের নিয়ম | `app/Services/OrderService.php`, `app/Models/Order.php` (`isCancellable`) |
| চেকআউটের নিয়ম | `app/Http/Controllers/Shopkeeper/CheckoutController.php` + `app/Http/Requests/Shopkeeper/CheckoutRequest.php` |
| রেজিস্ট্রেশন ফর্মের ঘর | `resources/views/auth/register.blade.php` + `app/Http/Requests/Shopkeeper/RegisterRequest.php` + `app/Http/Controllers/Auth/RegisterController.php` (+ দরকারে মাইগ্রেশনে নতুন কলাম) |
| OTP-এর মেয়াদ/চেষ্টার সংখ্যা | `app/Services/OtpService.php` (উপরের `const`) |
| লগইন লক (কতবার, কত মিনিট) | `app/Http/Controllers/Auth/AdminLoginController.php` ও `ShopkeeperLoginController.php` |
| ভাউচারের ডিজাইন | `resources/views/voucher/pdf.blade.php` |
| ইনভয়েসের ডিজাইন | `resources/views/admin/orders/invoice.blade.php` |
| SMS-এর লেখা | যে Service-এ `$this->sms->send(...)` আছে (OrderService, InstallmentService, OtpService, PaymentService ...) |
| SMS প্রোভাইডার | `.env` → `SMS_DRIVER`, `SMS_API_KEY`, `SMS_SENDER_ID`; কোড `app/Services/Sms/` |
| SSLCommerz | `.env` → `SSLC_STORE_ID`, `SSLC_STORE_PASSWORD`, `SSLC_SANDBOX`; কোড `app/Services/PaymentService.php` |
| প্রথম অ্যাডমিনের মোবাইল/পাসওয়ার্ড | `.env` → `ADMIN_PHONE`, `ADMIN_PASSWORD` (সিডার চালানোর আগে) |
| ডেমো ডাটা | `database/seeders/DemoSeeder.php` |
| কে কোন পেজে ঢুকবে | `routes/web.php` (`role:` মিডলওয়্যার) ও `app/Policies/` |
| রাতের/সকালের কাজের সময় | `routes/console.php` |
| টাইমজোন | `.env` → `APP_TIMEZONE` (ডিফল্ট Asia/Dhaka) |
| রিপোর্টের কলাম/নতুন রিপোর্ট | `app/Services/ReportService.php` + `Admin/ReportController.php` |
| প্রোডাক্টের ছবির সাইজ/কোয়ালিটি | `app/Http/Controllers/Admin/ProductController.php` → `storeImage()` |
| আপলোডের সর্বোচ্চ সাইজ/টাইপ | সংশ্লিষ্ট `app/Http/Requests/...Request.php`-এ `max:` আর `mimes:` |

**মনে রাখবেন:**
- Blade বা PHP ফাইল বদলালে শুধু ব্রাউজার রিফ্রেশ করলেই হবে।
- `.css`/`.js` বা নতুন Tailwind ক্লাস যোগ করলে `npm run build` (বা কাজের সময় `npm run dev` চালু রাখুন)।
- `.env` বা `config/` বদলালে `php artisan optimize:clear`।
- কোড বদলানোর পর `php artisan test` চালিয়ে দেখুন কিছু ভাঙল কিনা।

* * *

## ১২. নতুন পেজ বা ফিচার যোগ করার নিয়ম

উদাহরণ: অ্যাডমিন প্যানেলে "নোটিশ" পেজ যোগ করা।

1. **টেবিল:** `php artisan make:migration create_notices_table` → `database/migrations/`-এ নতুন ফাইল, ভেতরে কলাম লিখুন → `php artisan migrate`।
2. **মডেল:** `php artisan make:model Notice` → `app/Models/Notice.php`, ভেতরে `$fillable`।
3. **কন্ট্রোলার:** `php artisan make:controller Admin/NoticeController --resource` → `app/Http/Controllers/Admin/NoticeController.php`।
4. **ভ্যালিডেশন:** `php artisan make:request Admin/NoticeRequest`।
5. **রুট:** `routes/web.php`-এ অ্যাডমিন গ্রুপের ভেতরে `Route::resource('notices', NoticeController::class);`। শুধু Super Admin-এর জন্য হলে `role:super_admin` গ্রুপে রাখুন।
6. **ভিউ:** `resources/views/admin/notices/index.blade.php` ইত্যাদি, উপরে `@extends('layouts.admin')`।
7. **মেনু:** `resources/views/layouts/admin.blade.php`-এর `$menu`-তে নতুন লাইন।
8. টাকা/স্টক/ক্রেডিটের লজিক হলে কন্ট্রোলারে না লিখে `app/Services/`-এ লিখুন, `DB::transaction` দিয়ে।
9. ব্যবসার নিয়ম ভাঙলে `throw new BusinessException('বাংলা মেসেজ')`। এটা নিজে থেকে আগের পেজে ফিরিয়ে লাল মেসেজ দেখায়।

* * *

## ১৩. এরর এলে কী করবেন

| এরর / সমস্যা | কারণ ও সমাধান |
|---|---|
| `could not find driver` | php.ini-তে `extension=pdo_mysql` চালু নেই (২.২) |
| `SQLSTATE[HY000] [2002]` বা `Connection refused` | XAMPP-এ MySQL চালু নেই, Start করুন |
| `SQLSTATE[HY000] [1049] Unknown database` | phpMyAdmin-এ `wholesale_club` ডাটাবেস বানানো হয়নি (২.৪) |
| `SQLSTATE[HY000] [1045] Access denied` | `.env`-এর `DB_USERNAME`/`DB_PASSWORD` ভুল |
| `Composer detected issues in your platform` | PHP 8.2-এর কম ভার্সন। `php -v` দেখুন, XAMPP আপডেট করুন |
| `Vite manifest not found` | `public/build` নেই বা মুছে গেছে: `npm install` তারপর `npm run build` |
| `npm.ps1 cannot be loaded` | `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned` |
| `GD Library extension not available` বা `imagecreatetruecolor` | php.ini-তে `extension=gd` চালু করুন |
| `Target class [role] does not exist` | `bootstrap/app.php` বদলে গেছে |
| `419 Page Expired` | পেজ রিফ্রেশ করে আবার চেষ্টা করুন; `SESSION_DRIVER=database` আর `migrate` হয়েছে কিনা দেখুন |
| OTP আসছে না | দ্বিতীয় টার্মিনালে `php artisan queue:work` চালু আছে কিনা দেখুন, তারপর `storage\logs\laravel.log` |
| প্রোডাক্টের ছবি দেখা যায় না | `php artisan storage:link` |
| ভাউচার PDF-এ বাংলার জায়গায় বক্স | `resources\fonts`-এ দুটো ফন্ট ফাইল আছে কিনা দেখুন |
| `No application encryption key has been specified` বা `The MAC is invalid` | `php artisan key:generate`, তারপর `php artisan migrate:fresh --seed` |
| `.env` বদলালেও কিছু বদলায় না | `php artisan optimize:clear` |
| ডিজাইন ভাঙা / স্টাইল নেই | `npm run build`, তারপর ব্রাউজারে `Ctrl+F5` |
| `Class ... not found` | `composer dump-autoload` |
| ক্যামেরা চলে না | ক্যামেরা শুধু `localhost`/`127.0.0.1` বা HTTPS-এ চলে। মোবাইল থেকে "ক্যামেরা না চললে: মোবাইলে ছবি তুলে দিন" অপশন |
| কোনো এররের কারণ বুঝছেন না | `storage\logs\laravel.log` ফাইলের শেষের দিকে পুরো এরর লেখা থাকে |

* * *

## ১৪. অটোমেটেড টেস্ট

```powershell
php artisan test
```
`phpunit.xml` অনুযায়ী টেস্ট আলাদা SQLite মেমরি ডাটাবেসে চলে, আপনার আসল ডাটা ছোঁয় না।

- `tests/Feature/CreditFlowTest.php` (৭টা): কিস্তির হিসাব + সার্ভিস চার্জ, ক্রেডিট অর্ডার আর পেমেন্ট অ্যালোকেশন, লিমিটের বেশি বাধা, ছবি/সিগনেচার ছাড়া বাধা, ক্যানসেলে স্টক ও ক্রেডিট ফেরত, IPN একবারই আর ভুল অঙ্কে failed, overdue হলে ক্রেডিট ব্লক।
- `tests/Feature/StorefrontTest.php` (৯টা): রেজিস্ট্রেশন + OTP, অন্য এলাকার শপ আটকানো, লগইন ও পাসওয়ার্ড রিসেট, OTP ছাড়া লগইন, নিজের শপের ক্যাটালগ, ওয়ালেট চেকআউট, ক্রেডিট চেকআউট, অন্যের অর্ডার দেখা আটকানো, সব পেজ খোলে।

একটা টেস্ট আলাদা চালাতে: `php artisan test --filter=StorefrontTest`।

* * *

## ১৫. cPanel-এ লাইভ করা

নিজের কম্পিউটারে, প্রজেক্ট ফোল্ডারে:
```powershell
composer install --optimize-autoloader --no-dev
npm run build
```
1. `node_modules` ছাড়া পুরো প্রজেক্ট zip করে cPanel-এর File Manager দিয়ে `/home/USER/wholesale-club`-এ আপলোড ও Extract করুন।
2. ডোমেইনের **Document Root** দিন `/home/USER/wholesale-club/public`, যাতে `.env` ইত্যাদি ওয়েব থেকে দেখা না যায়।
3. cPanel → **MySQL Databases**-এ ডাটাবেস ও ইউজার বানিয়ে `.env`-এ বসান। সাথে: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://আপনার-ডোমেইন`, `ADMIN_PHONE`/`ADMIN_PASSWORD` নতুন, আর SSLCommerz ও SMS-এর আসল মান। সার্ভারে নতুন `php artisan key:generate`।
4. cPanel **Terminal**-এ প্রজেক্ট ফোল্ডারে:
```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
chmod -R 775 storage bootstrap/cache
```
(লাইভে `DemoSeeder` চালাবেন না।)
5. cPanel → **Cron Jobs** → প্রতি মিনিটে:
```
/usr/local/bin/php /home/USER/wholesale-club/artisan schedule:run >> /dev/null 2>&1
```
6. **SSL/TLS Status**-এ AutoSSL চালু করে HTTPS দিন।
7. SSLCommerz মার্চেন্ট প্যানেলে IPN URL: `https://আপনার-ডোমেইন/payment/ipn`। টেস্ট শেষে `.env`-এ `SSLC_SANDBOX=false` আর লাইভ Store ID/Password।
8. প্রতিদিন ডাটাবেস ব্যাকআপ: cPanel Backup বা cron-এ `mysqldump`।

`.env` বদলানোর পর সার্ভারে সবসময় `php artisan config:cache` আবার চালাবেন।

**ক্লায়েন্টের সাথে কনফার্ম করবেন:** PDF-এর Section 14-এর ডিফল্ট ধরে বানানো, সবই সেটিংস থেকে বদলানো যায়: সার্ভিস চার্জ ০%, জরিমানা নেই, ৩ দিনের বেশি বকেয়া হলে নতুন ক্রেডিট বন্ধ, সর্বনিম্ন দৈনিক কিস্তি ১০০, ট্রেড লাইসেন্স ঐচ্ছিক, অনুমোদনের আগে ওয়ালেট/অনলাইনে কেনা চালু, কিস্তি ডেলিভারির পরের দিন থেকে। ভাউচারের "১০০ টাকার স্ট্যাম্প" শুধু ডিজাইন ("ডিজিটাল ভাউচার; সরকারি ই-স্ট্যাম্প নয়" লেখা আছে)। শর্তাবলী আইনজীবীর পরামর্শে সেটিংস থেকে বসাবেন।

* * *

## ১৬. PHP 8.2 নোট (যারা ৩০ মেসেজের সিরিজ ধরে বানিয়েছেন)

XAMPP-এর সর্বশেষ ভার্সনে PHP 8.2। ছবির লাইব্রেরি Intervention Image v4 চলে শুধু PHP 8.3-এ, তাই zip-এ v3 (`intervention/image-laravel:^1.5`) দেওয়া হয়েছে। সিরিজ ধরে Kayes প্রজেক্টে বানিয়ে থাকলে দুটো কাজ করুন:

1. টার্মিনালে:
```powershell
composer require intervention/image-laravel:^1.5 -W
```
2. `app/Http/Controllers/Admin/ProductController.php`-এ:
   - উপরের `use Intervention\Image\Encoders\WebpEncoder;` লাইনটা মুছে দিন।
   - `storeImage()` ফাংশনের ভেতরের তিন লাইন এভাবে বদলান:
```php
        $image = Image::read($file->getRealPath())
            ->scaleDown(width: 1000, height: 1000)
            ->toWebp(quality: 80);
```
এটা না করলে প্রোডাক্টে ছবি আপলোডের সময় এরর আসবে। বাকি সব কোড একই।

* * *

# পার্ট ২: নতুন ডিজাইন (UI v2) আর নতুন ফিচার

এই অংশটা নতুন আপডেটের জন্য। আগের সব ফাংশন (অর্ডার, কিস্তি, ওয়ালেট, ভাউচার, পেমেন্ট) একই আছে; বদলেছে ডিজাইন, আর যোগ হয়েছে সাপোর্ট টিকেট, ফিচার অন/অফ, দেশ অনুযায়ী ভাষা, স্টেটমেন্ট, ডার্ক মোড ইত্যাদি।

## ১৭. আগের প্রজেক্ট থেকে আপডেট করবেন কীভাবে

**নতুন করে ইনস্টল করলে** উপরের ২ নম্বর অংশের মতোই সব করবেন। কিছু আলাদা নেই।

**আগের ইনস্টল করা প্রজেক্টের ডাটা রেখে আপডেট করতে চাইলে:**

1. আগের ফোল্ডারের `.env` ফাইল আর `storage/app` ফোল্ডারটা আলাদা জায়গায় কপি করে রাখুন (ব্যাকআপ)।
2. নতুন zip খুলে পুরনো ফোল্ডারের জায়গায় বসান। তারপর ব্যাকআপ রাখা `.env` আর `storage/app` ফোল্ডারটা আবার কপি করে দিন।
3. `.env`-এ এই দুটো লাইন ঠিক করুন:

```
APP_FALLBACK_LOCALE=en
QUEUE_CONNECTION=sync
```

4. VS Code-এর টার্মিনালে প্রজেক্ট ফোল্ডারে গিয়ে একটা একটা করে চালান:

```
php artisan migrate
php artisan db:seed --class=CountrySeeder
php artisan optimize:clear
php artisan serve
```

- `migrate` নতুন টেবিল (`support_tickets`, `support_messages`) আর নতুন কলাম (দেশের ভাষা, ইউজারের ভাষা, ক্যাটাগরির আইকন/রং) যোগ করে। পুরনো ডাটা মুছে না।
- `CountrySeeder` দেশের তালিকা বসায়: বাংলাদেশ (বাংলা), ভারত (হিন্দি), যুক্তরাজ্য, যুক্তরাষ্ট্র, আরব আমিরাত, সৌদি আরব, মালয়েশিয়া, সিঙ্গাপুর (ইংরেজি)।
- `optimize:clear` পুরনো ক্যাশ (config, view, route) মুছে দেয়, যাতে নতুন কোড সাথে সাথে কাজ করে।

ডেমো ডাটা (নতুন ক্যাটাগরি, ডেমো টিকেট) চাইলে একদম নতুন ডাটাবেসে `php artisan migrate:fresh --seed` তারপর `php artisan db:seed --class=DemoSeeder` চালান। **সাবধান:** `migrate:fresh` সব ডাটা মুছে দেয়।

## ১৮. নতুন লগইন তথ্য ও কোথায় কী দেখবেন

| কে | লগইন পেজ | মোবাইল | পাসওয়ার্ড | লগইনের পর যা দেখবেন |
|---|---|---|---|---|
| Super Admin | /admin/login | 01700000000 | admin12345 | পুরো ব্যবসার ড্যাশবোর্ড, সব শপের সাপোর্ট টিকেট, ফিচার পারমিশন |
| শপ ম্যানেজার (সাভার) | /admin/login | 01811111111 | manager123 | শুধু নিজের শপের ড্যাশবোর্ড, দোকানদার, অর্ডার, টিকেট |
| শপ ম্যানেজার (ধামরাই) | /admin/login | 01822222222 | manager123 | একই, ধামরাই শপের জন্য |
| দোকানদার (অনুমোদিত) | /login | 01911111111 | shop12345 | দোকানদার ড্যাশবোর্ড, ক্রেডিট চার্ট, কিস্তি, ওয়ালেট |
| দোকানদার (অনুমোদিত) | /login | 01922222222 | shop12345 | একই, ধামরাই শপের দোকানদার |
| দোকানদার (অপেক্ষায়) | /login | 01933333333 | shop12345 | "যাচাইয়ের অপেক্ষায়" ব্যানার, ক্রেডিট বন্ধ |

সব লগইন পেজের ঠিকানার আগে `http://127.0.0.1:8000` বসবে।

## ১৯. UI বদলাতে চাইলে কোন ফাইলে যাবেন (সবচেয়ে গুরুত্বপূর্ণ অংশ)

নিচের টেবিলে "কী বদলাতে চান" থেকে ফাইলটা খুঁজে নিন। CSS বা Blade ফাইলে রং/ক্লাস বদলালে টার্মিনালে `npm run build` চালাতে হবে (অথবা কাজের সময় `npm run dev` চালু রাখুন), নইলে নতুন রং দেখাবে না। PHP ফাইল বদলালে শুধু পেজ রিফ্রেশ করলেই হয়।

### ১৯.১ পুরো সাইটের রং, ফন্ট, কার্ড, বাটন

| কী বদলাতে চান | ফাইল | কোথায় |
|---|---|---|
| মূল রং (ইন্ডিগো/ভায়োলেট) | `resources/css/app.css` | উপরের `@theme { ... }` ব্লকে `--color-brand-50` থেকে `--color-brand-900`। যেমন সবুজ চাইলে এখানে সবুজের হেক্স কোড দিন। |
| সাইডবারের গাঢ় নেভি রং | `resources/css/app.css` | `--color-navy-700` থেকে `--color-navy-950` |
| পেজের পেছনের রং (লাইট/ডার্ক) | `resources/css/app.css` | `--color-canvas` (লাইট), `--color-canvas-dark` (ডার্ক) |
| ফন্ট | `resources/css/app.css` (`--font-sans`) আর `resources/views/partials/head.blade.php` (Google Fonts লিংক) | দুই জায়গাতেই নতুন ফন্টের নাম দিন |
| কার্ডের ডিজাইন (গোল কোনা, ছায়া) | `resources/css/app.css` | `.card`, `.stat-card` |
| বাটন | `resources/css/app.css` | `.btn`, `.btn-primary`, `.btn-light`, `.btn-danger`, `.btn-success`, `.btn-glass`, `.btn-icon`, `.btn-sm` |
| ইনপুট বক্স, লেবেল | `resources/css/app.css` | `.input`, `.label`, `.check` |
| টেবিল | `resources/css/app.css` | `.tbl` |
| উপরের রঙিন ব্যানার (হিরো) | `resources/css/app.css` | `.hero`, `.glass`, `.chip` |
| রঙিন আইকন বক্স | `resources/css/app.css` | `.icon-tile` আর `.tile-blue`, `.tile-green`, `.tile-orange` ইত্যাদি |
| সতর্কবার্তা (সবুজ/লাল বক্স) | `resources/css/app.css` | `.alert-success`, `.alert-error`, `.alert-warn`, `.alert-info` |
| ডার্ক মোডের রং | একই ক্লাসের পাশে `dark:` দিয়ে লেখা (যেমন `dark:bg-slate-900`) | Tailwind-এর `dark:` ভ্যারিয়েন্ট `.dark` ক্লাস দিয়ে চলে |

### ১৯.২ লেআউট (সাইডবার, হেডার, লগইন পেজের ফ্রেম)

| কী বদলাতে চান | ফাইল |
|---|---|
| Admin আর শপ ম্যানেজারের সাইডবার, হেডার, নিচের কার্ড | `resources/views/layouts/admin.blade.php` |
| দোকানদারের সাইডবার, হেডার (ওয়ালেট চিপ, কার্ট বাটন), মোবাইলের নিচের মেনু | `resources/views/layouts/shop.blade.php` |
| লগইন/রেজিস্টার পেজের বাম দিকের রঙিন অংশ আর ডান দিকের ফর্ম কার্ড | `resources/views/layouts/guest.blade.php` |
| সাইডবারের মেনুর লেখা, আইকন, ক্রম, ব্যাজ (লাল/হলুদ সংখ্যা) | `app/View/Composers/PanelComposer.php` (নিচে ১৯.৪ দেখুন) |
| সাইডবারের মেনু দেখতে কেমন (HTML) | `resources/views/partials/sidebar-menu.blade.php` |
| `<head>` অংশ: ফন্ট, টাইটেল, ডার্ক মোড মনে রাখার স্ক্রিপ্ট | `resources/views/partials/head.blade.php` |
| বাং/EN বাটন | `resources/views/partials/lang-toggle.blade.php` |
| চাঁদ/সূর্য (ডার্ক/লাইট) বাটন | `resources/views/partials/theme-toggle.blade.php` |
| ঘণ্টার নোটিফিকেশন ড্রপডাউন | `resources/views/partials/notifications.blade.php` |
| সাফল্য/এরর মেসেজ (উপরের বক্স), ডেভ OTP দেখানো | `resources/views/partials/flash.blade.php` |
| সাপোর্ট টিকেটের চ্যাট বাবল | `resources/views/partials/chat.blade.php` |

### ১৯.৩ ড্যাশবোর্ড আর পেজ

| পেজ | দেখতে কেমন (Blade) | ডাটা কোথা থেকে আসে (Controller) |
|---|---|---|
| Super Admin ও শপ ম্যানেজার ড্যাশবোর্ড | `resources/views/admin/dashboard.blade.php` | `app/Http/Controllers/Admin/DashboardController.php` |
| দোকানদার ড্যাশবোর্ড | `resources/views/shopkeeper/dashboard.blade.php` | `app/Http/Controllers/Shopkeeper/DashboardController.php` |
| দোকানদার লগইন (দেশ বাছাই সহ) | `resources/views/auth/login.blade.php` | `app/Http/Controllers/Auth/ShopkeeperLoginController.php` |
| Admin লগইন | `resources/views/admin/auth/login.blade.php` | `app/Http/Controllers/Auth/AdminLoginController.php` |
| রেজিস্ট্রেশন, OTP, পাসওয়ার্ড রিসেট | `resources/views/auth/*.blade.php` | `app/Http/Controllers/Auth/*` |
| প্রোডাক্ট, কার্ট, চেকআউট | `resources/views/shopkeeper/catalog.blade.php`, `cart.blade.php`, `checkout.blade.php` | `Shopkeeper/CatalogController`, `CartController`, `CheckoutController` |
| ওয়ালেট | `resources/views/shopkeeper/wallet.blade.php` | `Shopkeeper/WalletController` |
| স্টেটমেন্ট, আমার শপ, সেটিংস, ক্যাটাগরি | `resources/views/shopkeeper/statement.blade.php`, `my-shop.blade.php`, `settings.blade.php`, `categories.blade.php` | `Shopkeeper/AccountController` |
| দোকানদারের সাপোর্ট | `resources/views/shopkeeper/support/` | `Shopkeeper/SupportController` |
| Admin/ম্যানেজারের সাপোর্ট | `resources/views/admin/support/` | `Admin/SupportController` |
| ফিচার পারমিশন পেজ | `resources/views/admin/features/edit.blade.php` | `Admin/FeatureController` |
| হেডারের সার্চ রেজাল্ট | `resources/views/admin/search.blade.php` | `Admin/SearchController` |
| এরর পেজ (404, 403, 419, 500, ফিচার বন্ধ) | `resources/views/errors/` | Laravel নিজে দেখায় |
| পেজ নম্বর (১, ২, ৩ ...) | `resources/views/vendor/pagination/wc.blade.php` | |

### ১৯.৪ সাইডবারের মেনু বদলানো (PanelComposer)

`app/View/Composers/PanelComposer.php` ফাইলে মেনু সেকশন অনুযায়ী সাজানো। প্রতিটা মেনু আইটেম একটা লাইন:

```php
['admin.orders.index', __('অর্ডার'), 'clipboard-list', 'mg.orders', [$pendingOrders, 'blue'], false],
```

এখানে ক্রম অনুযায়ী আছে:

1. রুটের নাম।
2. মেনুর লেখা, `__()`-এর ভেতরে বাংলায়। ইংরেজি/হিন্দি অনুবাদ আসে `lang/en.json` আর `lang/hi.json` থেকে।
3. আইকনের নাম।
4. কোন ফিচার পারমিশনের সাথে যুক্ত। ফিচার বন্ধ থাকলে মেনুটা লুকিয়ে যায়।
5. ব্যাজ: [সংখ্যা, রং]। সংখ্যা ০ হলে ব্যাজ দেখায় না।

6. শেষের `false`-এর জায়গায় `true` দিলে আইটেমটা শুধু Super Admin দেখবে।

- নতুন মেনু যোগ করতে একটা লাইন কপি করে বদলান।
- ক্রম বদলাতে লাইন উপরে-নিচে সরান।
- ঘণ্টার নোটিফিকেশনের লিস্টও এই ফাইলেই (`$notifications`) তৈরি হয়।

### ১৯.৫ আইকন

- সব আইকন Lucide (ফ্রি, ISC লাইসেন্স) থেকে নেওয়া, রাখা আছে `resources/icons/lucide.php`-এ।
- ব্যবহার: `<x-icon name="wallet" class="size-5" />`
- নতুন আইকন লাগলে https://lucide.dev থেকে আইকনটা খুঁজুন। তার SVG-এর ভেতরের অংশ (`<path .../>` লাইনগুলো) `lucide.php`-এ নতুন নাম দিয়ে যোগ করুন।
- ভুল নাম দিলে প্রশ্নবোধক আইকন দেখাবে, আর `storage/logs/laravel.log`-এ সতর্কবার্তা লেখা হবে।
- ক্যাটাগরির আইকন আর রং Admin → ক্যাটাগরি এডিট পেজ থেকে বাছাই করা যায়। তালিকাটা আছে `app/Models/Category.php`-এর `ICONS` আর `COLORS`-এ।

### ১৯.৬ ছোট কম্পোনেন্ট (একবার বদলালে সব জায়গায় বদলায়)

| কম্পোনেন্ট | ফাইল | ব্যবহার |
|---|---|---|
| স্ট্যাট কার্ড | `resources/views/components/stat.blade.php` | `<x-stat label="..." icon="wallet" color="green">মান</x-stat>` |
| গোল চার্ট (ডোনাট) | `resources/views/components/donut.blade.php` | `<x-donut :pct="56" :label="__('বাকি আছে')" />` |
| টাকা দেখানো (৳1,000.00) | `resources/views/components/money.blade.php` | `<x-money :amount="$x" />` |
| স্ট্যাটাস ব্যাজ (রঙিন) | `resources/views/components/status.blade.php` | `<x-status :value="$order->status" />` |
| আইকন | `resources/views/components/icon.blade.php` | `<x-icon name="..." />` |

## ২০. ভাষা: বাংলা / English / हिंदी

**কীভাবে কাজ করে:**

- দোকানদার লগইন পেজে দেশ বাছাই করলে ভাষা সাথে সাথে বদলে যায়: বাংলাদেশ বাছাই করলে বাংলা, ভারত বাছাই করলে হিন্দি, আর ইংরেজিভাষী দেশ (UK, USA, UAE, সৌদি, মালয়েশিয়া, সিঙ্গাপুর) বাছাই করলে English।
- লগইনের পর ভাষাটা ইউজারের অ্যাকাউন্টে (`users.locale`) আর ব্রাউজারের কুকিতে সেভ থাকে। তাই রিলোড করলে বা অন্য পেজে গেলেও ভাষা বদলায় না।
- হেডারের বাং/EN বাটন দিয়ে যেকোনো সময় ভাষা বদলানো যায়। হিন্দিতে থাকলে বাটনে "हि/EN" দেখায়।
- দোকানদার সেটিংস পেজ থেকেও ভাষা আর দেশ বদলানো যায়।
- ভাষা ঠিক হয় এই ক্রমে: সেশন, তারপর ইউজারের সেভ করা ভাষা, তারপর কুকি, শেষে বাংলা। এই কাজটা করে `app/Http/Middleware/SetLocale.php`।

**অনুবাদ কোথায়:**

| ফাইল | কী আছে |
|---|---|
| `lang/en.json` | বাংলা লেখা → ইংরেজি অনুবাদ। বাম পাশে বাংলা (যেটা Blade-এ লেখা), ডান পাশে ইংরেজি। |
| `lang/hi.json` | বাংলা লেখা → হিন্দি অনুবাদ |
| `lang/{bn,en,hi}/status.php` | স্ট্যাটাসের নাম (pending → অপেক্ষমাণ / Pending / लंबित) |
| `lang/{bn,en,hi}/activity.php` | অ্যাক্টিভিটি লগের লেখা, আইকন ও রং |
| `lang/{bn,hi}/validation.php` | ফর্মের এরর মেসেজ (en-এর টা Laravel-এর) |

**নতুন লেখা যোগ করলে:**

1. Blade-এ বাংলায় লিখুন এভাবে: `{{ __('নতুন লেখা') }}`
2. `lang/en.json`-এ যোগ করুন: `"নতুন লেখা": "New text",`
3. `lang/hi.json`-এ যোগ করুন: `"নতুন লেখা": "नया टेक्स्ट",`

অনুবাদ না দিলে বাংলাটাই দেখাবে, কোনো এরর হবে না। লেখার ভেতরে সংখ্যা বা নাম বসাতে `:count`, `:name`-এর মতো placeholder ব্যবহার করুন: `__(':count টি অর্ডার', ['count' => 5])`। অনুবাদেও একই `:count` রাখবেন।

**নতুন দেশ যোগ:** `database/seeders/CountrySeeder.php`-এ একটা লাইন যোগ করে `php artisan db:seed --class=CountrySeeder` চালান। `locale` হিসেবে `bn`, `en` বা `hi` দিন।

> ভাউচার PDF সবসময় বাংলায় থাকে (আইনি কাগজ)। SMS-ও বাংলায় যায়।

## ২১. ডার্ক মোড

- হেডারের চাঁদ/সূর্য বাটন চাপলে ডার্ক আর লাইট মোড বদলায়। পছন্দটা ব্রাউজারের `localStorage`-এ (`theme`) সেভ থাকে, তাই রিলোড বা অন্য পেজে গেলেও থাকে।
- পেজ লোড হওয়ার আগেই `partials/head.blade.php`-এর ছোট স্ক্রিপ্ট মোডটা বসিয়ে দেয়, তাই সাদা ঝলক দেখা যায় না।
- প্রথমবার ঢুকলে লাইট মোড দেখায় (স্ক্রিনশটের ডিজাইনের মতো)।
- বাটনের কোড: `resources/js/app.js`-এ `toggleTheme()` আর `setTheme()`।
- Super Admin ফিচার পারমিশন থেকে দোকানদার বা ম্যানেজারের ডার্ক মোড বাটন বন্ধ করে দিতে পারেন।

## ২২. সাপোর্ট সিস্টেম (দোকানদার ↔ শপ ম্যানেজার ↔ Admin)

- দোকানদার মেনুর "সহায়তা" থেকে নতুন টিকেট খোলেন। বিষয়, ধরন (অর্ডার, পেমেন্ট, কিস্তি, ওয়ালেট, প্রোডাক্ট, অ্যাকাউন্ট, সাধারণ), গুরুত্ব আর বিস্তারিত দিতে হয়।
- টিকেটটা যায় দোকানদার যে শপে রেজিস্টার্ড, সেই শপের ম্যানেজারের কাছে। ম্যানেজার শুধু নিজের শপের টিকেট দেখেন ও উত্তর দেন।
- Super Admin সব শপের সব টিকেট দেখেন ও উত্তর দিতে পারেন।
- উত্তর এলে দোকানদারের মেনুতে আর ঘণ্টায় লাল ব্যাজ দেখায়। দোকানদার মেসেজ দিলে ম্যানেজার/Admin-এর মেনুতে ব্যাজ আসে।
- স্ট্যাটাস তিনটা: খোলা → উত্তর দেওয়া হয়েছে → বন্ধ। দোকানদার নিজেও "সমাধান হয়েছে, বন্ধ করুন" চাপতে পারেন। বন্ধ টিকেটে দোকানদার আর মেসেজ দিতে পারেন না, তবে Admin/ম্যানেজার আবার খুলতে পারেন।
- কোড:
  - `app/Services/SupportService.php` (মূল নিয়ম)
  - `app/Models/SupportTicket.php` (কে কোন টিকেট দেখবে: `scopeVisibleTo`)
  - কন্ট্রোলার আর ভিউ উপরের ১৯.৩-এর টেবিলে আছে।

## ২৩. ফিচার পারমিশন (Super Admin-এর বড় অন/অফ সুইচ)

Admin প্যানেল → ব্যবস্থাপনা → **ফিচার পারমিশন**। এখানে দোকানদার আর শপ ম্যানেজার যা যা দেখে, তার প্রতিটার আলাদা সুইচ আছে। প্রতিটা গ্রুপে "সব চালু" / "সব বন্ধ" বাটনও আছে।

**দোকানদারের জন্য সুইচ:**

- মেনু ও পেজ: প্রোডাক্ট/কার্ট/চেকআউট, ক্যাটাগরি, অর্ডার, অর্ডার বাতিল, কিস্তি, ওয়ালেট, ওয়ালেট টপআপ, স্টেটমেন্ট, ভাউচার ডাউনলোড, আমার শপ, সহায়তা, সেটিংস।
- পেমেন্ট মেথড: ক্রেডিট, ওয়ালেট, অনলাইন।
- ড্যাশবোর্ডের প্রতিটা অংশ: ব্যানার, স্ট্যাট কার্ড, কুইক অ্যাকশন, ক্যাটাগরি, ক্রেডিট চার্ট, অর্ডার ট্র্যাকিং, কিস্তি প্ল্যান, শপ কার্ড, সহায়তা কার্ড, সাম্প্রতিক অর্ডার।
- হেডার: সার্চ, নোটিফিকেশন, ভাষা বাটন, ডার্ক মোড।

**শপ ম্যানেজারের জন্য সুইচ:**

- দোকানদার তালিকা ও ভেরিফাই।
- অর্ডার ও স্ট্যাটাস বদলানো।
- কিস্তি, প্ল্যান, হাতে কিস্তি আদায়।
- পেমেন্ট, ওয়ালেট, ভাউচার।
- স্টক দেখা ও স্টক ইন।
- প্রোডাক্ট, ক্যাটাগরি, রিপোর্ট, সাপোর্ট।
- ড্যাশবোর্ডের অংশ আর হেডারের বাটন।

বন্ধ করলে কী হয়:

- মেনু থেকে আইটেমটা লুকিয়ে যায়।
- কেউ সরাসরি URL দিয়ে ঢুকতে চাইলে "ফিচারটি বন্ধ আছে" পেজ দেখায়।
- বন্ধ পেমেন্ট মেথডে অর্ডার করা যায় না।

Super Admin নিজে সবসময় সব দেখেন।

**নতুন ফিচার সুইচ যোগ করতে:**

1. `app/Support/Features.php`-এর `DEFINITIONS`-এ একটা লাইন যোগ করুন, যেমন `'sk.rewards' => 'রিওয়ার্ড পেজ'`।
2. Blade-এ সেই অংশটা `@feature('sk.rewards') ... @endfeature` দিয়ে ঘিরে দিন।
3. রুটে `->middleware('feature:sk.rewards')` যোগ করুন (`routes/web.php`)।
4. মেনু হলে `PanelComposer.php`-এ চতুর্থ ঘরে `'sk.rewards'` দিন।

সুইচগুলোর মান `settings` টেবিলে `features` নামে JSON হিসেবে থাকে।

## ২৪. OTP যেন সত্যিই মোবাইলে যায় (SMS সেটআপ)

এখন OTP পাঠানো হয় সাথে সাথে (queue-তে অপেক্ষা করে না)। SMS না গেলে স্ক্রিনে পরিষ্কার এরর দেখায়।

**টেস্ট মোড (ডিফল্ট):** `.env`-এ `SMS_DRIVER=log` থাকলে আসল SMS যায় না। OTP কোডটা রেজিস্ট্রেশন/পাসওয়ার্ড রিসেট পেজে হলুদ বক্সে দেখায়, আর Admin → SMS লগেও থাকে। ডেভেলপমেন্টের জন্য এটাই সুবিধা।

**আসল SMS চালু করতে (BulkSMSBD উদাহরণ):**

1. https://bulksmsbd.net-এ অ্যাকাউন্ট খুলে ব্যালেন্স রিচার্জ করুন।
2. প্যানেল থেকে API Key কপি করুন। তারপর Sender ID নিন: অনুমোদিত (masking) অথবা non-masking নম্বর।
3. প্যানেলে **Phone Book → IP White List** বন্ধ (disable) করুন। এটা চালু থাকলে আপনার কম্পিউটার/সার্ভারের IP থেকে SMS যাবে না।
4. `.env`-এ লিখুন:

```
SMS_DRIVER=bulksmsbd
SMS_API_KEY=আপনার_API_KEY
SMS_SENDER_ID=আপনার_SENDER_ID
QUEUE_CONNECTION=sync
```

5. টার্মিনালে চালান: `php artisan config:clear`
6. Admin → ফিচার পারমিশন পেজের নিচে **টেস্ট SMS** বক্সে নিজের মোবাইল নম্বর দিয়ে পাঠান।
   - "SMS পাঠানো হয়েছে" দেখালে সব ঠিক আছে।
   - না গেলে Admin → SMS লগে প্রোভাইডারের উত্তর (response) দেখুন। সেখানে কারণ লেখা থাকে, যেমন ব্যালেন্স নেই, ভুল API key বা IP blocked।

- নম্বরটা নিজে থেকেই 01XXXXXXXXX থেকে 8801XXXXXXXXX ফরম্যাটে বদলে পাঠানো হয়।
- অন্য প্রোভাইডার হলে `SMS_DRIVER=greenweb` বা `sslwireless` দিন। কোড আছে `app/Services/Sms/` ফোল্ডারে।
- `QUEUE_CONNECTION=database` রাখলে OTP ছাড়া অন্য SMS-এর (অর্ডার কনফার্ম, কিস্তি রিমাইন্ডার) জন্য আলাদা টার্মিনালে `php artisan queue:work` চালু রাখতে হবে। তাই `sync`-ই সহজ।

## ২৫. নতুন যা যা যোগ হয়েছে (প্রিমিয়াম এক্সট্রা)

- **নতুন ডিজাইন:** স্ক্রিনশটের মতো নেভি সাইডবার, রঙিন গ্রেডিয়েন্ট ব্যানার, ডোনাট চার্ট, রঙিন আইকন টাইল, প্রফেশনাল Lucide আইকন। সব পেজ একই ডিজাইনে।
- **Admin ড্যাশবোর্ড:**
  - আজকের বিক্রি, ক্রেডিট আর ওয়ালেট/অনলাইনের ভাগ (ডোনাট)।
  - ৮টা স্ট্যাট কার্ড, অর্ডার স্ট্যাটাস বার।
  - "আজকের কাজ" লিস্ট, কুইক অ্যাকশন।
  - শপ-ওয়াইজ বিক্রি, সাম্প্রতিক কার্যক্রম।
  - এক ক্লিকে রিপোর্ট CSV ডাউনলোড।
- **দোকানদার ড্যাশবোর্ড:**
  - ক্রেডিট "% বাকি আছে" চার্ট, কুইক অ্যাকশন।
  - ক্যাটাগরি টাইল।
  - অর্ডার ট্র্যাকিং ধাপ (অর্ডার → কনফার্ম → ডেলিভারির পথে → ডেলিভারড)।
  - কিস্তি প্ল্যান প্রোগ্রেস, শপ কার্ড, সহায়তা কার্ড।
- **হেডার সার্চ:** দোকানদার, অর্ডার নং আর প্রোডাক্ট একসাথে খোঁজা যায়। ম্যানেজার শুধু নিজের শপের রেজাল্ট দেখেন।
- **নোটিফিকেশন ঘণ্টা:** অপেক্ষমাণ অর্ডার, যাচাই বাকি, ওভারডিউ কিস্তি আর নতুন সাপোর্ট মেসেজ দেখায়।
- **দোকানদারের নতুন পেজ:**
  - স্টেটমেন্ট: সব লেনদেন এক জায়গায়, তারিখ/ধরন ফিল্টার, CSV ডাউনলোড, প্রিন্ট।
  - আমার শপ (ম্যানেজারকে কল/মেসেজ)।
  - সেটিংস (ভাষা, দেশ, ডার্ক মোড)।
  - ক্যাটাগরি পেজ।
- **সুন্দর এরর পেজ:** 404, 403, 419 (পেজের মেয়াদ শেষ), 429, 500, 503। অনেকক্ষণ পেজ খোলা রেখে ফর্ম পাঠালে ভাঙা পেজের বদলে বোঝার মতো মেসেজ আসে।
- **মোবাইলে:** দোকানদারের জন্য নিচে অ্যাপের মতো মেনু, আর সাইডবার খোলা/বন্ধের বাটন।
- **লগইন পেজ:** নেভি-ইন্ডিগো-ভায়োলেট প্রিমিয়াম রঙের স্প্লিট স্ক্রিন, পাসওয়ার্ড দেখা/লুকানোর বাটন, দেশ বাছাই।

## ২৬. কিছু ভাঙলে দ্রুত সমাধান

| সমস্যা | সমাধান |
|---|---|
| ডিজাইন ভাঙা/রং নেই | `npm run build` চালান, তারপর ব্রাউজারে `Ctrl+F5` |
| নতুন অনুবাদ দেখাচ্ছে না | `php artisan optimize:clear` |
| `.env` বদলানোর পর কাজ করছে না | `php artisan config:clear` |
| "Table support_tickets doesn't exist" | `php artisan migrate` |
| লগইন পেজে দেশের তালিকা খালি | `php artisan db:seed --class=CountrySeeder` |
| পেজে "ফিচারটি বন্ধ আছে" | Admin → ফিচার পারমিশন থেকে সুইচটা চালু করুন |
| OTP আসছে না | উপরের ২৪ নম্বর অংশ দেখুন, Admin → SMS লগ চেক করুন |
| 419 পেজের মেয়াদ শেষ | পেজ রিফ্রেশ করে আবার চেষ্টা করুন (সেশন শেষ হয়ে গিয়েছিল) |


* * *

# পার্ট ৩: v3.0 — PDF v1.1 এর সব ফিচার, নতুন ড্যাশবোর্ড, পেমেন্ট ও কুপন

এই পার্টে আছে v3.0 তে যা যোগ হয়েছে, কোথায় সেট করবেন আর কোন ফাইল বদলাবেন। আগের কোনো ফিচার মুছে ফেলা হয়নি, শুধু নতুন যোগ হয়েছে।

## ২৭. আগের প্রজেক্ট (v2) থেকে v3 তে আপডেট

1. আগের ফোল্ডারের `.env` ফাইলটা আলাদা জায়গায় কপি করে রাখুন।
2. নতুন zip খুলে পুরো `wholesale-club` ফোল্ডার আগের জায়গায় বসান। তারপর আপনার পুরনো `.env` ফেরত দিন।
3. VS Code এর টার্মিনালে (PowerShell) চালান:

```powershell
php artisan migrate
php artisan storage:link
php artisan optimize:clear
```

`migrate` নতুন টেবিলগুলো বানাবে: banners, coupons, payment_methods, payment_requests, order_status_histories, ipn_logs, login_logs, notices, cash_handovers, collection_notes, sequences। পুরনো ডাটা যেমন ছিল তেমনই থাকবে।

4. ডেমো ব্যানার, কুপন, বিকাশ/নগদ/রকেট/ডাচ-বাংলা অ্যাকাউন্ট আর একটা নোটিশ দেখতে চাইলে (ঐচ্ছিক):

```powershell
php artisan db:seed --class=DemoSeeder
```

5. একদম নতুন করে বসাতে চাইলে আগের মতোই: `php artisan migrate:fresh --seed` তারপর `php artisan db:seed --class=DemoSeeder`।

> **গুরুত্বপূর্ণ (অটো কাজের জন্য):** অনলাইন পেমেন্ট না হলে ৩০ মিনিটে অর্ডার অটো-বাতিল, মিস হওয়া পেমেন্ট মেলানো আর খেলাপি প্ল্যান চিহ্নিত করা চলে Laravel Scheduler দিয়ে। লোকাল কম্পিউটারে একটা আলাদা টার্মিনালে চালিয়ে রাখুন: `php artisan schedule:work`। cPanel এ Cron Jobs এ প্রতি মিনিটে যোগ করুন: `* * * * * cd /home/USER/wholesale-club && php artisan schedule:run >> /dev/null 2>&1`

## ২৮. তিনটা ড্যাশবোর্ড (ছবির মতো ডিজাইন)

| অংশ | ফাইল |
|---|---|
| উপরের স্লাইডার ব্যানার (লোগো, 3D আইকন, লাইভ সংখ্যা, সুপার অ্যাডমিনের ব্যানার) | `resources/views/partials/top-slider.blade.php` |
| নোটিশ বোর্ড | `resources/views/partials/notices.blade.php` |
| দোকানদার ড্যাশবোর্ড | `resources/views/shopkeeper/dashboard.blade.php` + `app/Http/Controllers/Shopkeeper/DashboardController.php` |
| অ্যাডমিন ও শপ ম্যানেজার ড্যাশবোর্ড (একই ফাইল, রোল দেখে আলাদা) | `resources/views/admin/dashboard.blade.php` + `app/Http/Controllers/Admin/DashboardController.php` |
| ৮টা স্ট্যাট কার্ড (3D আইকনসহ) | `resources/views/components/stat.blade.php` (`i3d="clipboard"` দিলে 3D টাইল) |
| সাইডবারের 3D মেনু আইকন | `app/View/Composers/PanelComposer.php` (মেনুর আইকন নাম) + `resources/views/partials/sidebar-menu.blade.php` |
| সাইডবারের নিচের সাপোর্ট কার্ড | `resources/views/partials/sidebar-support.blade.php` |
| হেডারের "অ্যাপ নিন / ফ্রি ডাউনলোড" বাটন | `resources/views/partials/get-app.blade.php` |
| লোগো + নাম (সাইডবার) | `resources/views/partials/brand.blade.php` |
| ফুটার (লোগোসহ) | `resources/views/partials/footer.blade.php` |
| রং/স্টাইল (`.top-banner`, `.nav-ico`, `.get-app-btn`, `.i3d-tile`, `.banner-theme-*`) | `resources/css/app.css` |

ব্যানারের লেখা বদলাতে চাইলে: স্বাগতম স্লাইডের শিরোনাম (যেমন "কিনুন নিশ্চিন্তে, চুকান সহজ কিস্তিতে") ড্যাশবোর্ড ফাইলের উপরের `$welcome` অ্যারেতে আছে। রং বদলাতে ওই অ্যারের `'bg'` এর গ্রেডিয়েন্ট বদলান।

CSS বা JS বদলালে আবার বিল্ড করতে হবে: `npm run build`।

**3D আইকন:** `public/images/3d/` ফোল্ডারে ৬৮টা webp (Microsoft Fluent Emoji 3D, MIT লাইসেন্স, ফ্রি ব্যবহারযোগ্য)। ব্যবহার: `<x-i3d name="shopping_cart" class="w-10 h-10" />`। নতুন আইকন লাগলে github.com/microsoft/fluentui-emoji থেকে 3D PNG নামিয়ে ১২৮px webp করে ওই ফোল্ডারে রাখুন।

**লোগো:** সুপার অ্যাডমিন → সেটআপ → লোগো ও নাম থেকে নিজের লোগো আপলোড করুন (বর্গাকার PNG/JPG/WEBP/SVG)। আপলোড না করলে `public/images/logo.svg` দেখায়।

## ২৯. ব্যানার স্লাইডার (যত খুশি ব্যানার)

সুপার অ্যাডমিন → **মার্কেটিং → ব্যানার**

- **+ নতুন ব্যানার**: শিরোনাম, ছোট বর্ণনা, বাটনের লেখা ও লিংক, কাকে দেখাবে (সবাই / শুধু দোকানদার / শুধু শপ ম্যানেজার), সিরিয়াল, শুরু-শেষ তারিখ, রং অথবা ছবি (1600×500 ভালো দেখায়)। পাশে লাইভ প্রিভিউ।
- পেজের উপরে **"প্রতিটি স্লাইড কত সেকেন্ড দেখাবে"** (২ থেকে ৬০ সেকেন্ড) আর **স্বাগতম ব্যানার** চালু/বন্ধ।
- মোবাইলে আঙুল দিয়ে সোয়াইপ করা যায়। মাউস ব্যানারের উপর রাখলে স্লাইড থেমে থাকে।
- কোড: `BannerController`, `app/Models/Banner.php`, ভিউ `admin/banners/`, JS `bannerSlider` (`resources/js/app.js`)।

**নোটিশ বোর্ড:** মার্কেটিং → নোটিশ। দোকানদার/ম্যানেজার/সবাই বা নির্দিষ্ট শপের জন্য ঘোষণা দিন (তথ্য/সুখবর/সতর্কতা/জরুরি রং)। ড্যাশবোর্ডে দেখায়, দোকানদার ✕ চেপে লুকাতে পারে।

## ৩০. "অ্যাপ নিন" বাটন: APK আপলোড + Play Store

সুপার অ্যাডমিন → **সেটআপ → মোবাইল অ্যাপ**

1. **অ্যাপ ফাইল আপলোড (APK / AAB / ZIP, সর্বোচ্চ ২০০ MB)**। দোকানদার/ম্যানেজার হেডারের "অ্যাপ নিন" চাপলে ফাইলটা সরাসরি ডাউনলোড হবে। সঠিক MIME টাইপে পাঠানো হয় (`application/vnd.android.package-archive`), তাই ফোনে নষ্ট ফাইল বা এরর আসে না। ফাইল থাকে `storage/app/private/app/` এ, পাবলিক লিংক নেই।
2. **Google Play Store লিংক** দিলে দ্বিতীয় অপশন "প্লে-স্টোর থেকে ইনস্টল করুন" দেখাবে।
3. **ওয়েব অ্যাপ (PWA)**: কিছু আপলোড না করলেও Android Chrome এ "হোমস্ক্রিনে ইনস্টল করুন" কাজ করে (manifest + service worker দেওয়া আছে)।

বড় ফাইল আপলোড না হলে `C:\xampp\php\php.ini` খুলে `upload_max_filesize = 256M` আর `post_max_size = 256M` করে Apache রিস্টার্ট করুন। `php artisan serve` দিয়ে চালালে টার্মিনাল বন্ধ করে আবার চালু করুন।

কোড: `IntegrationController` (app ট্যাব), `AppController@download`, `app/Support/Brand.php`।

## ৩১. Buy Now ও নতুন চেকআউট

- প্রোডাক্ট পেজে প্রতিটা প্রোডাক্টে পরিমাণ (− / +), **কার্টে যোগ করুন** আর **এখনই কিনুন**। "এখনই কিনুন" কার্ট না ছুঁয়ে সরাসরি চেকআউটে নিয়ে যায়।
- চেকআউট পেজ (`resources/views/shopkeeper/checkout.blade.php`) ধাপে ধাপে:
  1. আপনার প্রোডাক্ট: এখানেই পরিমাণ বাড়ানো-কমানো ও সরানো যায় (MOQ আর প্যাক সাইজ মেনে)
  2. আপনার তথ্য ও ডেলিভারি ঠিকানা (প্রোফাইল থেকে আগে থেকেই বসানো থাকে), বিকল্প মোবাইল, অর্ডার নোট
  3. পেমেন্ট মেথড: ওয়ালেট / অনলাইন (বিকাশ API বা SSLCommerz) / বিকাশ-নগদ-রকেট / ব্যাংক-কার্ড / ক্রেডিট (কিস্তি)
  4. ক্রেডিট হলে: দৈনিক কিস্তি, ছবি, সিগনেচার, শর্তাবলী
  - ডান পাশে (মোবাইলে নিচে) অর্ডার সামারি, **কুপন কোড** বক্স, সাবটোটাল, ছাড়, সার্ভিস চার্জ, মোট
- কোড: `Shopkeeper/CheckoutController` (`buyNow`, `show`, `coupon`, `place`), `CheckoutRequest`, JS `checkoutPage`।
- সুপার অ্যাডমিন ফিচার পারমিশন থেকে `"এখনই কিনুন" বাটন` আর `কুপন কোড ব্যবহার` বন্ধ করা যায়।

## ৩২. কুপন (আনলিমিটেড, প্রতিটা একবার)

সুপার অ্যাডমিন → **মার্কেটিং → কুপন**

- **একটি কোড**: নিজে কোড লিখুন (যেমন EID100)।
- **একসাথে অনেক কোড**: সংখ্যা দিন (১–৫০০), শুরুতে লেখা দিন (যেমন EID), সিস্টেম `EIDK7M2Q9XA` এর মতো ইউনিক কোড বানাবে (O/0, I/1 বাদ যাতে পড়তে ভুল না হয়)।
- **কতবার ব্যবহার করা যাবে = ১** মানে কোডটা শুধু একবার, একজনই ব্যবহার করতে পারবে। ব্যবহারের পর আর চলবে না।
- ছাড়: নির্দিষ্ট টাকা অথবা শতাংশ (সর্বোচ্চ ছাড় দেওয়া যায়), সর্বনিম্ন অর্ডার, শুরু ও মেয়াদ শেষের তারিখ।
- একসাথে দুজন একই কোড দিলেও ডাটাবেস লক থাকায় শুধু একজন পাবে।
- অর্ডার বাতিল হলে কুপন আবার ব্যবহারযোগ্য হয়।
- কোড: `Admin/CouponController`, `app/Models/Coupon.php`, `OrderService::couponDiscount()`।

## ৩৩. বিকাশ / নগদ / রকেট / ব্যাংক / কার্ড পেমেন্ট

### ক) API ছাড়া (এখনই চালু করা যায়): টাকা পাঠিয়ে TrxID

সুপার অ্যাডমিন → **পেমেন্ট অ্যাকাউন্ট**

- **মোবাইল ব্যাংকিং যোগ**: বিকাশ/নগদ/রকেট/উপায় নম্বর, ধরন (পার্সোনাল / এজেন্ট / মার্চেন্ট), লোগো, QR ছবি, নির্দেশনা।
- **ব্যাংক / কার্ড যোগ**: যত খুশি (যেমন ডাচ-বাংলা ব্যাংক), অ্যাকাউন্টের নাম ও নম্বর, শাখা, রাউটিং নম্বর, ছবি, "প্রুফ বাধ্যতামূলক"।
- দোকানদার চেকআউট, ওয়ালেট টপআপ আর কিস্তি পেজে এই অ্যাকাউন্টগুলো দেখে (কপি বাটনসহ), টাকা পাঠিয়ে **TrxID**, যে নম্বর থেকে পাঠিয়েছে আর **স্ক্রিনশট/রসিদ (ছবি বা PDF, সর্বোচ্চ ৫ MB)** জমা দেয়।
- সুপার অ্যাডমিন → **পেমেন্ট যাচাই**: অপেক্ষমাণ/অ্যাপ্রুভড/রিজেক্টেড ট্যাব, প্রুফ দেখুন, স্টেটমেন্টে TrxID মিলিয়ে **অ্যাপ্রুভ** (দরকার হলে আসলে যত টাকা এসেছে তা লিখে) অথবা কারণসহ **রিজেক্ট**। অ্যাপ্রুভ হলে অর্ডার পেইড হয় / ওয়ালেটে টাকা যোগ হয় / কিস্তিতে জমা হয়, রিসিপ্ট নম্বর অটো তৈরি হয় আর দোকানদার SMS পায়।
- একই TrxID দুবার জমা দেওয়া যায় না। প্রুফ ফাইল private, শুধু অ্যাডমিন দেখতে পারেন।

### খ) API দিয়ে অটো পেমেন্ট

সুপার অ্যাডমিন → **সেটআপ → পেমেন্ট গেটওয়ে**

- **সরাসরি বিকাশ (Tokenized Checkout API)**: দোকানদার বিকাশ নম্বর → OTP → PIN দিলেই টাকা অটো যোগ হয়। এর জন্য বিকাশ মার্চেন্ট অ্যাকাউন্ট (PGW) লাগবে। বিকাশ আপনাকে ৪টা তথ্য দেবে: App Key, App Secret, Username, Password। এগুলো এখানে বসান, প্রথমে "স্যান্ডবক্স (টেস্ট) মোড" টিক রেখে পরীক্ষা করুন, তারপর টিক তুলে লাইভ করুন। Callback URL পেজেই লেখা থাকে।
- **SSLCommerz**: এক গেটওয়েতে বিকাশ, নগদ, রকেট, উপায়, সব কার্ড ও ইন্টারনেট ব্যাংকিং। Store ID আর Store Password বসান।
- সব key এনক্রিপ্ট করে ডাটাবেসে রাখা হয়। ফাঁকা রেখে সেভ করলে আগের key বদলায় না।
- গেটওয়ে থেকে আসা প্রতিটা উত্তর **গেটওয়ে লগ (IPN)** পেজে দেখা যায়।

> সত্যি কথা: বিকাশের OTP+PIN পেমেন্ট কোনো ফ্রি "লাইসেন্স" দিয়ে হয় না। বিকাশের সাথে মার্চেন্ট চুক্তি করে API credential নিতে হয় (ট্রেড লাইসেন্স, ব্যাংক অ্যাকাউন্ট ইত্যাদি লাগে)। সেটা না পাওয়া পর্যন্ত (ক) অংশের TrxID পদ্ধতি পুরোপুরি কাজ করবে।

## ৩৪. OTP সত্যিই ফোনে যাওয়ার জন্য (SMS API)

সুপার অ্যাডমিন → **সেটআপ → SMS**

- প্রোভাইডার বাছাই করুন: BulkSMSBD / Greenweb / SSL Wireless / **অন্য যেকোনো** (Custom HTTP)।
- API key আর Sender ID বসান (প্রোভাইডারের ড্যাশবোর্ডে পাবেন)। "অন্য যেকোনো" হলে API URL, GET/POST আর প্যারামিটার লিখুন, যেমন `api_key={api_key}&senderid={sender_id}&number={phone}&message={message}`।
- সেভ করে **টেস্ট SMS পাঠান** দিয়ে নিজের নম্বরে পরীক্ষা করুন।
- প্রতিটা SMS এর লেখা (OTP, অর্ডার, কিস্তি, ডেলিভারি কোড ইত্যাদি) এখান থেকেই বদলানো যায়।
- **টেস্ট মোড** (কোনো প্রোভাইডার নেই): আসল SMS যায় না, OTP স্ক্রিনে দেখায়।
- BulkSMSBD ব্যবহার করলে তাদের প্যানেলে IP whitelist বন্ধ রাখুন অথবা আপনার সার্ভারের IP যোগ করুন।
- OTP নিরাপত্তা: এক নম্বরে ঘণ্টায় ৫টা, দিনে ১০টা; এক IP থেকে ঘণ্টায় ২০টা।

> SMS পাঠানো টাকার সার্ভিস। কোনো কোড দিয়ে ফ্রিতে মোবাইলে SMS পাঠানো সম্ভব না। বাংলাদেশি যেকোনো SMS কোম্পানি থেকে কিছু SMS কিনে API key নিলেই সব OTP আসল ফোনে যাবে।

## ৩৫. PDF v1.1 এর বাকি নতুন ফিচার

| ফিচার | কোথায় |
|---|---|
| অনলাইন পেমেন্টের অর্ডার "পেমেন্টের অপেক্ষায়" থাকে, ৩০ মিনিটে পেমেন্ট না হলে অটো-বাতিল ও স্টক ফেরত (সময় সেটআপ → নিয়ম) | `orders:expire-unpaid` কমান্ড |
| অর্ডারের পূর্ণ ইতিহাস (কে কখন কোন স্ট্যাটাসে নিয়েছে) | অর্ডার ডিটেইলের টাইমলাইন |
| **ডেলিভারি OTP**: ম্যানেজার "কোড পাঠান" চাপলে দোকানদারের ফোনে কোড যায়, দোকানদার কোড বললে তবেই ডেলিভারড। শুধু সুপার অ্যাডমিন কারণ লিখে কোড ছাড়া ডেলিভারড করতে পারেন | অর্ডার ডিটেইল; নিয়ম: সেটআপ → নিয়ম → ডেলিভারি কোড (শুধু ক্রেডিট / সব / লাগবে না) |
| ক্রেডিট অর্ডারে ডাউন-পেমেন্ট % (ওয়ালেট থেকে) | সেটআপ → নিয়ম |
| ওয়ালেট টপআপের সর্বনিম্ন / সর্বোচ্চ / দৈনিক সীমা | সেটআপ → নিয়ম |
| পুরো কিস্তি একসাথে শোধ (early settlement) | দোকানদারের কিস্তি পেজ |
| কিস্তি মওকুফ, তারিখ নতুন করে সাজানো (অসুস্থতা/দুর্যোগে) | অ্যাডমিন → কিস্তি প্ল্যান ডিটেইল |
| আদায় নোট (ফোন করেছি, কাল দেবে বলেছে…) | কিস্তি প্ল্যান ডিটেইল |
| ভুল ক্যাশ এন্ট্রির রিভার্সাল: ম্যানেজার অনুরোধ, সুপার অ্যাডমিন অ্যাপ্রুভ | কিস্তি প্ল্যান ডিটেইল → রিভার্সাল অনুরোধ পেজ |
| দিনশেষে ক্যাশ জমা (সিস্টেম কত হওয়ার কথা বলছে বনাম আসলে কত) | মেনু → ক্যাশ জমা |
| আজকের ডিউ লিস্ট প্রিন্ট | কিস্তি/ডিউ পেজ |
| পেমেন্ট রিসিপ্ট (অটো নম্বর RC-…), প্রিন্ট/PDF | প্রতিটা পেমেন্টে "রিসিপ্ট" |
| খেলাপি (defaulted) প্ল্যান অটো চিহ্নিত | সেটআপ → নিয়ম → কত দিন বকেয়া থাকলে |
| রেজিস্ট্রেশনে গ্যারান্টর ও রেফারেন্স, বিকল্প মোবাইল, দোকানের ছবি, GPS লোকেশন; একই NID দিয়ে দ্বিতীয় অ্যাকাউন্ট খোলা যায় না | রেজিস্ট্রেশন পেজ; গ্যারান্টর বাধ্যতামূলক কিনা: সেটআপ → নিয়ম |
| শর্তাবলী ও প্রাইভেসি পেজ, শর্তের ভার্সন প্রতিটা অর্ডারে সেভ | সেটআপ → শর্তাবলী; পাবলিক `/terms`, `/privacy` |
| ক্রেডিট অর্ডারে ছবি/সিগনেচারের hash, IP সেভ (প্রমাণ হিসেবে) | অর্ডার ডিটেইল |
| লগইন লগ (কে কখন কোন IP থেকে, ব্যর্থ চেষ্টা) | মেনু → লগইন লগ |
| সুপার অ্যাডমিন লগইনে ২-ধাপ OTP (ঐচ্ছিক) | সেটআপ → নিয়ম → নিরাপত্তা |
| অনেকক্ষণ নিষ্ক্রিয় থাকলে অটো লগআউট (অ্যাডমিন ৩০ মিনিট, দোকানদার ১২০ মিনিট) | সেটআপ → নিয়ম → নিরাপত্তা |
| কম স্টক সতর্কতা | সেটআপ → নিয়ম |
| আবার অর্ডার করুন (আগের অর্ডারের পণ্য এক ক্লিকে কার্টে) | দোকানদারের অর্ডার ডিটেইল |
| গেটওয়ে ফি কে দেবে (কোম্পানি / দোকানদার) | সেটআপ → নিয়ম |

নতুন মেনুগুলো শপ ম্যানেজারের জন্য চালু/বন্ধ করা যায়: সুপার অ্যাডমিন → ফিচার পারমিশন (নতুন কী: `mg.delivery_otp`, `mg.cash_handover`, `mg.collection_notes`, `mg.reversal_request`, `mg.due_print`, `mg.w_banners`, `mg.w_notices`, `mg.w_todo`, `mg.w_quick`, `mg.w_sales`, `mg.w_activity`, `mg.get_app`, দোকানদারের `sk.pay_manual`, `sk.buy_now`, `sk.coupons`, `sk.w_banners`, `sk.w_notices`, `sk.get_app`)।

## ৩৬. টেস্ট ও দ্রুত সমাধান (v3)

- সব টেস্ট: `php artisan test` (২৫টা টেস্ট, নতুনগুলো `tests/Feature/V11FeaturesTest.php`: Buy Now + একবারের কুপন, TrxID যাচাই, ডেলিভারি OTP, অটো-বাতিল, ব্যানার/নোটিশ ও নতুন পেজ)।
- নতুন পেজে "Class not found" বা পুরনো ডিজাইন দেখালে: `composer dump-autoload` তারপর `php artisan optimize:clear`, ব্রাউজারে Ctrl+F5।
- ব্যানার/লোগোর ছবি না দেখালে: `php artisan storage:link` (একবারই)।
- "অ্যাপ নিন" বাটন না দেখালে: সেটআপ → মোবাইল অ্যাপ → "হেডারে বাটন দেখাবে" টিক আছে কিনা দেখুন।
- পেমেন্ট অ্যাকাউন্ট চেকআউটে না দেখালে: অ্যাকাউন্টটা "চালু" আছে কিনা আর সেটআপ → পেমেন্ট গেটওয়েতে "ম্যানুয়াল পেমেন্ট (TrxID) চালু" টিক আছে কিনা দেখুন।
- অর্ডার অটো-বাতিল হচ্ছে না: `php artisan schedule:work` চলছে কিনা দেখুন (অংশ ২৭)।

# পার্ট ৪: v3.1 — ইংরেজি ডিফল্ট, দেশ দিয়ে রেজিস্ট্রেশন, নতুন লোগো, প্রোডাক্ট গ্যালারি, সব পেমেন্ট গেটওয়ে

এই পার্টে আছে v3.1 এ যা বদলেছে বা যোগ হয়েছে। আগের কোনো ফিচার মুছে ফেলা হয়নি, ডিজাইনও আগের মতোই।

## ৩৭. v3.0 থেকে v3.1 এ আপডেট

1. আগের ফোল্ডারের `.env` ফাইলটা আলাদা জায়গায় কপি করে রাখুন।
2. নতুন zip খুলে পুরো `wholesale-club` ফোল্ডার আগের জায়গায় বসান, তারপর পুরনো `.env` ফেরত দিন।
3. `.env` এ `APP_LOCALE=bn` থাকলে `APP_LOCALE=en` করে দিন (এখন সাইট প্রথমে ইংরেজিতে খোলে)।
4. VS Code এর টার্মিনালে (PowerShell) চালান:

```powershell
php artisan migrate
php artisan storage:link
php artisan optimize:clear
```

`migrate` যা বানাবে: `products.discount_percent` কলাম, `product_images` টেবিল (আগের প্রতিটা প্রোডাক্টের ছবি নিজে থেকেই এখানে চলে আসে), `card_gateways` টেবিল (ব্যাংক কার্ড গেটওয়ে), আর `payments` টেবিলে `card_gateway_id` ও `gateway_ref`।

5. একদম নতুন করে বসাতে চাইলে: `php artisan migrate:fresh --seed` তারপর `php artisan db:seed --class=DemoSeeder`। ডেমো ডাটা এখন ইংরেজিতে, আর প্রতিটা ডেমো প্রোডাক্টে ৩টা ছবি ও কয়েকটায় ছাড় দেওয়া আছে। লগইন নম্বর ও পাসওয়ার্ড আগের মতোই।

## ৩৮. ভাষা: প্রথমে ইংরেজি, পরে যেকোনো ভাষা

- সাইট, লগইন আর রেজিস্টার পেজ প্রথমবার **English** এ খোলে।
- উপরের **বাং / EN** টগল চাপলে বাংলা হয় (ভারতের দোকানদারের জন্য हिन्दी)। বাছাই করা ভাষা মনে থাকে, লগইনের পরেও।
- লগইন পেজে দেশ বাছাই করলে সেই দেশের ভাষা আসে (বাংলাদেশ = বাংলা, ভারত = हिन्दी, অন্য দেশ = English)।
- ডিফল্ট ভাষা বদলাতে চাইলে: `.env` এ `APP_LOCALE=en` (বা `bn`), তারপর `php artisan optimize:clear`। `APP_FALLBACK_LOCALE=en` সবসময় en রাখবেন।
- কোড: `app/Http/Middleware/SetLocale.php` (ক্রম: সেশন → ইউজারের ভাষা → কুকি → ডিফল্ট)।

## ৩৯. রেজিস্ট্রেশন: সবার আগে দেশ

- রেজিস্টার পেজের প্রথম ঘর **Country / দেশ**। দেশ না বাছাই করলে ফর্ম দেখায় না, শুধু "আগে দেশ বাছাই করুন" লেখা থাকে।
- দেশ বাছাই করলেই পুরো ফর্ম ওই দেশের ভাষায় চলে আসে, আর বিভাগ/জেলা/উপজেলার নামও সেই ভাষায় দেখায়।
- দোকানদারের অ্যাকাউন্টে দেশ (`users.country_id`) আর ভাষা (`users.locale`) সেভ হয়।
- Phase 1 এ সেবা শুধু বাংলাদেশে, তাই অন্য দেশ বাছাই করলে "শুধু বাংলাদেশের জন্য" বার্তা দেখায় (দেশ যোগ/বন্ধ: `database/seeders/CountrySeeder.php`)।
- ফাইল: `resources/views/auth/register.blade.php`, `app/Http/Controllers/Auth/RegisterController.php`, `app/Http/Requests/Shopkeeper/RegisterRequest.php`।

## ৪০. OTP শুধু ফোনে যায়

- OTP আর কখনো স্ক্রিনে দেখায় না। SMS প্রোভাইডার সেট থাকলে কোড সরাসরি দোকানদারের ফোনে যায়, তারপর কোড দিলে রেজিস্ট্রেশন সম্পূর্ণ হয়।
- SMS প্রোভাইডার না থাকলে (টেস্ট মোড) দোকানদার দেখে: "SMS সার্ভিস এখনো চালু হয়নি… সাপোর্টে যোগাযোগ করুন"।
- **নিজের কম্পিউটারে টেস্ট করার সময়** সেটআপ → SMS এ "টেস্ট মোডে OTP স্ক্রিনে দেখাবে" টিক দিলে কোড হলুদ বক্সে দেখাবে। লাইভে অবশ্যই টিক তুলে দেবেন।
- ডেলিভারি OTP এর বেলাতেও একই নিয়ম।

## ৪১. নতুন লোগো

- আপনার দেওয়া লোগো (কোনার সাদা অংশ কেটে, শুধু সোনালি গোল বর্ডারসহ) এখন সব জায়গায়: সাইডবার, লগইন/রেজিস্টার, হোম পেজ, ফেভিকন, অ্যাপ আইকন, PWA।
- ফাইল: `public/images/logo.png`, `logo.webp`, `app-192.png`, `app-512.png`, `public/favicon.png`, `favicon.ico`, `apple-touch-icon.png`।
- অন্য লোগো দিতে চাইলে কোড লাগবে না: সুপার অ্যাডমিন → সেটআপ → লোগো ও নাম থেকে আপলোড করুন (স্বচ্ছ PNG সবচেয়ে ভালো)।

## ৪২. প্রোডাক্ট: ছাড় % আর যত খুশি ছবি

সুপার অ্যাডমিন → প্রোডাক্ট → নতুন / এডিট:

- **ছাড় (%)**: ০ থেকে ৯০। প্রিসেট বাটন (৫%, ১০%…) আছে। ডান পাশে সাথে সাথে দেখায় দোকানদার কত দামে কিনবে।
- ছাড় থাকলে দোকানদারের প্রোডাক্ট কার্ডে লাল "-১০%" ব্যাজ, আসল দাম কাটা, আর "সাশ্রয়" দেখায়। কার্ট, চেকআউট, অর্ডার, কুপন, ভাউচার সব ছাড়ের দামেই হিসাব হয়।
- **ছবি**: একসাথে ১০টা করে যত খুশি। প্রথম ছবিটা মূল ছবি; টেনে এনে ক্রম বদলানো যায়, "মুছুন" টিক দিয়ে সেভ করলে ছবি মুছে যায়। ছবি নিজে থেকেই ছোট হয়ে webp এ সেভ হয়।
- দোকানদারের প্রোডাক্ট পেজে কার্ডের উপর **মাউস নিলে** ছবিগুলো একটার পর একটা স্লাইড হয় (মাউস ডানে-বামে নিলে সেই ছবি), **মোবাইলে আঙুল দিয়ে সোয়াইপ** বা ট্যাপ করলে পরের ছবি। নিচে ডট দেখায় কোনটা চলছে।
- ফাইল: `resources/views/admin/products/form.blade.php`, `app/Http/Controllers/Admin/ProductController.php`, `app/Models/Product.php` (`salePrice()`), `app/Models/ProductImage.php`, `resources/views/shopkeeper/catalog.blade.php`, স্লাইডের JS: `resources/js/app.js` এর `productGallery`।

## ৪৩. পেমেন্ট গেটওয়ে: বিকাশ, নগদ, SSLCommerz, aamarPay, shurjoPay, সব ব্যাংক

সুপার অ্যাডমিন → **সেটআপ → পেমেন্ট গেটওয়ে**। প্রতিটা গেটওয়ের আলাদা কার্ড, তাতে আছে: চালু/বন্ধ, স্যান্ডবক্স (টেস্ট), সব দরকারি ঘর, গেটওয়েকে যে URL দিতে হবে (কপি বাটনসহ), "এই তথ্য কোথা থেকে পাবেন" ধাপে ধাপে, আর **সংযোগ পরীক্ষা** বাটন। গোপন ঘর (পাসওয়ার্ড, কী) ডাটাবেসে এনক্রিপ্ট হয়ে থাকে, ফাঁকা রাখলে আগের মান থাকে।

| গেটওয়ে | যা লাগবে | দোকানদার কী দেখে |
|---|---|---|
| **বিকাশ** (Tokenized Checkout) | Username, Password, App Key, App Secret | বিকাশ নম্বর → OTP → PIN |
| **নগদ** (Merchant API) | Merchant ID, Merchant Number, নগদের PG Public Key, আপনার Merchant Private Key | নগদ নম্বর → OTP → PIN |
| **SSLCommerz** | Store ID, Store Password | বিকাশ/নগদ/রকেট/উপায়/সব কার্ড/নেট ব্যাংকিং |
| **aamarPay** | Store ID, Signature Key | একই রকম সব মাধ্যম |
| **shurjoPay** | Username, Password, Order Prefix | একই রকম সব মাধ্যম |
| **ব্যাংক কার্ড** (যত খুশি ব্যাংক) | Gateway URL, Merchant ID, API Password | ব্যাংকের নিজের Visa/Mastercard পেজ (3D Secure OTP) |

**নগদের কী বানানো:** নগদ আপনাকে তাদের পাবলিক কী দেবে। আপনার নিজের কী-জোড়া বানাতে Git Bash বা যেকোনো টার্মিনালে:

```bash
openssl genrsa -out merchant_private.pem 2048
openssl rsa -in merchant_private.pem -pubout -out merchant_public.pem
```

`merchant_public.pem` নগদকে দিন, `merchant_private.pem` এর পুরো লেখা সেটআপ পেজে "Merchant Private Key" ঘরে পেস্ট করুন।

**ব্যাংক কার্ড গেটওয়ে:** একই পেজের নিচে "+ ব্যাংক যোগ করুন"। ব্যাংকের নাম তালিকা থেকে বাছাই করা যায় (বাংলাদেশের সব তফসিলি ব্যাংক আছে) বা লিখে দেওয়া যায়। EBL, City, BRAC, Prime, MTB সহ অনেক ব্যাংক Mastercard Gateway (MPGS) দেয়; তারা Gateway URL, Merchant ID আর API Password দেয়। যেসব ব্যাংক এটা দেয় না (যেমন ডাচ-বাংলা নেক্সাস, ইসলামী ব্যাংক), তাদের কার্ড আর ইন্টারনেট ব্যাংকিং SSLCommerz / aamarPay / shurjoPay দিয়েই চলে।

**রকেট ও উপায়:** এদের সরাসরি পাবলিক মার্চেন্ট API নেই। এগুলো SSLCommerz / aamarPay / shurjoPay এর ভেতরে চলে, অথবা ম্যানুয়াল (নম্বরে পাঠিয়ে TrxID) পদ্ধতিতে।

**ম্যানুয়াল ব্যাংক অ্যাকাউন্ট:** সুপার অ্যাডমিন → পেমেন্ট অ্যাকাউন্ট → নতুন → "ব্যাংক / কার্ড"। ব্যাংকের নামের ঘরে বাংলাদেশের সব ব্যাংকের তালিকা আসে; মোবাইল ব্যাংকিংয়ে bKash, Nagad, Rocket, Upay, mCash, CellFin, Tap, OK Wallet ইত্যাদি।

**নিরাপত্তা:** কোনো গেটওয়ের পেমেন্টেই ব্রাউজারের কথায় টাকা যোগ হয় না। গেটওয়ে ফেরত পাঠালে সার্ভার গেটওয়েকে আবার জিজ্ঞেস করে (verify API), টাকার পরিমাণ আর অর্ডার আইডি মিললে তবেই টাকা যোগ হয়, একই পেমেন্ট দুবার এলেও একবারই। কলব্যাক মিস হলে `php artisan schedule:work` প্রতি ১০ মিনিটে নিজে মিলিয়ে নেয়। সব ফেরত আসা হিট "IPN লগ" এ থাকে।

ফাইল: `app/Support/GatewayCatalog.php` (সেটআপ পেজের সব ঘর ও নির্দেশনা), `app/Support/Gateway.php`, `app/Services/Gateways/` (Nagad, Aamarpay, Shurjopay, Mpgs), `app/Services/PaymentService.php`, `app/Http/Controllers/Payment/GatewayController.php`, `app/Http/Controllers/Admin/CardGatewayController.php`, `app/Support/BdBanks.php` (ব্যাংকের তালিকা)।

> আসল টাকা নিতে প্রতিটা গেটওয়ের **মার্চেন্ট অ্যাকাউন্ট** লাগে (ট্রেড লাইসেন্স, ব্যাংক অ্যাকাউন্ট, ওয়েবসাইট দিয়ে আবেদন)। তারা যে তথ্য দেবে সেটা বসালেই চালু, কোড বদলাতে হবে না। লাইভে যাওয়ার আগে প্রতিটা গেটওয়ে স্যান্ডবক্সে একবার পুরো পেমেন্ট করে দেখে নিন।

## ৪৪. SMS API: সব প্রোভাইডার, সব ঘর

সুপার অ্যাডমিন → **সেটআপ → SMS / OTP**

- তৈরি প্রোভাইডার: **BulkSMSBD**, **Alpha SMS (sms.net.bd)**, **Greenweb**, **SSL Wireless**, **Twilio** (বিদেশি নম্বর)। প্রতিটা বাছাই করলে নিচে লেখা থাকে কোথা থেকে কী আনতে হবে।
- **অন্য যেকোনো** (MiMSMS, Muthofun, ElitBuzz, Banglalink, Robi, যেকোনো কোম্পানি): API URL, GET/POST, Body (Form / JSON / URL), প্যারামিটার (প্রতি লাইনে `key=value`), হেডার, Authentication (Basic / Bearer), Username, Password, API Key, Sender ID, সফল চেনার লেখা — সব ঘর আছে।
- প্লেসহোল্ডার: `{api_key}` `{sender_id}` `{username}` `{password}` `{phone}` (8801…) `{phone11}` (01…) `{phone_plus}` (+880…) `{message}` `{type}` (unicode/text) `{unicode}` (1/0)।
- উদাহরণ (JSON POST):

```text
API URL: https://api.provider.com/sms/send
Method: POST, Body: JSON, Authentication: Bearer
প্যারামিটার:
to={phone}
message={message}
sender={sender_id}
সফল হলে উত্তরে: success
```

- "বাংলা SMS (Unicode)" টিক থাকলে বাংলা লেখা ঠিকভাবে যায়।
- সেভ করে ডান পাশের **টেস্ট SMS পাঠান** দিয়ে নিজের নম্বরে দেখুন। না গেলে মেনু → SMS লগ এ প্রোভাইডারের উত্তর দেখা যায়।
- ফাইল: `app/Services/Sms/` (প্রতিটা প্রোভাইডারের ক্লাস, `CustomHttpDriver.php` = অন্য যেকোনো), `app/Services/SmsService.php`।

## ৪৫. অ্যাপ ডাউনলোড: ল্যাপটপ, APK, Play Store

সুপার অ্যাডমিন → **সেটআপ → অ্যাপ ডাউনলোড**

- **ল্যাপটপ / কম্পিউটার অ্যাপ**: `.exe`, `.msi`, `.zip`, `.dmg`, `.appimage`, `.deb` ফাইল আপলোড করুন (সর্বোচ্চ ২০০ MB), অথবা ফাইলের বদলে বাইরের লিংক (Microsoft Store / Google Drive)।
- **Android অ্যাপ (APK)**: `.apk`, `.aab` বা `.zip`।
- **Google Play Store** লিংক।
- হেডারের **"অ্যাপ নিন"** বাটন চাপলে সুন্দর একটা পপআপ খোলে, তিনটা অপশন পাশাপাশি। যে ডিভাইস থেকে খুলছে (ল্যাপটপ না ফোন) সেটাতে "আপনার ডিভাইসের জন্য" লেখা থাকে। চাপলেই সাথে সাথে ডাউনলোড শুরু হয়। মোবাইলে পপআপ নিচ থেকে ওঠে।
- বড় ফাইল আপলোড না হলে XAMPP এর `php.ini` তে `upload_max_filesize = 256M` ও `post_max_size = 256M` করুন, তারপর Apache রিস্টার্ট (আর `php artisan serve` চালালে সেটাও বন্ধ করে আবার চালু)।

**APK আর WebView অ্যাপের ভেতরে "অ্যাপ নিন" লুকানো:**

1. **সবচেয়ে সহজ:** Google AI Studio (বা যেকোনো WebView বিল্ডার) এ ওয়েবসাইটের লিংক হিসেবে দিন `https://আপনার-সাইট/?app=1`। একবার এভাবে খুললে অ্যাপ সেটা মনে রাখে, লগইনের পরের কোনো পেজেই বাটন আসে না। বাকি সব একই থাকে।
2. অথবা WebView এর User-Agent এ `WholesaleClubApp` লেখাটা যোগ করুন (লেখাটা সেটআপ পেজ থেকে বদলানো যায়)।
3. Android WebView ও Electron ডেস্কটপ অ্যাপ নিজে থেকেই চেনা যায়, আর হোমস্ক্রিনে ইনস্টল করা ওয়েব অ্যাপেও (PWA) বাটন লুকানো থাকে।
4. সাধারণ ব্রাউজারে আবার বাটন ফিরিয়ে আনতে `?app=0` দিয়ে একবার খুলুন।

ফাইল: `resources/views/partials/get-app.blade.php`, `app/Support/Brand.php` (`inApp()`), `app/Http/Middleware/DetectAppShell.php`, `app/Http/Controllers/AppController.php`।

## ৪৬. টেস্ট ও দ্রুত সমাধান (v3.1)

- সব টেস্ট: `php artisan test` (৩৪টা)। নতুনগুলো `tests/Feature/V31FeaturesTest.php`: ছাড়ের দাম অর্ডারে, একাধিক ছবি আপলোড ও ক্রম বদল, দেশ ছাড়া রেজিস্ট্রেশন না হওয়া, OTP স্ক্রিনে না দেখানো, অ্যাপের ভেতরে বাটন লুকানো ও ডেস্কটপ ডাউনলোড, নগদ (সিগনেচারসহ), aamarPay, shurjoPay (টাকা কম এলে যোগ হয় না), ব্যাংক কার্ড, কাস্টম SMS API।
- প্রোডাক্টের ছবি না দেখালে: `php artisan storage:link` (একবারই)। ছবির লিংক এখন যে ঠিকানায় সাইট খুলছেন সেটা দিয়েই বানানো হয়, তাই `localhost` বা `127.0.0.1` যেটাই হোক ছবি ভাঙবে না।
- সাইট বাংলায় খুলছে অথচ ইংরেজি চান: ব্রাউজারে EN চাপুন (আগের বাছাই কুকিতে মনে আছে), অথবা `.env` এ `APP_LOCALE=en` দেখে `php artisan optimize:clear`।
- রেজিস্ট্রেশনে OTP আসছে না: সেটআপ → SMS এ প্রোভাইডার ও API key দিন। শুধু টেস্টের জন্য "টেস্ট মোডে OTP স্ক্রিনে দেখাবে" টিক দিন।
- কোনো গেটওয়ে চেকআউটে না দেখালে: সেটআপ → পেমেন্ট গেটওয়ে তে সেটার "চালু করুন" টিক আছে কিনা, সব ঘর দেওয়া আছে কিনা (উপরে সবুজ বিন্দু) দেখুন, তারপর "সংযোগ পরীক্ষা"।
- নতুন ক্লাস/পেজে এরর: `composer dump-autoload` তারপর `php artisan optimize:clear`, ব্রাউজারে Ctrl+F5।

# পার্ট ৫: v4.0 — ক্রেডিট যাচাই, ফিল্ড টিম, ক্যাশব্যাক, প্রফিট, চার্জ, ৬৪ জেলার শপ রিপোর্ট

"Credit-Based E-Commerce & Digital Transaction System" স্পেসিফিকেশনের ১২টা অংশ আর ৬৪ জেলার শপ ম্যানেজার রিপোর্ট এই পার্টে। এখানে **কাস্টমার মানে দোকানদার**। আগের কোনো ফিচার মুছে ফেলা হয়নি।

## ৪৭. v3.1 থেকে v4.0 এ আপডেট

1. আগের ফোল্ডারের `.env` ফাইলটা আলাদা জায়গায় কপি করে রাখুন।
2. নতুন zip খুলে `wholesale-club` ফোল্ডার আগের জায়গায় বসান, পুরনো `.env` ফেরত দিন।
3. VS Code টার্মিনালে (PowerShell):

```powershell
php artisan migrate
php artisan optimize:clear
```

`migrate` যা বানায়: `field_verifications`, `field_visits`, `cashback_offers`, `cashback_offer_product`, `cashback_awards`, `profit_runs`, `profit_distributions` টেবিল; `orders` এ ডেলিভারি চার্জ, ক্যাশব্যাক, সম্ভাব্য ডেলিভারি, শিপড, কুরিয়ার, ট্র্যাকিং ও `client_key`; `products` এ ক্যাশ/ক্রেডিটের ডেলিভারি দিন; `wallet_transactions` ও `credit_transactions` এ ইউনিক `txn_no`; `users` এ `supervisor_id`, `field_area`।

**গুরুত্বপূর্ণ:** আগে যাদের ক্রেডিট লিমিট দেওয়া ছিল (অনুমোদিত দোকানদার), migrate তাদের নিজে থেকেই "যাচাইকৃত" ধরে নেয়, তাই তাদের ক্রেডিট বন্ধ হয় না। নতুনদের ক্রেডিট পেতে এখন ফিল্ড অফিসারের যাচাই লাগবে।

4. নতুন করে ডেমোসহ বসাতে: `php artisan migrate:fresh --seed` তারপর `php artisan db:seed --class=DemoSeeder`।
5. প্রফিট অটো বিতরণ, কিস্তি রিমাইন্ডার ইত্যাদির জন্য আলাদা টার্মিনালে `php artisan schedule:work` চালু রাখুন (cPanel এ প্রতি মিনিটে `php artisan schedule:run` cron)।

### নতুন ডেমো লগইন (সব /admin/login দিয়ে)

| রোল | মোবাইল | পাসওয়ার্ড |
|---|---|---|
| সুপার অ্যাডমিন (মালিক) | 01700000000 | admin12345 |
| অ্যাডমিন (অফিস) | 01711111111 | admin12345 |
| ফিল্ড ম্যানেজার | 01611111111 | field12345 |
| ফিল্ড অফিসার | 01622222222, 01633333333 | field12345 |
| শপ ম্যানেজার | 01811111111, 01822222222 | manager123 |
| দোকানদার (/login) | 01911111111, 01922222222, 01944444444 | shop12345 |

## ৪৮. রোল ও পারমিশন (স্পেক ১১)

| রোল | কী পারে | কী পারে না |
|---|---|---|
| সুপার অ্যাডমিন | সব কিছু: সেটিংস, পেমেন্ট গেটওয়ে কী, SMS API, ফিচার পারমিশন, ওয়ালেট অ্যাডজাস্ট, অ্যাডমিন তৈরি | — |
| অ্যাডমিন | সব দোকান/অর্ডার/পেমেন্ট, ক্রেডিট অনুমোদন, ক্যাশব্যাক অফার, প্রফিট দেখা ও চালানো, রিপোর্ট | সেটিংস, গেটওয়ে কী, ফিচার পারমিশন, ওয়ালেট অ্যাডজাস্ট, অ্যাডমিন তৈরি |
| শপ ম্যানেজার | নিজের শপের দোকানদার, অর্ডার, স্টক, কিস্তি আদায়, নিজের শপ রিপোর্ট | অন্য শপের কিছু |
| ফিল্ড ম্যানেজার | নিজের টিমের অফিসার তৈরি, যাচাই অ্যাসাইন, রিপোর্ট রিভিউ, পারফরম্যান্স | অনুমোদন, কোনো টাকা/গেটওয়ে সেটিং |
| ফিল্ড অফিসার | শুধু নিজের ভিজিট তালিকা ও রিপোর্ট জমা | অর্ডার, পেমেন্ট, সেটিং — সব 403 |
| দোকানদার | কেনাকাটা, ক্রেডিট আবেদন, কিস্তি, ওয়ালেট | — |

- অ্যাডমিন তৈরি: মেনু → অ্যাডমিন ইউজার (শুধু সুপার অ্যাডমিন)। ফিল্ড ম্যানেজার/অফিসার তৈরি: মেনু → ফিল্ড টিম।
- কোড: রোল চেক `app/Models/User.php` (`isAdmin()`, `isFieldOfficer()`…), রুট ভাগ `routes/web.php` (role: মিডলওয়্যার), মেনু `app/View/Composers/PanelComposer.php`।

## ৪৯. ফিল্ড অফিসার দিয়ে ক্রেডিট যাচাই (স্পেক ১ ও ২)

ধাপ:
1. **আবেদন:** দোকানদার "ক্রেডিট অ্যাকাউন্ট" পেজে লিমিট (২,০০০ / ৫,০০০ / ১০,০০০ / ২০,০০০) বেছে আবেদন করে। অথবা অ্যাডমিন দোকানদারের পেজ থেকে "যাচাই শুরু করুন"।
2. **অ্যাসাইন:** ফিল্ড ম্যানেজার (বা অ্যাডমিন) একজন অফিসার আর তারিখ দেন। দোকানদার SMS পায়।
3. **ভিজিট:** অফিসার মোবাইলে "ভিজিট রিপোর্ট" খোলে, দোকানের সামনে GPS লোকেশন নেয়, ছবি তোলে, চেকলিস্ট (দোকান আছে, মালিক, NID, ট্রেড লাইসেন্স), ব্যবসার তথ্য, রেটিং আর লিমিট সুপারিশ দেয়।
4. **রিভিউ:** ফিল্ড ম্যানেজার দেখে অ্যাডমিনকে পাঠান বা অফিসারকে ফেরত পাঠান।
5. **অনুমোদন:** অ্যাডমিন চূড়ান্ত লিমিট দিয়ে অনুমোদন করেন। তখনই ক্রেডিট লিমিট সেট হয়, ক্রেডিট চালু হয়, দোকানদার SMS পায়।

- এর আগে কেউ ক্রেডিটে কিনতে পারবে না (চেকআউটে ক্রেডিট অপশন ধূসর, কারণ লেখা থাকে)।
- যাচাই বাতিল: দোকানদারের পেজে "যাচাই বাতিলের কারণ" দিয়ে বাতিল।
- সেটিং (সেটিংস → ক্রেডিট নিয়ম ও ফিল্ড যাচাই): যাচাই বাধ্যতামূলক কিনা, লিমিটের অপশন, GPS/ছবি বাধ্যতামূলক কিনা, ফিল্ড ম্যানেজারের রিভিউ।
- কোড: `app/Services/FieldVerificationService.php`, `app/Http/Controllers/Field/*`, ভিউ `resources/views/field/*`।

## ৫০. ক্রেডিট নিয়ম: আগের বকেয়া থাকলে নতুন ক্রেডিট নয় (স্পেক ৩)

আগের কোনো ক্রেডিট কেনাকাটার কিস্তি পুরো শোধ না হলে, লিমিট বাকি থাকলেও নতুন ক্রেডিট কেনা বন্ধ। চেকআউট আর ক্রেডিট পেজে কারণ ও বাকি টাকা দেখায়। সেটিংস থেকে বন্ধ করা যায় (`credit_single_open_purchase`)। কোড: `CreditService::eligibility()`।

## ৫১. প্রতিটি কেনায় ভাউচার, সার্ভিস ও ডেলিভারি চার্জ (স্পেক ৪ ও ৬)

- এখন ওয়ালেট, অনলাইন, ম্যানুয়াল, ক্রেডিট সব অর্ডারে ভাউচার PDF হয়। তাতে থাকে: ইউনিক ভাউচার নং, দোকানদার, প্রোডাক্ট, কেনার টাকা, পেমেন্ট মেথড, সার্ভিস চার্জ, ডেলিভারি চার্জ, মোট পরিশোধযোগ্য, কেনার তারিখ, পেমেন্ট স্ট্যাটাস, ডেলিভারি স্ট্যাটাস, ক্যাশব্যাক, ট্র্যাকিং।
- সেটিংস → "ভাউচারের চার্জ ও ডেলিভারি": ক্যাশ কেনায় সার্ভিস চার্জ (% বা ফিক্সড), ক্যাশ ও ক্রেডিটের আলাদা ডেলিভারি চার্জ, এত টাকার বেশি হলে ফ্রি, ক্যাশ ও ক্রেডিটের আলাদা ডেলিভারি দিন। প্রোডাক্ট এডিটে প্রতিটা প্রোডাক্টের নিজের দিনও দেওয়া যায়।
- ক্রেডিটের সার্ভিস চার্জ আগের মতো কিস্তি প্ল্যানে।
- চেকআউটে মেথড বদলালেই চার্জ, মোট, সম্ভাব্য ডেলিভারির তারিখ আর ক্যাশব্যাক বদলে দেখায়।
- কোড: `app/Support/Charges.php`, ভাউচার `resources/views/voucher/pdf.blade.php`।

## ৫২. অর্ডার: শিপড ও ট্র্যাকিং (স্পেক ৯)

স্ট্যাটাস: Pending → Confirmed → Processing → **Shipped** → Delivered। Shipped করার সময় কুরিয়ার আর ট্র্যাকিং নম্বর দেওয়া যায়, দোকানদার SMS পায় আর অর্ডার পেজে দেখে। একই ফর্ম দুবার সাবমিট হলে (ডাবল ক্লিক) দ্বিতীয় অর্ডার হয় না (`client_key`)।

## ৫৩. ক্যাশব্যাক (স্পেক ৭)

মেনু → ক্যাশব্যাক → নতুন অফার:
- ধরন: % (সর্বোচ্চ সীমাসহ) বা ফিক্সড টাকা; সর্বনিম্ন কেনা; সব প্রোডাক্ট বা নির্দিষ্ট প্রোডাক্ট; ক্যাম্পেইনের নাম; শুরু ও শেষ তারিখ; জনপ্রতি কতবার; মোট বাজেট।
- কোন কেনায়: শুধু মেইন ব্যালেন্স (ডিফল্ট), মেইন ব্যালেন্স + অনলাইন, শুধু ক্রেডিট, সব।
- ক্রেডিট কেনার ক্যাশব্যাক আলাদা সুইচে (সেটিংস → ক্যাশব্যাক নিয়ম), বন্ধ থাকলে ক্রেডিটে কখনো ক্যাশব্যাক নয়।
- ক্যাশব্যাক জমা হয় ডেলিভারির পর (ক্রেডিটে সব কিস্তি শোধের পর), অর্ডার বাতিল হলে বাতিল। দোকানদারভিত্তিক হিস্টরি ক্যাশব্যাক পেজের নিচে।
- কোড: `app/Services/CashbackService.php`।

## ৫৪. মেইন ব্যালেন্সে প্রফিট (স্পেক ৫)

মেনু → প্রফিট:
- চালু/বন্ধ, হার (% অথবা প্রতি ১,০০০ টাকায় কত টাকা), দৈনিক/সাপ্তাহিক/মাসিক, কোন ব্যালেন্সে হিসাব (পিরিয়ডের সর্বনিম্ন — সুপারিশকৃত, বা বর্তমান), সর্বনিম্ন ব্যালেন্স, জনপ্রতি সর্বোচ্চ, শুধু অনুমোদিত দোকানদার। সেটিং বদলাতে পারেন শুধু সুপার অ্যাডমিন।
- পরের বিতরণের প্রিভিউ, "এখনই বিতরণ করুন" বাটন, বিতরণের হিস্টরি আর দোকানদারভিত্তিক রিপোর্ট।
- রাত ১২:৪৫ এ অটো (`wallet:distribute-profit`, `schedule:work` লাগবে)। একই পিরিয়ডে দুবার কখনো দেওয়া হয় না।
- কোড: `app/Services/ProfitService.php`।

## ৫৫. পেমেন্ট গেটওয়ে ম্যানেজমেন্ট (স্পেক ৮)

সেটআপ → পেমেন্ট গেটওয়ে তে প্রতিটা গেটওয়ের "নাম, লোগো, চার্জ ও ডিপোজিট লিমিট": চেকআউটে দেখানোর নাম, নিজের লোগো, ট্রানজ্যাকশন চার্জ (% + ফিক্সড), সর্বনিম্ন/সর্বোচ্চ জমা। আগের মতো চালু/বন্ধ, API/Secret key, Merchant ID, Sandbox/Live, Callback/Webhook URL আছে।

- চার্জ দোকানদার দেবে কিনা: সেটিংস → "চার্জ কে দেবে"। দোকানদার হলে টাকার সাথে যোগ হয়, ওয়ালেটে জমা হয় শুধু আসল টাকা।
- **Stripe** (ইন্টারন্যাশনাল কার্ড) যোগ হয়েছে: Secret key, Webhook secret, মুদ্রা ও রেট। Webhook সিগনেচার যাচাই হয়, Stripe সার্ভার থেকে টাকা মিলিয়ে তবেই জমা।
- **গেটওয়ে রিপোর্ট** (মেনু): প্রতিটা গেটওয়ের সফল/ব্যর্থ/অপেক্ষমাণ, সফলতার হার, টাকা, চার্জ; ম্যানুয়াল বিকাশ/নগদ/রকেট/উপায়/ব্যাংক অ্যাকাউন্টের হিসাব আলাদা।
- রকেট ও উপায়: এদের নিজস্ব পাবলিক API নেই। SSLCommerz/aamarPay/shurjoPay এর ভেতর দিয়ে চলে, অথবা ম্যানুয়াল অ্যাকাউন্ট (TrxID)।
- আসল টাকা নিতে প্রতিটা গেটওয়ের মার্চেন্ট অ্যাকাউন্ট লাগবে। Stripe বাংলাদেশি কোম্পানিকে সরাসরি অ্যাকাউন্ট দেয় না, বিদেশে রেজিস্টার্ড কোম্পানি লাগে।

## ৫৬. অ্যাডমিন ড্যাশবোর্ডের "ব্যবসার সারসংক্ষেপ" (স্পেক ১০)

মোট কাস্টমার, ভেরিফায়েড, ভেরিফিকেশন বাকি, মোট ক্রেডিট ইস্যু, মোট বকেয়া ক্রেডিট, মোট মেইন ব্যালেন্স, মোট লেনদেন, মোট বিক্রি, সার্ভিস চার্জ আদায়, ক্যাশব্যাক ও প্রফিট বিতরণ, গেটওয়ে লেনদেন, আর ফিল্ড অফিসার পারফরম্যান্স টেবিল। প্রতিটা টাইলে ক্লিক করলে বিস্তারিত পেজ। কোড: `app/Http/Controllers/Admin/DashboardController.php`।

## ৫৭. ৬৪ জেলার শপ ম্যানেজার ও শপ রিপোর্ট

- **৬৪ জেলায় শপ:** মেনু → শপ → "৬৪ জেলায় শপ তৈরি"। যে জেলায় শপ নেই, তার জেলা সদরে একটা করে শপ হয়। যে উপজেলায় নিজের শপ নেই, সেখানকার দোকানদার রেজিস্ট্রেশনে নিজের জেলার শপ পায়।
- **ম্যানেজার:** মেনু → শপ ম্যানেজার → নতুন ম্যানেজার (মোবাইল ও পাসওয়ার্ড), তারপর শপ এডিটে ম্যানেজার বাছাই। প্রত্যেক ম্যানেজার /admin/login দিয়ে নিজের প্যানেলে ঢোকেন, শুধু নিজের শপ দেখেন।
- **আমার শপ রিপোর্ট** (ম্যানেজারের মেনু): মাস বা যেকোনো তারিখ থেকে তারিখ বাছাই। দেখায় মোট বিক্রি, ক্যাশ/ক্রেডিট বিক্রি, স্টকে কত প্রোডাক্ট যোগ হয়েছে, কত পণ্য বিক্রি, কিস্তি আদায়, চার্জ, নতুন দোকানদার, প্রতিদিনের বিক্রি ও আদায়ের চার্ট, কোন প্রোডাক্ট কত বিক্রি, স্টক যোগের তালিকা, প্রতিটা অর্ডারের রসিদ (ইনভয়েস প্রিন্ট বাটনসহ) আর প্রতিটা আদায়ের রসিদ।
- **প্রিন্ট / PDF:** "প্রিন্ট / PDF" বাটন রিপোর্টটা প্রিন্টযোগ্য পাতায় খোলে (ম্যানেজার ও অ্যাডমিনের স্বাক্ষরের জায়গাসহ)। ব্রাউজারের Print থেকে প্রিন্টার বা "Save as PDF"।
- **অ্যাডমিন:** "শপ ম্যানেজার রিপোর্ট" পেজে সব শপের তুলনা (বিক্রি অনুযায়ী র‍্যাংকিং, জেলা কভারেজ, কোন শপে ম্যানেজার নেই), প্রতিটা শপের রিপোর্ট ও প্রিন্ট।
- ফিচার পারমিশন থেকে ম্যানেজারদের জন্য রিপোর্ট বন্ধ করা যায় (`mg.shop_report`)।
- কোড: `app/Services/ShopReportService.php`, `app/Http/Controllers/Admin/ShopReportController.php`, ভিউ `resources/views/admin/shop-reports/*`।

## ৫৮. সিকিউরিটি (স্পেক ১২)

- প্রতিটা ওয়ালেট ও ক্রেডিট লেনদেনের ইউনিক লেনদেন আইডি (`WT…`, `CT…`), প্রতিটা ভাউচার ও পেমেন্টের ইউনিক নম্বর।
- অনলাইন পেমেন্ট সবসময় গেটওয়ের সার্ভার থেকে যাচাই হয়, টাকা না মিললে জমা হয় না, একই পেমেন্ট দুবার জমা হয় না।
- একই TrxID দুবার জমা দেওয়া যায় না, একই অর্ডার দুবার হয় না।
- লেনদেন ও পরিশোধের ইতিহাস: দোকানদারের ওয়ালেট ও ক্রেডিট পেজে, অ্যাডমিনে পেমেন্ট ও ওয়ালেট লেনদেনে।
- অ্যাক্টিভিটি লগ: অ্যাডমিন, ফিল্ড ম্যানেজার, ফিল্ড অফিসার সবার কাজ লগে থাকে। লগ পেজে রোল দিয়ে ফিল্টার করা যায়।

## ৫৯. টেস্ট ও দ্রুত সমাধান (v4.0)

- সব টেস্ট: `php artisan test` (৪৪টা)। নতুনগুলো `tests/Feature/V40FeaturesTest.php`: ফিল্ড যাচাই থেকে অনুমোদন, রোলের বাধা, বকেয়া থাকলে ক্রেডিট বন্ধ, চার্জ ও ভাউচার, ক্যাশব্যাক, প্রফিট একবারই, গেটওয়ে চার্জ/লিমিট, Stripe webhook, শপ রিপোর্ট ও ৬৪ জেলা। `UiSmokeTest` তিন ভাষায় সব রোলের সব পেজ খুলে দেখে।
- দোকানদার ক্রেডিটে কিনতে পারছে না: তার পেজে "ক্রেডিট যাচাই" দেখুন। যাচাই না হলে ফিল্ড অফিসার পাঠান অথবা সেটিংসে যাচাই বাধ্যতামূলক বন্ধ করুন। আগের ক্রেডিটের বকেয়া থাকলেও বন্ধ থাকে।
- ফিল্ড অফিসারের লোকেশন আসছে না: মোবাইলে লোকেশন চালু ও ব্রাউজারে পারমিশন দিন। লাইভ সাইটে GPS শুধু https এ কাজ করে।
- প্রফিট অটো যাচ্ছে না: প্রফিট চালু কিনা আর `schedule:work` চলছে কিনা দেখুন। হাতে দিতে "এখনই বিতরণ করুন"।
- নতুন পেজে এরর: `composer dump-autoload`, `php artisan optimize:clear`, ব্রাউজারে Ctrl+F5।

# পার্ট ৬: v4.1 — শপ ম্যানেজারের প্রোডাক্ট ও ক্রয়, বিক্রির উপর ম্যানেজারের প্রফিট ও উইথড্র, দোকানদারভিত্তিক প্রফিট রেট

আগের সব ফিচার যেমন ছিল তেমনই আছে। এই পার্টে শুধু নতুন যোগ হওয়া অংশগুলো।

## ৬০. v4.0 থেকে v4.1 এ আপডেট

1. আগের ফোল্ডারের `.env` ফাইলটা আলাদা জায়গায় কপি করে রাখুন। **এর `APP_KEY` কখনো বদলাবেন না।**
2. নতুন zip খুলে `wholesale-club` ফোল্ডার আগের জায়গায় বসান, পুরনো `.env` ফেরত দিন।
3. VS Code টার্মিনালে (PowerShell):

```powershell
php artisan migrate
php artisan optimize:clear
```

`migrate` যা বানায়: `manager_commissions` (ম্যানেজারের মাসিক প্রফিট) ও `manager_withdrawals` (উইথড্র) টেবিল; `products` এ `created_by`, `shop_id`, `cost_price` (শেষ কেনা দাম); `stock_movements` এ `unit_cost`, `supplier`, `invoice_no`; `shopkeeper_profiles` এ `profit_rate`; `profit_distributions` এ `rate`; `users` এ `commission_rate`।

4. ম্যানেজারের মাসিক প্রফিট অটো জমার জন্য `php artisan schedule:work` চালু রাখুন (প্রতিদিন রাত ১টায় `manager:commission` চলে, গত মাসের প্রফিট একবারই জমা করে)।
5. নতুন করে ডেমোসহ: `php artisan migrate:fresh --seed` তারপর `php artisan db:seed --class=DemoSeeder`। ডেমোতে Savar Shop এর ম্যানেজার (01811111111 / manager123) এর নিজের যোগ করা প্রোডাক্ট "Red Lentil", ক্রয়, গত মাসের প্রফিট ৳২,৭৭৫, একটা পরিশোধিত আর একটা অপেক্ষমাণ উইথড্র আছে; দোকানদার 01911111111 এর আলাদা প্রফিট রেট ০.৭৫%।

## ৬১. শপ ম্যানেজার নিজে প্রোডাক্ট যোগ করতে পারে

- ম্যানেজারের মেনু → প্রোডাক্ট → "+ নতুন প্রোডাক্ট"। নাম, SKU, ক্যাটাগরি, বিক্রির দাম, ছাড়, ছবি সব আগের মতো।
- নতুন কার্ড **"কেনা দাম ও স্টক"**: কেনা দাম (প্রতি ইউনিট), প্রথম স্টকের পরিমাণ, সাপ্লায়ার, চালান নং। পরিমাণ দিলে প্রোডাক্টটা সাথে সাথে ম্যানেজারের শপের স্টকে যোগ হয় আর ক্রয় হিসাবে ওঠে। বিক্রির দাম আর কেনা দাম দিলে "প্রতি ইউনিটে লাভ" দেখায়।
- ম্যানেজার শুধু **নিজের যোগ করা** প্রোডাক্ট এডিট করতে পারে, অ্যাডমিনের বা অন্য ম্যানেজারের প্রোডাক্ট না। ডিলিট শুধু অ্যাডমিন।
- প্রোডাক্ট তালিকায় "শুধু আমার যোগ করা" ফিল্টার; অ্যাডমিনের তালিকায় "শপ ম্যানেজারের যোগ করা" ফিল্টার আর প্রতিটা প্রোডাক্টে কে যোগ করেছে ও শেষ কেনা দাম।
- ফিচার পারমিশনে বন্ধ করা যায়: `mg.product_add`।
- কোড: `app/Http/Controllers/Admin/ProductController.php`, `app/Http/Requests/Admin/ProductRequest.php`, ভিউ `resources/views/admin/products/form.blade.php`।

## ৬২. ক্রয় হিসাব: কোন প্রোডাক্ট কবে কত দিয়ে কেনা

- মেনু → ইনভেন্টরি → **ক্রয় হিসাব**। বাম পাশে "নতুন ক্রয়" ফর্ম: প্রোডাক্ট, পরিমাণ, কেনা দাম, সাপ্লায়ার, চালান নং। সেভ করলে স্টকে যোগ হয় আর প্রোডাক্টের "শেষ কেনা দাম" আপডেট হয়।
- উপরে মোট ক্রয় খরচ, মোট কেনা পরিমাণ, কত বার ক্রয়, কেনা দাম ছাড়া এন্ট্রি।
- "প্রোডাক্ট অনুযায়ী ক্রয়": প্রতিটা প্রোডাক্ট কত কেনা হলো, কেনা দাম কম থেকে বেশি, মোট খরচ। নিচে প্রতিটা ক্রয়ের রসিদ।
- মাস বা যেকোনো তারিখ থেকে তারিখ, সাপ্লায়ার দিয়ে ফিল্টার। **প্রিন্ট / PDF** বাটন স্বাক্ষরের জায়গাসহ প্রিন্টযোগ্য পাতা খোলে।
- পুরনো স্টক পেজের "স্টক ইন" ফর্মেও এখন কেনা দাম, সাপ্লায়ার আর চালান দেওয়া যায় (না দিলেও চলে)।
- ম্যানেজার শুধু নিজের শপের ক্রয় দেখে; অ্যাডমিন সব শপের, শপ বাছাই করে।
- কোড: `app/Http/Controllers/Admin/PurchaseController.php`, `app/Services/StockService.php` (`stockIn()` এর নতুন `$purchase` প্যারামিটার), ভিউ `resources/views/admin/purchases/*`।

## ৬৩. বিক্রির উপর শপ ম্যানেজারের প্রফিট (অ্যাডমিন ঠিক করবে)

**অ্যাডমিন:** মেনু → বিক্রয় ও অর্থ → **ম্যানেজারের প্রফিট**।

- **প্রফিটের ধাপ:** "মাসে কমপক্ষে X টাকা বিক্রি করলে Y% + Z টাকা বোনাস"। যত খুশি ধাপ যোগ করুন। ডিফল্ট: ০+ = ১%, ১,০০,০০০+ = ১.৫%, ৫,০০,০০০+ = ২% + ১,০০০ বোনাস।
- যে ধাপে পৌঁছায়, **পুরো মাসের বিক্রিতে** সেই হার। উদাহরণ: মাসে ১,০৮,০০০ টাকা বিক্রি, ধাপ ১,০০,০০০+ = ২% + ৫০০ → ২,১৬০ + ৫০০ = ২,৬৬০ টাকা প্রফিট।
- বিক্রি মানে শুধু **ডেলিভারড** অর্ডারের পণ্যমূল্য, ছাড় বাদ দিয়ে; সার্ভিস ও ডেলিভারি চার্জ গোনা হয় না। বাতিল অর্ডার গোনা হয় না।
- **কোনো ম্যানেজারের আলাদা হার:** "ম্যানেজারভিত্তিক হিসাব" টেবিলে "আলাদা হার %" ঘরে দিন (ফাঁকা = ধাপ অনুযায়ী)। বোনাস তখনও ধাপ অনুযায়ী।
- **সর্বনিম্ন উইথড্র** টাকাও এখান থেকে।
- **জমা:** প্রতি রাতে ১টায় অটো গত মাসের প্রফিট জমা হয়। হাতে করতে "মাসের প্রফিট জমা করুন" থেকে মাস বাছাই করে "জমা করুন"। একই মাস একজনের দুবার জমা হয় না।
- ধাপ, সেটিং, জমা, উইথড্র পরিশোধ শুধু **সুপার অ্যাডমিন**; অফিস অ্যাডমিন শুধু দেখতে পারে।

**ম্যানেজার:** মেনু → **আমার প্রফিট ও উইথড্র**।

- উইথড্র করা যাবে কত, এ মাসে এখন পর্যন্ত বিক্রি ও আনুমানিক প্রফিট, মোট পেয়েছেন কত।
- পরের ধাপে যেতে আর কত বিক্রি লাগবে তার প্রোগ্রেস বার, শেষ ৬ মাসের বিক্রির চার্ট, ধাপের তালিকা ("আপনি এখানে" চিহ্নসহ)।
- মাসভিত্তিক জমা হওয়া প্রফিটের তালিকা, প্রতিটা মাসের PDF বাটন।
- কোড: `app/Services/ManagerCommissionService.php`, `app/Http/Controllers/Admin/ManagerCommissionController.php`, `app/Http/Controllers/Admin/EarningController.php`, কমান্ড `app/Console/Commands/CreditManagerCommission.php`।

## ৬৪. ম্যানেজারের উইথড্র

1. ম্যানেজার "উইথড্র অনুরোধ" ফর্মে টাকা, মাধ্যম (বিকাশ/নগদ/রকেট/ব্যাংক/হাতে নগদ), অ্যাকাউন্ট নম্বর দিয়ে "অনুরোধ পাঠান"। নম্বর `MW-YYYYMM-000001` ধরনের।
2. অনুরোধ যাওয়ার সাথে সাথে ওই টাকা ব্যালেন্স থেকে আটকে যায়, তাই একই টাকা দুবার চাওয়া যায় না। সর্বনিম্নের কম বা ব্যালেন্সের বেশি চাওয়া যায় না।
3. সুপার অ্যাডমিন ঘণ্টায় নোটিফিকেশন পান। "ম্যানেজারের প্রফিট" পেজের "উইথড্র অনুরোধ" থেকে টাকা পাঠিয়ে TrxID দিয়ে **"পরিশোধিত"**, অথবা কারণ লিখে **"বাতিল"**। বাতিল হলে টাকা ম্যানেজারের ব্যালেন্সে ফেরত যায়।
4. সব কাজ অ্যাক্টিভিটি লগে থাকে।

## ৬৫. ম্যানেজারের PDF স্টেটমেন্ট

- ম্যানেজারের "আমার প্রফিট" পেজে মাস অথবা শুরু–শেষ তারিখ দিয়ে **"PDF ডাউনলোড"**।
- PDF এ থাকে: ম্যানেজার ও শপ, সারসংক্ষেপ (মোট বিক্রি, এই সময়ের প্রফিট, মোট ক্রয় খরচ, বর্তমান প্রফিট ব্যালেন্স), মাসভিত্তিক বিক্রি ও প্রফিট (জমা হয়েছে না আনুমানিক), উইথড্র, প্রতিটা ডেলিভারড অর্ডার, প্রতিটা ক্রয় (কোন প্রোডাক্ট কত দিয়ে কেনা), স্বাক্ষরের জায়গা।
- অ্যাডমিন "ম্যানেজারের প্রফিট" পেজের প্রতিটা ম্যানেজারের পাশে PDF বাটন দিয়ে যেকোনো ম্যানেজারের স্টেটমেন্ট নামাতে পারেন।
- PDF বাংলায় (ভাউচারের মতো একই ফন্ট, mPDF)। ডিজাইন: `resources/views/admin/earnings/pdf.blade.php`।

## ৬৬. দোকানদারভিত্তিক আলাদা ওয়ালেট প্রফিট রেট

- মেনু → মেইন ব্যালেন্স প্রফিট → নতুন কার্ড **"দোকানদারভিত্তিক আলাদা প্রফিট রেট"**। শেষ ৯০ দিনের বিক্রি অনুযায়ী সাজানো (টপ সেলার আগে), খোঁজা যায়।
- প্রতিটা দোকানদারের ঘরে আলাদা রেট লিখে "রেট সেভ করুন"। **ফাঁকা = সাধারণ রেট**, **0 = এই দোকানদার প্রফিট পাবে না**। প্রফিট মোড "প্রতি ১,০০০ টাকায়" হলে রেটও প্রতি ১,০০০ টাকায় কত টাকা।
- **টপ সেলার বাটন:** "শেষ ৯০ দিনের শীর্ষ ১০ জন বিক্রেতাকে ১.৫%" এভাবে একসাথে দিন।
- দোকানদারের নিজের পেজেও (দোকানদার → বিস্তারিত) "ওয়ালেট প্রফিট রেট" কার্ড থেকে বদলানো যায়।
- প্রিভিউ টেবিলে প্রত্যেকের রেট আর "আলাদা" চিহ্ন দেখায়। বিতরণের সময় কোন রেটে দেওয়া হলো তা `profit_distributions.rate` এ থাকে।
- রেট বদলানো শুধু সুপার অ্যাডমিন; সব পরিবর্তন অ্যাক্টিভিটি লগে।
- কোড: `app/Services/ProfitService.php` (`rateFor()`, `amountFor()`), `app/Http/Controllers/Admin/ProfitController.php`।

## ৬৭. "দোকানদারের প্রোফাইল খুলছে না" (The MAC is invalid) — স্থায়ী সমাধান

- কারণ: দোকানদারের NID ডাটাবেসে `.env` এর `APP_KEY` দিয়ে এনক্রিপ্ট থাকে। `APP_KEY` বদলালে (যেমন `php artisan key:generate` চালালে বা অন্য প্রজেক্টের `.env` কপি করলে) পুরনো NID আর খোলা যায় না।
- এখন `app/Casts/SafeEncrypted.php` ব্যবহার হয়: খোলা না গেলে পেজ ভাঙে না, NID ঘর ফাঁকা দেখায়। ব্যাংক কার্ড গেটওয়ের পাসওয়ার্ডেও একই সুরক্ষা।
- ফাঁকা NID ঠিক করতে: আগের `APP_KEY` ফেরত দিন, অথবা দোকানদারের প্রোফাইলে NID আবার দিন। ডেমো হলে `php artisan migrate:fresh --seed` তারপর `php artisan db:seed --class=DemoSeeder`।
- **নিয়ম:** আসল ডাটা ঢোকার পর কখনো `key:generate` চালাবেন না, `APP_KEY` বদলাবেন না, `.env` এর ব্যাকআপ রাখুন।

## ৬৮. টেস্ট (v4.1)

- সব টেস্ট: `php artisan test` (৪৯টা)। নতুন `tests/Feature/V41FeaturesTest.php`: ম্যানেজারের প্রোডাক্ট ও ক্রয় (অন্যের প্রোডাক্ট/শপে বাধা), ধাপ অনুযায়ী প্রফিট একবারই, আলাদা হার, উইথড্র (সর্বনিম্ন, ব্যালেন্স, বাতিলে ফেরত, শুধু সুপার অ্যাডমিন পরিশোধ), PDF, দোকানদারভিত্তিক রেট ও টপ সেলার। `SafeEncryptedTest` পুরনো কী-এর NID পরীক্ষা করে। `UiSmokeTest` নতুন সব পেজ তিন ভাষায় খোলে।
- ম্যানেজারের প্রফিট জমা হচ্ছে না: সেটিং চালু কিনা, `schedule:work` চলছে কিনা, ম্যানেজারকে শপ দেওয়া আছে কিনা আর গত মাসে ডেলিভারড অর্ডার আছে কিনা দেখুন। হাতে: `php artisan manager:commission 2026-11`।

# পার্ট ৭: v5.0 — সাপ্লায়ার, জেলা প্যানেল, ডেলিভারি ম্যান, জেলাভিত্তিক প্রোডাক্ট, লোনের মেয়াদ, রিওয়ার্ড, ইনভয়েস + এগ্রিমেন্ট, নতুন হোম পেজ

আগের সব ফিচার যেমন ছিল তেমনই আছে। এই পার্টে শুধু v5.0 এ যা যোগ বা বদলেছে।

## ৬৯. v4.1 থেকে v5.0 এ আপডেট

1. আগের ফোল্ডারের `.env` ফাইলটা আলাদা জায়গায় কপি করে রাখুন। **এর `APP_KEY` কখনো বদলাবেন না** (বদলালে NID/পাসওয়ার্ডের মতো এনক্রিপ্ট করা তথ্য পড়া যাবে না)।
2. নতুন zip খুলে `wholesale-club` ফোল্ডার আগের জায়গায় বসান, পুরনো `.env` ফেরত দিন।
3. VS Code টার্মিনালে (PowerShell):

```powershell
php artisan migrate
php artisan optimize:clear
```

`migrate` (ফাইল `database/migrations/2026_12_18_000001_create_v50_tables.php`) যা বানায়:

- নতুন টেবিল: `area_targets` (কোন ব্যানার/অফার/কুপন/নোটিশ/প্রোডাক্ট কোন জেলা-থানা-শপে চলবে), `suppliers`, `supplier_accounts` (ব্যাংক/বিকাশ/নগদ/রকেট), `supplier_payouts` (সাপ্লায়ারের পেমেন্ট), `supply_orders` ও `supply_order_items`, `reward_transactions`।
- নতুন কলাম: `banners`/`cashback_offers`/`coupons`/`notices`/`products` এ `area_scope`; `banners.placement`; `users` এ `district_id`, `upazila_id`, `reward_balance`; `products` এ `supplier_id`, `supplier_price`; `orders` এ `delivery_man_id`, `assigned_at`, `picked_up_at`, `delivery_note`; `installment_plans` এ `tenor_days`, `charge_percent`, `reward_percent`; `vouchers.kind` (invoice / agreement)।
- আগের সব ক্রেডিট ভাউচার অটো "agreement" হিসেবে চিহ্নিত হয়।

4. `php artisan schedule:work` চালু রাখুন। নতুন: প্রতি রাতে ১:৩০ এ `supplier:settle` (সাপ্লায়ারের দৈনিক হিসাব)।
5. নতুন করে ডেমোসহ: `php artisan migrate:fresh --seed` তারপর `php artisan db:seed --class=DemoSeeder`।

**নতুন ডেমো লগইন** (সবাই `/admin/login` থেকে):

| কে | মোবাইল | পাসওয়ার্ড |
|---|---|---|
| জোনাল ম্যানেজার (ঢাকা জেলা) | 01511111111 | staff12345 |
| ডেলিভারি ম্যান (সাভার) | 01522222222 | staff12345 |
| সাপ্লায়ার (Savar Wholesale Depot) | 01533333333 | supply12345 |

আগের লগইনগুলো (সুপার অ্যাডমিন 01700000000 / admin12345, দোকানদার 01911111111 / shop12345 ইত্যাদি) একই আছে।

## ৭০. সব কন্ট্রোল কোথায় (অ্যাডমিন মেনু)

| কাজ | মেনু |
|---|---|
| লোনের মেয়াদ ও %, রিওয়ার্ড, মিনিমাম অর্ডার, ক্রেডিট বৃদ্ধি, জেলাভিত্তিক প্রোডাক্ট চালু/বন্ধ, সাপ্লায়ার পেমেন্ট, হোম পেজের Get App লেখা | **ব্যবসার নিয়ম** (শুধু সুপার অ্যাডমিন) |
| সাপ্লায়ার তৈরি/এডিট, সাপ্লাই অর্ডার, সাপ্লায়ার পেমেন্ট | **সাপ্লায়ার ও জেলা** সেকশন |
| ৬৪ জেলার প্যানেল | **জেলা প্যানেল (৬৪ জেলা)** |
| জোনাল ম্যানেজার ও ডেলিভারি ম্যান | **জোনাল ম্যানেজার ও ডেলিভারি** |
| থানার ফিল্ড অফিসার | ক্রেডিট ও ফিল্ড → **ফিল্ড টিম** (থানা বাছাই করে) |
| অর্ডারে ডেলিভারি ম্যান দেওয়া | **ডেলিভারি**, অথবা অর্ডারের পেজে "ডেলিভারি ম্যান" বক্স |
| রিওয়ার্ড দেখা ও সমন্বয় | **রিওয়ার্ড** |
| এলাকাভিত্তিক ব্যানার, অফার, কুপন, নোটিশ, প্রোডাক্ট | প্রতিটার ফর্মে নতুন **"কোন এলাকায় দেখাবে"** কার্ড |
| ইনভয়েস ও এগ্রিমেন্ট | **ভাউচার** (ধরন ফিল্টার + প্রিন্ট) |

## ৭১. মেইন ব্যালেন্সে কিনলে ইনভয়েস, ক্রেডিটে কিনলে ইনভয়েস + এগ্রিমেন্ট

- মেইন ব্যালেন্স / অনলাইন / বিকাশ-নগদ / ব্যাংকে কেনা অর্ডারে একটা **ইনভয়েস** (নম্বর আগের মতো ভাউচার নম্বর)। ফাইল: `resources/views/voucher/pdf.blade.php`।
- ক্রেডিট অর্ডারে ইনভয়েসের সাথে আলাদা **ক্রেডিট এগ্রিমেন্ট** (`AG-...` নম্বর): দোকানদারের তোলা **ছবি (সেলফি)**, **ডিজিটাল সিগনেচার**, লোনের মেয়াদ, চার্জ, দৈনিক কিস্তি, কিস্তির তালিকা আর শর্তাবলী। ফাইল: `resources/views/voucher/agreement.blade.php`।
- দুটোই দোকানদারের অর্ডার ও কিস্তির পেজে, আর অ্যাডমিনের অর্ডার পেজে **ডাউনলোড** ও **প্রিন্ট** বাটনসহ। প্রিন্ট বাটন PDF ব্রাউজারে খোলে (`?inline=1`), সেখান থেকে প্রিন্ট।
- কোড: `app/Services/VoucherService.php` (`generateAll()` → invoice, ক্রেডিট হলে agreement)।

## ৭২. সাপ্লায়ার (আমাদের নিজস্ব থানা/জেলার দোকান)

**অ্যাডমিন:** সাপ্লায়ার → "+ নতুন সাপ্লায়ার": ব্যবসার নাম, মালিকের নাম, মোবাইল (লগইন), পাসওয়ার্ড, জেলা-থানা, আমাদের কোন শপ (ঐচ্ছিক)।

**প্রোডাক্টে সাপ্লায়ার:** প্রোডাক্ট ফর্ম → "সাপ্লায়ার ও এলাকা" কার্ড → সাপ্লায়ার বাছাই আর **সাপ্লায়ারের দাম** (প্রতি ইউনিটে সাপ্লায়ারকে কত দিতে হবে; ফাঁকা = কেনা দাম)।

**পুরো চক্র:**

1. দোকানদার অর্ডার দিলে (বা অনলাইন পেমেন্ট নিশ্চিত হলে) ওই প্রোডাক্টের সাপ্লায়ারের কাছে অটো **সাপ্লাই অর্ডার** (`SO-...`) যায়, সাপ্লায়ার SMS পায়।
2. সাপ্লায়ার নিজের প্যানেলে "গ্রহণ করুন" → "মাল প্রস্তুত"।
3. ডেলিভারি ম্যান মাল নেয় → অর্ডার "শিপড" হলে সাপ্লাই অর্ডার "ডেলিভারি ম্যানকে দেওয়া হয়েছে"।
4. ডেলিভারি সম্পন্ন হলে টাকা সাপ্লায়ারের "হিসাবে আসছে" তে।
5. **প্রতি রাতে ১:৩০ এ** দৈনিক হিসাব (`supplier:settle`): দিনের ডেলিভারি হওয়া টাকা একটা **"ট্রান্সফার পেন্ডিং"** পেমেন্টে যায় (একই দিনে দুবার হয় না)। অ্যাডমিন "এখনই হিসাব করুন" বাটনেও করতে পারেন।
6. অ্যাডমিন → সাপ্লায়ার পেমেন্ট: ব্যাংক/বিকাশ/নগদে টাকা পাঠিয়ে TrxID দিয়ে **"পরিশোধ"** → সাপ্লায়ার দেখে **"কমপ্লিট"**, SMS পায়। "বাতিল" করলে টাকা আবার সাপ্লায়ারের হিসাবে ফিরে যায়। পেন্ডিং তালিকা প্রিন্টও করা যায়।
7. অর্ডার বাতিল হলে সাপ্লাই অর্ডারও বাতিল।

**সাপ্লায়ারের প্যানেল** (`/admin/login`): ড্যাশবোর্ড (হিসাবে আসছে, ট্রান্সফার পেন্ডিং, মোট পেয়েছেন, ৬ মাসের চার্ট), সাপ্লাই অর্ডার, **ব্যাংক / বিকাশ / নগদ** অ্যাকাউন্ট (যতগুলো খুশি, একটা ডিফল্ট), **পেমেন্ট ও উইথড্র** (রাতের হিসাবের অপেক্ষা না করে "এখনই উইথড্র চান"; সর্বনিম্ন টাকা ব্যবসার নিয়ম থেকে)।

কোড: `app/Services/SupplyService.php`, `app/Http/Controllers/Admin/SupplierController.php`, `SupplierPanelController.php`, কমান্ড `app/Console/Commands/SettleSuppliers.php`।

## ৭৩. জেলা প্যানেল, জোনাল ম্যানেজার, থানার ফিল্ড অফিসার, ডেলিভারি ম্যান

- **জোনাল ম্যানেজার** (প্রতিটি জেলায় একজন): অ্যাডমিন → জোনাল ম্যানেজার ও ডেলিভারি → জেলা বাছাই করে তৈরি। সে লগইন করলে শুধু নিজের জেলার প্যানেল: ড্যাশবোর্ড (বিক্রি, কনফার্ম বাকি, ডেলিভারি ম্যান বাকি, থানাভিত্তিক অফিসার), অর্ডার (স্ট্যাটাস বদলানো ও ডেলিভারি ম্যান দেওয়া), দোকানদার, সাপ্লায়ার, **জেলার প্রোডাক্ট** (সে যে প্রোডাক্ট যোগ করে তা অটো শুধু তার জেলার), টিম (নিজের জেলার ফিল্ড অফিসার ও ডেলিভারি ম্যান যোগ/এডিট)।
- **অ্যাডমিন** "জেলা প্যানেল (৬৪ জেলা)" থেকে যেকোনো জেলার প্যানেল একই রকম দেখতে পারেন।
- **ফিল্ড অফিসার, প্রতি থানায় একজন:** ফিল্ড টিমে অফিসারের থানা দিলে, ওই থানার দোকানদারের ক্রেডিট যাচাইয়ের অনুরোধ এলে অটো সেই অফিসারের কাছে যায় (আগের মতো ম্যানেজার বদলেও দিতে পারেন)।
- **ডেলিভারি ম্যান:** শুধু তাকে দেওয়া অর্ডার দেখে। "মাল নিয়েছি — রওনা দিচ্ছি" চাপলে অর্ডার শিপড; দোকানদারের ৬ ডিজিট ডেলিভারি কোড দিয়ে "ডেলিভারি সম্পন্ন"। স্ট্যাটাস: দেওয়া হয়েছে → পথে আছে → সম্পন্ন।
- কোড: `app/Http/Controllers/Admin/ZoneController.php`, `DeliveryController.php`, `TeamController.php`, `app/Support/Zone.php`।

## ৭৪. জেলাভিত্তিক প্রোডাক্ট, ব্যানার, অফার, কুপন

- রেজিস্ট্রেশনে দোকানদার যে **জেলা** বাছাই করে, সেটাই তার এলাকা (`app/Support/Area.php`)।
- প্রতিটি প্রোডাক্ট, ব্যানার, ক্যাশব্যাক অফার, কুপন ও নোটিশের ফর্মে **"কোন এলাকায় দেখাবে"**: **সারা বাংলাদেশ** অথবা **নির্দিষ্ট জেলা / থানা / শপ** (একাধিক বাছাই করা যায়, জেলা খোঁজা যায়, "সব ৬৪ জেলা" বাটন)।
- দোকানদার শুধু নিজের জেলার + সারা বাংলাদেশের প্রোডাক্ট দেখে। নিজের জেলায় কিছু না থাকলে **"Unavailable — পাওয়া যাচ্ছে না"** দেখায়। অন্য জেলার প্রোডাক্ট কার্টে বা অর্ডারে দেওয়া যায় না।
- উদাহরণ: ৬৪ জেলার জন্য ৬৪টা ব্যানার বানিয়ে প্রতিটিতে একটা জেলা বাছাই করুন; প্রতিটি জেলার দোকানদার শুধু নিজের জেলার ব্যানার স্লাইডে দেখবে।
- ব্যানারের নতুন **"কোথায় দেখাবে"**: শুধু ড্যাশবোর্ড / শুধু হোম পেজ / দুটোই।
- চালু-বন্ধ: ব্যবসার নিয়ম → "জেলাভিত্তিক প্রোডাক্ট"।

## ৭৫. দুই ব্যালেন্স ও রিওয়ার্ড

- **মেইন ব্যালেন্স** (আগের ওয়ালেট, রিচার্জ করে কেনা) আর **ক্রেডিট ব্যালেন্স** (ব্যবহারযোগ্য ক্রেডিট / লিমিট)। দোকানদারের ড্যাশবোর্ডে দুটো আলাদা কার্ড, নিচে **রিওয়ার্ড ব্যালেন্স**।
- **ক্রেডিট বাড়ে লেনদেনে:** ডেলিভারি হওয়া কেনাকাটা আর সময়মতো শোধ করা লোনের X% লিমিটে যোগ হয়, সর্বোচ্চ সীমা পর্যন্ত (ব্যবসার নিয়ম → "লেনদেনে ক্রেডিট লিমিট বৃদ্ধি")। শুধু অনুমোদিত ও ফিল্ড-যাচাই হওয়া দোকানদার।
- **রিওয়ার্ড আসে ৪ জায়গা থেকে:**
  1. মেইন ব্যালেন্সে কমপক্ষে ২৪ ঘণ্টা (সেটিং) টাকা রাখলে — হার আগের "ওয়ালেট প্রফিট" পেজ থেকে, টাকা এখন রিওয়ার্ডে যায়।
  2. কেনাকাটা — ডেলিভারি হলে পণ্যমূল্যের X% (ক্রেডিটে কিনলে পুরো শোধের পর)।
  3. লোনের মেয়াদের আগে পুরো শোধ — মেয়াদের রিওয়ার্ড %।
  4. ক্যাশব্যাক অফার — ডেলিভারির পর রিওয়ার্ডে।
- দোকানদার মেনু → **রিওয়ার্ড**: ব্যালেন্স, কোথা থেকে কত, কীভাবে আরও পাবেন, **"মেইন ব্যালেন্সে যোগ করুন"** (সর্বনিম্ন সেটিং অনুযায়ী), ইতিহাস। মেইন ব্যালেন্সের স্টেটমেন্টে "রিওয়ার্ড থেকে" লেখা থাকে।
- অ্যাডমিন → রিওয়ার্ড: উৎসভিত্তিক মোট, সবচেয়ে বেশি রিওয়ার্ড, সব লেনদেন; সুপার অ্যাডমিন যোগ/বিয়োগ করতে পারেন।
- কোড: `app/Services/RewardService.php`।

## ৭৬. লোনের মেয়াদ (১০/২০/৩০ দিন) ও ডেলিভারির পরে কিস্তি

- ব্যবসার নিয়ম → **ক্রেডিট লোনের মেয়াদ**: প্রতিটি মেয়াদের দিন, **চার্জ %**, **আগাম শোধের রিওয়ার্ড %**। ডিফল্ট: ১০ দিন ২% (০.৫%), ২০ দিন ৪% (০.৭৫%), ৩০ দিন ৬% (১%)। সর্বোচ্চ ৮টা মেয়াদ, যেকোনো দিন।
- চেকআউটে ক্রেডিট বাছলে "৪. লোনের মেয়াদ বেছে নিন" কার্ড: প্রতিদিন কত, মোট কত, আগে শোধে কত রিওয়ার্ড — সাথে সাথে হিসাব।
- উদাহরণ: ৫,০০০ টাকা, ২০ দিন, ৪% → চার্জ ২০০, মোট ৫,২০০, প্রতিদিন ২৬০ × ২০।
- **কিস্তি শুরু হয় ডেলিভারি কমপ্লিট হওয়ার পরদিন থেকে** (সেটিং "কিস্তি কখন শুরু")। ডেলিভারির আগে কোনো কিস্তি বকেয়া/ওভারডিউ হয় না, রিমাইন্ডার SMS যায় না।
- মেয়াদভিত্তিক লোন বন্ধ করলে আগের মতো দৈনিক কিস্তির পরিমাণ বেছে নেওয়া যায়।
- কোড: `app/Services/InstallmentService.php` (`tenors()`, `tenorQuote()`)।

## ৭৭. মিনিমাম অর্ডার

- ব্যবসার নিয়ম → মিনিমাম অর্ডার: মেইন ব্যালেন্স/অনলাইন/ক্যাশ আর ক্রেডিটের আলাদা সীমা (০ = সীমা নেই)। ছাড়ের পরের পণ্যমূল্য ধরা হয়।
- কার্টে নোটিশ, চেকআউটে কম হলে লাল সতর্কতা ও বাটন বন্ধ; সার্ভারেও আবার চেক হয়।

## ৭৮. নতুন হোম পেজ

- হোম পেজে আর কোনো প্রোডাক্ট নেই।
- উপরে: অ্যাডমিনের **হোম পেজ ব্যানার** স্লাইড (ব্যানার → কোথায় দেখাবে "হোম পেজ" বা "দুটোই")। লগইন ছাড়া শুধু সারা বাংলাদেশের ব্যানার; লগইন করা দোকানদার নিজের এলাকার ব্যানারও দেখে। কোনো ব্যানার না থাকলে লোগোসহ ডিফল্ট হিরো।
- হেডারে আগের **"অ্যাপ নিন"** বাটন।
- মাঝখানে বড় **Get App** অংশ (ফোনের ছবিসহ)। এর বাটনগুলো হেডারের একই "অ্যাপ নিন" পপআপ খোলে, তাই APK / Play Store / ডেস্কটপ ফাইল একবার আপলোড করলেই দুই জায়গায় কাজ করে (সুপার অ্যাডমিন → সেটআপ → অ্যাপ)। শিরোনাম ও লেখা ব্যবসার নিয়ম থেকে বদলানো যায়।
- নিচে: দুই ব্যালেন্স, রিওয়ার্ড, লোনের মেয়াদ, জেলাভিত্তিক ডেলিভারি।
- ফাইল: `resources/views/welcome.blade.php`, কন্ট্রোলার `app/Http/Controllers/Shopkeeper/HomeController.php`।

## ৭৯. টেস্ট (v5.0)

- সব টেস্ট: `php artisan test` (৬০টা)। নতুন `tests/Feature/V50FeaturesTest.php`: জেলাভিত্তিক প্রোডাক্ট ও "Unavailable", এলাকার কুপন, মিনিমাম অর্ডার, লোনের মেয়াদ + ডেলিভারির পরে কিস্তি + আগাম শোধের রিওয়ার্ড, ইনভয়েস/এগ্রিমেন্ট, কেনাকাটার রিওয়ার্ড ও মেইন ব্যালেন্সে নেওয়া, সাপ্লাই অর্ডার → দৈনিক হিসাব → পরিশোধ, সাপ্লায়ারের উইথড্র ও বাতিল, জোনাল ম্যানেজার শুধু নিজের জেলা, ডেলিভারি ম্যান, ব্যবসার নিয়ম সেভ। `UiSmokeTest` নতুন সব প্যানেল তিন ভাষায় খোলে।
- সাপ্লায়ারের টাকা পেন্ডিং হচ্ছে না: ব্যবসার নিয়মে সাপ্লায়ার পেমেন্ট চালু কিনা, `schedule:work` চলছে কিনা, অর্ডার "ডেলিভারড" হয়েছে কিনা দেখুন। হাতে: `php artisan supplier:settle`।
- দোকানদার কোনো প্রোডাক্ট দেখছে না: তার প্রোফাইলে জেলা আছে কিনা আর প্রোডাক্টের এলাকা কী দেখুন।

# পার্ট ৮: v5.1 — লোগোর সাদা কোনা, সাইডবার স্ক্রল, সব প্যানেলের ব্যানার, অ্যাপ ইনস্টল (PWA Kit)

এই আপডেটে শুধু এই চারটা জিনিস বদলেছে, বাকি সব আগের মতোই আছে।

## ৮০. লোগোর চার কোনার সাদা অংশ

- সুপার অ্যাডমিন → সেটআপ → লোগো ও নাম থেকে যে লোগো দেন, তার বাইরের সাদা কোনা নিজে থেকেই স্বচ্ছ (transparent) হয়ে যায়। লোগোর ভেতরের সাদা অংশ বদলায় না, শুধু কিনারা থেকে লাগানো সাদা অংশ মোছে।
- পরিষ্কার কপিটা `storage/app/public/branding/নাম-clean.png` নামে একবারই তৈরি হয়, তারপর সব জায়গায় (সাইডবার, হেডার, স্লাইডার, Get App, ইনভয়েস, ভাউচার PDF, প্রিন্ট) সেটাই দেখায়।
- লোগোর পেছনের সাদা গোল/চৌকো ঘরগুলোও সরানো হয়েছে, তাই এখন শুধু লোগোটাই দেখা যায়।
- নতুন লোগো দিলে বা মুছলে পুরনো পরিষ্কার কপিটাও মুছে যায়।
- কোড: `app/Support/LogoCleaner.php`, `app/Support/Brand.php` (`logo()`)।

## ৮১. সাইডবার উপরে লাফিয়ে যায় না

- যেকোনো প্যানেলে (সুপার অ্যাডমিন, ম্যানেজার, ফিল্ড, জোনাল, ডেলিভারি, সাপ্লায়ার, দোকানদার) নিচের দিকের মেনুতে (যেমন গেটওয়ে রিপোর্ট) চাপলে নতুন পেজেও সাইডবার ঠিক আগের জায়গায় থাকে, চাপা মেনুটা একই জায়গায় দেখা যায়।
- যে মেনুতে চাপা হয়েছে শুধু সেটাই হাইলাইট হয় (আগে একই গ্রুপের কয়েকটা একসাথে হাইলাইট হতো)।
- নতুন ট্যাবে খুললে চালু মেনুটা নিজে থেকে মাঝখানে চলে আসে।
- কোড: `resources/js/app.js` এর শেষে `wc-sidebar-scroll` অংশ, `resources/views/partials/sidebar-menu.blade.php`।

## ৮২. প্রতিটি প্যানেলের আলাদা ব্যানার

- সুপার অ্যাডমিন → মার্কেটিং → ব্যানার → নতুন ব্যানার → **কাকে দেখাবে**:
  - সবাই (সব প্যানেল)
  - দোকানদার প্যানেল
  - শপ ম্যানেজার প্যানেল
  - অ্যাডমিন / সুপার অ্যাডমিন প্যানেল
  - ফিল্ড ম্যানেজার / অফিসার প্যানেল
  - জোনাল ম্যানেজার প্যানেল
  - ডেলিভারি ম্যান প্যানেল
  - সাপ্লায়ার প্যানেল
- প্রতিটি প্যানেলের ড্যাশবোর্ডের উপরে নিজের ব্যানারের স্লাইডার দেখায়। যত খুশি ব্যানার, এলাকা (জেলা/থানা/শপ), শুরু-শেষ তারিখ আগের মতোই কাজ করে।
- "সবাই" বাছলে সব প্যানেলেই দেখাবে।
- কোড: `app/Models/Banner.php` (`audienceLabels()`, `audienceFor()`), `resources/views/partials/top-slider.blade.php`।

## ৮৩. অ্যাপ ইনস্টল: শুধু দুইটা অপশন + Laravel PWA Kit

**ইউজার কী দেখে:** হেডারের "অ্যাপ নিন" আর হোম পেজের Get App এ এখন শুধু দুইটা অপশন:

1. **অ্যাপ ইনস্টল করুন** (ফোন ও ল্যাপটপ দুটোতেই):
   - Android ফোন + APK আপলোড করা থাকলে → APK ডাউনলোড হয়ে ইনস্টল।
   - ল্যাপটপ/কম্পিউটার (Chrome, Edge) → এক ক্লিকে "Install" বক্স আসে, অ্যাপ ডেস্কটপ ও স্টার্ট মেনুতে চলে আসে।
   - iPhone / iPad → ধাপে ধাপে দেখায়: Share → Add to Home Screen → Add।
   - ব্রাউজার এক ক্লিকে ইনস্টল না দিলে সেই ডিভাইসের ধাপগুলো দেখায়, কোনো এরর দেখায় না।
2. **Google Play Store থেকে ডাউনলোড** — সেটআপে প্লে-স্টোর লিংক দিলে দেখায়।

**সুপার অ্যাডমিন কী করবেন:** সেটআপ → অ্যাপ ডাউনলোড:

1. **ওয়েব অ্যাপ কিট (Laravel PWA Kit .zip)** ঘরে AI Studio থেকে নামানো zip টা দিন।
2. **Android ফোনের অ্যাপ (APK)** ঘরে নিজের রিলিজ `.apk` দিন।
3. **Google Play Store লিংক** দিন (থাকলে)।
4. "সেভ করুন" চাপুন।

**zip দিলে ভেতরে কী হয়:**

- `icons/` এর 192, 512, maskable 512 ও iOS 180 PNG আইকন → `storage/app/public/app-kit/` এ কপি হয়, অ্যাপের আইকন হয়।
- `manifest.webmanifest` থেকে রং (theme / background) নেয়। নাম সবসময় আপনার কোম্পানির নামই থাকে।
- `.well-known/assetlinks.json` → `https://আপনার-সাইট/.well-known/assetlinks.json` এ দেখায় (Play Store / TWA যাচাইয়ের জন্য)।
- zip এর `sw.js`, html, js, php আর ভেতরের APK নেওয়া হয় **না** (অন্য প্রজেক্টের APK হতে পারে, আর নিরাপত্তার জন্য)।
- zip টা নিজে কোথাও রাখা হয় না, তাই কেউ কখনো zip ডাউনলোড করতে পারবে না।
- ভুল করে APK এর ঘরে কিট zip দিলেও সেটা কিট হিসেবেই বসে। আগের ভার্সনে APK/ল্যাপটপের ঘরে zip দেওয়া থাকলে সেটআপ → অ্যাপ ডাউনলোড পেজ একবার খুললেই সেটা কিট হয়ে যায়, ডাউনলোড বন্ধ হয়।
- কিট মুছতে: "কিটটি মুছে ফেলুন" টিক দিয়ে সেভ।

**যা লাগবে:**

- সাইট **https** এ থাকতে হবে (লোকালে `localhost` / `127.0.0.1` এ চলে)। http সাইটে ব্রাউজার ইনস্টল দেয় না, তখন ধাপগুলো দেখায়।
- `php artisan storage:link` করা থাকতে হবে (প্রোডাক্টের ছবির মতোই)।
- XAMPP এর `php.ini` তে `extension=zip` চালু থাকতে হবে (সাধারণত থাকে; না থাকলে সেটআপ পেজেই বলে দেয়)।

**কোড:** `app/Support/PwaKit.php`, `app/Http/Controllers/AppController.php` (`manifest()`, `assetlinks()`), `resources/views/partials/get-app.blade.php`, `resources/js/app.js` (`getApp`)।

## ৮৪. টেস্ট (v5.1)

- সব টেস্ট: `php artisan test` (৬৫টা)।
- নতুন `tests/Feature/V51FeaturesTest.php`:
  - লোগোর সাদা কোনা স্বচ্ছ হয়, ভেতর বদলায় না।
  - সাতটা প্যানেলের আলাদা ব্যানার।
  - PWA Kit zip থেকে আইকন/manifest/assetlinks বসে; php/sw.js/apk নেওয়া হয় না; zip কখনো ডাউনলোড হয় না।
  - APK এর ঘরে দেওয়া কিট zip কিট হিসেবেই বসে।
  - ভুল zip দিলে বাংলায় এরর।
- টেস্টের কিট: `tests/fixtures/laravel-pwa-kit.zip`।

## ৮৫. ঠিক করা হয়েছে (v5.1 আপডেট ২)

- অ্যাপ পপআপের **✕ বাটন** এখন এক চাপেই বন্ধ হয় (আগে লোগোর অংশটা বাটনের উপরে বসে ছিল)।
- `/app/download/desktop` বা `/app/download` এ ফাইল না থাকলে বা সেটা কিট zip হলে আর **404 আসে না**: হোম পেজে ফিরে "অ্যাপ ইনস্টল" পপআপ খুলে যায়। যে ফাইল ডিস্কে নেই, তার বাটনই দেখায় না।
- ওয়েব অ্যাপ চালু থাকলে ল্যাপটপে "অ্যাপ ইনস্টল করুন" সবসময় ওয়েব অ্যাপ ইনস্টল করে, কোনো ফাইল ডাউনলোড করে না।
- কিটের আইকন এখন `/app-icon/...` লিংক দিয়ে Laravel নিজেই দেয়, তাই `storage:link` না থাকলেও ইনস্টল কাজ করে।
- ব্রাউজারের "Install" সুযোগটা পেজ লোডের শুরুতেই ধরে রাখা হয়, তাই প্রথম চাপেই Chrome/Edge এর Install বক্স আসে। Chrome দিয়ে যাচাই করা: ইনস্টলে কোনো বাধা নেই।

## ৮৬. অ্যাপ অপশন: যেটা দেবেন শুধু সেটাই দেখাবে (v5.1 আপডেট ৩)

"অ্যাপ নিন" পপআপ আর হোম পেজের Get App এ এখন সর্বোচ্চ ৩টা অপশন, প্রতিটা আলাদা:

| সেটআপে যা দিলেন | যে অপশন দেখাবে | চাপলে কী হয় |
|---|---|---|
| Android রিলিজ APK | ফোনের অ্যাপ (Android APK) | APK ডাউনলোড হয়ে ইনস্টল |
| Laravel PWA Kit (.zip) | ল্যাপটপ / কম্পিউটার অ্যাপ | ব্রাউজারের Install বক্স, অ্যাপ ডেস্কটপ ও স্টার্ট মেনুতে আসে |
| Play Store লিংক | Google Play Store থেকে ডাউনলোড | প্লে-স্টোর খোলে |

- যেটা দেবেন না, সেটা দেখাবে না। তিনটাই দিলে তিনটাই দেখাবে। কিছুই না দিলে "অ্যাপ নিন" বাটনই থাকবে না।
- **কিট zip করেই দিন** (AI Studio থেকে যেভাবে নামে সেভাবেই, আনজিপ করবেন না)। সিস্টেম নিজেই খুলে ভেতরের আইকন/manifest নেয়।
- কিটে 192 বা 512 মাপের সাধারণ আইকন না থাকলে সিস্টেম বড় আইকন থেকে নিজেই বানিয়ে নেয়, তাই যেকোনো কিট দিলেই ইনস্টল কাজ করে।
- আগের ভার্সনে কিট দিয়ে থাকলে একবার **আবার আপলোড করুন**, তাহলে নতুন আইকন নিয়ম লাগবে।
- প্রথমবার সাইট খুললে ব্রাউজারের Install প্রস্তুত হতে কয়েক সেকেন্ড লাগে; তখন "ইনস্টল প্রস্তুত হচ্ছে…" দেখিয়ে অপেক্ষা করে, তারপর Install বক্স আসে।
- অ্যাপ আগেই ইনস্টল করা থাকলে ব্রাউজার আবার Install দেয় না; তখন বলে দেয় ডেস্কটপ/স্টার্ট মেনু থেকে খুলতে। নতুন করে দেখতে চাইলে আগে অ্যাপটা আনইনস্টল করুন (Edge: `edge://apps`, Chrome: `chrome://apps`)।

## ৮৭. GitHub + Render এ সাইট লাইভ করা

প্রজেক্টে লাইভ করার সব ফাইল আছে:

| ফাইল | কাজ |
|---|---|
| `Dockerfile` | Render এই ফাইল দেখে PHP 8.2 + Apache দিয়ে সাইট বানায় |
| `docker/start.sh` | চালু হলে sqlite ডাটাবেস, প্রথমবার ডেমো ডাটা, প্রতি মিনিটে অটো কাজ (প্রফিট, কিস্তি, সাপ্লায়ার হিসাব) |
| `.dockerignore` | `.env`, `vendor` ইত্যাদি Docker এ যায় না |
| `render.yaml` | Render কে বলে: Docker দিয়ে চালাও, Free প্ল্যান, Singapore, `main` branch। APP_KEY নিজে বানায় |
| `.gitignore` | `.env` আর `vendor` GitHub এ যায় না (পাসওয়ার্ড/key নিরাপদ) |
| `RENDER_GITHUB_BN.md` | নিচের ধাপগুলো |

**`npm run build` চালাবেন না।** ডিজাইনের ফাইল (`public/build`) প্রজেক্টেই তৈরি করা আছে, আর GitHub এ সেটাই যায়।

**১. GitHub এ পাঠানো** (VS Code Terminal, প্রতিটা লাইন আলাদা করে Enter; PowerShell এ `&&` চলে না):

```
git add .
git commit -m "update"
git push
```

প্রথমবার নতুন ফোল্ডার থেকে পাঠালে: `git init`, `git branch -M main`, `git remote add origin https://applemex921@github.com/applemex921/wholesale_club.git`, তারপর `git push -u -f origin main`।

**২. Render এ লাইভ:** render.com → **New +** → **Blueprint** → `wholesale_club` repo → Branch `main` → **Apply**। ৫–১০ মিনিট পর `wholesale-club` service খুলুন, উপরের `https://...onrender.com` লিংকটাই লাইভ সাইট। এরপর প্রতিবার `git push` দিলে Render নিজেই আবার deploy করে।

**যে ভুলগুলো আগে হয়েছিল:**

- Web Service বানানোর সময় Language **Node** থাকলে `yarn start` error আসে। Blueprint দিলে এই সমস্যা হয় না। হাতে বানালে Language **Docker** দিন।
- Branch `Main` (বড় M) আর `main` (ছোট m) আলাদা। সবসময় `main`।

**Render Free প্ল্যানে যা জানা দরকার:**

- ১৫ মিনিট কেউ না ঢুকলে সাইট ঘুমায়; পরের বার খুলতে ৩০–৫০ সেকেন্ড লাগে।
- নতুন deploy বা restart হলে ডাটাবেস আর আপলোড করা ফাইল (লোগো, ব্যানারের ছবি, APK, অ্যাপ কিট) মুছে যায়, ডেমো অবস্থায় ফিরে আসে। তাই লাইভ সাইটে লোগো/APK/কিট Admin থেকে আবার আপলোড করতে হয়। স্থায়ী ব্যবহারের জন্য পরে MySQL ডাটাবেস আর Render Disk (পেইড) বা সাধারণ cPanel হোস্টিং লাগবে।
- আপনার কম্পিউটারের ডাটা (অর্ডার, ইউজার, আপলোড) GitHub এ যায় না; GitHub এ শুধু কোড যায়।

## ৮৮. ব্যানারের পাশে লোগো, ব্যানারে "অ্যাপ নিন", অ্যাপে অ্যাপ-অপশন নেই, ফোনে ভাষা বদল (v5.2)

**ব্যানারের ডান পাশে লোগো / ছবি:** সুপার অ্যাডমিন → মার্কেটিং → ব্যানার স্লাইডার → নতুন / এডিট → "ব্যানারের ডান পাশে লোগো / ছবি":

- **সাইটের লোগো** (ডিফল্ট): সেটআপে দেওয়া কোম্পানির লোগো।
- **নিজের ছবি / লোগো আপলোড**: যেকোনো ছবি; স্বচ্ছ PNG সবচেয়ে সুন্দর, সাদা কোনা নিজে থেকেই বাদ যায়।
- **কিছু না**: পাশে কিছু দেখাবে না।
- হোম পেজের ব্যানার আর সব প্যানেলের ড্যাশবোর্ড ব্যানার, দুই জায়গাতেই দেখায়। পুরোনো সব ব্যানারে নিজে থেকেই "সাইটের লোগো" বসে গেছে। ফোনের ছোট স্ক্রিনে জায়গা কম বলে পাশের লোগো লুকানো থাকে।

**ব্যানারে "অ্যাপ নিন" বাটন:** একই ফর্মে টিক "অ্যাপ নিন বাটন দেখাবে" (ডিফল্ট চালু)। "এখনই যোগ দিন" এর পাশে বসে, চাপলে হেডারের **একই** "অ্যাপ নিন" পপআপ খোলে। সেটআপে কোনো অ্যাপ (APK / কিট / Play Store) না দিলে বাটন দেখায় না।

**অ্যাপের ভেতরে কোথাও অ্যাপ নেওয়ার অপশন নেই:** ফোনের APK / WebView, ডেস্কটপ অ্যাপ বা ইনস্টল করা ওয়েব অ্যাপে খুললে:

- হেডারের "অ্যাপ নিন" নেই, ব্যানারের "অ্যাপ নিন" নেই।
- হোম পেজের বড় "আমাদের অ্যাপ ডাউনলোড করুন" অংশটাই নেই (ফোনের অ্যাপ, ল্যাপটপ অ্যাপ, Play Store কিছুই না)।
- শুধু হোম পেজ, লগইন আর রেজিস্ট্রেশন।
- চেনার উপায় আগের মতোই: Android WebView (`; wv)`), অ্যাপের Start URL এ `?app=1`, বা সেটআপের UA টোকেন।

**ফোনে ভাষা বদল আর ডার্ক মোড সবসময়:** হোম পেজ, দোকানদার প্যানেল আর অ্যাডমিন/অন্য সব প্যানেলের হেডারে ছোট স্ক্রিনেও "বাং / EN" আর চাঁদ/সূর্য বাটন থাকে। জায়গা বাঁচাতে ফোনে "অ্যাপ নিন" বাটন শুধু ডাউনলোড আইকন হিসেবে দেখায়। (ফিচার পারমিশন পেজ থেকে বন্ধ করলে তবেই লুকায়।)

**কোড:** `database/migrations/2026_12_19_000001_add_banner_side_logo.php`, `app/Models/Banner.php` (`sideLogoUrl()`), `app/Http/Controllers/Admin/BannerController.php`, `resources/views/admin/banners/form.blade.php`, `resources/views/welcome.blade.php`, `resources/views/partials/top-slider.blade.php`, `resources/views/layouts/shop.blade.php`, `layouts/admin.blade.php`, `resources/css/app.css`।

**আপনার কম্পিউটারে আপডেট করতে:** নতুন ফাইলগুলো বসানোর পর একবার `php artisan migrate` চালান (নতুন কলাম যোগ হয়)। `npm run build` লাগবে না।

**টেস্ট:** `php artisan test` (৭২টা)। নতুন `tests/Feature/V52FeaturesTest.php`।

# পার্ট ৯: v6.0 — PayStation, সাধারণ কাস্টমার, OTP লগইন, NID অনুমোদন, MRAM SMS, ফোনের নতুন ডিজাইন

এই পার্টে ২২ ডিসেম্বরের সব কাজ। আগের কোনো ফিচার বাদ যায়নি। আপডেটের পর একবার `php artisan migrate` চালাতে হবে (নতুন টেবিল/কলাম)।

## ৮৯. PayStation পেমেন্ট গেটওয়ে

PayStation দিয়ে বিকাশ, নগদ, রকেট, উপায় আর কার্ড — সব এক জায়গায়। যেখানে যেখানে অনলাইন পেমেন্ট আছে সব জায়গায় চলে:

- **কার্ট / চেকআউট:** "অনলাইন পেমেন্ট" বাছাই করলে কার্টের মোট টাকা (ডেলিভারি/সার্ভিস চার্জসহ) PayStation এ কাটে। টাকা যাচাই হলে অর্ডার "অপেক্ষমাণ" হয়।
- **মেইন ব্যালেন্স (ওয়ালেট) টপআপ।**
- **কিস্তি পরিশোধ।**

**মার্চেন্ট আইডি / পাসওয়ার্ড বসানো (কোডে নয়, অ্যাডমিন প্যানেল থেকে):** সুপার অ্যাডমিন → সেটআপ → পেমেন্ট → **PayStation**:

1. "চালু" টিক দিন।
2. **Merchant ID** আর **Password** বসান। পাসওয়ার্ড ডাটাবেসে এনক্রিপ্ট হয়ে থাকে।
3. টেস্টের সময় "Sandbox" টিক রাখুন (sandbox.paystation.com.bd)। আসল টাকা নেওয়ার সময় টিক তুলে দিন (api.paystation.com.bd)। মার্চেন্ট আইডি/পাসওয়ার্ডও তখন লাইভেরটা দিন।
4. "সংযোগ পরীক্ষা" চাপুন — ৳১০ এর একটা টেস্ট লিংক তৈরি হলে সবুজ দেখাবে।
5. একই পেজে দেখানো **IPN URL** (`https://আপনার-সাইট/payment/paystation-ipn`) PayStation কে দিন। ব্রাউজার বন্ধ হয়ে গেলেও এই URL দিয়ে টাকা যোগ হয়।

**নিরাপত্তা:** ফেরার URL এ "success" লেখা থাকলেও বিশ্বাস করা হয় না। সার্ভার নিজে PayStation এর `transaction-status` API দিয়ে যাচাই করে, টাকার পরিমাণ মেলায়, তারপর টাকা যোগ করে। একই পেমেন্ট দুবার যোগ হয় না। "যাচাই চলছে" থাকলে প্রতি কয়েক মিনিটে নিজে থেকে আবার যাচাই হয় (`payments:reconcile`)।

**কোড:** `app/Services/Gateways/PaystationGateway.php`, `app/Services/PaymentService.php`, `app/Support/GatewayCatalog.php`, `routes/web.php` (`payment.paystation.*`)।

## ৯০. পেমেন্ট বাতিল করে ফিরলে — সাথে সাথে আবার পেমেন্ট

কেউ PayStation (বা অন্য গেটওয়ে) পেজ থেকে বাতিল চাপলে বা পেমেন্ট ব্যর্থ হলে:

- "অপেক্ষা করুন" দেখায় না। লেখা আসে: **"কোনো টাকা কাটা হয়নি। এখনই আবার পেমেন্ট করতে পারবেন, অপেক্ষা করতে হবে না।"**
- বড় **"আবার পেমেন্ট করুন"** বাটন: অর্ডার হলে অর্ডারের পেজে (সেখানে "এখনই পেমেন্ট করুন"), কিস্তি হলে কিস্তির পেজে, টপআপ হলে মেইন ব্যালেন্স পেজে নিয়ে যায়।
- অর্ডার বাতিল হয় না, কার্টের মাল রিজার্ভ থাকে (অর্ডারের পেমেন্ট সময়সীমা পর্যন্ত)।

**কোড:** `resources/views/payment/result.blade.php`, অর্ডারে আবার পেমেন্ট `orders.pay`।

## ৯১. সাধারণ কাস্টমার (দোকানদারের পাশাপাশি)

এখন দুই ধরনের ক্রেতা: **দোকানদার** আর **সাধারণ কাস্টমার**। সাধারণ কাস্টমার দোকানদারের মতোই সব করতে পারে (কার্ট, অর্ডার, মেইন ব্যালেন্স, অনলাইন পেমেন্ট, রিওয়ার্ড, কিস্তি), কিন্তু:

| বিষয় | দোকানদার | সাধারণ কাস্টমার |
|---|---|---|
| কোন প্রোডাক্ট দেখবে | "সবাই" + "শুধু দোকানদার" | "সবাই" + "শুধু সাধারণ কাস্টমার" |
| দাম | প্রোডাক্টের দাম | "সাধারণ কাস্টমারের দাম" (না দিলে একই দাম) |
| লোনের মেয়াদ ও চার্জ | ব্যবসার নিয়ম → ক্রেডিট লোনের মেয়াদ | ব্যবসার নিয়ম → সাধারণ কাস্টমার (আলাদা) |
| ক্রেডিট লিমিটের অপশন | সাধারণ সেটিং | কাস্টমারের আলাদা অপশন |
| মিনিমাম অর্ডার | সাধারণ সেটিং | কাস্টমারের আলাদা (খালি = দোকানদারেরটা) |
| রেজিস্ট্রেশনের শর্ত | এলাকায় আমাদের শপ থাকতে হবে | কোনো শর্ত নেই |
| ক্রেডিটের আগে | NID জমা + ফিল্ড অফিসারের পরিদর্শন + অ্যাডমিন লিমিট | একই (ফিল্ড অফিসার ঠিকানায় যান) |

**প্রোডাক্ট যোগ / এডিট (অ্যাডমিন ও শপ ম্যানেজার দুজনেই):** প্রোডাক্ট → নতুন / এডিট → ডান পাশে "দাম ও ছাড়":

- **কার জন্য প্রোডাক্ট:** সবাই / শুধু দোকানদার / শুধু সাধারণ কাস্টমার।
- **সাধারণ কাস্টমারের দাম (৳):** খালি রাখলে দোকানদারের দামই। ছাড় % দুই দামেই প্রযোজ্য। নিচের রঙিন বক্সে দুই দামই সাথে সাথে দেখায়।
- প্রোডাক্ট তালিকায় "সব ক্রেতা / শুধু দোকানদার / শুধু সাধারণ কাস্টমার" ফিল্টার আর ব্যাজ।

**কাস্টমারের সেটিং:** সুপার অ্যাডমিন → ব্যবসার নিয়ম → **সাধারণ কাস্টমার** কার্ড:

- রেজিস্ট্রেশনে "সাধারণ কাস্টমার" অপশন দেখাও (চালু/বন্ধ)।
- সাধারণ কাস্টমার ক্রেডিট/কিস্তিতে কিনতে পারবে (চালু/বন্ধ)।
- কাস্টমারের লোনের মেয়াদ, চার্জ %, আগাম শোধের রিওয়ার্ড % (সব সারি মুছে দিলে দোকানদারেরটাই চলে)।
- ক্রেডিট লিমিটের অপশন (যেমন `1000,2000,5000,10000`), মিনিমাম অর্ডার।

**অ্যাডমিনের দোকানদার তালিকা:** উপরে "দোকানদার + সাধারণ কাস্টমার / শুধু দোকানদার / শুধু সাধারণ কাস্টমার" ফিল্টার; কাস্টমারের নামের পাশে নীল ব্যাজ।

**কোড:** `app/Support/Buyer.php` (কে কিনছে), `app/Http/Middleware/SetBuyerType.php`, `app/Models/Product.php` (`salePrice()`, `scopeForBuyer()`), `users.account_type`, `products.audience`, `products.customer_price`।

## ৯২. সহজ রেজিস্ট্রেশন আর OTP দিয়ে লগইন

**রেজিস্ট্রেশন (/register):**

1. সবার উপরে, দেশের উপরে: **"আপনি কে? — সাধারণ কাস্টমার / দোকানদার"**।
2. দেশ (বাছাই করলে ফর্ম ওই দেশের ভাষায়)।
3. শুধু **নাম, মোবাইল নম্বর**, (দোকানদার হলে ঐচ্ছিক দোকানের নাম)।
4. **ঠিকানা:** বিভাগ → জেলা → উপজেলা/থানা + বাসা/রোড/গ্রাম।
5. "OTP পাঠান" → মোবাইলে ৬ ডিজিটের কোড → বসালেই অ্যাকাউন্ট চালু ও লগইন, সাথে স্বাগতম SMS।

পাসওয়ার্ড, NID, ছবি — রেজিস্ট্রেশনে কিছুই লাগে না।

- **দোকানদার:** উপজেলায় (না থাকলে একই জেলায়) আমাদের শপ না থাকলে লাল লেখা আসে "আপনার এলাকায় এখনো আমাদের কোনো শপ নেই, তাই দোকানদার অ্যাকাউন্ট খোলা যাবে না" — অ্যাকাউন্ট খোলে না।
- **সাধারণ কাস্টমার:** যেকোনো এলাকা থেকে খুলতে পারে। এলাকায় শপ না থাকলে প্রধান (ডিফল্ট) শপ থেকে সার্ভিস পায়।
- অ্যাকাউন্ট সাথে সাথে চালু: মেইন ব্যালেন্স বা অনলাইনে কেনাকাটা করা যায়। ক্রেডিট/কিস্তি শুধু NID যাচাইয়ের পর (৯৩ দেখুন)।

**লগইন (/login):**

1. উপরে "সাধারণ কাস্টমার / দোকানদার", তারপর দেশ, তারপর মোবাইল নম্বর।
2. **"OTP দিয়ে"** (ডিফল্ট): "OTP পাঠান" → কোড বসান → লগইন। পাসওয়ার্ড লাগে না।
3. **"পাসওয়ার্ড দিয়ে"** ট্যাব: পুরোনো অ্যাকাউন্টের জন্য আগের মতো মোবাইল + পাসওয়ার্ড। পাসওয়ার্ড না জানলে "পাসওয়ার্ড ভুলে গেছেন?" দিয়ে নতুন পাসওয়ার্ড সেট করা যায়।
4. নম্বরে অ্যাকাউন্ট না থাকলে বলে "নিচে রেজিস্ট্রেশন করুন চাপুন"।
5. OTP পেজে ৬০ সেকেন্ড পর "আবার পাঠান", আর "অন্য নম্বর দিয়ে চেষ্টা করুন"।
6. লগইন আর রেজিস্ট্রেশন পেজের হেডারে "অ্যাপ নিন" আর ফর্মের নিচে বড় **"আমাদের অ্যাপ নিন"** ব্যানার (অ্যাপের ভেতরে খুললে দেখায় না)।

**নিরাপত্তা:** OTP ৫ মিনিট মেয়াদি, ৫ বার ভুল হলে বাতিল, নম্বর প্রতি ঘণ্টায় ৫টা / দিনে ১০টা OTP, IP প্রতি ঘণ্টায় ২০টা। লগইন পেজে প্রতি মিনিটে ২০ বার এর বেশি চেষ্টা বন্ধ।

**চালু/বন্ধ:** ব্যবসার নিয়ম → "লগইন, স্বাগতম SMS ও NID" কার্ড → "মোবাইল + OTP দিয়ে লগইন"। বন্ধ করলে আগের মতো পাসওয়ার্ড লাগবে।

**টেস্টের সময় (SMS চালু না থাকলে):** সেটআপ → SMS → "টেস্ট মোডে OTP স্ক্রিনে দেখাবে" টিক দিলে কোড স্ক্রিনে দেখায়। আসল সাইটে অবশ্যই বন্ধ রাখবেন।

**কোড:** `app/Http/Controllers/Auth/RegisterController.php`, `ShopkeeperLoginController.php`, `resources/views/auth/login.blade.php`, `register.blade.php`, `verify-otp.blade.php`।

## ৯৩. ক্রেডিট ব্যালেন্স যাচাই: NID জমা → ফিল্ড অফিসারের পরিদর্শন → অ্যাডমিন লিমিট

NID এর অপশন মূলত **ক্রেডিট ব্যালেন্স যাচাইয়ের** জন্য, তাই এটা ক্রেডিট ব্যালেন্সের ভেতরেই থাকে। গ্রাহক NID আপলোড করলেও যাচাই হয় তখনই, যখন আমাদের **ফিল্ড অফিসার সরেজমিনে গিয়ে আসল NID কার্ড মিলিয়ে আসেন**। দোকানদার আর সাধারণ কাস্টমার, দুজনের জন্যই একই নিয়ম।

**গ্রাহকের দিক:** হোমের ব্যালেন্স কার্ডে "ক্রেডিট ব্যালেন্স → NID দিয়ে যাচাই করুন", অথবা মেনু → ক্রেডিট অ্যাকাউন্ট → **"ক্রেডিট ব্যালেন্স যাচাই (NID)"**:

1. NID নম্বর (১০, ১৩ বা ১৭ সংখ্যা; বাংলা অঙ্কও চলে)।
2. NID এর সামনের ছবি (বাধ্যতামূলক), পেছনের ছবি আর সেলফি (ঐচ্ছিক); ফোনে সরাসরি ক্যামেরা খোলে।
3. কত টাকার ক্রেডিট চান (ঐচ্ছিক)।
4. "NID জমা দিন" চাপলেই এটাই ক্রেডিটের আবেদন। আলাদা আবেদন লাগে না। SMS যায়: "ফিল্ড অফিসার শীঘ্রই এসে আসল NID দেখে যাচাই করবেন"। হোমে দেখায় "যাচাই চলছে"।

**এরপর নিজে থেকেই যা হয়:**

1. গ্রাহকের থানার ফিল্ড অফিসারের কাছে পরিদর্শনের কাজ চলে যায় (অটো দায়িত্ব; অফিসার না থাকলে ফিল্ড ম্যানেজার/অ্যাডমিন দেন)। গ্রাহক SMS এ অফিসারের নাম ও নম্বর পান।
2. অফিসারের যাচাই পেজ আর ভিজিট রিপোর্ট ফর্মে **"গ্রাহকের জমা দেওয়া NID"** বক্স: NID নম্বর আর ছবিগুলো। অফিসার আসল কার্ড হাতে নিয়ে নম্বর, ছবি আর মুখ মেলান, মিললে **"NID কার্ড মিলিয়ে দেখা হয়েছে"** টিক দিয়ে রিপোর্ট জমা দেন। ছবিগুলো শুধু অ্যাডমিন আর ওই যাচাইয়ের অফিসার/ম্যানেজার দেখতে পারেন।
3. অ্যাডমিন: ক্রেডিট ও ফিল্ড → ফিল্ড যাচাই → রিপোর্ট দেখে **লিমিট দিয়ে অনুমোদন**। তখন একসাথে NID যাচাইকৃত হয়, ক্রেডিট ব্যালেন্স চালু হয় আর SMS যায় "ক্রেডিট অনুমোদিত… লিমিট X টাকা"।
4. অফিসার "NID মিলেছে" টিক না দিলে অনুমোদন হয় না। লেখা আসে "আবার পরিদর্শনে পাঠান বা বাতিল করুন"।
5. ফিল্ড যাচাই বাতিল করলে NID আবেদনও বাতিল হয়। গ্রাহক কারণ দেখে নতুন করে জমা দিতে পারেন।

**অ্যাডমিনের "NID যাচাই (ক্রেডিট/কিস্তি)" পেজ:** সব NID আবেদনের তালিকা, ছবি আর ফিল্ড যাচাইয়ের অবস্থা। এখান থেকে সরাসরি অনুমোদন হয় না, শুধু **"ফিল্ড যাচাই খুলুন"** বাটন থাকে। ভুল/ঝাপসা ছবি হলে এখান থেকে **বাতিল** করা যায় (কারণসহ SMS যায়, খোলা পরিদর্শনও বন্ধ হয়)।

**ফিল্ড যাচাই বন্ধ রাখলে** (সেটিংস → "ফিল্ড অফিসারের যাচাই ও অ্যাডমিন অনুমোদন ছাড়া কেউ ক্রেডিটে কিনতে পারবে না" টিক তুলে দিলে): NID পেজ থেকেই অ্যাডমিন লিমিট দিয়ে সরাসরি অনুমোদন দেন, পরিদর্শন লাগে না।

**অন্যান্য নিয়ম:** একই NID দিয়ে দুই অ্যাকাউন্ট খোলা যায় না। আগের যেসব দোকানদারের NID আগেই অনুমোদিত, তাদের যাচাই হয়ে গেছে ধরা হয়, তাদের ক্রেডিট বন্ধ হবে না। NID পুরো বন্ধ করতে: ব্যবসার নিয়ম → "ক্রেডিট/কিস্তির আগে NID জমা + অ্যাডমিন অনুমোদন বাধ্যতামূলক" টিক তুলে দিন।

**কোড:** `app/Services/KycService.php` (`submit`, `completeByField`), `app/Services/FieldVerificationService.php` (`approve`), `resources/views/field/verifications/partials/nid-kyc.blade.php`, `resources/views/admin/kyc/`, `app/Services/CreditService.php` (`eligibility`)।

## ৯৪. MRAM SMS গেটওয়ে আর সব জায়গার SMS

**সেটআপ:** সুপার অ্যাডমিন → সেটআপ → SMS → প্রোভাইডার **"MRAM SMS"**:

1. msg.mram.com.bd এ লগইন → Developers → API থেকে **API Key** কপি করে বসান (কোডে নয়, এখানে)।
2. **Sender ID** অনুমোদিত হলে দিন (না দিলে MRAM এর ডিফল্ট)।
3. "বাংলা (Unicode)" চালু রাখুন।
4. সেভ করার পর একই পেজে **SMS ব্যালেন্স** দেখায়। "টেস্ট SMS" দিয়ে নিজের নম্বরে পরীক্ষা করুন।
5. SMS না গেলে সেটআপ → SMS লগে কারণসহ কোড দেখায়: **1007** = ব্যালেন্স নেই, **1016** = সার্ভারের IP অনুমোদিত না (MRAM সাপোর্টকে সার্ভারের IP দিন), **1002** = Sender ID ভুল, **1012** = নম্বর ভুল।

**কখন কোন SMS যায় (সব লেখা সেটআপ → SMS → টেমপ্লেট থেকে বদলানো যায়):**

| ঘটনা | SMS |
|---|---|
| রেজিস্ট্রেশন / লগইন | OTP কোড |
| নতুন অ্যাকাউন্ট (প্রথম OTP) | স্বাগতম, {name} |
| অর্ডার | অর্ডার গ্রহণ, স্ট্যাটাস বদল, পাঠানো (ট্র্যাকিং), ডেলিভারি কোড, বাতিল |
| ক্রেডিট অর্ডার | ক্রেডিট ভাউচার নম্বর + দৈনিক কিস্তি |
| কিস্তি শুরু (ডেলিভারির পর / কনফার্মে) | প্রথম কিস্তির তারিখ, দৈনিক টাকা, মোট টাকা |
| প্রতিদিন সকালে (যাদের আজ কিস্তি) | আজকের কিস্তি + পেমেন্ট লিংক |
| কিস্তি বকেয়া (ওভারডিউ) | কয়টা কিস্তি, কত টাকা বকেয়া + পেমেন্ট লিংক |
| কিস্তি / টপআপ পেমেন্ট | কত টাকা পেলাম, কত বাকি / ব্যালেন্স |
| সব কিস্তি শোধ | ধন্যবাদ |
| NID | জমা হয়েছে / অনুমোদিত (লিমিট) / বাতিল (কারণ) |
| ক্রেডিট | অনুমোদিত, বাতিল, বন্ধ, আবার চালু, ফিল্ড অফিসার আসবেন |
| অন্যান্য | ক্যাশব্যাক, রিওয়ার্ড, প্রফিট, শপে ক্যাশ জমা, রিভার্সাল, সাপ্লায়ার/ডেলিভারি ম্যান |

স্বাগতম SMS বন্ধ করতে: ব্যবসার নিয়ম → "নতুন অ্যাকাউন্টে স্বাগতম SMS"।

প্রতিদিনের রিমাইন্ডার/বকেয়া SMS এর জন্য সার্ভারে scheduler চালু থাকতে হবে (`php artisan schedule:work` বা cron; Render এ start.sh নিজেই চালায়)।

**কোড:** `app/Services/Sms/MramDriver.php`, `app/Services/SmsService.php`, `app/Support/SmsText.php`।

## ৯৫. ফোনের নতুন ডিজাইন (আপনার দেওয়া ছবির মতো)

ফোনে (ছোট স্ক্রিনে) এখন অ্যাপের মতো দেখায়; ল্যাপটপে আগের ডিজাইনই থাকে। ডার্ক আর লাইট — দুই মোডেই।

**দোকানদার / কাস্টমারের হোম (ফোনে):**

- হেডার: মেনু, কার্ট (সংখ্যাসহ), অ্যাপ নিন, বাং/EN, চাঁদ/সূর্য, নোটিফিকেশন (ঘণ্টা), লগআউট।
- "আসসালামু আলাইকুম" + দোকানের নাম (কাস্টমার হলে নিজের নাম) + দোকানদার/সাধারণ কাস্টমার ব্যাজ।
- বেগুনি **ব্যালেন্স কার্ডে তিনটা ব্যালেন্স:** বড় করে মেইন ব্যালেন্স আর "সক্রিয়" চিহ্ন; নিচে দুই বক্সে **ক্রেডিট ব্যালেন্স** (কত টাকা বাকি আছে, লিমিটের সোনালি বার; লিমিট না থাকলে "NID দিয়ে যাচাই করুন" / "যাচাই চলছে") আর **রিওয়ার্ড ব্যালেন্স**; তারপর সোনালি **"টাকা যোগ"** আর **"কিস্তি দিন"** (আজ কিস্তি থাকলে টাকার পরিমাণসহ)।
- চারটা বাটন: পণ্য কিনুন · কিস্তি · ভাউচার · অর্ডার।
- **চলমান কিস্তি প্ল্যান:** গোল রিং (যেমন ১২/৩০ কিস্তি শোধ), বাকি টাকা, দৈনিক কিস্তি।
- **আপনার জন্য পণ্য:** নিজের শপে স্টক আছে এমন প্রোডাক্ট পাশাপাশি স্ক্রল (নিজের দামে)।
- এরপর আগের মতো ব্যানার, নোটিশ, কিস্তি, সাম্প্রতিক অর্ডার।
- নিচে ভাসমান বার: পণ্য · অর্ডার · **মাঝে গোল হোম বাটন** · কিস্তি · ওয়ালেট।
- নতুন পেজ **"আমার ভাউচার"** — সব ইনভয়েস আর ক্রেডিট এগ্রিমেন্ট এক জায়গায় (PDF / প্রিন্ট)।

**পাবলিক হোম পেজ (ফোনে):** লোগো, অ্যাপ নিন, বাং/EN, থিম; "দোকানদারদের হোলসেল ক্লাব"; বড় লেখা "পাইকারি দামে কিনুন, **প্রতিদিনের কিস্তিতে শোধ করুন**"; সোনালি **"যোগ দিন"** আর **"লগইন"**; কার্ডের ছবি ("আজকের কিস্তি শোধ হয়েছে", "+২৫০ পয়েন্ট"); তিনটা সুবিধা; নিচে বার: হোম · শপ · **মাঝে সোনালি +** (যোগ দিন / লগইন থাকলে কার্ট) · ওয়ালেট · লগইন/প্রোফাইল। অ্যাডমিনের হোম ব্যানার থাকলে তার নিচে দেখায়।

**অ্যাডমিন / শপ ম্যানেজার (ফোনে) — "কমান্ড সেন্টার":** আজকের মোট বিক্রি (লাইভ), অর্ডার সংখ্যা ও আদায়, সক্রিয় শপ, মোট বকেয়া, ওভারডিউ কিস্তি, **"অনুমোদনের অপেক্ষায়"** (NID আবেদন, কনফার্ম বাকি অর্ডার, পেমেন্ট যাচাই); নিচে বার: ড্যাশ · দোকানদার · **মাঝে সোনালি + (নতুন প্রোডাক্ট)** · অর্ডার · রিপোর্ট।

**রং/ডিজাইন বদলাতে:** `resources/css/app.css` এর "v6.0 মোবাইল অ্যাপ ডিজাইন" অংশ (`.m-balance`, `.btn-gold`, `.m-nav` …)। ফোনের হোম: `resources/views/shopkeeper/partials/mobile-home.blade.php`।

## ৯৬. আপডেট, ডেমো লগইন আর টেস্ট (v6.0)

**আপনার কম্পিউটারে আপডেট:**

1. নতুন zip এর ফাইলগুলো বসান (আপনার `.env` রেখে দিন, `php artisan key:generate` চালাবেন না)।
2. `php artisan migrate` (নতুন: `users.account_type`, `products.audience`, `products.customer_price`, `kyc_requests` টেবিল)।
3. `php artisan optimize:clear`।
4. `npm run build` চালাবেন না — তৈরি করা CSS/JS (`public/build`) zip এ দেওয়া আছে।
5. সেটআপ → পেমেন্ট → PayStation এ মার্চেন্ট আইডি/পাসওয়ার্ড, আর সেটআপ → SMS → MRAM এ API Key বসান।

**ডেমো লগইন (ডেমো ডাটা দিলে):**

- সাধারণ কাস্টমার: **01977777777**, OTP দিয়ে বা পাসওয়ার্ড `cust12345`। এর NID জমা আছে, ফিল্ড অফিসার 01622222222 (`field12345`) এর কাছে পরিদর্শনের অপেক্ষায়।
- দোকানদার: 01911111111 / `shop12345` (আগের মতো)।
- অ্যাডমিন: 01711111111 / `admin12345`।
- ডেমো প্রোডাক্ট: "Family Grocery Pack", "Bath Soap (3 pcs)" শুধু কাস্টমারের; কার্টন প্রোডাক্টগুলো শুধু দোকানদারের; চিনি/তেল/আটার কাস্টমারের দাম আলাদা।

**Render এ:** `git push` দিলে নিজেই migrate হয়। Free প্ল্যানে প্রতি deploy এ ডাটা আর সেটআপের কী (PayStation/MRAM) মুছে যায় — আবার বসাতে হবে। MRAM এর জন্য Render সার্ভারের IP অনুমোদন লাগতে পারে (1016)।

**টেস্ট:** `php artisan test` — ৮৮টা পাস। নতুন `tests/Feature/V60FeaturesTest.php` (কাস্টমারের প্রোডাক্ট/দাম, আলাদা মেয়াদ, রেজিস্ট্রেশন, OTP লগইন, ফিল্ড অফিসারের NID যাচাই, তিন ব্যালেন্সে পেমেন্ট, কিস্তি শুরুর SMS, MRAM, পেমেন্ট বাতিলের পর আবার পেমেন্ট) আর `PaystationGatewayTest.php`।

## ৯৭. তিন ব্যালেন্স: মেইন, ক্রেডিট আর রিওয়ার্ড (যেটা দিয়ে কিনবে, সেটা থেকেই কাটবে)

প্রত্যেক দোকানদার/কাস্টমারের তিনটা আলাদা ব্যালেন্স, হোমে আর চেকআউটে পাশাপাশি দেখায়:

| ব্যালেন্স | কোথা থেকে আসে | এটা দিয়ে কিনলে |
|---|---|---|
| **মেইন ব্যালেন্স** | টপআপ (PayStation/বিকাশ/ব্যাংক), রিফান্ড, প্রফিট | যত টাকার অর্ডার, মেইন ব্যালেন্স থেকে ততটাই কমে |
| **ক্রেডিট ব্যালেন্স** | ফিল্ড যাচাইয়ের পর অ্যাডমিনের দেওয়া লিমিট (NID দিয়ে যাচাই) | যত টাকার কেনাকাটা, **ঠিক ততটাই কিস্তিতে রূপান্তর** হয়। যেমন ৫,০০০ ক্রেডিট থেকে ৩,০০০ টাকার কেনাকাটা করলে ৩,০০০ টাকাই কিস্তি প্ল্যান হয়, ক্রেডিট ব্যালেন্সে ২,০০০ থাকে। কিস্তি শোধ হলে আবার বাড়ে। |
| **রিওয়ার্ড ব্যালেন্স** | টাকা রাখা, কেনাকাটা, আগাম কিস্তি, ক্যাশব্যাক | যত টাকার অর্ডার, রিওয়ার্ড ব্যালেন্স থেকে ততটাই কমে |

**চেকআউটে:** "৩. পেমেন্ট মেথড" এর উপরে তিনটা রঙিন কার্ড (বেগুনি = মেইন, কমলা = ক্রেডিট, সবুজ = রিওয়ার্ড), প্রতিটিতে এখনকার ব্যালেন্স। কার্ডে চাপলেই সেটা দিয়ে পেমেন্ট বাছাই হয় (নিচের বাটনগুলো থেকেও বাছাই করা যায়, অনলাইন পেমেন্ট আর বিকাশ/ব্যাংক আগের মতোই আছে)।

- ব্যালেন্সে যথেষ্ট টাকা না থাকলে সাথে সাথে লাল লেখা আসে, আর অর্ডার হয় না। কোনো ব্যালেন্স মাইনাসে যায় না।
- ক্রেডিট বাছলে নিচে মেয়াদ/দৈনিক কিস্তি, ছবি আর সিগনেচার (আগের মতো)।
- রিওয়ার্ড ০ হলে রিওয়ার্ড কার্ড ধূসর থাকে।
- **অর্ডার বাতিল হলে** টাকা যেখান থেকে কাটা হয়েছিল সেখানেই ফেরত যায়: মেইন → মেইন, রিওয়ার্ড → রিওয়ার্ড, ক্রেডিট → ক্রেডিট লিমিট খালি হয় (দেওয়া কিস্তির টাকা মেইন ব্যালেন্সে)।
- রিওয়ার্ড দিয়ে কেনা অর্ডারের ইনভয়েস/ভাউচারে পেমেন্ট "রিওয়ার্ড ব্যালেন্স" লেখা থাকে; রিওয়ার্ড পেজের লেনদেনে "রিওয়ার্ড ব্যালেন্স দিয়ে কেনাকাটা" দেখায়।

**বন্ধ/চালু:** সুপার অ্যাডমিন → ফিচার পারমিশন → "দোকানদার: পেমেন্ট মেথড" → **"রিওয়ার্ড ব্যালেন্স দিয়ে কেনা"**। রিওয়ার্ড সিস্টেম (ব্যবসার নিয়ম → রিওয়ার্ড) বন্ধ থাকলে রিওয়ার্ড কার্ডও দেখায় না। ক্যাশব্যাক অফারের "মেইন ব্যালেন্স ও অনলাইন পেমেন্ট" অপশনে রিওয়ার্ড দিয়ে কেনাও ধরা হয়।

**কোড:** `app/Services/OrderService.php` (`reward` পেমেন্ট, ক্যানসেলে ফেরত), `resources/views/shopkeeper/checkout.blade.php`, `resources/views/shopkeeper/partials/mobile-home.blade.php`।

## ৯৮. "ডাউনলোড অ্যাপ" আর যত বড় কিটই হোক আপলোড

**"অ্যাপ নিন" পপআপ:** ওয়েব অ্যাপ কিট দিলে এখন শুধু **"ডাউনলোড অ্যাপ"** লেখা কার্ড দেখায় ("ল্যাপটপ / কম্পিউটার" লেখা নেই)। নিচে ছোট লেখা "এক ক্লিকে ডাউনলোড ও ইনস্টল, সাথে সাথে খুলবে"। নীল "ডাউনলোড" বাটনে চাপলে ব্রাউজারের Install বক্স আসে। আইফোন/যেসব ব্রাউজারে বক্স আসে না, সেখানে ধাপগুলো দেখায়। হোম পেজের বড় অ্যাপ অংশেও একই "ডাউনলোড অ্যাপ"। APK আর Play Store কার্ড আগের মতোই, যেটা দেবেন শুধু সেটাই দেখায়।

**কিট আপলোড (সুপার অ্যাডমিন → সেটআপ → অ্যাপ ডাউনলোড → ওয়েব অ্যাপ কিট):**

1. "PWA Kit .zip ফাইল বাছাই করুন (যত MB এরই হোক)" চাপুন, Google AI Studio থেকে বানানো কিটের **.zip** ফাইলটা দিন (আনজিপ করবেন না)।
2. সাথে সাথে আপলোড শুরু হয়, বেগুনি অগ্রগতির বার আর "x / y MB" দেখায়। "সেভ করুন" চাপতে হয় না।
3. শেষ হলে লেখা আসে "ওয়েব অ্যাপ কিট বসানো হয়েছে…", পেজ নিজে থেকে রিফ্রেশ হয়ে সবুজ "চালু" দেখায়।

**কেন এখন যেকোনো সাইজ চলে:** ফাইলটা ১ MB করে টুকরো টুকরো যায়, সার্ভারে আবার জোড়া লাগে। তাই XAMPP এর `upload_max_filesize = 2M` বা `post_max_size = 8M` বদলাতে হয় না। নেট একবার কেটে গেলে প্রতিটা টুকরো ৩ বার পর্যন্ত আবার চেষ্টা করে।

**কিটের ভেতরে যা-ই থাকুক:** zip এর ভেতরে আরেকটা zip, পুরো প্রজেক্ট, `node_modules`, APK বা অনেক ছবি থাকলেও ঠিক manifest আর অ্যাপ আইকনগুলো খুঁজে নেয় (manifest এ যেগুলোর নাম আছে সেগুলো আগে)। বাকি কিছুই সাইটে বসে না, কাউকে ডাউনলোডও করতে দেওয়া হয় না। 192/512 আইকন না থাকলে নিজে বানিয়ে নেয়, যেন ইনস্টল অবশ্যই কাজ করে। ইনস্টলের জন্য সাইট **https** এ থাকতে হবে (localhost এ পরীক্ষা চলে)।

**কোড:** `app/Http/Controllers/Admin/IntegrationController.php` (`kitChunk`), `app/Support/PwaKit.php`, `resources/js/app.js` (`kitUpload`), `resources/views/partials/get-app.blade.php`।

**টেস্ট:** `php artisan test` — ৮৯টা পাস (নতুন: ২৫ MB+ কিট টুকরো করে আপলোড)।

## ৯৯. জিপ ডাউনলোডে "Out of space / জায়গা নেই" দেখালে

এটা সাইট বা জিপের সমস্যা না: ব্রাউজার জিপটা আপনার **C: ড্রাইভের Downloads** ফোল্ডারে রাখতে চায়, আর C: ড্রাইভ ভর্তি। যেকোনো একটা করুন:

1. **ছোট আপডেট জিপ নিন** (`wholesale-club-update-v60.zip`, কয়েক MB): শুধু v5.2 এর পরে বদলানো/নতুন ফাইল। আপনার আগের প্রজেক্ট ফোল্ডারে এর ভেতরের `wholesale-club` ফোল্ডারের সব কিছু কপি করে "Replace" দিন (আপনার `.env` এতে নেই, তাই সেটা বদলাবে না)। তারপর `php artisan migrate` আর `php artisan optimize:clear`।
2. **ডাউনলোড D: ড্রাইভে নিন:** Chrome → Settings → Downloads → Location → **Change** → D: ড্রাইভের কোনো ফোল্ডার। অথবা "Ask where to save each file" চালু করুন। তারপর আবার ডাউনলোড।
3. **C: এ জায়গা খালি করুন:** Windows Settings → System → Storage → Temporary files → Remove files; Recycle Bin খালি করুন; Downloads ফোল্ডারের পুরোনো জিপগুলো মুছুন। পূর্ণ জিপের জন্য কমপক্ষে ৩০০ MB খালি জায়গা লাগে (খোলার সময়ও জায়গা লাগে)।
4. GitHub/Render এর জন্য `wholesale-club-github-render.zip` (৩ MB, vendor ছাড়া) আগের মতোই আছে।

## ১০০. ডাটাবেজ কানেক্ট হচ্ছে না? — setup.bat (এক ক্লিকে ঠিক)

প্রজেক্ট ফোল্ডারে এখন **`setup.bat`** আছে। নতুন zip খোলার পর, আপডেট জিপ বসানোর পর বা ডাটাবেজের যেকোনো সমস্যায়:

1. XAMPP Control Panel খুলে **Apache** আর **MySQL** দুইটার পাশে **Start** চাপুন (সবুজ হবে)।
2. প্রজেক্ট ফোল্ডারের **setup.bat** ডাবল-ক্লিক করুন। (অথবা টার্মিনালে `php artisan wc:install`)
3. কালো উইন্ডোতে শেষে **"DONE. Database is connected and up to date."** আসলে যেকোনো কী চেপে বন্ধ করুন।
4. `php artisan serve` চালিয়ে ব্রাউজারে `http://127.0.0.1:8000` খুলুন।

**setup.bat নিজে থেকে যা করে:**

- `.env` এর ডাটাবেজ (`wholesale_club`) না থাকলে **নিজেই বানায়** (phpMyAdmin এ গিয়ে বানাতে হয় না)।
- `php artisan migrate`: নতুন আপডেটের টেবিল/কলাম যোগ করে। পুরনো ডাটা (অর্ডার, ইউজার) মোছে না।
- একদম খালি ডাটাবেজ হলে প্রথমবারের ডাটা দেয়: ৬৪ জেলা/উপজেলা, দেশ, সেটিংস, সুপার অ্যাডমিন। ডেমো দোকানদার/প্রোডাক্টও চাইলে টার্মিনালে `php artisan wc:install --demo`।
- `storage:link` আর সব ক্যাশ পরিষ্কার (`optimize:clear`)।
- `.env` বা APP_KEY কখনো বদলায় না।

**সমস্যা হলে কালো উইন্ডো বা ব্রাউজারেই বাংলায় কারণ দেখায়:**

| লেখা | মানে | যা করবেন |
|---|---|---|
| MySQL চালু নেই | XAMPP এর MySQL বন্ধ | XAMPP Control Panel → MySQL → Start |
| ডাটাবেজ এখনো বানানো হয়নি | `wholesale_club` ডাটাবেজ নেই | setup.bat ডাবল-ক্লিক |
| ডাটাবেজের ইউজার/পাসওয়ার্ড মিলছে না | `.env` এর DB_USERNAME/DB_PASSWORD ভুল | XAMPP এ `DB_USERNAME=root`, `DB_PASSWORD=` (খালি) |
| নতুন আপডেটের টেবিল/কলাম ডাটাবেজে বসানো হয়নি | আপডেটের পর migrate করা হয়নি | setup.bat ডাবল-ক্লিক |

**নিজের পুরনো ডাটা রাখতে চাইলে:** নতুন zip খুলে নতুন ফোল্ডারে রাখলে, আপনার পুরনো প্রজেক্টের **`.env`** ফাইলটা নতুন ফোল্ডারে কপি করে দিন (একই ডাটাবেজ আর APP_KEY থাকবে), তারপর setup.bat।

**MySQL এর পোর্ট 3306 না হলে** (XAMPP এ MySQL এর পাশে যে পোর্ট লেখা থাকে): `.env` এ `DB_PORT=` সেই নম্বর দিন।

# পর্ব ১০: v6.1 — ফোন আর ল্যাপটপ একরকম, নতুন অ্যাডমিন অপশন

## ১০১. প্রোডাক্টের তিন দাম আর সব শপে স্টক

**অ্যাডমিন → Products → New product → "দাম ও ছাড়"** এ এখন তিনটা ঘর:

| ঘর | কে এই দামে কিনবে |
|---|---|
| **দাম — সবার জন্য** (বাধ্যতামূলক) | যার আলাদা দাম দেওয়া নেই, সে |
| **দোকানদারের দাম** | দোকানদার (ফাঁকা = সবার দাম) |
| **সাধারণ কাস্টমারের দাম** | সাধারণ কাস্টমার (ফাঁকা = সবার দাম) |

নিচের বেগুনি বক্সে সাথে সাথে দেখায় "কে কত দামে কিনবে"। ছাড় % তিন দামের উপরই খাটে। "শুধু দোকানদার" বাছাই করলে কাস্টমারের দাম মুছে যায়, "শুধু সাধারণ কাস্টমার" বাছাই করলে দোকানদারের দাম।

**"সবাই + সারা বাংলাদেশ" প্রোডাক্ট সব জায়গায় দেখানো:** আগে একটা প্রোডাক্ট শুধু সেই শপের কাস্টমার দেখত যে শপে স্টক আছে, অন্যরা দেখত না। এখন:

- নতুন প্রোডাক্টে **"সব শপে এই পরিমাণ স্টক দিন"** টিক (ডিফল্ট চালু) দিলে প্রথম স্টক সব শপে একসাথে যায়।
- পুরনো প্রোডাক্ট এডিট করলে **"সব শপে স্টক যোগ করুন"** ঘরে পরিমাণ দিলে সব শপে যোগ হয়।
- যে শপে স্টক নেই, সেখানেও প্রোডাক্টটা দেখায়, শুধু **"স্টক শেষ"** লেখা থাকে আর কার্টে নেওয়া যায় না। কোনো এরর আসে না।

## ১০২. অনেক ছবি, মাউস/আঙুল রাখলে অটো স্লাইড, ছবির সাইজ

- একটা প্রোডাক্টে একবারে ২০টা ছবি দেওয়া যায় (পরে আরও)। ছবি যত বড়ই হোক, ব্রাউজারেই ছোট করে পাঠায়, তাই হোস্টের আপলোড লিমিটে আটকায় না।
- ল্যাপটপে মাউস রাখলে ছবিগুলো অটো স্লাইড হয়, সরালে প্রথম ছবিতে ফেরে। ফোনে কার্ড স্ক্রিনে এলে নিজে নিজে স্লাইড হয়, আঙুলে সোয়াইপ করেও বদলানো যায়। নিচের ডট চাপলে সেই ছবি।
- **সুপার অ্যাডমিন → প্রোডাক্টের ছবির সাইজ** (`/admin/product-display`): ছবির আকার (চারকোনা / লম্বা / চওড়া / বেশি চওড়া), "পুরো ঘর ভরে" না "পুরো ছবি দেখাবে", কার্ড ছোট/মাঝারি/বড়, আপলোডের সর্বোচ্চ px, অটো স্লাইড চালু/বন্ধ আর কত সেকেন্ড পরপর।

## ১০৩. ফোনের সমস্যাগুলো যা ঠিক হলো

| সমস্যা | কারণ | এখন |
|---|---|---|
| ফোনে চেকআউটে "অর্ডার করুন" বাটন দেখা যায় না | নিচের মেনু (কিস্তি/ওয়ালেট/হোম) বাটনের বারটাকে ঢেকে দিচ্ছিল | চেকআউটে নিচের মেনু লুকানো, বারে মোট টাকা আর "অর্ডার করুন / ক্রেডিটে অর্ডার / পেমেন্ট করে অর্ডার" সবসময় দেখা যায় |
| iPhone এ স্ক্রল করলে নিচের মেনু ভেঙে যায় | iOS Safari এর নিচের বার আর ফিক্সড মেনুর মিল ছিল না | iPhone এর নিচের "safe area" ধরে বসে, লেখা এক লাইনে থাকে, ইনপুটে চাপ দিলে আর জুম হয় না |
| অ্যাডমিন ক্রেডিট দিলেও ফোনে ক্রেডিট দেখায় না | শুধু লিমিট দিলে NID/ফিল্ড যাচাই বাকি থাকলে ক্রেডিট বন্ধ থাকে, আর ফোনের কার্ডে কারণ দেখাত না | ফোনের হোমে এখন কেন বন্ধ সেটা লেখা থাকে; অ্যাডমিন দোকানদারের পেজে লিমিটের সাথে **"ক্রেডিট এখনই চালু করুন"** টিক দিলে সাথে সাথে চালু |

## ১০৪. সেলফি ফোনের ক্যামেরা দিয়ে, সিগনেচারের ছবি

- চেকআউটে **"ফোনের ক্যামেরায় সেলফি তুলুন"** চাপলে ফোনের নিজের সামনের ক্যামেরা খোলে। ল্যাপটপে **"ওয়েবক্যাম / লাইভ ক্যামেরা"**। চাইলে গ্যালারি থেকেও।
- সিগনেচারে দুইটা ট্যাব: **স্ক্রিনে সাইন** আর **সাইনের ছবি আপলোড**। সাদা কাগজে কলমে সাইন করে ছবি তুললে সাইটটা নিজেই ব্যাকগ্রাউন্ড সাদা আর কালি কালো করে এগ্রিমেন্টে বসায়।

## ১০৫. রেজিস্ট্রেশনে পাসওয়ার্ড, লগইনে পাসওয়ার্ড বা OTP

- রেজিস্ট্রেশন ফর্মে এখন **পাসওয়ার্ড** আর **পাসওয়ার্ড আবার লিখুন** (কমপক্ষে ৬ অক্ষর)।
- পরে লগইনের সময় "OTP দিয়ে" অথবা "পাসওয়ার্ড দিয়ে" যেকোনোটা।
- পাসওয়ার্ড বাধ্যতামূলক হবে কিনা, সেটা **OTP ও SMS** পেজ থেকে ঠিক করা যায়।

## ১০৬. OTP ও SMS নিয়ন্ত্রণ (A থেকে Z)

**সুপার অ্যাডমিন → OTP ও SMS** (`/admin/otp-sms`):

1. **সিস্টেমের OTP** (প্রতিটার অন/অফ): রেজিস্ট্রেশন (বন্ধ করলে সাথে সাথে লগইন), OTP দিয়ে লগইন, পাসওয়ার্ড ভুলে গেলে, অ্যাডমিন লগইন (২-ধাপ), ডেলিভারি কোড (শুধু ক্রেডিট / সব অর্ডার / বন্ধ)।
2. **পেজে ঢোকার আগে OTP**: চেকআউট, ক্রেডিট, ওয়ালেট, কিস্তি পরিশোধ, প্রোফাইল তালিকায় আছে (ডিফল্ট বন্ধ)। **"নতুন জায়গা যোগ করুন"** চেপে যেকোনো পেজ দিন। যেমন `orders` লিখলে "আমার অর্ডার" খুলতে আগে OTP লাগবে। "কত মিনিট মনে রাখবে" ঘরে যত মিনিট দেবেন, ততক্ষণ আর চাইবে না। লগইন/রেজিস্ট্রেশন পেজে দেওয়া যায় না (নইলে কেউ ঢুকতে পারবে না)।
3. **কোন SMS যাবে**: স্বাগতম, অর্ডার, পেমেন্ট, কিস্তির রিমাইন্ডার ইত্যাদি প্রতিটার আলাদা অন/অফ। OTP আর ডেলিভারি কোড সবসময় যায়।

## ১০৭. ক্রেডিট এগ্রিমেন্ট এডিটর

**সুপার অ্যাডমিন → এগ্রিমেন্ট** (`/admin/agreement`):

- **ঘর পূরণ করে (সহজ):** শিরোনাম, ভূমিকা, ক্রেতার অংশ, শর্তাবলী (প্রতি লাইনে একটা), নিজের বাড়তি অংশ, স্ট্যাম্পের লেখা, দুই সাইনের নিচের লেখা, ফুটার। ডান পাশে রং, লেখার সাইজ আর কোন অংশ দেখাবে (সেলফি, সাইন, কিস্তির টেবিল, প্রোডাক্টের তালিকা...)।
- **পুরো ডিজাইন নিজে (HTML):** পুরো এগ্রিমেন্ট নিজের মতো বানান। `{name}`, `{order_no}`, `{total}`, `{schedule_table}`, `{selfie}`, `{signature}` ইত্যাদি বাটন চাপলে ঘরে বসে, PDF এ আসল তথ্য দিয়ে ভরে যায়। "নমুনা ডিজাইন বসান" চাপলে শুরু করার মতো একটা ডিজাইন আসে।
- **"সেভ করে নমুনা PDF দেখুন"**: শেষ ক্রেডিট অর্ডার দিয়ে (না থাকলে নমুনা তথ্য দিয়ে) PDF দেখায়।
- চেকআউটে টিক বক্সের পাশের লেখাও এখান থেকে।
- বদল নতুন ক্রেডিট অর্ডারে খাটে। "শুরুর অবস্থায় ফেরান" চাপলে আগের ডিজাইন ফেরে।

## ১০৮. SEO: গুগলে র‍্যাংক, Facebook Pixel, Google Analytics

**সুপার অ্যাডমিন → SEO ও Facebook Pixel** (`/admin/seo`)। ডান পাশে **SEO চেকলিস্ট** দেখায় কী কী বাকি।

- **গুগলে কেমন দেখাবে:** সাইটের টাইটেল (৬০ অক্ষরের মধ্যে), বিবরণ (১৬০ অক্ষর), কিওয়ার্ড। নিচে গুগলের রেজাল্টের মতো প্রিভিউ।
- **প্রতি পেজের আলাদা টাইটেল:** হোম, লগইন, রেজিস্ট্রেশন, শপ।
- **পাবলিক প্রোডাক্ট পেজ (`/shop`)**: চালু করলে লগইন ছাড়াই প্রোডাক্টের ছবি, নাম আর বিবরণ দেখা যায়, আর গুগলে প্রোডাক্ট আসে। কিনতে লগইন লাগে। দোকানদারের পাইকারি দাম কখনো দেখায় না। ডিফল্ট **বন্ধ**, আপনি চালু করবেন।
- **শেয়ারের ছবি:** ফেসবুক/হোয়াটসঅ্যাপে লিংক দিলে যে ছবি আসে (১২০০×৬৩০ এ অটো কাটে)।
- **প্রতিষ্ঠানের তথ্য ও সোশ্যাল লিংক:** গুগলের "Knowledge panel" এর জন্য।
- **sitemap.xml ও robots.txt** নিজে থেকে তৈরি হয়। Google Search Console → Sitemaps এ দিন: `https://wholesaleclub.online/sitemap.xml`।
- **Search Console / Bing / Facebook ডোমেইন ভেরিফিকেশন:** তাদের দেওয়া meta ট্যাগের `content="..."` এর ভেতরের অংশটা দিন।
- **Facebook Pixel:** Pixel ID দিয়ে "চালু" টিক দিন। PageView, ViewContent, AddToCart, InitiateCheckout, Purchase, CompleteRegistration নিজে থেকে যায়।
- **Google Analytics 4** (`G-...`) আর **Tag Manager** (`GTM-...`)।
- **পুরনো লিংক রিডাইরেক্ট**, robots.txt এ বাড়তি লাইন, `<head>`/`<body>` এ নিজের কোড (TikTok Pixel ইত্যাদি)।
- অ্যাডমিন প্যানেল আর লগইনের পরের পেজ কখনো গুগলে যায় না, ওখানে পিক্সেলও চলে না।

## ১০৯. ভিজিটর ও অর্ডার রিপোর্ট, ফেক অর্ডার

**অ্যাডমিন / শপ ম্যানেজার → ভিজিটর ও অর্ডার রিপোর্ট** (`/admin/analytics`):

- আজ, গতকাল, ৭/৩০/৯০ দিন, এই মাস, গত মাস, অথবা নিজের তারিখ।
- কতজন আলাদা ভিজিটর, কতবার পেজ দেখা, কতজন ফিরে এসেছে, কতজন লগইন করা, কতজন অ্যাপ থেকে।
- **কোন ঘণ্টায় বেশি ভিজিটর আসে**, প্রতিদিনের গ্রাফ।
- কোথা থেকে এসেছে (Facebook, Google, সরাসরি...), মোবাইল না কম্পিউটার, ব্রাউজার, অপারেটিং সিস্টেম, কোন পেজ বেশি দেখা।
- **অর্ডার: রিয়েল না ফেক**: মোট, রিয়েল (কনফার্ম থেকে ডেলিভারি), ডেলিভারি হয়েছে, অপেক্ষায়, বাতিল, ফেক।
- **প্রতি মাসের রিপোর্ট** (১২ মাস), "প্রিন্ট" বাটন।
- **সন্দেহজনক ক্রেতা**: ৯০ দিনে ৩ বা তার বেশি বাতিল অর্ডার।
- অর্ডারের পেজে **"ফেক হিসেবে চিহ্নিত করুন"** (কারণ লিখে)। ফেক অর্ডার বিক্রিতে যোগ হয় না, আবার চাপলে তুলে দেওয়া যায়।
- শপ ম্যানেজার শুধু নিজের শপের কাস্টমারদের ভিজিট আর নিজের শপের অর্ডার দেখে।
- অ্যাডমিন/স্টাফ আর গুগলের বট গোনা হয় না।

## ১১০. 419 এরর, হোম → অ্যাডমিন, অ্যাপ আবার ডাউনলোড

- **419 (Page Expired):** লগইন পেজ অনেকক্ষণ খোলা থাকলে হতো। এখন পেজ নিজে থেকে টোকেন নতুন করে নেয়। তবুও হলে এরর না দেখিয়ে আগের পেজে ফিরিয়ে লেখে "পেজটা অনেকক্ষণ খোলা ছিল... এখন আবার চেষ্টা করুন"।
- **হোমে চাপলে অ্যাডমিন প্যানেলে চলে যাওয়া:** অ্যাডমিন লগইন থাকা অবস্থায় হোমের লগইন/জয়েন বাটন অ্যাডমিনে পাঠাত। এখন হোমেই থাকে, আর উপরে লেখা থাকে "আপনি এখন অ্যাডমিন হিসেবে লগইন আছেন..."। ফোনের নিচের মেনুতে প্যানেল আর লগআউট। অ্যাডমিন প্যানেলের উপরে **"ওয়েবসাইট দেখুন"**।
- **অ্যাপ:** অ্যাপের ভেতরে Get App কোথাও নেই। Chrome এ আছে। আগে ডাউনলোড/ইনস্টল করা থাকলে জিজ্ঞেস করে: **"আপনার আগে থেকেই অ্যাপটি ডাউনলোড করা আছে। আপনি কি আবার ডাউনলোড করতে চান?"** "হ্যাঁ" চাপলে তবেই ডাউনলোড।
  - এটা ধরা হয় তিনভাবে: এই ব্রাউজারে আগে ডাউনলোড চাপা হয়েছে কিনা, Android Chrome এ অ্যাপটা ইনস্টল আছে কিনা, আর সেই অ্যাকাউন্ট আগে অ্যাপ থেকে ঢুকেছে কিনা। ব্রাউজার সবসময় ইনস্টল থাকা অ্যাপের খবর দেয় না, তাই কখনো কখনো না জিজ্ঞেস করেও ডাউনলোড হতে পারে।
  - iPhone এ ইনস্টল বাটন নেই (Apple দেয় না): Safari → Share → Add to Home Screen।

## ১১১. আপডেট (v6.1): VS Code আর cPanel

**আপনার পিসিতে (VS Code টার্মিনাল, প্রজেক্ট ফোল্ডারে):** নতুন ফাইলগুলো বসানোর পর

```
git add -A
git commit -m "v6.1"
git push origin main
```

(আগের মতো আপনার ব্রাঞ্চ "Main" হলে `git push -u -f origin Main:main`।) **`npm run build` চালাবেন না**, তৈরি ফাইল জিপেই আছে।

**cPanel টার্মিনালে:**

```
cd ~/wholesale_club
git fetch origin
git reset --hard origin/main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan wc:purge-unverified
```

শেষ লাইনটা আগের ভার্সনে OTP না বসিয়ে ফেলে রাখা অসম্পূর্ণ রেজিস্ট্রেশনগুলো একবারে মুছে দেয় (পরে প্রতিদিন রাত ২টায় নিজেই চলে)।

`public/robots.txt` ফাইলটা মুছে ফেলা হয়েছে, কারণ এখন সাইট নিজেই robots.txt বানায়। `git reset` এটা নিজেই মুছবে। cPanel এ হাতে বানানো robots.txt থাকলে মুছে দিন।

**টেস্ট:** `php artisan test` — ১০৫টা পাস (নতুন ১৫টা: সহজ NID জমা, দোকানদারের যাচাই, OTP এর আগে অ্যাকাউন্ট না হওয়া, অ্যাকাউন্ট ডিলিট, তিন দাম, সব শপে স্টক, পাসওয়ার্ডে রেজিস্ট্রেশন, OTP গেট, SMS বন্ধ, এগ্রিমেন্ট PDF, SEO, ভিজিটর রিপোর্ট, ফেক অর্ডার, 419, অ্যাপ)।

## ১১২. OTP না বসানো পর্যন্ত অ্যাকাউন্ট তৈরি হয় না, আর অ্যাকাউন্ট ডিলিট

**রেজিস্ট্রেশন:** আগে "OTP নিন" চাপলেই অ্যাকাউন্ট তৈরি হয়ে যেত আর অ্যাডমিনের তালিকায় চলে যেত। তাই পরে আবার চেষ্টা করলে বলত "এই নম্বরে আগেই অ্যাকাউন্ট আছে"। এখন:

1. কাস্টমার তথ্য দিয়ে সাবমিট করলে শুধু OTP যায়। কোনো অ্যাকাউন্ট তৈরি হয় না, অ্যাডমিন প্যানেলে কিছু যায় না, যাচাইয়ের কোনো রিকোয়েস্টও আসে না।
2. মোবাইলে আসা OTP সঠিক বসালে তবেই অ্যাকাউন্ট তৈরি হয়, সাথে সাথে লগইন হয়, আর তখনই অ্যাডমিনের তালিকায় দেখায়।
3. OTP না বসিয়ে চলে গেলে কিছুই থাকে না। একই নম্বরে যতবার খুশি আবার রেজিস্ট্রেশন করা যায়। (২ ঘণ্টার মধ্যে OTP না বসালে আবার তথ্য দিতে হয়।)
4. আগের ভার্সনে এভাবে তৈরি হয়ে পড়ে থাকা অসম্পূর্ণ অ্যাকাউন্টগুলো (OTP কখনো বসায়নি, কখনো লগইন করেনি, কোনো লেনদেন নেই) `php artisan wc:purge-unverified` চালালে বা প্রতিদিন রাত ২টায় নিজে থেকে মুছে যায়। আর সেই নম্বরে নতুন রেজিস্ট্রেশন এলে সাথে সাথেই পুরনোটা সরে যায়।

**অ্যাকাউন্ট ডিলিট (শুধু সুপার অ্যাডমিন):** অ্যাডমিন → Shopkeeper → দোকানদারের পেজের একদম নিচে **"অ্যাকাউন্ট ডিলিট করুন"** → নিশ্চিত করতে মোবাইল নম্বরটা লিখুন → **"পুরোপুরি ডিলিট"**।

| অবস্থা | কী হয় |
|---|---|
| কোনো অর্ডার/লেনদেন নেই | সব কিছু (প্রোফাইল, কার্ট, OTP) একদম মুছে যায় |
| আগের অর্ডার/পেমেন্ট আছে | হিসাব ঠিক রাখতে পুরনো অর্ডার, ইনভয়েস, পেমেন্ট আর রিপোর্ট থেকে যায়। অ্যাকাউন্টটা বন্ধ হয়, লগইন করা যায় না, তালিকা থেকে চলে যায়, মোবাইল নম্বর খালি হয়ে যায় |
| ক্রেডিটের বকেয়া আছে | ডিলিট হয় না, আগে বকেয়া আদায় করতে বলে |
| অর্ডার চলছে (পেমেন্ট/কনফার্ম/প্রসেসিং/পাঠানো) | ডিলিট হয় না, আগে ডেলিভারি বা বাতিল করতে বলে |
| মেইন বা রিওয়ার্ড ব্যালেন্সে টাকা আছে | কত টাকা সেটা দেখায়। "ব্যালেন্স বাতিল হবে" টিক না দিলে ডিলিট হয় না। ফেরত দিতে চাইলে আগে "ওয়ালেট সমন্বয়" করুন |

দুই ক্ষেত্রেই একই মোবাইল নম্বরে আবার নতুন করে রেজিস্ট্রেশন করা যায়, শূন্য ব্যালেন্সে নতুন অ্যাকাউন্ট হিসেবে।

## ১১৩. NID জমা সহজ, একই NID দুইবার না, দোকানদারের যাচাই

**ক্রেডিট পেজে NID জমা (ফোন ও ল্যাপটপ):** NID নম্বর, কার্ডের **সামনের** আর **পেছনের** ছবি, সেলফি (ঐচ্ছিক), আর কত টাকার ক্রেডিট চান। তারপর "NID জমা দিন" চাপলেই জমা হয়।

- আগে ফোনের ক্যামেরার ছবি সাধারণত ৩ MB এর বেশি হতো, তাই আটকে যেত। এখন ছবি যত বড়ই হোক (২০ MB পর্যন্ত), ফোনেই ছোট হয়ে (সাধারণত ১ MB এর কম) পাঠায়। হোস্টের আপলোড লিমিট ২ MB হলেও যায়। ১৪ MB এর ছবি দিয়ে ২ MB লিমিটের সার্ভারে চেক করা হয়েছে।
- jpg, png, webp, iPhone এর HEIC: যেকোনো ছবি নেয়। ছবি ঝাপসা বা যেমনই হোক, নিয়ে নেয়। সার্ভারে ঠিক দিকে ঘুরিয়ে ১৬০০px এ রাখে।
- নম্বর বাংলা বা ইংরেজি অঙ্কে, ফাঁকা দিয়ে লিখলেও চলে (১০, ১৩ বা ১৭ সংখ্যা)।
- **একই NID দুইবার:** অন্য কোনো অ্যাকাউন্টে আগে জমা বা যাচাই হয়ে থাকলে লাল লেখা আসে "এই NID কার্ড আগেই অন্য একটি অ্যাকাউন্টে দেওয়া হয়েছে। একই NID দুইবার দেওয়া যায় না।" আর জমা হয় না। (ডিলিট করা অ্যাকাউন্টের NID আবার দেওয়া যায়।)
- **নম্বর আর কার্ডের ছবি মিলছে কিনা:** সাইট ছবি পড়ে নম্বর মেলাতে পারে না, ছবি থেকে নম্বর পড়া এখনো নির্ভরযোগ্য না। তাই এটা মেলান ফিল্ড অফিসার (পরিদর্শনে আসল কার্ড দেখে) আর অ্যাডমিন, আগের মতোই। মিল না হলে তারা বাতিল করেন, গ্রাহক আবার জমা দিতে পারে।
- জমার পরের সব নিয়ম (ফিল্ড অফিসার, অ্যাডমিন লিমিট, SMS) আগের মতোই।

**রেজিস্ট্রেশনের পর:**

| কে | OTP বসানোর পর |
|---|---|
| সাধারণ কাস্টমার | সাথে সাথে অনুমোদিত, কেনাকাটা শুরু করতে পারে |
| দোকানদার | সাথে সাথে অনুমোদিত (পরের আপডেটে বদলানো হয়েছে, নিচে ১১৪ দেখুন) |

যাচাইয়ের আগে দোকানদার মেইন ব্যালেন্স/অনলাইনে কিনতে পারবে কিনা, সেটা আগের মতোই সেটিংসের "approve এর আগে ওয়ালেট/ক্যাশে কেনা যাবে" দিয়ে ঠিক হয় (ডিফল্ট চালু)। ক্রেডিট শুধু যাচাইয়ের পর।

## ১১৪. অটো চালু অ্যাকাউন্ট, বারবার ক্রেডিট, পূর্ণ ঠিকানা, ছবির সাইজ, EPS

**১. OTP দিলেই অ্যাকাউন্ট চালু:** সাধারণ কাস্টমার আর দোকানদার, দুজনেই রেজিস্ট্রেশনের OTP ঠিক বসালেই অ্যাকাউন্ট চালু হয়ে যায়। সুপার অ্যাডমিনের Approve লাগে না, "যাচাই হয়নি" লেখাও আসে না। আগের বিল্ডে যারা "অপেক্ষায়" ছিল (মোবাইল যাচাই করা), `php artisan migrate` চালালে তারাও চালু হয়ে যায়। ক্রেডিটের জন্য NID আর ফিল্ড অফিসারের যাচাই আগের মতোই।

**২. ক্রেডিট লিমিট বারবার ব্যবহার:** যেমন ৫,০০০ টাকা লিমিট দিলে, যতবার খুশি ক্রেডিটে কেনা যায় যতক্ষণ লিমিট বাকি আছে। অর্ডারের টাকা বাকি লিমিটের চেয়ে বেশি হলে সেই অর্ডার হয় না (বাকি কত দেখায়)। পুরো লিমিট শেষ হলে লেখা আসে "আপনার ৳৫,০০০ টাকার ক্রেডিট পুরোটা ব্যবহার হয়ে গেছে…"। অ্যাডমিন লিমিট বাড়ালে বা কিস্তি শোধ হলে আবার কেনা যায়। (পুরনো নিয়ম "আগের বকেয়া শোধ না হলে নতুন ক্রেডিট নয়" সেটিংসে টিক দিয়ে চাইলে আবার চালু করা যায়; ডিফল্ট বন্ধ।) বকেয়া কিস্তি পড়ে গেলে অ্যাকাউন্ট বন্ধ হওয়ার নিয়ম আগের মতোই।

**৩. ফোনে ক্রেডিটে কেনা:** ফোনে চেকআউট → ক্রেডিট ব্যালেন্স → মেয়াদ → সেলফি → সিগনেচার → শর্তে টিক → নিচের "অর্ডার করুন", পুরো পথ ফোনের মাপের ব্রাউজারে চালিয়ে অর্ডার হয়েছে (আগের বকেয়া থাকা অবস্থায় দ্বিতীয় ক্রেডিট অর্ডারও)।

**৪. চেকআউটে পূর্ণ ঠিকানা:** বিভাগ, জেলা, উপজেলা/থানা, এলাকা/পাড়া/গ্রাম ও রোড, বাসা/দোকান/হোল্ডিং নম্বর, ঠিকানার নোট (চেনার চিহ্ন)। প্রোফাইল থেকে আগেই বসানো থাকে, বদলানো যায়। উপজেলা ভুল জেলার হলে নেয় না। এই ঠিকানা অর্ডার পেজ, অ্যাডমিন অর্ডার, ইনভয়েস, ভাউচার PDF, এগ্রিমেন্ট ({delivery_address}) আর ডেলিভারি ম্যানের প্যানেলে দেখায়।

**৫. প্রোডাক্টের ছবির সাইজ (W × H):** প্রোডাক্ট যোগ/এডিট পেজে (অ্যাডমিন, শপ ম্যানেজার সবার একই পেজ) ছবির নিচে "ছবির সাইজ": ৮০০×৮০০, ৮০০×১০০০, ১০০০×৭৫০, ১২৮০×৭২০, ৬০০×৯০০ বা নিজে প্রস্থ ও উচ্চতা লিখুন।
- "কেটে ঠিক এই মাপে" বা "পুরো ছবি রেখে (চারপাশে সাদা)" বাছুন।
- নতুন আপলোড করা ছবি ঠিক এই মাপে সেভ হয়, কার্ডে এই আকারে দেখায়। "আগের ছবিগুলোও এই মাপে বদলান" টিক দিলে পুরনো ছবিও বদলায়।
- খালি রাখলে আগের মতো সাধারণ সেটিং (প্রোডাক্টের ছবির সাইজ পেজ) চলে।

**৬. EPS পেমেন্ট গেটওয়ে:** সুপার অ্যাডমিন → সেটআপ (API/অ্যাপ) → পেমেন্ট → "EPS (Easy Payment System)"।
- চালু করুন + স্যান্ডবক্স টিক, তারপর **User Name, Password, Store ID, Hash Key** বসিয়ে সেভ, তারপর "সংযোগ পরীক্ষা"।
- চালু হলে চেকআউটের অনলাইন পেমেন্ট, ওয়ালেটে টাকা জমা আর কিস্তি পরিশোধে EPS দেখায়। পেমেন্ট শেষে EPS এর সার্ভার থেকে "Success" আর সঠিক টাকা মিললে তবেই টাকা যোগ হয়। বাতিল করলে সাথে সাথে আবার চেষ্টা করা যায়। ফেরার আগে ব্রাউজার বন্ধ হলে ১৫ মিনিট পর অটো যাচাই হয়।
- **Hash Key জরুরি:** EPS এর প্রতিটি রিকোয়েস্টে `x-hash` লাগে, যা Hash Key দিয়ে বানানো হয় (HMAC-SHA512, Base64)। শুধু User Name/Password দিয়ে হয় না। EPS কে বলুন: "আমাদের Sandbox Hash Key (আর লাইভে গেলে Live Hash Key) দিন"।
- লাইভ তথ্য পেলে বসিয়ে স্যান্ডবক্স টিক তুলে দিন।

**৭. ক্রেডিট থেকে দোকানদারের প্রোফাইল:** মুছে ফেলা অ্যাকাউন্টের পুরনো লিংক, প্রোফাইল ছাড়া অ্যাকাউন্ট, বা এলাকা ছাড়া শপ থাকলে প্রোফাইল পেজ এরর দিত। এখন সব ক্ষেত্রে খোলে (মুছে ফেলা হলে লাল লেখা দেখায় "এই অ্যাকাউন্টটি ডিলিট করা হয়েছে")।
