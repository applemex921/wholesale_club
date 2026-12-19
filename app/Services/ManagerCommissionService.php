<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\ManagerCommission;
use App\Models\ManagerWithdrawal;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * শপ ম্যানেজারের প্রফিট (বিক্রির উপর কমিশন) — পুরোটা অ্যাডমিন নিয়ন্ত্রিত (সেটিং mgr_comm_*)।
 *
 *   tiers()       → ধাপ: "মাসে কমপক্ষে X টাকা বিক্রি করলে Y% (+ ফিক্সড বোনাস)"। সবচেয়ে বড় যে ধাপে পৌঁছেছে সেটাই পুরো বিক্রিতে লাগে।
 *   sales()       → একটা শপের একটা সময়ে কত বিক্রি (ডেলিভারড অর্ডারের পণ্যমূল্য − ছাড়; চার্জ বাদ)
 *   calculate()   → কত প্রফিট হবে (কিছু জমা হয় না) — ম্যানেজারের "এ মাসে এখন পর্যন্ত" কার্ডে দেখায়
 *   creditMonth() → শেষ হওয়া মাসের প্রফিট ম্যানেজারের প্রফিট ব্যালেন্সে জমা। একই মাস দুবার হয় না (user_id + period_key ইউনিক)।
 *   balance()     → মোট প্রফিট − (বাকি + পরিশোধিত উইথড্র)। বাতিল উইথড্রর টাকা আপনাআপনি ব্যালেন্সে ফেরত।
 *   requestWithdraw() / markPaid() / reject() → উইথড্র
 */
class ManagerCommissionService
{
    public const DEFAULT_TIERS = [
        ['min' => 0, 'rate' => 1, 'bonus' => 0],
        ['min' => 100000, 'rate' => 1.5, 'bonus' => 0],
        ['min' => 500000, 'rate' => 2, 'bonus' => 1000],
    ];

    public static function enabled(): bool
    {
        return Setting::get('mgr_comm_enabled', '1') === '1';
    }

    /** @return array<int, array{min: float, rate: float, bonus: float}> ছোট থেকে বড় */
    public static function tiers(): array
    {
        $raw = Setting::get('mgr_comm_tiers');
        $tiers = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($tiers) || $tiers === []) {
            $tiers = self::DEFAULT_TIERS;
        }
        $tiers = array_values(array_filter(array_map(fn ($t) => [
            'min' => max(0, (float) ($t['min'] ?? 0)),
            'rate' => max(0, min(100, (float) ($t['rate'] ?? 0))),
            'bonus' => max(0, (float) ($t['bonus'] ?? 0)),
        ], $tiers), fn ($t) => $t['rate'] > 0 || $t['bonus'] > 0));
        usort($tiers, fn ($a, $b) => $a['min'] <=> $b['min']);

