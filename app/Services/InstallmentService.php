<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * কিস্তি ইঞ্জিন (PDF Section 6.5 — সবচেয়ে গুরুত্বপূর্ণ অংশ)।
 *   calculate()        → সার্ভিস চার্জ, মোট দেনা, কিস্তি সংখ্যা ও প্রতিটি কিস্তির পরিমাণ হিসাব
 *   createPlan()       → ক্রেডিট অর্ডারের জন্য plan + সব installments রো তৈরি
 *   reschedule()       → ডেলিভারি/কনফার্মের পর কিস্তির তারিখ ঠিক করা
 *   applyPayment()     → পেমেন্ট পুরনো কিস্তি থেকে ক্রমানুসারে মেটানো + credit_used কমানো
 *   markOverdue()      → রাতের কমান্ড: due_date পার হওয়া কিস্তি overdue
 *   cancelPlan()       → অর্ডার ক্যানসেলে প্ল্যান বাতিল
 *
 * v5.0 লোন মেয়াদ (loan_tenors সেটিং): ১০ / ২০ / ৩০ দিন, প্রতিটির আলাদা চার্জ % ও রিওয়ার্ড %।
 *   tenors()        → অ্যাডমিনের সেট করা মেয়াদগুলো
 *   tenorQuote()    → এই টাকায় এই মেয়াদে চার্জ, মোট, দৈনিক কিস্তি কত
 *   createPlan(..., tenor: [...]) → মেয়াদভিত্তিক প্ল্যান (কিস্তি = দিন সংখ্যা পর্যন্ত, প্রতিদিন সমান)
 * কিস্তি শুরু হয় ডেলিভারি সম্পন্ন হওয়ার পরের দিন থেকে (installment_start = after_delivery);
 * ডেলিভারির আগে কোনো কিস্তি overdue হয় না।
 * নির্ধারিত শেষ দিনের আগে পুরো শোধ করলে মেয়াদের রিওয়ার্ড % রিওয়ার্ড ব্যালেন্সে (RewardService)।
 */
class InstallmentService
{
    public function __construct(private CreditService $credit, private SmsService $sms)
    {
    }

    /** সেটিং অনুযায়ী সার্ভিস চার্জ (ডিফল্ট ০) */
    public function serviceCharge($total): string
    {
        if (Setting::get('service_charge_type') === 'fixed') {
            return Money::fromPaisa(Money::toPaisa(Setting::get('service_charge_fixed', 0)));
        }
        $percent = (float) Setting::get('service_charge_percent', 0);
        // PDF v1.1 A8: সব টাকা পূর্ণ টাকায়, সার্ভিস চার্জ উপরের দিকে রাউন্ড
        $paisa = (int) ceil(Money::toPaisa($total) * $percent / 100 / 100) * 100;

        return Money::fromPaisa($paisa);
    }

    /** @return array<int, array{days:int, percent:float, reward:float}> */
    public static function tenors(): array
    {
        $rows = json_decode((string) \App\Support\Buyer::setting('loan_tenors', '[]'), true) ?: []; // v6.0: সাধারণ কাস্টমারের আলাদা মেয়াদ/চার্জ
        $out = [];
        foreach ($rows as $r) {
            $d = (int) ($r['days'] ?? 0);
            if ($d > 0) {
                $out[$d] = ['days' => $d, 'percent' => max(0, (float) ($r['percent'] ?? 0)), 'reward' => max(0, (float) ($r['reward'] ?? 0))];
            }
        }
        ksort($out);

        return array_values($out);
    }

    public static function tenorMode(): bool
    {
        return Setting::enabled('loan_tenor_enabled') && self::tenors() !== [];
    }

    public static function tenor(int $days): ?array
    {
        foreach (self::tenors() as $t) {
            if ($t['days'] === $days) {
                return $t;
            }
        }

        return null;
    }

