<?php

namespace App\Console\Commands;

use App\Services\PaymentService;
use Illuminate\Console\Command;

/** IPN/কলব্যাক মিস হলে গেটওয়ের API দিয়ে পেমেন্টের আসল অবস্থা মিলিয়ে দেখা */
class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Re-check pending gateway payments with SSLCommerz / bKash';

    public function handle(PaymentService $payments): int
    {
        $r = $payments->reconcile();
        $this->info(json_encode($r));

        return self::SUCCESS;
    }
}
