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

// ---------- PDF v1.1 ----------
// প্রতি মিনিটে: ৩০ মিনিটে অনলাইন পেমেন্ট না হওয়া অর্ডার অটো-বাতিল (স্টক ফেরত)
Schedule::command('orders:expire-unpaid')->everyMinute()->withoutOverlapping();

// প্রতি ১০ মিনিটে: IPN মিস হওয়া পেমেন্ট গেটওয়েকে জিজ্ঞেস করে মিলানো
Schedule::command('payments:reconcile')->everyTenMinutes()->withoutOverlapping();

// প্রতিদিন রাত ১২:৩০: অনেকদিন বকেয়া প্ল্যান "defaulted"
Schedule::command('installments:mark-defaulted')->dailyAt('00:30')->withoutOverlapping();

// ---------- v4 ----------
// প্রতিদিন রাত ১২:৪৫: মেইন ব্যালেন্সের প্রফিট (দৈনিক/সাপ্তাহিক/মাসিক — সেটিং অনুযায়ী, প্রতি পিরিয়ডে একবার)
Schedule::command('wallet:distribute-profit')->dailyAt('00:45')->withoutOverlapping();

// ---------- v4.1 ----------
// প্রতিদিন রাত ১:০০: গত মাসের বিক্রির উপর শপ ম্যানেজারের প্রফিট (প্রতি মাসে একবার; মিস হলে পরের রাতে হয়)
Schedule::command('manager:commission')->dailyAt('01:00')->withoutOverlapping();

// ---------- v5.0 ----------
// প্রতিদিন রাত ১:৩০: ডেলিভারি হওয়া সাপ্লাইয়ের টাকা সাপ্লায়ারের "ট্রান্সফার পেন্ডিং" (অ্যাডমিন পরিশোধ করলে Completed)
Schedule::command('supplier:settle')->dailyAt('01:30')->withoutOverlapping();

// v6.1: OTP না বসিয়ে ফেলে রাখা পুরনো রেজিস্ট্রেশন পরিষ্কার
Schedule::command('wc:purge-unverified')->dailyAt('02:00')->withoutOverlapping();