        return $tiers;
    }

    public static function minWithdraw(): string
    {
        return (string) Setting::get('mgr_comm_min_withdraw', '500');
    }

    /** একটা শপের বিক্রি: [orders, amount] */
    public function sales(?int $shopId, Carbon $from, Carbon $to): array
    {
        if (! $shopId) {
            return [0, '0.00'];
        }
        $row = Order::where('shop_id', $shopId)->where('status', 'delivered')->whereBetween('delivered_at', [$from, $to])
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(subtotal),0) as s, COALESCE(SUM(discount),0) as d')->first();

        return [(int) $row->c, Money::fromPaisa(max(0, Money::toPaisa($row->s) - Money::toPaisa($row->d)))];
    }

    /** বিক্রি → [rate, bonus, amount, tier index (null = কোনো ধাপে পৌঁছায়নি)] */
    public function forSales(string $sales, ?User $manager = null): array
    {
        $paisa = Money::toPaisa($sales);
        $tierIndex = null;
        foreach (self::tiers() as $i => $t) {
            if ($paisa >= Money::toPaisa($t['min'])) {
                $tierIndex = $i;
            }
        }
        $tier = $tierIndex !== null ? self::tiers()[$tierIndex] : ['rate' => 0, 'bonus' => 0];
        $rate = $manager?->commission_rate !== null ? (float) $manager->commission_rate : (float) $tier['rate'];
        $bonus = $tierIndex !== null ? (float) $tier['bonus'] : 0.0;
        if ($paisa <= 0) {
            return [$rate, 0.0, '0.00', $tierIndex];
        }
        $amount = (int) floor($paisa * $rate / 100) + Money::toPaisa($bonus);

        return [$rate, $bonus, Money::fromPaisa(max(0, $amount)), $tierIndex];
    }

    /** কোনো সময়ের হিসাব (জমা না করে) */
    public function calculate(User $manager, Carbon $from, Carbon $to): array
    {
        $shopId = $manager->managedShopId();
        [$orders, $sales] = $this->sales($shopId, $from, $to);
        [$rate, $bonus, $amount, $tier] = $this->forSales($sales, $manager);
        $tiers = self::tiers();
        $next = $tier === null ? ($tiers[0] ?? null) : ($tiers[$tier + 1] ?? null);

        return compact('orders', 'sales', 'rate', 'bonus', 'amount', 'tier', 'next') + ['shop_id' => $shopId];
    }

    /** শেষ হওয়া মাস (ডিফল্ট: গত মাস) */
    public static function monthRange(?string $month = null): array
    {
        $m = preg_match('/^\d{4}-\d{2}$/', (string) $month) ? Carbon::createFromFormat('Y-m-d', $month . '-01') : now()->subMonthNoOverflow();
        $start = $m->copy()->startOfMonth();

        return [$start->format('Y-m'), $start, $start->copy()->endOfMonth()];
    }

    /**
     * একটা মাসের প্রফিট সব ম্যানেজারের ব্যালেন্সে জমা। যার আগেই জমা হয়েছে তাকে বাদ দেয়।
     * @return Collection<int, ManagerCommission> নতুন জমাগুলো
     */
    public function creditMonth(?string $month = null, ?User $by = null): Collection
    {
        if (! self::enabled()) {
            if ($by) {
                throw new BusinessException(__('ম্যানেজারের প্রফিট বন্ধ আছে। আগে সেটিং থেকে চালু করুন।'));
            }

            return collect();
        }
        [$key, $start, $end] = self::monthRange($month);
        if ($end->isFuture()) {
            throw new BusinessException(__('মাস শেষ হওয়ার পর প্রফিট জমা করা যায়।'));
        }

        $created = collect();
        $managers = User::where('role', User::ROLE_SHOP_MANAGER)->whereHas('managedShop')->with('managedShop')->get();
        foreach ($managers as $m) {
            $row = DB::transaction(function () use ($m, $key, $start, $end, $by) {
                if (ManagerCommission::where('user_id', $m->id)->where('period_key', $key)->lockForUpdate()->exists()) {
                    return null;
                }
                [$orders, $sales] = $this->sales($m->managedShop->id, $start, $end);
                [$rate, $bonus, $amount] = $this->forSales($sales, $m);
                if (Money::toPaisa($amount) <= 0) {
                    return null;
                }

                return ManagerCommission::create([
                    'user_id' => $m->id, 'shop_id' => $m->managedShop->id, 'period_key' => $key,
                    'period_start' => $start->toDateString(), 'period_end' => $end->toDateString(),
                    'orders_count' => $orders, 'sales_amount' => $sales, 'rate' => $rate, 'bonus' => $bonus, 'amount' => $amount,
                    'created_by' => $by?->id,
                ]);
            });
            if ($row) {
                $created->push($row);
            }
        }
        if ($created->isNotEmpty()) {
            ActivityLogService::log('manager.commission', null, [], ['period' => $key, 'managers' => $created->count(), 'total' => Money::fromPaisa($created->sum(fn ($c) => Money::toPaisa($c->amount)))]);
        }

        return $created;
    }

    /** ব্যালেন্সের হিসাব */
    public function summary(User $manager): array
    {
        $earned = (string) ManagerCommission::where('user_id', $manager->id)->sum('amount');
        $paid = (string) ManagerWithdrawal::where('user_id', $manager->id)->where('status', 'paid')->sum('amount');
        $pending = (string) ManagerWithdrawal::where('user_id', $manager->id)->where('status', 'pending')->sum('amount');
        $balance = Money::toPaisa($earned) - Money::toPaisa($paid) - Money::toPaisa($pending);

        return ['earned' => Money::fromPaisa(Money::toPaisa($earned)), 'paid' => Money::fromPaisa(Money::toPaisa($paid)), 'pending' => Money::fromPaisa(Money::toPaisa($pending)), 'balance' => Money::fromPaisa(max(0, $balance))];
    }

    public function balance(User $manager): string
    {
        return $this->summary($manager)['balance'];
    }

    public function requestWithdraw(User $manager, array $data): ManagerWithdrawal
    {
        return DB::transaction(function () use ($manager, $data) {
            User::whereKey($manager->id)->lockForUpdate()->first(); // একসাথে দুটো অনুরোধে ব্যালেন্স দুবার খরচ না হয়
            $amount = Money::fromPaisa(Money::toPaisa($data['amount']));
            if (Money::cmp($amount, self::minWithdraw()) < 0) {
                throw new BusinessException(__('সর্বনিম্ন উইথড্র :amount টাকা।', ['amount' => Money::format(self::minWithdraw())]));
            }
            if (Money::cmp($amount, $this->balance($manager)) > 0) {
                throw new BusinessException(__('আপনার প্রফিট ব্যালেন্সে এত টাকা নেই।'));
            }
            $w = ManagerWithdrawal::create([
                'withdrawal_no' => app(SequenceService::class)->next('withdraw'),
                'user_id' => $manager->id, 'amount' => $amount, 'method' => $data['method'],
                'account_name' => $data['account_name'] ?? null, 'account_no' => $data['account_no'] ?? null, 'note' => $data['note'] ?? null,
                'status' => 'pending',
            ]);
            ActivityLogService::log('manager.withdraw_requested', $w, [], ['amount' => $amount]);

            return $w;
        });
    }

    public function markPaid(ManagerWithdrawal $w, User $by, ?string $trxId, ?string $note): void
    {
        DB::transaction(function () use ($w, $by, $trxId, $note) {
            $w = ManagerWithdrawal::whereKey($w->id)->lockForUpdate()->firstOrFail();
            if ($w->status !== 'pending') {
                throw new BusinessException(__('এই অনুরোধ আগেই সম্পন্ন হয়েছে।'));
            }
            $w->update(['status' => 'paid', 'trx_id' => $trxId, 'admin_note' => $note, 'processed_by' => $by->id, 'processed_at' => now()]);
            ActivityLogService::log('manager.withdraw_paid', $w, [], ['amount' => (string) $w->amount, 'trx_id' => $trxId]);
        });
    }

    public function reject(ManagerWithdrawal $w, User $by, string $note): void
    {
        DB::transaction(function () use ($w, $by, $note) {
            $w = ManagerWithdrawal::whereKey($w->id)->lockForUpdate()->firstOrFail();
            if ($w->status !== 'pending') {
                throw new BusinessException(__('এই অনুরোধ আগেই সম্পন্ন হয়েছে।'));
            }
            $w->update(['status' => 'rejected', 'admin_note' => $note, 'processed_by' => $by->id, 'processed_at' => now()]);
            ActivityLogService::log('manager.withdraw_rejected', $w, [], ['amount' => (string) $w->amount, 'reason' => $note]);
        });
    }
}
