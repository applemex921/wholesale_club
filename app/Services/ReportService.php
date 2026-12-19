<?php

namespace App\Services;

use App\Models\CreditAccount;
use App\Models\CreditTransaction;
use App\Models\Installment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\User;
use App\Models\WalletTransaction;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * সব রিপোর্টের ডাটা (PDF 6.10)। প্রতিটি মেথড একই আকারে ফেরত দেয়:
 *   ['title' => ..., 'columns' => [...], 'rows' => [[...], ...]]
 * তাই একটাই ভিউ (admin/reports/show) আর একটাই CSV এক্সপোর্টার সব রিপোর্টের জন্য কাজ করে।
 * $shopId দিলে শুধু ওই শপের ডাটা (শপ ম্যানেজারের জন্য)।
 */
class ReportService
{
    public function build(string $report, array $f, ?int $shopId): array
    {
        $from = $f['from'] ?? today()->startOfMonth()->toDateString();
        $to = $f['to'] ?? today()->toDateString();

        return match ($report) {
            'sales' => $this->sales($from, $to, $f['group'] ?? 'date', $shopId),
            'collection' => $this->collection($from, $to, $shopId),
            'overdue' => $this->overdue($shopId),
            'credit-exposure' => $this->creditExposure($shopId),
            'shop-performance' => $this->shopPerformance($from, $to, $shopId),
            'wallet-statement' => $this->walletStatement((int) ($f['user_id'] ?? 0), $from, $to, $shopId),
        };
    }

