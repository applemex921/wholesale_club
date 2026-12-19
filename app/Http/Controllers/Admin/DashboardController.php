<?php

namespace App\Http\Controllers\Admin;

use App\Models\Installment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\SupportTicket;

/**
 * ড্যাশবোর্ড (ভিউ: resources/views/admin/dashboard.blade.php)।
 * অ্যাডমিন সব শপের, শপ ম্যানেজার শুধু নিজের শপের সংখ্যা দেখে।
 *   $stats       → ৮টা স্ট্যাট কার্ড + হিরো ব্যানার
 *   $mix         → আজকের বিক্রিতে ক্রেডিট বনাম ওয়ালেট/অনলাইন (হিরোর গোল চার্ট)
 *   $statusCounts→ অর্ডার স্ট্যাটাস বার (শেষ ৩০ দিন)
 *   $todo, $shopSales, $activities → শুধু অ্যাডমিনের অংশ
 */
class DashboardController extends AdminController
{
    public function index()
    {
        $user = auth()->user();
        if ($user->isFieldStaff() || $user->isZonalManager() || $user->isDeliveryMan() || $user->isSupplier()) {
            return redirect()->route($user->homeRoute()); // ফিল্ড টিম / জোনাল / ডেলিভারি / সাপ্লায়ারের নিজের ড্যাশবোর্ড
        }
        $shopId = $user->isShopManager() ? $user->managedShopId() : null;

        $orders = Order::query()->when($shopId, fn ($q) => $q->where('shop_id', $shopId));
        $installments = Installment::query()
            ->whereHas('plan', fn ($q) => $q->where('status', 'active')
                ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))));

        $todayCollection = Payment::where('status', 'success')->whereIn('purpose', ['installment'])
            ->whereDate('paid_at', today())
            ->when($shopId, fn ($q) => $q->whereHas('plan.order', fn ($o) => $o->where('shop_id', $shopId)))
            ->sum('amount');

        $todayOrders = (clone $orders)->whereDate('placed_at', today())->where('status', '!=', 'cancelled');

        $stats = [
            'today_orders' => (clone $orders)->whereDate('placed_at', today())->count(),
            'today_sales' => (clone $todayOrders)->sum('total'),
            'delivered_today' => (clone $orders)->whereDate('delivered_at', today())->count(),
            'delivered_total' => (clone $orders)->where('status', 'delivered')->count(),
            'pending_orders' => (clone $orders)->where('status', 'pending')->count(),
            'today_collection' => $todayCollection,
            'today_due' => (clone $installments)->whereDate('due_date', today())->get()->sum(fn ($i) => (float) $i->due()),
            'total_outstanding' => (clone $installments)->where('status', '!=', 'paid')->get()->sum(fn ($i) => (float) $i->due()),
            'overdue_count' => (clone $installments)->where('status', 'overdue')->count(),
            'pending_verifications' => ShopkeeperProfile::where('verification_status', 'pending')
                ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))->count(),
            'open_tickets' => SupportTicket::visibleTo($user)->where('status', 'open')->count(),
        ];

        $credit = (float) (clone $todayOrders)->where('payment_type', 'credit')->sum('total');
        $mix = [
            'credit' => $credit,
            'cash' => max(0, (float) $stats['today_sales'] - $credit),
            'credit_pct' => $stats['today_sales'] > 0 ? (int) round($credit / $stats['today_sales'] * 100) : 0,
        ];

        // অর্ডার স্ট্যাটাস কার্ড: আজকের অর্ডার (ছবির মতো)
        $statusCounts = (clone $orders)->whereDate('placed_at', today())
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all();

        $stats['waiting_delivery'] = (clone $orders)->whereIn('status', ['pending', 'confirmed', 'processing', 'shipped'])->count();
        $stats['delivered_today_value'] = (clone $orders)->whereDate('delivered_at', today())->sum('total');
        $stats['today_pending'] = (int) (($statusCounts['pending'] ?? 0) + ($statusCounts['awaiting_payment'] ?? 0));
        $stats['today_delivered'] = (int) ($statusCounts['delivered'] ?? 0);
        $stats['pending_payments'] = PaymentRequest::where('status', 'pending')
            ->when($shopId, fn ($q) => $q->whereHas('user.profile', fn ($p) => $p->where('shop_id', $shopId)))->count();
        $stats['active_shops'] = Shop::where('status', 'active')->count();
        $stats['shop_name'] = $shopId ? Shop::find($shopId)?->name : null;

        $recentOrders = (clone $orders)->with('shopkeeper', 'shop')->latest('id')->limit(6)->get();

        // আজকের করণীয় (3D আইকন, শিরোনাম, লিংক)
        $todo = [
            ['alarm_clock', __(':count টি অর্ডার ডেলিভারির অপেক্ষায়', ['count' => $stats['waiting_delivery']]), route('admin.orders.index', ['status' => 'pending'])],
            ['shield', __(':count টি দোকানদার ভেরিফিকেশন বাকি', ['count' => $stats['pending_verifications']]), route('admin.shopkeepers.index', ['status' => 'pending'])],
            ['credit_card', __('মোট :amount বকেয়া আদায় বাকি', ['amount' => '৳' . number_format((float) $stats['total_outstanding'])]), route('admin.installments.index')],
            $stats['overdue_count'] > 0
                ? ['warning', __(':count টি ওভারডিউ কিস্তি ফলোআপ করুন', ['count' => $stats['overdue_count']]), route('admin.installments.index', ['tab' => 'overdue'])]
                : ['check_mark_button', __('কোনো ওভারডিউ কিস্তি নেই'), route('admin.installments.index', ['tab' => 'overdue'])],
        ];
        if ($stats['pending_payments'] > 0 && $user->isAdmin()) {
            $todo[] = ['receipt', __(':count টি পেমেন্ট (TrxID) যাচাই বাকি', ['count' => $stats['pending_payments']]), route('admin.payment-requests.index')];
        }
        if ($stats['open_tickets'] > 0) {
            $todo[] = ['headphone', __(':count টি সাপোর্ট টিকেটের উত্তর বাকি', ['count' => $stats['open_tickets']]), route('admin.support.index', ['status' => 'open'])];
        }

        // বিক্রি ভাগ: অ্যাডমিন → শপ ভিত্তিক, ম্যানেজার → পেমেন্ট ভিত্তিক (আজ)
        $salesSplit = [];
        if ($user->isAdmin()) {
            $sales = (clone $todayOrders)->selectRaw('shop_id, sum(total) as s')->groupBy('shop_id')->pluck('s', 'shop_id');
            $names = Shop::whereIn('id', $sales->keys())->pluck('name', 'id');
            foreach ($sales as $id => $amount) {
                $salesSplit[] = ['name' => $names[$id] ?? '#' . $id, 'amount' => (float) $amount];
            }
        } else {
            $sales = (clone $todayOrders)->selectRaw('payment_type, sum(total) as s')->groupBy('payment_type')->pluck('s', 'payment_type');
            foreach ($sales as $type => $amount) {
                $salesSplit[] = ['name' => __('status.' . $type), 'amount' => (float) $amount];
            }
        }
        $splitSum = array_sum(array_column($salesSplit, 'amount'));
        $salesSplit = collect($salesSplit)->sortByDesc('amount')->take(6)
            ->map(fn ($r) => $r + ['pct' => $splitSum > 0 ? round($r['amount'] / $splitSum * 100, 1) : 0])->values()->all();

        // সাম্প্রতিক কার্যক্রম: শেষ অর্ডারগুলোর ঘটনা
        $activities = (clone $orders)->with('shopkeeper')->latest('updated_at')->limit(4)->get()->map(function ($o) {
            $amount = '৳' . number_format((float) $o->total);
            $pay = __('status.' . $o->payment_type);

            return match ($o->status) {
                'delivered' => ['check_mark_button', __(':name এর :amount এর অর্ডার ডেলিভারড হয়েছে', ['name' => $o->shopkeeper?->name, 'amount' => $amount]), $o],
                'cancelled', 'expired' => ['cross_mark', __(':name এর :amount এর অর্ডার বাতিল হয়েছে', ['name' => $o->shopkeeper?->name, 'amount' => $amount]), $o],
                default => [$o->payment_type === 'credit' ? 'clipboard' : 'purse', __(':name :pay এ :amount এর অর্ডার দিয়েছেন', ['name' => $o->shopkeeper?->name, 'pay' => $pay, 'amount' => $amount]), $o],
            };
        })->all();

        // v4: ব্যবসার পুরো চিত্র (শুধু সুপার অ্যাডমিন/অ্যাডমিন) — ক্রেডিট, মেইন ব্যালেন্স, চার্জ, ক্যাশব্যাক, প্রফিট, গেটওয়ে, ফিল্ড টিম
        $biz = null;
        $fieldPerf = collect();
        if ($user->isAdmin()) {
            $live = Order::whereNotIn('status', ['cancelled', 'expired']);
            $gatewayPays = Payment::where('status', 'success')->whereNotIn('gateway', ['manual', 'wallet']);
            $biz = [
                'customers' => \App\Models\User::where('role', 'shopkeeper')->count(),
                'verified' => ShopkeeperProfile::whereNotNull('credit_verified_at')->count(),
                'pending_field' => \App\Models\FieldVerification::whereIn('status', \App\Models\FieldVerification::OPEN)->count(),
                'pending_approval' => \App\Models\FieldVerification::whereIn('status', ['submitted', 'reviewed'])->count(),
                'credit_issued' => (float) \App\Models\CreditAccount::sum('credit_limit'),
                'credit_outstanding' => (float) \App\Models\CreditAccount::sum('credit_used'),
                'main_balance' => (float) \App\Models\User::where('role', 'shopkeeper')->sum('wallet_balance'),
                'transactions' => Payment::where('status', 'success')->count() + \App\Models\WalletTransaction::count(),
                'sales' => (float) (clone $live)->sum('total'),
                'orders' => (clone $live)->count(),
                'service_charge' => (float) (clone $live)->sum('service_charge'),
                'delivery_charge' => (float) (clone $live)->sum('delivery_charge'),
                'cashback' => (float) \App\Models\CashbackAward::where('status', 'credited')->sum('amount'),
                'cashback_pending' => (float) \App\Models\CashbackAward::where('status', 'pending')->sum('amount'),
                'profit' => (float) \App\Models\ProfitDistribution::sum('amount'),
                'gateway_count' => (clone $gatewayPays)->count(),
                'gateway_amount' => (float) (clone $gatewayPays)->sum('amount'),
                'gateway_fees' => (float) Payment::where('status', 'success')->sum('gateway_fee'),
            ];
            $fieldPerf = app(\App\Services\FieldVerificationService::class)->performance()
                ->sortByDesc(fn ($r) => [$r['approved'], $r['visits_period']])->take(5)->values();
        }

        return view('admin.dashboard', compact('stats', 'mix', 'statusCounts', 'recentOrders', 'todo', 'salesSplit', 'activities', 'biz', 'fieldPerf'));
    }
}
