<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Models\RewardTransaction;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * রিওয়ার্ড ব্যালেন্স (v5.0) — users.reward_balance + reward_transactions।
 * রিওয়ার্ড আসে:
 *   hold              → মেইন ব্যালেন্সে টাকা কমপক্ষে ২৪ ঘণ্টা রাখলে (ProfitService, profit_to_reward = 1)
 *   purchase          → কেনাকাটা (ডেলিভারির পরে; ক্রেডিটে সব কিস্তি শোধ হলে) — reward_purchase_percent
 *   early_installment → লোনের শেষ তারিখের আগে পুরো শোধ (মেয়াদের reward %)
 *   cashback          → ক্যাশব্যাক অফার (cashback_to_reward = 1)
 * convert() দিয়ে দোকানদার রিওয়ার্ড মেইন ব্যালেন্সে নিতে পারে (reward_min_convert এর বেশি হলে)।
 * প্রতিটি উৎস + রেফারেন্স একবারই জমা হয় (দুবার চললেও ডাবল হয় না)।
 */
class RewardService
{
    public function __construct(private WalletService $wallet, private SequenceService $seq)
    {
    }

    public static function enabled(): bool
    {
        return Setting::enabled('reward_enabled');
    }

    public function credit(User $user, $amount, string $source, ?Model $reference = null, ?string $note = null): ?RewardTransaction
    {
        if (Money::toPaisa($amount) <= 0) {
            return null;
        }
        if ($reference && RewardTransaction::where('user_id', $user->id)->where('source', $source)->where('type', 'credit')
            ->where('reference_type', $reference->getMorphClass())->where('reference_id', $reference->getKey())->exists()) {
            return null; // আগেই দেওয়া হয়েছে
        }

        return $this->move($user, 'credit', $amount, $source, $reference, $note);
    }

    public function debit(User $user, $amount, string $source, ?Model $reference = null, ?string $note = null): RewardTransaction
    {
        return $this->move($user, 'debit', $amount, $source, $reference, $note);
    }

    private function move(User $user, string $type, $amount, string $source, ?Model $reference, ?string $note): RewardTransaction
    {
        $paisa = Money::toPaisa($amount);
        if ($paisa <= 0) {
            throw new BusinessException(__('টাকার পরিমাণ ০ এর বেশি হতে হবে।'));
        }

        return DB::transaction(function () use ($user, $type, $paisa, $source, $reference, $note) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $balance = Money::toPaisa($locked->reward_balance);
            $new = $type === 'credit' ? $balance + $paisa : $balance - $paisa;
            if ($new < 0) {
                throw new BusinessException(__('রিওয়ার্ড ব্যালেন্সে যথেষ্ট টাকা নেই। বর্তমান: :amount', ['amount' => Money::format($locked->reward_balance)]));
            }
            $locked->forceFill(['reward_balance' => Money::fromPaisa($new)])->save();
            $user->reward_balance = $locked->reward_balance;

            return RewardTransaction::create([
                'txn_no' => $this->seq->next('reward'),
                'user_id' => $user->id,
                'type' => $type,
                'amount' => Money::fromPaisa($paisa),
                'balance_after' => Money::fromPaisa($new),
                'source' => $source,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
            ]);
        });
    }

    /** রিওয়ার্ড → মেইন ব্যালেন্স */
    public function convert(User $user, $amount): RewardTransaction
    {
        $min = (string) Setting::get('reward_min_convert', 0);
        if (Money::cmp($amount, $min) < 0) {
            throw new BusinessException(__('কমপক্ষে :amount রিওয়ার্ড হলে মেইন ব্যালেন্সে নেওয়া যাবে।', ['amount' => Money::format($min)]));
        }

        return DB::transaction(function () use ($user, $amount) {
            $tx = $this->debit($user, $amount, 'convert', null, 'রিওয়ার্ড → মেইন ব্যালেন্স');
            $this->wallet->credit($user, $amount, 'reward', $tx, 'রিওয়ার্ড থেকে ট্রান্সফার · ' . $tx->txn_no);
            ActivityLogService::log('reward.converted', $tx, [], ['amount' => $tx->amount]);

            return $tx;
        });
    }

    /** কেনাকাটার রিওয়ার্ড (ছাড়ের পরের পণ্যমূল্যের %) */
    public function purchaseAmount(Order $order): string
    {
        $pct = (float) Setting::get('reward_purchase_percent', 0);
        if ($pct <= 0) {
            return '0.00';
        }
        $base = Money::toPaisa(Money::sub($order->subtotal, $order->discount));

        return Money::fromPaisa(max(0, (int) floor($base * $pct / 100)));
    }

    /**
     * ডেলিভারি হলে (মেইন ব্যালেন্স/অনলাইন) অথবা সব কিস্তি শোধ হলে (ক্রেডিট) কেনাকাটার রিওয়ার্ড।
     * ক্রেডিট অর্ডারে ডেলিভারির সময় ডাকলে কিছু হয় না; InstallmentService শোধের পরে $creditDone = true দিয়ে ডাকে।
     */
    public function onPurchase(Order $order, bool $creditDone = false): ?RewardTransaction
    {
        if (! self::enabled() || $order->status === 'cancelled') {
            return null;
        }
        if ($order->payment_type === 'credit' && (! $creditDone || ! Setting::enabled('reward_purchase_credit'))) {
            return null;
        }

        return $this->credit($order->shopkeeper, $this->purchaseAmount($order), 'purchase', $order, 'কেনাকাটার রিওয়ার্ড · অর্ডার ' . $order->order_no);
    }

    /** লোনের শেষ তারিখের আগে পুরো শোধ হলে মেয়াদের reward % */
    public function onEarlyRepayment(\App\Models\InstallmentPlan $plan): ?RewardTransaction
    {
        if (! self::enabled() || ! $plan->tenor_days || (float) $plan->reward_percent <= 0 || ! $plan->end_date) {
            return null;
        }
        $earlyDays = max(0, (int) Setting::get('loan_early_days', 1));
        if (today()->gt($plan->end_date->copy()->subDays($earlyDays))) {
            return null; // নির্ধারিত সময়ের আগে না
        }
        $amount = Money::fromPaisa((int) floor(Money::toPaisa($plan->principal) * (float) $plan->reward_percent / 100));

        return $this->credit($plan->user, $amount, 'early_installment', $plan, 'নির্ধারিত সময়ের আগে লোন পরিশোধ · অর্ডার ' . $plan->order?->order_no);
    }

    /** @return array<string,string> উৎস অনুযায়ী মোট জমা */
    public function summary(User $user): array
    {
        $rows = RewardTransaction::where('user_id', $user->id)->where('type', 'credit')
            ->select('source', DB::raw('SUM(amount) as total'))->groupBy('source')->pluck('total', 'source');
        $out = [];
        foreach (array_keys(RewardTransaction::SOURCES) as $s) {
            $out[$s] = Money::fromPaisa((int) round((float) ($rows[$s] ?? 0) * 100));
        }

        return $out;
    }
}