    /**
     * মেয়াদভিত্তিক হিসাব। উদাহরণ: ৫,০০০ টাকা, ২০ দিন, ৪% → চার্জ ২০০, মোট ৫,২০০, দৈনিক ২৬০ × ২০।
     *
     * @return array{days:int, percent:float, reward:float, service_charge:string, total_payable:string, daily:string, count:int, reward_amount:string}
     */
    public function tenorQuote($principal, array $tenor): array
    {
        $p = Money::toPaisa($principal);
        // সব টাকা পূর্ণ টাকায় (উপরের দিকে রাউন্ড)
        $charge = (int) ceil($p * $tenor['percent'] / 100 / 100) * 100;
        $payable = $p + $charge;
        $daily = (int) ceil($payable / max(1, $tenor['days']) / 100) * 100;
        $daily = max(100, $daily);

        return [
            'days' => $tenor['days'], 'percent' => $tenor['percent'], 'reward' => $tenor['reward'],
            'service_charge' => Money::fromPaisa($charge), 'total_payable' => Money::fromPaisa($payable),
            'daily' => Money::fromPaisa($daily), 'count' => (int) ceil($payable / $daily),
            'reward_amount' => Money::fromPaisa((int) floor($p * $tenor['reward'] / 100)),
        ];
    }

    /** দৈনিক কিস্তি ≥ min এবং ≤ max এবং ≤ অর্ডার টোটাল (Business rule 4) */
    public function validateDailyAmount($daily, $total): void
    {
        $min = Setting::get('min_daily_installment', 100);
        $max = Setting::get('max_daily_installment', 5000);
        if (Money::cmp($daily, $min) < 0) {
            throw new BusinessException(__('দৈনিক কিস্তি কমপক্ষে :min টাকা হতে হবে।', ['min' => $min]));
        }
        if (Money::cmp($daily, $max) > 0) {
            throw new BusinessException(__('দৈনিক কিস্তি সর্বোচ্চ :max টাকা হতে পারে।', ['max' => $max]));
        }
        if (Money::cmp($daily, $total) > 0) {
            throw new BusinessException(__('দৈনিক কিস্তি অর্ডার টোটালের চেয়ে বেশি হতে পারে না।'));
        }
    }

    /**
     * উদাহরণ: total=5000, daily=200, charge=250 → payable=5250 → ২৭ কিস্তি (২৬×২০০ + শেষটা ৫০)
     *
     * @return array{service_charge:string,total_payable:string,count:int,amounts:array<int,string>}
     */
    public function calculate($total, $daily, $charge = null): array
    {
        $charge ??= $this->serviceCharge($total);
        $payable = Money::toPaisa($total) + Money::toPaisa($charge);
        $dailyP = Money::toPaisa($daily);
        $count = (int) ceil($payable / $dailyP);

        $amounts = [];
        for ($i = 1; $i <= $count; $i++) {
            $amounts[] = Money::fromPaisa($i < $count ? $dailyP : $payable - $dailyP * ($count - 1));
        }

        return ['service_charge' => $charge, 'total_payable' => Money::fromPaisa($payable), 'count' => $count, 'amounts' => $amounts];
    }

    /** @param array|null $tenor tenor() থেকে পাওয়া মেয়াদ (v5.0); null হলে আগের দৈনিক-কিস্তি পদ্ধতি */
    public function createPlan(Order $order, $daily, $principal = null, ?array $tenor = null): InstallmentPlan
    {
        // ডাউন-পেমেন্ট থাকলে ক্রেডিট = total − down_payment (PDF v1.1 B11)
        $principal = Money::fromPaisa(Money::toPaisa($principal ?? $order->total));
        if ($tenor) {
            $q = $this->tenorQuote($principal, $tenor);
            $daily = $q['daily'];
            $calc = $this->calculate($principal, $daily, $q['service_charge']);
        } else {
            $this->validateDailyAmount($daily, $principal);
            $calc = $this->calculate($principal, $daily);
        }
        // আসল শুরুর তারিখ ডেলিভারি/কনফার্মের সময় reschedule() দিয়ে ঠিক হবে। আপাতত আগামীকাল।
        $start = today()->addDay();

        return DB::transaction(function () use ($order, $daily, $calc, $start, $principal, $tenor) {
            $plan = InstallmentPlan::create([
                'tenor_days' => $tenor['days'] ?? null,
                'charge_percent' => $tenor['percent'] ?? null,
                'reward_percent' => $tenor['reward'] ?? null,
                'order_id' => $order->id,
                'user_id' => $order->shopkeeper_id,
                'principal' => $principal,
                'service_charge' => $calc['service_charge'],
                'total_payable' => $calc['total_payable'],
                'daily_amount' => Money::fromPaisa(Money::toPaisa($daily)),
                'total_installments' => $calc['count'],
                'start_date' => $start,
                'end_date' => $start->copy()->addDays($calc['count'] - 1),
                'status' => 'active',
            ]);

            // PDF v1.1 A3: প্রতিটি কিস্তিতে আসল (principal) আর চার্জ অংশ আলাদা; credit_used শুধু আসল অংশে কমে
            $principalLeft = Money::toPaisa($principal);
            $payableP = Money::toPaisa($calc['total_payable']);
            $count = count($calc['amounts']);
            foreach ($calc['amounts'] as $i => $amount) {
                $amountP = Money::toPaisa($amount);
                $pPart = $i === $count - 1 ? $principalLeft : min($principalLeft, (int) round($amountP * Money::toPaisa($principal) / max(1, $payableP)));
                $principalLeft -= $pPart;
                $plan->installments()->create([
                    'sequence' => $i + 1,
                    'due_date' => $start->copy()->addDays($i),
                    'amount' => $amount,
                    'principal_part' => Money::fromPaisa($pPart),
                    'charge_part' => Money::fromPaisa($amountP - $pPart),
                    'status' => 'pending',
                ]);
            }

            return $plan;
        });
    }

