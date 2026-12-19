<?php

namespace App\Console\Commands;

use App\Services\ManagerCommissionService;
use Illuminate\Console\Command;

/**
 * শপ ম্যানেজারের প্রফিট অটো জমা: গত মাসের ডেলিভারড বিক্রির উপর অ্যাডমিন নির্ধারিত ধাপ অনুযায়ী।
 * প্রতিদিন চলে কিন্তু একজন ম্যানেজারের একই মাস একবারই জমা হয় (user_id + period_key ইউনিক)।
 *   php artisan manager:commission            → গত মাস
 *   php artisan manager:commission 2026-11    → নির্দিষ্ট মাস
 */
class CreditManagerCommission extends Command
{
    protected $signature = 'manager:commission {month? : YYYY-MM (default: last month)}';

    protected $description = 'Credit shop managers\' sales profit for a finished month (once per manager per month)';

    public function handle(ManagerCommissionService $service): int
    {
        $rows = $service->creditMonth($this->argument('month'));
        $this->info($rows->isEmpty() ? 'Nothing to credit (disabled, already done or no sales).' : "Credited {$rows->count()} managers.");

        return self::SUCCESS;
    }
}
