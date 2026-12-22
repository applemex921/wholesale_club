<?php

namespace App\Console\Commands;

use App\Models\Installment;
use App\Services\SmsService;
use Illuminate\Console\Command;

/**
 * php artisan installments:send-reminders
 * প্রতিদিন সকাল ৯টায় চলে। যাদের আজ কিস্তি ডিউ তাদের SMS (পরিমাণ + পেমেন্ট লিংক)।
 */
class SendInstallmentReminders extends Command
{
    protected $signature = 'installments:send-reminders';

    protected $description = 'Send SMS reminders for installments due today';

    public function handle(SmsService $sms): int
    {
        $due = Installment::with('plan.user')
            ->whereDate('due_date', today())
            ->started()
            ->whereIn('status', ['pending', 'partial'])
            ->whereHas('plan', fn ($q) => $q->whereIn('status', ['active', 'defaulted']))
            ->get()
            ->groupBy(fn ($i) => $i->plan->user_id);

        foreach ($due as $items) {
            $user = $items->first()->plan->user;
            $amount = $items->sum(fn ($i) => (float) $i->due());
            // ছোট, ২৪ ঘণ্টা মেয়াদি, শুধু ওই দোকানদারের জন্য লিংক (PDF v1.1 A13)
            $link = \App\Http\Controllers\PayLinkController::make($user);
            $sms->send($user->phone, \App\Support\SmsText::get('reminder', ['due' => \App\Support\SmsText::tk($amount), 'link' => $link]), 'due_reminder', $user->id);
        }
        $this->info($due->count() . ' reminder(s) queued.');

        return self::SUCCESS;
    }
}
