<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\SupplyService;
use Illuminate\Console\Command;

/**
 * v5.0: প্রতিদিন রাত ১:৩০ — ডেলিভারি হওয়া সাপ্লাই অর্ডারের টাকা প্রতিটি সাপ্লায়ারের জন্য একটা "ট্রান্সফার পেন্ডিং" পেআউটে।
 * অ্যাডমিন ব্যাংক/বিকাশ/নগদে টাকা পাঠিয়ে "পরিশোধ" দিলে Completed হয় (Admin → সাপ্লায়ার পেমেন্ট)।
 * একই দিনে দুবার চালালেও দ্বিতীয়বার কিছু হবে না।
 */
class SettleSuppliers extends Command
{
    protected $signature = 'supplier:settle {--force : সেটিং বন্ধ থাকলেও চালাও}';

    protected $description = 'Create daily pending payouts for delivered supply orders';

    public function handle(SupplyService $supply): int
    {
        if (! $this->option('force') && ! Setting::enabled('supplier_settle_enabled')) {
            $this->info('supplier_settle_enabled = 0, skipped.');

            return self::SUCCESS;
        }
        $n = $supply->settle();
        $this->info("Created {$n} supplier payout(s).");

        return self::SUCCESS;
    }
}
