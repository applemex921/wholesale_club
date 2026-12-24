<?php

namespace App\Console\Commands;

use App\Services\AccountDeletionService;
use Illuminate\Console\Command;

/**
 * v6.1: আগের ভার্সনে OTP না বসিয়ে ফেলে রাখা রেজিস্ট্রেশনগুলো মুছে দেয় (কোনো লেনদেন/লগইন নেই এমনগুলো)।
 * এখন নতুন রেজিস্ট্রেশনে OTP এর আগে অ্যাকাউন্টই তৈরি হয় না, তাই এটা শুধু পুরনো জঞ্জাল পরিষ্কার করে।
 * চালাও: php artisan wc:purge-unverified   (শিডিউলারে প্রতিদিন ০২:০০ এ নিজেই চলে)
 */
class PurgeUnverified extends Command
{
    protected $signature = 'wc:purge-unverified {--minutes=60 : এর চেয়ে পুরনো অসম্পূর্ণ রেজিস্ট্রেশন}';

    protected $description = 'Delete old unfinished registrations (OTP never entered, never logged in, no transactions)';

    public function handle(AccountDeletionService $svc): int
    {
        $n = $svc->purgeUnverified(null, (int) $this->option('minutes'));
        $this->info("Removed {$n} unfinished registration(s).");

        return self::SUCCESS;
    }
}