    /** সেলস রিপোর্ট — তারিখ / শপ / প্রোডাক্ট অনুযায়ী */
    private function sales(string $from, string $to, string $group, ?int $shopId): array
    {
        $orders = fn () => Order::where('status', '!=', 'cancelled')
            ->whereDate('placed_at', '>=', $from)->whereDate('placed_at', '<=', $to)
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId));

        if ($group === 'product') {
            $rows = OrderItem::whereIn('order_id', $orders()->select('id'))
                ->select('product_name_snapshot', DB::raw('SUM(qty) as qty'), DB::raw('SUM(line_total) as amount'), DB::raw('COUNT(DISTINCT order_id) as orders'))
                ->groupBy('product_name_snapshot')->orderByDesc('amount')->get()
                ->map(fn ($r) => [$r->product_name_snapshot, $r->orders, $r->qty, $r->amount])->all();

            return ['title' => __('সেলস রিপোর্ট (প্রোডাক্ট অনুযায়ী)'), 'columns' => [__('প্রোডাক্ট'), __('অর্ডার'), __('পরিমাণ'), __('টাকা')], 'rows' => $rows];
        }

        if ($group === 'shop') {
            $rows = $orders()->select('shop_id', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as amount'),
                DB::raw("SUM(CASE WHEN payment_type='credit' THEN total ELSE 0 END) as credit_amount"))
                ->groupBy('shop_id')->get()->map(fn ($r) => [Shop::find($r->shop_id)?->name, $r->orders, $r->amount, $r->credit_amount])->all();

            return ['title' => __('সেলস রিপোর্ট (শপ অনুযায়ী)'), 'columns' => [__('শপ'), __('অর্ডার'), __('মোট বিক্রি'), __('ক্রেডিটে বিক্রি')], 'rows' => $rows];
        }

        $rows = $orders()->select(DB::raw('DATE(placed_at) as d'), DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as amount'),
            DB::raw("SUM(CASE WHEN payment_type='wallet' THEN total ELSE 0 END) as wallet"),
            DB::raw("SUM(CASE WHEN payment_type='gateway' THEN total ELSE 0 END) as gateway"),
            DB::raw("SUM(CASE WHEN payment_type='credit' THEN total ELSE 0 END) as credit"))
            ->groupBy('d')->orderBy('d')->get()
            ->map(fn ($r) => [$r->d, $r->orders, $r->wallet, $r->gateway, $r->credit, $r->amount])->all();

        return ['title' => __('সেলস রিপোর্ট (তারিখ অনুযায়ী)'), 'columns' => [__('তারিখ'), __('অর্ডার'), __('ওয়ালেট'), __('অনলাইন'), __('ক্রেডিট'), __('মোট')], 'rows' => $rows];
    }

    /** দৈনিক কালেকশন — কত ডিউ ছিল, কত আদায়, কত বাকি */
    private function collection(string $from, string $to, ?int $shopId): array
    {
        $rows = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $date = $day->toDateString();
            $due = Installment::whereDate('due_date', $date)
                ->whereHas('plan', fn ($q) => $q->whereIn('status', ['active', 'completed'])
                    ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))))
                ->get();
            $dueAmount = $due->sum(fn ($i) => (float) $i->amount);
            $unpaid = $due->sum(fn ($i) => (float) $i->due());
            $collected = Payment::where('status', 'success')->where('purpose', 'installment')->whereDate('paid_at', $date)
                ->when($shopId, fn ($q) => $q->whereHas('plan.order', fn ($o) => $o->where('shop_id', $shopId)))
                ->selectRaw("SUM(amount) as total, SUM(CASE WHEN gateway='manual' THEN amount ELSE 0 END) as manual")->first();
            $rows[] = [$date, number_format($dueAmount, 2, '.', ''), (float) $collected->total, (float) $collected->manual, number_format($unpaid, 2, '.', '')];
        }

        return ['title' => __('দৈনিক কালেকশন রিপোর্ট'), 'columns' => [__('তারিখ'), __('ডিউ ছিল'), __('মোট আদায়'), __('এর মধ্যে ক্যাশ (ম্যানুয়াল)'), __('ঐ দিনের ডিউ থেকে বাকি')], 'rows' => $rows];
    }

    /** বকেয়া/Overdue — দোকানদারভিত্তিক, কত দিন ধরে বাকি */
    private function overdue(?int $shopId): array
    {
        $rows = Installment::with('plan.user.profile.shop')->where('status', 'overdue')
            ->whereHas('plan', fn ($q) => $q->where('status', 'active')
                ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))))
            ->get()->groupBy(fn ($i) => $i->plan->user_id)
            ->map(function ($items) {
                $user = $items->first()->plan->user;
                $oldest = $items->min('due_date');

                return [
                    $user->name, $user->profile?->business_name, $user->phone, $user->profile?->shop?->name,
                    $items->count(), number_format($items->sum(fn ($i) => (float) $i->due()), 2, '.', ''),
                    $oldest->toDateString(), (int) $oldest->diffInDays(today()),
                ];
            })->sortByDesc(fn ($r) => $r[7])->values()->all();

        return ['title' => __('বকেয়া / Overdue রিপোর্ট'), 'columns' => [__('নাম'), __('দোকান'), __('মোবাইল'), __('শপ'), __('বকেয়া কিস্তি'), __('বকেয়া টাকা'), __('প্রথম বকেয়া'), __('দিন')], 'rows' => $rows];
    }

    /** ক্রেডিট এক্সপোজার — মোট দেওয়া ক্রেডিট, ব্যবহৃত, ফেরত */
    private function creditExposure(?int $shopId): array
    {
        $rows = CreditAccount::with('user.profile.shop')
            ->when($shopId, fn ($q) => $q->whereHas('user.profile', fn ($p) => $p->where('shop_id', $shopId)))
            ->get()->map(function ($a) {
                $tx = CreditTransaction::where('user_id', $a->user_id);
                $given = (clone $tx)->where('type', 'reserve')->sum('amount');
                $returned = (clone $tx)->whereIn('type', ['repay', 'release'])->sum('amount');

                return [$a->user->name, $a->user->profile?->shop?->name, $a->credit_limit, $a->credit_used, $a->available(), $given, $returned, $a->status];
            })->all();

        $totals = [__('মোট'), '', ...array_map(fn ($i) => number_format(array_sum(array_column($rows, $i)), 2, '.', ''), [2, 3, 4, 5, 6]), ''];
        $rows[] = $totals;

        return ['title' => __('ক্রেডিট এক্সপোজার রিপোর্ট'), 'columns' => [__('দোকানদার'), __('শপ'), __('লিমিট'), __('ব্যবহৃত'), __('বাকি লিমিট'), __('মোট দেওয়া ক্রেডিট'), __('ফেরত/পরিশোধ'), __('স্ট্যাটাস')], 'rows' => $rows];
    }

    /** শপ-ওয়াইজ পারফরম্যান্স */
    private function shopPerformance(string $from, string $to, ?int $shopId): array
    {
        $rows = Shop::when($shopId, fn ($q) => $q->whereKey($shopId))->orderBy('name')->get()->map(function ($shop) use ($from, $to) {
            $orders = Order::where('shop_id', $shop->id)->where('status', '!=', 'cancelled')
                ->whereDate('placed_at', '>=', $from)->whereDate('placed_at', '<=', $to);
            $collected = Payment::where('status', 'success')->where('purpose', 'installment')
                ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)
                ->whereHas('plan.order', fn ($o) => $o->where('shop_id', $shop->id))->sum('amount');
            $outstanding = Installment::where('status', '!=', 'paid')
                ->whereHas('plan', fn ($q) => $q->where('status', 'active')->whereHas('order', fn ($o) => $o->where('shop_id', $shop->id)))
                ->get()->sum(fn ($i) => (float) $i->due());
            $overdue = Installment::where('status', 'overdue')
                ->whereHas('plan', fn ($q) => $q->where('status', 'active')->whereHas('order', fn ($o) => $o->where('shop_id', $shop->id)))->count();

            return [
                $shop->name, $shop->shopkeepers()->count(), (clone $orders)->count(), (clone $orders)->sum('total'),
                (clone $orders)->where('payment_type', 'credit')->sum('total'), $collected,
                number_format($outstanding, 2, '.', ''), $overdue,
            ];
        })->all();

        return ['title' => __('শপ-ওয়াইজ পারফরম্যান্স'), 'columns' => [__('শপ'), __('দোকানদার'), __('অর্ডার'), __('বিক্রি'), __('ক্রেডিট বিক্রি'), __('কিস্তি আদায়'), __('মোট বকেয়া'), __('overdue কিস্তি')], 'rows' => $rows];
    }

    /** ওয়ালেট স্টেটমেন্ট (প্রতি ইউজার) */
    private function walletStatement(int $userId, string $from, string $to, ?int $shopId): array
    {
        $user = User::with('profile')->find($userId);
        if (! $user || ($shopId && $user->profile?->shop_id !== $shopId)) {
            return ['title' => __('ওয়ালেট স্টেটমেন্ট — উপরে দোকানদার বাছাই করুন'), 'columns' => [], 'rows' => [], 'needs_user' => true];
        }
        $rows = WalletTransaction::where('user_id', $userId)
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)
            ->orderBy('id')->get()
            ->map(fn ($t) => [$t->created_at->format('Y-m-d H:i'), $t->type === 'credit' ? __('জমা') : __('খরচ'), $t->reason,
                $t->type === 'credit' ? $t->amount : '', $t->type === 'debit' ? $t->amount : '', $t->balance_after, $t->note])->all();

        return ['title' => __('ওয়ালেট স্টেটমেন্ট') . " — {$user->name} ({$user->phone})", 'columns' => [__('তারিখ'), __('ধরন'), __('কারণ'), __('জমা'), __('খরচ'), __('ব্যালেন্স'), __('নোট')], 'rows' => $rows, 'needs_user' => true];
    }
}
