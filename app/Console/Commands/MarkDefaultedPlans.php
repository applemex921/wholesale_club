<?php

namespace App\Console\Commands;

use App\Services\InstallmentService;
use Illuminate\Console\Command;

/** সেটিং default_after_days (ডিফল্ট ৩০) দিনের বেশি বকেয়া প্ল্যান → defaulted (রিপোর্টে আলাদা দেখায়) */
class MarkDefaultedPlans extends Command
{
    protected $signature = 'installments:mark-defaulted';

    protected $description = 'Mark long-overdue installment plans as defaulted';

    public function handle(InstallmentService $installments): int
    {
        $this->info('Defaulted: ' . $installments->markDefaulted());

        return self::SUCCESS;
    }
}