    /** কিস্তির তারিখগুলো নতুন শুরুর দিন থেকে আবার সাজায় (সব দিনই কিস্তির দিন) */
    public function reschedule(InstallmentPlan $plan, Carbon $start): void
    {
        DB::transaction(function () use ($plan, $start) {
            foreach ($plan->installments()->get() as $i => $inst) {
                $data = ['due_date' => $start->copy()->addDays($i)];
                if ($inst->status === 'overdue') {
                    $data['status'] = Money::toPaisa($inst->paid_amount) > 0 ? 'partial' : 'pending';
                }
                $inst->update($data);
            }
            $plan->update(['start_date' => $start, 'end_date' => $start->copy()->addDays($plan->total_installments - 1)]);
        });
    }

    /** অর্ডার স্ট্যাটাস বদলালে OrderService এটা কল করে */
    public function onOrderStatusChanged(Order $order): void
    {
        $plan = $order->plan;
        if (! $plan || $plan->status !== 'active') {
            return;
        }
        $mode = Setting::get('installment_start', 'after_delivery');
        $start = null;
        if ($mode === 'on_confirm' && $order->status === 'confirmed') {
            $this->reschedule($plan, $start = $order->confirmed_at->copy()->startOfDay());
        }
        if ($mode === 'after_delivery' && $order->status === 'delivered') {
            $this->reschedule($plan, $start = $order->delivered_at->copy()->startOfDay()->addDay());
        }
        // v6.0: কিস্তি শুরুর SMS (প্রথম কিস্তির তারিখ, দৈনিক ও মোট টাকা)
        if ($start && ($user = $plan->user)) {
            $this->sms->send($user->phone, \App\Support\SmsText::get('installment_started', [
                'date' => $start->format('d/m/Y'), 'daily' => \App\Support\SmsText::tk($plan->daily_amount), 'total' => \App\Support\SmsText::tk($plan->total_payable),
            ]), 'installment_started', $user->id);
        }
    }

