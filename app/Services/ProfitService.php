<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\ProfitDistribution;
use App\Models\ProfitRun;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * মেইন ব্যালেন্সের (ওয়ালেট) উপর প্রফিট — পুরোটা অ্যাডমিন নিয়ন্ত্রিত (সেটিং profit_*)।
 *
 *   period()     → শেষ হওয়া পিরিয়ড: daily = গতকাল, weekly = গত সপ্তাহ (সোম–রবি), monthly = গত মাস
 *   preview()    → কে কত পাবে (কিছু জমা হয় না) — অ্যাডমিন পেজে দেখায়
 *   distribute() → ওয়ালেটে জমা + profit_runs/profit_distributions এ হিস্টরি।
 *                  একই পিরিয়ড দুবার হয় না (period_key ইউনিক), তাই রাতের কমান্ড বারবার চললেও সমস্যা নেই।
 *
 * হিসাবের ভিত্তি (profit_basis):
 *   min     → পিরিয়ডের মধ্যে সর্বনিম্ন ব্যালেন্স (শেষ মুহূর্তে টাকা রেখে প্রফিট নেওয়া যায় না — ডিফল্ট)
 *   current → বিতরণের সময়ের ব্যালেন্স
 * পরিমাণ (profit_mode):
 *   percent      → ভিত্তি × profit_rate% (প্রতি পিরিয়ডে)
 *   per_thousand → প্রতি পূর্ণ ১,০০০ টাকায় profit_per_thousand টাকা
 *
 * দোকানদারভিত্তিক রেট (v4.1): shopkeeper_profiles.profit_rate দেওয়া থাকলে সেই দোকানদার সাধারণ রেটের বদলে
 * নিজের রেটে পায় (টপ সেলারকে বেশি, কাউকে 0 = প্রফিট বন্ধ)। ফাঁকা থাকলে সাধারণ রেট।
 */
class ProfitService
{
    public function __construct(private WalletService $wallet, private RewardService $rewards)
    {
    }

    /** @return array{0:string,1:Carbon,2:Carbon} [period_key, start, end] */
    public function period(?string $frequency = null, ?Carbon $asOf = null): array
    {
        $frequency ??= (string) Setting::get('profit_frequency', 'monthly');
        $asOf = ($asOf ?? now())->copy();

        return match ($frequency) {
            'daily' => ['D' . $asOf->copy()->subDay()->format('Y-m-d'), $asOf->copy()->subDay()->startOfDay(), $asOf->copy()->subDay()->endOfDay()],
            'weekly' => (function () use ($asOf) {
                $start = $asOf->copy()->subWeek()->startOfWeek(Carbon::MONDAY);

                return ['W' . $start->format('o-W'), $start, $start->copy()->endOfWeek(Carbon::SUNDAY)];
            })(),
            default => (function () use ($asOf) {
                $start = $asOf->copy()->subMonthNoOverflow()->startOfMonth();

                return ['M' . $start->format('Y-m'), $start, $start->copy()->endOfMonth()];
            })(),
        };
    }

    /** পিরিয়ডের সর্বনিম্ন ব্যালেন্স (শুরুর ব্যালেন্স ও পিরিয়ডের সব লেনদেনের পরের ব্যালেন্সের মধ্যে সবচেয়ে কম) */
    public function minBalance(User $user, Carbon $start, Carbon $end): string
    {
        // শুরুর ব্যালেন্স = পিরিয়ডের আগের শেষ লেনদেনের পরের ব্যালেন্স (না থাকলে ০)
        $min = Money::toPaisa(WalletTransaction::where('user_id', $user->id)->where('created_at', '<', $start)->orderByDesc('id')->value('balance_after') ?? 0);
        foreach (WalletTransaction::where('user_id', $user->id)->whereBetween('created_at', [$start, $end])->pluck('balance_after') as $b) {
            $min = min($min, Money::toPaisa($b));
        }

        return Money::fromPaisa(max(0, $min));
    }

    /** সাধারণ রেট (মোড অনুযায়ী % অথবা প্রতি ১,০০০ টাকায় কত টাকা) */
    public static function defaultRate(): float
    {
        return (float) (Setting::get('profit_mode') === 'per_thousand' ? Setting::get('profit_per_thousand', 0) : Setting::get('profit_rate', 0));
    }

    /** এই দোকানদারের রেট: আলাদা রেট দেওয়া থাকলে সেটা, না থাকলে সাধারণ রেট */
    public static function rateFor(?User $user): float
    {
        $custom = $user?->profile?->profit_rate;

        return $custom !== null ? (float) $custom : self::defaultRate();
    }

