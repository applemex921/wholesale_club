<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

/** অনলাইন পেমেন্টের অর্ডার নির্দিষ্ট সময়ে (ডিফল্ট ৩০ মিনিট) টাকা না এলে অটো-বাতিল — স্টক/কুপন ফেরত */
class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Cancel online-payment orders whose payment window has expired';

    public function handle(OrderService $orders): int
    {
        $this->info('Expired: ' . $orders->expireUnpaid());

        return self::SUCCESS;
    }
}