    /**
     * পেমেন্ট অ্যালোকেশন: সবচেয়ে পুরনো অপরিশোধিত কিস্তি থেকে ক্রমানুসারে মেটানো।
     * বেশি দিলে পরের কিস্তিতে অ্যাডভান্স। credit_used আসল (principal) অংশ অনুযায়ী কমে।
     * উদাহরণ: ৫০০০ টাকা, দৈনিক ২০০ → ৬০০ দিলে ৩টা কিস্তি paid, credit_used ৫০০০ → ৪৪০০।
     */
    public function applyPayment(InstallmentPlan $plan, $amount, ?Payment $payment = null): InstallmentPlan
    {
        return DB::transaction(function () use ($plan, $amount, $payment) {
            $plan = InstallmentPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            if (! in_array($plan->status, ['active', 'defaulted'], true)) {
                throw new BusinessException(__('এই কিস্তি প্ল্যানটি সক্রিয় নেই।'));
            }

            $pay = Money::toPaisa($amount);
            $remaining = Money::toPaisa($plan->remaining());
            if ($pay <= 0) {
                throw new BusinessException(__('পেমেন্টের পরিমাণ ০ এর বেশি হতে হবে।'));
            }
            if ($pay > $remaining) {
                throw new BusinessException(__('পেমেন্ট বাকি টাকার (:amount) চেয়ে বেশি।', ['amount' => Money::format($plan->remaining())]));
            }

            $left = $pay;
            $principalRepaid = 0;
            $installments = $plan->installments()->whereNotIn('status', ['paid', 'waived'])->orderBy('sequence')->lockForUpdate()->get();
            foreach ($installments as $inst) {
                if ($left <= 0) {
                    break;
                }
                $due = Money::toPaisa($inst->due());
                $take = min($due, $left);
                $left -= $take;
                $newPaid = Money::toPaisa($inst->paid_amount) + $take;
                $isPaid = $newPaid >= Money::toPaisa($inst->amount);
                // আগে চার্জ না আসল? — আনুপাতিক: এই কিস্তির আসল অংশ পর্যন্ত
                $pPart = Money::toPaisa($inst->principal_part ?: $inst->amount);
                $pPaidOld = Money::toPaisa($inst->principal_paid);
                $pPaidNew = $isPaid ? $pPart : min($pPart, (int) round($newPaid * $pPart / max(1, Money::toPaisa($inst->amount))));
                $principalRepaid += max(0, $pPaidNew - $pPaidOld);
                $inst->update([
                    'paid_amount' => Money::fromPaisa($newPaid),
                    'principal_paid' => Money::fromPaisa($pPaidNew),
                    'status' => $isPaid ? 'paid' : ($inst->status === 'overdue' ? 'overdue' : 'partial'),
                    'paid_at' => $isPaid ? now() : $inst->paid_at,
                ]);
            }

            $oldPaid = Money::toPaisa($plan->paid_amount);
            $newPaid = $oldPaid + $pay;
            $payable = Money::toPaisa($plan->total_payable);
            $completed = $newPaid + $this->waivedPaisa($plan) >= $payable;
            if ($completed) {
                // শেষে রাউন্ডিং এর ১-২ পয়সা পার্থক্য থাকলেও পুরো আসল ছেড়ে দেওয়া হয়
                $principalRepaid = max($principalRepaid, Money::toPaisa($this->outstandingPrincipal($plan)));
            }
            $early = $completed && $plan->end_date && today()->lt($plan->end_date);

            $plan->update([
                'paid_amount' => Money::fromPaisa($newPaid),
                'status' => $completed ? 'completed' : $plan->status,
                'completed_at' => $completed ? now() : null,
                'settled_early_at' => $early ? now() : $plan->settled_early_at,
            ]);

            $user = $plan->user;
            $this->credit->repay($user, Money::fromPaisa($principalRepaid), $payment ?? $plan);
            $this->credit->refreshOverdueBlock($user);

            if ($completed) {
                $this->sms->send($user->phone, \App\Support\SmsText::get('plan_completed'), 'plan_completed', $user->id);
                // ক্রেডিট কেনার ক্যাশব্যাক: সব কিস্তি সম্পূর্ণ পরিশোধ হলে রিওয়ার্ডে জমা
                if ($plan->order) {
                    app(CashbackService::class)->release($plan->order);
                    // v5.0: কেনাকাটার রিওয়ার্ড + নির্ধারিত সময়ের আগে শোধের রিওয়ার্ড + ক্রেডিট লিমিট বৃদ্ধি
                    $rewards = app(RewardService::class);
                    $rewards->onPurchase($plan->order, true);
                    $rewards->onEarlyRepayment($plan);
                    $onTime = ! $plan->installments()->where('status', 'overdue')->exists() && ! $plan->defaulted_at;
                    if ($onTime) {
                        $this->credit->growFrom($user, $plan->principal, $plan, 'সময়মতো লোন শোধ · অর্ডার ' . $plan->order->order_no);
                    }
                }
            }

            return $plan->fresh();
        });
    }