    /** @param float|null $rate দোকানদারের আলাদা রেট (null = সাধারণ রেট) */
    public function amountFor(string $basis, ?float $rate = null): string
    {
        $b = Money::toPaisa($basis);
        if ($b <= 0 || $b < Money::toPaisa(Setting::get('profit_min_balance', 0))) {
            return '0.00';
        }
        $rate ??= self::defaultRate();
        if (Setting::get('profit_mode') === 'per_thousand') {
            $paisa = intdiv($b, 100000) * Money::toPaisa($rate);
        } else {
            $paisa = (int) floor($b * $rate / 100);
        }
        $cap = Money::toPaisa(Setting::get('profit_max_per_user', 0));
        if ($cap > 0) {
            $paisa = min($paisa, $cap);
        }

        return Money::fromPaisa(max(0, $paisa));
    }

    /** @return Collection<int, array{user:User, basis:string, amount:string}> */
    public function preview(?Carbon $asOf = null): Collection
    {
        [, $start, $end] = $this->period(null, $asOf);
        $basisMode = Setting::get('profit_basis', 'min');
        // v5.0: টাকা কমপক্ষে reward_hold_hours (ডিফল্ট ২৪) ঘণ্টা রাখতে হবে — পিরিয়ড ছোট হলে শুরু আরও আগে ধরা হয়
        $hold = max(0, (int) Setting::get('reward_hold_hours', 24));
        $holdStart = $end->copy()->addSecond()->subHours($hold);
        if ($holdStart->lt($start)) {
            $start = $holdStart;
        }

        return User::where('role', User::ROLE_SHOPKEEPER)->where('status', 'active')
            ->when(Setting::enabled('profit_only_approved'), fn ($q) => $q->whereHas('profile', fn ($p) => $p->where('verification_status', 'approved')))
            ->with('profile:id,user_id,business_name,profit_rate')->orderBy('id')->get()
            ->map(function (User $u) use ($start, $end, $basisMode) {
                $basis = $basisMode === 'current' ? (string) $u->wallet_balance : $this->minBalance($u, $start, $end);
                $rate = self::rateFor($u);

                return ['user' => $u, 'basis' => $basis, 'rate' => $rate, 'custom' => $u->profile?->profit_rate !== null, 'amount' => $this->amountFor($basis, $rate)];
            })
            ->filter(fn ($r) => Money::toPaisa($r['amount']) > 0)->values();
    }

    /** @param bool $manual অ্যাডমিন "এখনই বিতরণ" চাপলে true (বন্ধ থাকলেও এরর দেখাবে) */
    public function distribute(?User $by = null, ?Carbon $asOf = null): ?ProfitRun
    {
        if (! Setting::enabled('profit_enabled')) {
            if ($by) {
                throw new BusinessException(__('প্রফিট বন্ধ আছে। আগে সেটিং থেকে চালু করুন।'));
            }

            return null;
        }
        [$key, $start, $end] = $this->period(null, $asOf);
        if (ProfitRun::where('period_key', $key)->exists()) {
            if ($by) {
                throw new BusinessException(__('এই পিরিয়ডের (:period) প্রফিট আগেই দেওয়া হয়েছে।', ['period' => $key]));
            }

            return null;
        }
        $rows = $this->preview($asOf);

        return DB::transaction(function () use ($key, $start, $end, $rows, $by) {
            $run = ProfitRun::create([
                'period_key' => $key,
                'frequency' => Setting::get('profit_frequency', 'monthly'),
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'mode' => Setting::get('profit_mode', 'percent'),
                'rate' => Setting::get('profit_mode') === 'per_thousand' ? Setting::get('profit_per_thousand', 0) : Setting::get('profit_rate', 0),
                'min_balance' => Setting::get('profit_min_balance', 0),
                'run_by' => $by?->id,
            ]);
            $total = 0;
            foreach ($rows as $r) {
                ProfitDistribution::create(['profit_run_id' => $run->id, 'user_id' => $r['user']->id, 'basis_balance' => $r['basis'], 'amount' => $r['amount'], 'rate' => $r['rate']]);
                if (Setting::enabled('profit_to_reward') && RewardService::enabled()) {
                    // v5.0: মেইন ব্যালেন্সে টাকা রাখার রিওয়ার্ড (পিরিয়ডের সর্বনিম্ন ব্যালেন্স = পুরো সময় রাখা টাকা)
                    $this->rewards->credit($r['user'], $r['amount'], 'hold', $run, 'মেইন ব্যালেন্সে টাকা রাখার রিওয়ার্ড · ' . $key);
                } else {
                    $this->wallet->credit($r['user'], $r['amount'], 'profit', $run, 'মেইন ব্যালেন্সের প্রফিট · ' . $key);
                }
                $total += Money::toPaisa($r['amount']);
            }
            $run->update(['users_count' => $rows->count(), 'total_amount' => Money::fromPaisa($total)]);
            ActivityLogService::log('profit.distributed', $run, [], ['period' => $key, 'users' => $rows->count(), 'total' => Money::fromPaisa($total)]);

            return $run;
        });
    }
}
