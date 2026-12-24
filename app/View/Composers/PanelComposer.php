<?php

namespace App\View\Composers;

use App\Models\Installment;
use App\Models\Order;
use App\Models\ShopkeeperProfile;
use App\Models\SupportTicket;
use App\Services\CartService;
use App\Support\Features;
use Illuminate\View\View;

/**
 * সাইডবার মেনু, মেনুর ব্যাজ সংখ্যা আর ঘণ্টার (🔔) নোটিফিকেশন — দুই প্যানেলের জন্য এক জায়গায়।
 * layouts/admin.blade.php আর layouts/shop.blade.php এই ডাটা পায়: $menu, $notifications, $panel
 *
 * ▶ মেনুতে নতুন লিংক যোগ/সরানো/ক্রম বদল → নিচের adminMenu() বা shopMenu() এ এক লাইন বদলাও।
 *   প্রতিটা আইটেম: [route নাম, লেবেল, আইকন (resources/icons/lucide.php), ফিচার কী, ব্যাজ, শুধু অ্যাডমিন?]
 *   ব্যাজ: ['সংখ্যা', 'রং'] — রং: amber / blue / red / green / violet
 */
class PanelComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }
        $data = match (true) {
            $user->isShopkeeper() => $this->shopkeeper($user),
            $user->isFieldStaff() => $this->field($user),
            $user->isZonalManager() => $this->zonal($user),
            $user->isDeliveryMan() => $this->delivery($user),
            $user->isSupplier() => $this->supplier($user),
            default => $this->staff($user),
        };
        $view->with($data);
    }

    // ================= অ্যাডমিন / শপ ম্যানেজার =================
    private function staff($user): array
    {
        $shopId = $user->managedShopId();
        $isAdmin = $user->isAdmin();

        $pendingVerify = ShopkeeperProfile::where('verification_status', 'pending')->when($shopId, fn ($q) => $q->where('shop_id', $shopId))->count();
        $pendingOrders = Order::where('status', 'pending')->when($shopId, fn ($q) => $q->where('shop_id', $shopId))->count();
        $overdue = Installment::where('status', 'overdue')
            ->whereHas('plan', fn ($q) => $q->where('status', 'active')->when($shopId, fn ($p) => $p->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))))->count();
        $tickets = SupportTicket::visibleTo($user)->where('staff_unread', true)->where('status', '!=', 'closed')->count();

        $pendingProofs = $isAdmin ? \App\Models\PaymentRequest::where('status', 'pending')->count() : 0;
        $fieldApproval = $isAdmin ? \App\Models\FieldVerification::whereIn('status', \App\Models\Setting::enabled('field_manager_review') ? ['reviewed'] : ['submitted', 'reviewed'])->count() : 0;
        $fieldNew = $isAdmin ? \App\Models\FieldVerification::where('status', 'requested')->count() : 0;
        $kycPending = $isAdmin ? \App\Models\KycRequest::where('status', 'pending')->count() : 0; // v6.0
        $pendingReversals = $isAdmin ? \App\Models\Payment::where('reversal_status', 'requested')->count() : 0;
        $pendingWithdrawals = $isAdmin ? \App\Models\ManagerWithdrawal::where('status', 'pending')->count() : 0;
        // v5.0
        $supplierPending = $isAdmin ? \App\Models\SupplierPayout::where('status', 'pending')->count() : 0;
        $unassignedDelivery = Order::whereIn('status', ['confirmed', 'processing'])->whereNull('delivery_man_id')->when($shopId, fn ($q) => $q->where('shop_id', $shopId))->count();

        // আইকন = public/images/3d/<নাম>.webp (3D আইকন)
        $menu = [
            __('মূল') => [
                ['admin.dashboard', __('ড্যাশবোর্ড'), 'bar_chart', null, null, false],
                ['admin.shopkeepers.index', __('দোকানদার'), 'busts_in_silhouette', 'mg.shopkeepers', [$pendingVerify, 'amber'], false],
                ['admin.orders.index', __('অর্ডার'), 'clipboard', 'mg.orders', [$pendingOrders, 'blue'], false],
                ['admin.support.index', __('সাপোর্ট টিকেট'), 'headphone', 'mg.support', [$tickets, 'red'], false],
                ['admin.deliveries.index', __('ডেলিভারি'), 'delivery_truck', null, [$unassignedDelivery, 'blue'], false],
            ],
            __('সাপ্লায়ার ও জেলা') => [
                ['admin.suppliers.index', __('সাপ্লায়ার'), 'convenience_store', null, null, true],
                ['admin.supply-orders.index', __('সাপ্লাই অর্ডার'), 'package', null, null, true],
                ['admin.supplier-payouts.index', __('সাপ্লায়ার পেমেন্ট'), 'bank', null, [$supplierPending, 'amber'], true],
                ['admin.zone.dashboard', __('জেলা প্যানেল (৬৪ জেলা)'), 'globe_with_meridians', null, null, true],
                ['admin.team.index', __('জোনাল ম্যানেজার ও ডেলিভারি'), 'office_worker', null, null, true],
            ],
            __('ক্রেডিট ও ফিল্ড') => [
                ['admin.kyc.index', __('NID যাচাই (ক্রেডিট/কিস্তি)'), 'card_file_box', null, [$kycPending, 'red'], true],
                ['admin.field.verifications.index', __('ক্রেডিট যাচাই'), 'shield', null, [$fieldApproval + $fieldNew, 'violet'], true],
                ['admin.field.dashboard', __('ফিল্ড ড্যাশবোর্ড'), 'delivery_truck', null, null, true],
                ['admin.field.team.index', __('ফিল্ড টিম'), 'man_technologist', null, null, true],
                ['admin.field.performance', __('অফিসার পারফরম্যান্স'), 'trophy', null, null, true],
            ],
            __('বিক্রয় ও অর্থ') => [
                ['admin.installments.index', __('কিস্তি / ডিউ'), 'tear-off_calendar', 'mg.installments', null, false],
                ['admin.plans.index', __('কিস্তি প্ল্যান'), 'page_facing_up', 'mg.plans', null, false],
                ['admin.payments.index', __('পেমেন্ট'), 'credit_card', 'mg.payments', null, false],
                ['admin.payment-requests.index', __('পেমেন্ট যাচাই'), 'check_mark_button', null, [$pendingProofs, 'red'], true],
                ['admin.wallet.index', __('ওয়ালেট লেনদেন'), 'purse', 'mg.wallet', null, false],
                ['admin.vouchers.index', __('ভাউচার'), 'ticket', 'mg.vouchers', null, false],
                ['admin.cash-handovers.index', __('ক্যাশ জমা'), 'money_bag', 'mg.cash_handover', null, false],
                ['admin.reversals.index', __('রিভার্সাল অনুরোধ'), 'cross_mark', null, [$pendingReversals, 'amber'], true],
                ['admin.profit.index', __('মেইন ব্যালেন্স প্রফিট'), 'chart_increasing', null, null, true],
                ['admin.rewards.index', __('রিওয়ার্ড'), 'gem_stone', null, null, true],
                ['admin.payments.gateway-report', __('গেটওয়ে রিপোর্ট'), 'bar_chart', null, null, true],
                ['admin.manager-commissions.index', __('ম্যানেজারের প্রফিট'), 'money_with_wings', null, [$pendingWithdrawals, 'amber'], true],
                ['admin.earnings.index', __('আমার প্রফিট ও উইথড্র'), 'money_with_wings', 'mg.earnings', null, 'manager'],
            ],
            __('ইনভেন্টরি') => [
                ['admin.stocks.index', __('স্টক'), 'package', 'mg.stocks', null, false],
                ['admin.purchases.index', __('ক্রয় হিসাব'), 'receipt', 'mg.purchases', null, false],
                ['admin.products.index', __('প্রোডাক্ট'), 'shopping_bags', 'mg.products', null, false],
                ['admin.categories.index', __('ক্যাটাগরি'), 'card_index_dividers', 'mg.categories', null, false],
                ['admin.reports.index', __('রিপোর্ট'), 'chart_increasing', 'mg.reports', null, false],
                ['admin.shop-reports.index', $user->isShopManager() ? __('আমার শপ রিপোর্ট') : __('শপ ম্যানেজার রিপোর্ট'), 'bar_chart', 'mg.shop_report', null, false],
                ['admin.analytics.index', __('ভিজিটর ও অর্ডার রিপোর্ট'), 'globe_with_meridians', null, null, false], // v6.1
            ],
            __('মার্কেটিং') => [
                ['admin.banners.index', __('ব্যানার স্লাইডার'), 'megaphone', null, null, true],
                ['admin.coupons.index', __('কুপন কোড'), 'admission_tickets', null, null, true],
                ['admin.cashback.index', __('ক্যাশব্যাক অফার'), 'wrapped_gift', null, null, true],
                ['admin.notices.index', __('নোটিশ বোর্ড'), 'bell', null, null, true],
                ['admin.seo.edit', __('SEO ও Facebook Pixel'), 'rocket', null, null, 'owner'], // v6.1
            ],
            __('ব্যবস্থাপনা') => [
                ['admin.shops.index', __('শপ'), 'convenience_store', null, null, true],
                ['admin.managers.index', __('শপ ম্যানেজার'), 'office_worker', null, null, true],
                ['admin.admins.index', __('অ্যাডমিন ইউজার'), 'bust_in_silhouette', null, null, 'owner'],
                ['admin.payment-methods.index', __('পেমেন্ট অ্যাকাউন্ট'), 'bank', null, null, 'owner'],
                ['admin.integrations.edit', __('সেটআপ (API/অ্যাপ)'), 'key', null, null, 'owner'],
                ['admin.features.edit', __('ফিচার পারমিশন'), 'shield', null, null, 'owner'],
                ['admin.business.edit', __('লোন, রিওয়ার্ড ও অর্ডার নিয়ম'), 'scroll', null, null, 'owner'],
                ['admin.otp.edit', __('OTP ও SMS নিয়ন্ত্রণ'), 'locked', null, null, 'owner'], // v6.1
                ['admin.agreement.edit', __('ক্রেডিট এগ্রিমেন্ট'), 'page_facing_up', null, null, 'owner'], // v6.1
                ['admin.display.edit', __('প্রোডাক্টের ছবির সাইজ'), 'sparkles', null, null, 'owner'], // v6.1
                ['admin.settings.edit', __('সেটিংস'), 'gear', null, null, 'owner'],
                ['admin.activity-logs.index', __('অ্যাক্টিভিটি লগ'), 'desktop_computer', null, null, true],
                ['admin.sms-logs.index', __('SMS লগ'), 'envelope', null, null, true],
                ['admin.login-logs.index', __('লগইন লগ'), 'locked', null, null, true],
                ['admin.ipn-logs.index', __('গেটওয়ে লগ'), 'link', null, null, true],
            ],
        ];
        $menu = $this->filter($menu, $isAdmin, $user->isSuperAdmin());

        $n = [];
        if ($fieldApproval) {
            $n[] = ['shield-check', 'violet', __('ক্রেডিট অনুমোদন বাকি'), __(':count টি ফিল্ড যাচাই রিপোর্ট অনুমোদনের অপেক্ষায়', ['count' => $fieldApproval]), route('admin.field.verifications.index', ['status' => \App\Models\Setting::enabled('field_manager_review') ? 'reviewed' : 'open'])];
        }
        if ($fieldNew) {
            $n[] = ['user-plus', 'amber', __('নতুন ক্রেডিট আবেদন'), __(':count টি আবেদনে ফিল্ড অফিসার দেওয়া বাকি', ['count' => $fieldNew]), route('admin.field.verifications.index', ['status' => 'requested'])];
        }
        if ($tickets && Features::on('mg.support')) {
            $n[] = ['headset', 'red', __('নতুন সাপোর্ট মেসেজ'), __(':count টি টিকেটে উত্তর দেওয়া বাকি', ['count' => $tickets]), route('admin.support.index', ['status' => 'open'])];
        }
        if ($pendingProofs) {
            $n[] = ['receipt', 'violet', __('পেমেন্ট যাচাই বাকি'), __(':count টি TrxID যাচাইয়ের অপেক্ষায়', ['count' => $pendingProofs]), route('admin.payment-requests.index')];
        }
        if ($pendingReversals) {
            $n[] = ['undo-2', 'amber', __('রিভার্সাল অনুরোধ'), __(':count টি ক্যাশ এন্ট্রি বাতিলের অনুরোধ', ['count' => $pendingReversals]), route('admin.reversals.index')];
        }
        if ($pendingWithdrawals) {
            $n[] = ['wallet', 'amber', __('ম্যানেজারের উইথড্র অনুরোধ'), __(':count টি উইথড্র পরিশোধ বাকি', ['count' => $pendingWithdrawals]), route('admin.manager-commissions.index', ['wstatus' => 'pending'])];
        }
        if ($supplierPending) {
            $n[] = ['landmark', 'amber', __('সাপ্লায়ার পেমেন্ট বাকি'), __(':count টি ট্রান্সফার পেন্ডিং', ['count' => $supplierPending]), route('admin.supplier-payouts.index')];
        }
        if ($unassignedDelivery) {
            $n[] = ['truck', 'blue', __('ডেলিভারি ম্যান দেওয়া বাকি'), __(':count টি অর্ডারে ডেলিভারি ম্যান নেই', ['count' => $unassignedDelivery]), route('admin.deliveries.index')];
        }
        if ($pendingOrders && Features::on('mg.orders')) {
            $n[] = ['clipboard-list', 'blue', __('অপেক্ষমাণ অর্ডার'), __(':count টি অর্ডার কনফার্ম করা বাকি', ['count' => $pendingOrders]), route('admin.orders.index', ['status' => 'pending'])];
        }
        if ($kycPending) {
            $n[] = ['badge-check', 'red', __('NID যাচাই বাকি'), __(':count জনের NID অনুমোদনের অপেক্ষায় (ক্রেডিট/কিস্তি)', ['count' => $kycPending]), route('admin.kyc.index')];
        }
        if ($pendingVerify && Features::on('mg.shopkeepers')) {
            $n[] = ['shield-check', 'amber', __('ভেরিফিকেশন বাকি'), __(':count জন দোকানদার যাচাইয়ের অপেক্ষায়', ['count' => $pendingVerify]), route('admin.shopkeepers.index', ['status' => 'pending'])];
        }
        if ($overdue && Features::on('mg.installments')) {
            $n[] = ['triangle-alert', 'orange', __('ওভারডিউ কিস্তি'), __(':count টি কিস্তি সময়মতো পরিশোধ হয়নি', ['count' => $overdue]), route('admin.installments.index', ['tab' => 'overdue'])];
        }

        return [
            'menu' => $menu,
            'notifications' => $n,
            'panel' => [
                'pending_verify' => $pendingVerify,
                'role_label' => $user->roleLabel(),
                'subtitle' => $isAdmin ? __('অ্যাডমিন প্যানেল') : __('শপ ম্যানেজার প্যানেল'),
                'shop' => $user->managedShop,
            ],
        ];
    }

    // ================= দোকানদার =================
    private function shopkeeper($user): array
    {
        $cartCount = app(CartService::class)->count($user);
        $activeOrders = $user->orders()->whereIn('status', ['awaiting_payment', 'pending', 'confirmed', 'processing', 'shipped'])->count();
        $dueRows = Installment::whereHas('plan', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->whereDate('due_date', '<=', today())->started()->whereIn('status', ['pending', 'partial', 'overdue'])->get();
        $dueAmount = $dueRows->sum(fn ($i) => (float) $i->due());
        $unreadTickets = $user->supportTickets()->where('user_unread', true)->get();

        $menu = [
            __('মূল') => [
                ['dashboard', __('হোম'), 'house', null, null, false],
            ],
            __('কেনাকাটা') => [
                ['catalog', __('প্রোডাক্ট'), 'shopping_bags', 'sk.catalog', null, false],
                ['categories', __('ক্যাটাগরি'), 'card_index_dividers', 'sk.categories', null, false],
                ['cart.index', __('কার্ট'), 'shopping_cart', 'sk.catalog', [$cartCount, 'violet'], false],
                ['orders.index', __('অর্ডার'), 'clipboard', 'sk.orders', [$activeOrders, 'amber'], false],
                ['vouchers.mine', __('আমার ভাউচার'), 'ticket', 'sk.voucher_download', null, false],
            ],
            __('আমার অর্থ') => [
                ['credit.index', __('ক্রেডিট অ্যাকাউন্ট'), 'credit_card', 'sk.credit', null, false],
                ['installments.index', __('কিস্তি'), 'tear-off_calendar', 'sk.installments', [$dueRows->count(), 'blue'], false],
                ['wallet.index', __('মেইন ব্যালেন্স'), 'purse', 'sk.wallet', null, false],
                ['rewards.index', __('রিওয়ার্ড'), 'gem_stone', 'sk.rewards', null, false],
                ['statement', __('স্টেটমেন্ট'), 'receipt', 'sk.statement', null, false],
            ],
            __('অ্যাকাউন্ট') => [
                ['profile', __('প্রোফাইল'), 'bust_in_silhouette', null, null, false],
                ['my-shop', __('আমার শপ'), 'convenience_store', 'sk.my_shop', null, false],
                ['support.index', __('সাপোর্ট'), 'headphone', 'sk.support', [$unreadTickets->count(), 'red'], false],
                ['settings', __('সেটিংস'), 'gear', 'sk.settings', null, false],
            ],
        ];
        $menu = $this->filter($menu, false);

        $n = [];
        if ($dueAmount > 0 && Features::on('sk.installments')) {
            $n[] = ['calendar-clock', 'red', __('কিস্তি পরিশোধ বাকি'), __('আজ পর্যন্ত বাকি :amount', ['amount' => '৳' . number_format($dueAmount, 2)]), route('pay')];
        }
        foreach ($unreadTickets->take(3) as $t) {
            $n[] = ['message-square-text', 'violet', __('সাপোর্ট থেকে উত্তর এসেছে'), $t->subject, route('support.show', $t)];
        }
        if (Features::on('sk.orders')) {
            $user->orders()->whereIn('status', ['confirmed', 'processing', 'shipped', 'delivered'])->where('updated_at', '>=', now()->subDays(3))
                ->latest('updated_at')->take(3)->get()
                ->each(function ($o) use (&$n) {
                    $n[] = [$o->status === 'delivered' ? 'package-check' : 'truck', $o->status === 'delivered' ? 'green' : 'blue',
                        __('অর্ডার') . ' ' . $o->order_no, __('স্ট্যাটাস') . ': ' . __('status.' . $o->status), route('orders.show', $o)];
                });
        }
        $user->paymentRequests()->where('status', 'rejected')->where('reviewed_at', '>=', now()->subDays(3))->latest()->take(2)->get()
            ->each(function ($r) use (&$n) {
                $n[] = ['circle-x', 'red', __('পেমেন্ট যাচাই হয়নি'), 'TrxID ' . $r->trx_id . ($r->reject_reason ? ' — ' . $r->reject_reason : ''), route('wallet.index')];
            });
        if ($user->profile && ! $user->profile->isApproved()) {
            $n[] = ['shield-check', 'amber', __('অ্যাকাউন্ট যাচাইয়ের অপেক্ষায়'), __('অনুমোদনের পর ক্রেডিটে কিনতে পারবেন।'), route('profile')];
        }
        // v6.0: NID এর অবস্থা (ক্রেডিট/কিস্তি)
        $lastKyc = \App\Models\KycRequest::where('user_id', $user->id)->latest('id')->first();
        if ($lastKyc?->status === 'rejected' && $lastKyc->decided_at?->gt(now()->subDays(7))) {
            $n[] = ['circle-x', 'red', __('NID যাচাই হয়নি'), $lastKyc->note ?: __('আবার জমা দিন'), route('credit.index')];
        } elseif ($lastKyc?->status === 'approved' && $lastKyc->decided_at?->gt(now()->subDays(3))) {
            $n[] = ['badge-check', 'green', __('NID অনুমোদিত'), __('ক্রেডিট/কিস্তি চালু হয়েছে'), route('credit.index')];
        } elseif (! $lastKyc && \App\Models\Setting::enabled('credit_requires_nid') && $user->profile && ! $user->profile->nid_verified_at && Features::on('sk.credit')) {
            $n[] = ['id-card', 'blue', __('কিস্তিতে কিনতে চান?'), __('NID জমা দিন, অনুমোদনের পর ক্রেডিট/কিস্তি চালু হবে'), route('credit.index')];
        }

        $account = $user->creditAccount;

        return [
            'menu' => $menu,
            'notifications' => $n,
            'panel' => [
                'cart_count' => $cartCount,
                'due_amount' => $dueAmount,
                'credit_limit' => (float) ($account->credit_limit ?? 0),
                'credit_used' => (float) ($account->credit_used ?? 0),
                'role_label' => $user->accountTypeLabel(),
                'subtitle' => $user->isCustomer() ? __('কাস্টমার প্যানেল') : __('দোকানদার প্যানেল'),
            ],
        ];
    }

    // ================= ফিল্ড ম্যানেজার / ফিল্ড অফিসার =================
    private function field($user): array
    {
        $isManager = $user->isFieldManager();
        $scope = fn () => \App\Models\FieldVerification::visibleTo($user);
        $todo = $scope()->whereIn('status', ['assigned', 'returned'])->count();
        $overdue = $scope()->whereIn('status', ['assigned', 'returned'])->whereDate('due_date', '<', today())->count();
        $review = $isManager ? $scope()->where('status', 'submitted')->count() : 0;
        $unassigned = $isManager ? $scope()->where('status', 'requested')->count() : 0;

        $menu = [
            __('মূল') => [
                ['admin.field.dashboard', __('ড্যাশবোর্ড'), 'bar_chart', null, null, false],
                ['admin.field.verifications.index', $isManager ? __('ক্রেডিট যাচাই') : __('আমার ভিজিট'), 'delivery_truck', null, [$isManager ? $review + $unassigned : $todo, 'violet'], false],
            ],
        ];
        if ($isManager) {
            $menu[__('টিম')] = [
                ['admin.field.team.index', __('আমার টিম'), 'man_technologist', null, null, false],
                ['admin.field.performance', __('পারফরম্যান্স'), 'trophy', null, null, false],
            ];
        }

        $n = [];
        if ($overdue) {
            $n[] = ['triangle-alert', 'red', __('ভিজিটের সময় পেরিয়ে গেছে'), __(':count টি দোকানে এখনো ভিজিট হয়নি', ['count' => $overdue]), route('admin.field.verifications.index', ['status' => 'assigned'])];
        }
        if ($review) {
            $n[] = ['clipboard-list', 'violet', __('রিপোর্ট রিভিউ বাকি'), __(':count টি ভিজিট রিপোর্ট দেখে অ্যাডমিনকে পাঠান', ['count' => $review]), route('admin.field.verifications.index', ['status' => 'submitted'])];
        }
        if ($unassigned) {
            $n[] = ['user-plus', 'amber', __('অফিসার দেওয়া বাকি'), __(':count টি নতুন আবেদন', ['count' => $unassigned]), route('admin.field.verifications.index', ['status' => 'requested'])];
        }
        if ($todo && ! $isManager) {
            $n[] = ['map-pin', 'blue', __('বাকি ভিজিট'), __(':count টি দোকানে যেতে হবে', ['count' => $todo]), route('admin.field.dashboard')];
        }

        return [
            'menu' => $menu,
            'notifications' => $n,
            'panel' => [
                'pending_verify' => 0,
                'role_label' => $user->roleLabel(),
                'subtitle' => $isManager ? __('ফিল্ড ম্যানেজার প্যানেল') : __('ফিল্ড অফিসার প্যানেল'),
                'shop' => null,
            ],
        ];
    }

    // ================= v5.0 জোনাল ম্যানেজার (জেলা প্যানেল) =================
    private function zonal($user): array
    {
        $shopIds = \App\Support\Zone::shopIds($user->district_id) ?: [0];
        $pending = Order::whereIn('shop_id', $shopIds)->where('status', 'pending')->count();
        $unassigned = Order::whereIn('shop_id', $shopIds)->whereIn('status', ['confirmed', 'processing'])->whereNull('delivery_man_id')->count();
        $menu = [
            __('জেলা') => [
                ['admin.zone.dashboard', __('জেলা ড্যাশবোর্ড'), 'bar_chart', null, null, false],
                ['admin.zone.orders', __('অর্ডার'), 'clipboard', null, [$pending, 'blue'], false],
                ['admin.deliveries.index', __('ডেলিভারি'), 'delivery_truck', null, [$unassigned, 'amber'], false],
                ['admin.zone.shopkeepers', __('দোকানদার'), 'busts_in_silhouette', null, null, false],
            ],
            __('প্রোডাক্ট ও সাপ্লায়ার') => [
                ['admin.products.index', __('জেলার প্রোডাক্ট'), 'shopping_bags', null, null, false],
                ['admin.zone.suppliers', __('সাপ্লায়ার'), 'convenience_store', null, null, false],
            ],
            __('টিম') => [
                ['admin.zone.team', __('ফিল্ড অফিসার ও ডেলিভারি ম্যান'), 'man_technologist', null, null, false],
            ],
        ];
        $n = [];
        if ($pending) {
            $n[] = ['clipboard-list', 'blue', __('অপেক্ষমাণ অর্ডার'), __(':count টি অর্ডার কনফার্ম করা বাকি', ['count' => $pending]), route('admin.zone.orders', ['status' => 'pending'])];
        }
        if ($unassigned) {
            $n[] = ['truck', 'amber', __('ডেলিভারি ম্যান দেওয়া বাকি'), __(':count টি অর্ডারে ডেলিভারি ম্যান নেই', ['count' => $unassigned]), route('admin.deliveries.index')];
        }

        return ['menu' => $menu, 'notifications' => $n, 'panel' => [
            'pending_verify' => 0, 'role_label' => $user->roleLabel(), 'shop' => null,
            'subtitle' => __('জোনাল ম্যানেজার') . ($user->district ? ' · ' . $user->district->label : ''),
        ]];
    }

    // ================= v5.0 ডেলিভারি ম্যান =================
    private function delivery($user): array
    {
        $active = Order::where('delivery_man_id', $user->id)->whereIn('status', ['confirmed', 'processing', 'shipped'])->count();
        $menu = [__('ডেলিভারি') => [['admin.delivery.dashboard', __('আমার ডেলিভারি'), 'delivery_truck', null, [$active, 'blue'], false]]];
        $n = $active ? [['truck', 'blue', __('ডেলিভারি বাকি'), __(':count টি অর্ডার পৌঁছে দিতে হবে', ['count' => $active]), route('admin.delivery.dashboard')]] : [];

        return ['menu' => $menu, 'notifications' => $n, 'panel' => ['pending_verify' => 0, 'role_label' => $user->roleLabel(), 'subtitle' => __('ডেলিভারি ম্যান প্যানেল'), 'shop' => null]];
    }

    // ================= v5.0 সাপ্লায়ার =================
    private function supplier($user): array
    {
        $s = $user->supplier;
        $new = $s ? $s->supplyOrders()->where('status', 'new')->count() : 0;
        $menu = [
            __('সাপ্লায়ার') => [
                ['admin.supplier.dashboard', __('ড্যাশবোর্ড'), 'bar_chart', null, null, false],
                ['admin.supplier.orders', __('সাপ্লাই অর্ডার'), 'package', null, [$new, 'red'], false],
                ['admin.supplier.payouts', __('পেমেন্ট ও উইথড্র'), 'money_bag', null, null, false],
                ['admin.supplier.accounts', __('ব্যাংক / বিকাশ / নগদ'), 'bank', null, null, false],
            ],
        ];
        $n = $new ? [['package', 'red', __('নতুন সাপ্লাই অর্ডার'), __(':count টি অর্ডার গ্রহণ করা বাকি', ['count' => $new]), route('admin.supplier.orders', ['status' => 'new'])]] : [];

        return ['menu' => $menu, 'notifications' => $n, 'panel' => ['pending_verify' => 0, 'role_label' => $user->roleLabel(), 'subtitle' => $s?->business_name ?? __('সাপ্লায়ার প্যানেল'), 'shop' => null]];
    }

    /** ফিচার বন্ধ বা অ্যাডমিন-অনলি আইটেম বাদ, খালি সেকশন বাদ। $i[5]: false = সবাই, true = অ্যাডমিন, 'owner' = শুধু সুপার অ্যাডমিন */
    private function filter(array $menu, bool $isAdmin, bool $isOwner = false): array
    {
        foreach ($menu as $section => $items) {
            $menu[$section] = array_values(array_filter($items, fn ($i) => ($i[5] === 'owner' ? $isOwner : ($i[5] === 'manager' ? ! $isAdmin : (! $i[5] || $isAdmin))) && (! $i[3] || Features::on($i[3]))));
            if (! $menu[$section]) {
                unset($menu[$section]);
            }
        }

        return $menu;
    }
}
