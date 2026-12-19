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
