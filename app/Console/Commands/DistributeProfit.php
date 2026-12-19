<?php

namespace App\Console\Commands;

use App\Services\ProfitService;
use Illuminate\Console\Command;

/**
 * মেইন ব্যালেন্সের প্রফিট অটো বিতরণ (অ্যাডমিন → প্রফিট পেজের সেটিং অনুযায়ী)।
 * প্রতিদিন চলে; দৈনিক/সাপ্তাহিক/মাসিক যেটা সেট করা, সেই পিরিয়ড শেষ হলে একবারই দেয় (period_key ইউনিক)।
 * প্রফিট বন্ধ থাকলে বা এই পিরিয়ডে আগেই দেওয়া হলে কিছু করে না।
 */
class DistributeProfit extends Command
{
    protected $signature = 'wallet:distribute-profit';

    protected $description = 'Distribute main-balance profit for the last finished period (once per period)';

    public function handle(ProfitService $profit): int
    {
        $run = $profit->distribute(null);
        $this->info($run ? "Profit {$run->period_key}: {$run->users_count} users, {$run->total_amount} BDT" : 'Nothing to distribute (disabled or already done).');

        return self::SUCCESS;
    }
}