    /**
     * রাতের কমান্ড (00:05): due_date < আজ এবং অপরিশোধিত কিস্তি → overdue।
     * তারপর প্রতিটি দোকানদারের overdue দিন গুনে ক্রেডিট ব্লক এবং সতর্কবার্তা SMS।
     *
     * @return int কতটা কিস্তি নতুন করে overdue হলো
     */
    public function markOverdue(?Carbon $today = null): int
    {
        $today ??= today();
        $count = Installment::whereIn('status', ['pending', 'partial'])
            ->whereDate('due_date', '<', $today)
            ->whereHas('plan', fn ($q) => $q->whereIn('status', ['active', 'defaulted'])->when(
                Setting::get('installment_start', 'after_delivery') === 'after_delivery',
                // v5.0: ডেলিভারি না হওয়া পর্যন্ত কিস্তি শুরুই হয়নি, তাই overdue না
                fn ($p) => $p->whereHas('order', fn ($o) => $o->where('status', 'delivered'))
            ))
            ->update(['status' => 'overdue']);

        $users = User::whereHas('installmentPlans', fn ($q) => $q->where('status', 'active')
            ->whereHas('installments', fn ($i) => $i->where('status', 'overdue')))->get();

        foreach ($users as $user) {
            $this->credit->refreshOverdueBlock($user);
            $overdue = $this->overdueInstallments($user);
            // v6.0: বকেয়া টাকা + পেমেন্ট লিংকসহ
            $this->sms->send($user->phone, \App\Support\SmsText::get('overdue', [
                'count' => $overdue->count(), 'amount' => \App\Support\SmsText::tk($overdue->sum(fn ($i) => (float) $i->due())),
                'link' => \App\Http\Controllers\PayLinkController::make($user),
            ]), 'overdue_warning', $user->id);
        }

        return $count;
    }

    public function overdueInstallments(User $user): Collection
    {
        return Installment::where('status', 'overdue')
            ->whereHas('plan', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))->get();
    }

    /** অর্ডার ক্যানসেল হলে প্ল্যান বাতিল (ক্রেডিট ফেরত OrderService করে) */
    public function cancelPlan(InstallmentPlan $plan): void
    {
        $plan->update(['status' => 'cancelled']);
    }

    /** আসল অংশের কতটা এখনো ক্রেডিটে আটকে আছে (ক্যানসেলের সময় এটা release হয়) */
    public function outstandingPrincipal(InstallmentPlan $plan): string
    {
        $principal = Money::toPaisa($plan->principal);
        $rows = $plan->installments()->get();
        if ($rows->sum(fn ($i) => Money::toPaisa($i->principal_part)) > 0) {
            $repaid = $rows->sum(fn ($i) => Money::toPaisa($i->principal_paid) + ($i->status === 'waived' ? Money::toPaisa($i->principal_part) - Money::toPaisa($i->principal_paid) : 0));
        } else { // পুরনো প্ল্যান (v1.0): আনুপাতিক হিসাব
            $repaid = (int) round(Money::toPaisa($plan->paid_amount) * $principal / max(1, Money::toPaisa($plan->total_payable)));
        }

        return Money::fromPaisa(max(0, $principal - $repaid));
    }

    /** ভুল ক্যাশ এন্ট্রির রিভার্সাল: শেষের দিকের পরিশোধিত কিস্তি থেকে টাকা উল্টানো, ক্রেডিট আবার ব্যবহারে */
    public function reverseAllocation(InstallmentPlan $plan, $amount, ?Payment $payment = null): void
    {
        DB::transaction(function () use ($plan, $amount, $payment) {
            $plan = InstallmentPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $left = Money::toPaisa($amount);
            $principalBack = 0;
            foreach ($plan->installments()->where('paid_amount', '>', 0)->orderByDesc('sequence')->lockForUpdate()->get() as $inst) {
                if ($left <= 0) {
                    break;
                }
                $paid = Money::toPaisa($inst->paid_amount);
                $take = min($paid, $left);
                $left -= $take;
                $newPaid = $paid - $take;
                $pPart = Money::toPaisa($inst->principal_part ?: $inst->amount);
                $pPaidNew = min($pPart, (int) round($newPaid * $pPart / max(1, Money::toPaisa($inst->amount))));
                $principalBack += max(0, Money::toPaisa($inst->principal_paid) - $pPaidNew);
                $overdue = $inst->due_date->lt(today());
                $inst->update([
                    'paid_amount' => Money::fromPaisa($newPaid),
                    'principal_paid' => Money::fromPaisa($pPaidNew),
                    'status' => $overdue ? 'overdue' : ($newPaid > 0 ? 'partial' : 'pending'),
                    'paid_at' => null,
                ]);
            }
            $plan->update([
                'paid_amount' => Money::fromPaisa(max(0, Money::toPaisa($plan->paid_amount) - Money::toPaisa($amount))),
                'status' => in_array($plan->status, ['completed'], true) ? 'active' : $plan->status,
                'completed_at' => null,
            ]);
            $this->credit->reuse($plan->user, Money::fromPaisa($principalBack), $payment ?? $plan, 'রিভার্সাল');
            $this->credit->refreshOverdueBlock($plan->user);
        });
    }

    private function waivedPaisa(InstallmentPlan $plan): int
    {
        return (int) $plan->installments()->where('status', 'waived')->get()
            ->sum(fn ($i) => Money::toPaisa($i->amount) - Money::toPaisa($i->paid_amount));
    }

    /**
     * অ্যাডমিন কর্তৃক কিস্তি মওকুফ (PDF v1.1 B6) — কারণ বাধ্যতামূলক, লগসহ।
     * মওকুফ করা কিস্তির বাকি আসল অংশ ক্রেডিট থেকে ছেড়ে দেওয়া হয়।
     */
    public function waive(Installment $inst, string $reason): void
    {
        DB::transaction(function () use ($inst, $reason) {
            $inst = Installment::whereKey($inst->id)->lockForUpdate()->firstOrFail();
            if (in_array($inst->status, ['paid', 'waived'], true)) {
                throw new BusinessException(__('এই কিস্তি আগেই পরিশোধ/মওকুফ হয়েছে।'));
            }
            $plan = $inst->plan;
            $releaseP = Money::toPaisa($inst->principal_part ?: $inst->amount) - Money::toPaisa($inst->principal_paid);
            $inst->update(['status' => 'waived', 'waived_at' => now(), 'waived_by' => auth()->id(), 'waive_reason' => $reason]);
            if ($releaseP > 0) {
                $this->credit->repay($plan->user, Money::fromPaisa($releaseP), $plan);
            }
            if (Money::toPaisa($plan->paid_amount) + $this->waivedPaisa($plan) >= Money::toPaisa($plan->total_payable)) {
                $plan->update(['status' => 'completed', 'completed_at' => now()]);
            }
            $this->credit->refreshOverdueBlock($plan->user);
            ActivityLogService::log('installment.waived', $inst, [], ['reason' => $reason, 'amount' => $inst->amount]);
        });
    }

    /** বাকি কিস্তিগুলো নতুন তারিখ থেকে আবার সাজানো (অ্যাডমিন রিসিডিউল, PDF v1.1 B6) */
    public function adminReschedule(InstallmentPlan $plan, Carbon $start, string $reason): void
    {
        DB::transaction(function () use ($plan, $start, $reason) {
            $i = 0;
            foreach ($plan->installments()->whereNotIn('status', ['paid', 'waived'])->orderBy('sequence')->get() as $inst) {
                $inst->update([
                    'due_date' => $start->copy()->addDays($i++),
                    'status' => Money::toPaisa($inst->paid_amount) > 0 ? 'partial' : 'pending',
                ]);
            }
            $plan->update(['end_date' => $start->copy()->addDays(max(0, $i - 1)), 'rescheduled_count' => $plan->rescheduled_count + 1]);
            $this->credit->refreshOverdueBlock($plan->user);
            ActivityLogService::log('installment.rescheduled', $plan, [], ['start' => $start->toDateString(), 'reason' => $reason]);
        });
    }

    /**
     * defaulted (PDF v1.1 A7): প্ল্যানের সবচেয়ে পুরনো অপরিশোধিত কিস্তি default_after_days দিনের বেশি পুরনো হলে।
     * কমান্ড বারবার চালালেও একই ফল (idempotent)।
     */
    public function markDefaulted(?Carbon $today = null): int
    {
        $today ??= today();
        $days = (int) Setting::get('default_after_days', 30);
        $n = 0;
        InstallmentPlan::where('status', 'active')->whereHas('installments', fn ($q) => $q->where('status', 'overdue')
            ->whereDate('due_date', '<', $today->copy()->subDays($days)))->each(function (InstallmentPlan $plan) use (&$n) {
                $plan->update(['status' => 'defaulted', 'defaulted_at' => now()]);
                ActivityLogService::log('plan.defaulted', $plan, [], []);
                $n++;
            });

        return $n;
    }
}
