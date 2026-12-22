{{--
|--------------------------------------------------------------------------
| অ্যাডমিন / শপ ম্যানেজার ড্যাশবোর্ড
|--------------------------------------------------------------------------
| ডাটা আসে: app/Http/Controllers/Admin/DashboardController.php
| অংশগুলো (উপর থেকে):
|   ০. স্লাইডার ব্যানার (লোগো + 3D আইকন + সুপার অ্যাডমিনের ব্যানার) → partials/top-slider.blade.php
|   ০. নোটিশ বোর্ড → partials/notices.blade.php
|   ১. আজকের বিক্রি (গোল চার্ট)  ২. ৮টা 3D স্ট্যাট কার্ড  ৩. অর্ডার স্ট্যাটাস / আজকের করণীয় / দ্রুত অ্যাকশন
|   ৪. শপ ভিত্তিক (অ্যাডমিন) বা পেমেন্ট ভিত্তিক (ম্যানেজার) বিক্রি / সাম্প্রতিক কার্যক্রম  ৫. সাম্প্রতিক অর্ডার
| ম্যানেজারের জন্য কোন অংশ দেখাবে তা সুপার অ্যাডমিন "ফিচার পারমিশন" থেকে ঠিক করে (mg.w_*)।
--}}
@extends('layouts.admin')
@section('title', __('ড্যাশবোর্ড'))
@section('hide_title', '1')
@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $statusMeta = [
        'pending' => ['bg-amber-400', __('অপেক্ষমাণ')], 'awaiting_payment' => ['bg-orange-400', __('status.awaiting_payment')],
        'confirmed' => ['bg-blue-500', __('কনফার্মড')], 'processing' => ['bg-indigo-500', __('প্রসেসিং')], 'shipped' => ['bg-cyan-500', __('status.shipped')],
        'delivered' => ['bg-emerald-500', __('ডেলিভারড')], 'cancelled' => ['bg-rose-500', __('status.cancelled')],
    ];
    $statusTotal = array_sum($statusCounts);
    $tk = fn ($v) => '৳' . number_format((float) $v);
    $welcome = $isAdmin ? [
        'bg' => 'bg-linear-to-br from-[#0b1437] via-[#1a1a5e] to-[#2e1065]',
        'chip' => __('সুপার অ্যাডমিন · কমান্ড সেন্টার'),
        'title' => __('পুরো ব্যবসা, এক নজরে আপনার হাতের মুঠোয়'),
        'sub' => __('দোকান, অর্ডার, কিস্তি ও ওয়ালেট — সবকিছু এক জায়গা থেকে নিয়ন্ত্রণ করুন।'),
        'pills' => [[$tk($stats['today_sales']), __('আজকের বিক্রি')], [$stats['active_shops'], __('সক্রিয় দোকান')], [$stats['pending_orders'], __('অপেক্ষমাণ অর্ডার')]],
        'buttons' => [[route('admin.orders.index', ['status' => 'pending']), __('নতুন অর্ডার'), 'light'], [route('admin.reports.index'), __('রিপোর্ট দেখুন'), 'glass']],
        'icons' => ['shield', 'bar_chart', 'delivery_truck', 'coin'],
    ] : [
        'bg' => 'bg-linear-to-br from-[#064e3b] via-[#0f766e] to-[#14b8a6]',
        'chip' => __('শপ ম্যানেজার') . ' · ' . ($stats['shop_name'] ?? ''),
        'title' => __('আজকের দিনটা হোক আরও সফল'),
        'sub' => __('আপনার শপের অর্ডার, ডেলিভারি আর আদায় — সবকিছু আপনার নজরে।'),
        'pills' => [[$tk($stats['today_sales']), __('আজকের বিক্রি')], [$tk($mix['credit']), __('ক্রেডিট')], [$tk($mix['cash']), __('ওয়ালেট')]],
        'buttons' => [[route('admin.orders.index'), __('অর্ডার দেখুন'), 'light'], [route('admin.shopkeepers.index'), __('দোকানদার তালিকা'), 'glass']],
        'icons' => ['convenience_store', 'alarm_clock', 'package', 'purse'],
    ];
@endphp

@feature('mg.w_hero')
    {{-- v6.0: ফোনে "কমান্ড সেন্টার" (অ্যাপের মতো) — আজকের বিক্রি, সক্রিয় শপ, আদায়, বকেয়া, অনুমোদনের অপেক্ষায় --}}
    @php
        $kycWait = $isAdmin ? \App\Models\KycRequest::where('status', 'pending')->with('user:id,name,account_type')->latest('id')->take(3)->get() : collect();
    @endphp
    <div class="lg:hidden space-y-3">
        <div>
            <div class="text-xs font-semibold text-slate-500">{{ $isAdmin ? __('সুপার অ্যাডমিন') : __('শপ ম্যানেজার') }}@if ($stats['shop_name']) · {{ $stats['shop_name'] }}@endif</div>
            <div class="flex items-center justify-between"><div class="text-xl font-extrabold text-slate-900 dark:text-white">{{ __('কমান্ড সেন্টার') }}</div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 px-2.5 py-1 text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> {{ __('লাইভ') }}</span></div>
        </div>
        <div class="m-balance">
            <div class="relative z-10">
                <div class="text-sm text-white/80 font-semibold">{{ __('আজকের মোট বিক্রি') }}</div>
                <div class="mt-1 text-[34px] leading-none font-extrabold">{{ $tk($stats['today_sales']) }}</div>
                <div class="mt-1 text-xs text-white/70">{{ __(':n টি অর্ডার', ['n' => $stats['today_orders']]) }} · {{ __('আদায়') }} {{ $tk($stats['today_collection']) }}</div>
                <svg viewBox="0 0 300 60" class="mt-3 w-full h-12" preserveAspectRatio="none" aria-hidden="true"><path d="M0 45 C40 30 60 50 100 38 S160 20 200 30 S260 10 300 22" fill="none" stroke="rgba(255,255,255,.85)" stroke-width="3" stroke-linecap="round"/><circle cx="200" cy="30" r="5" fill="#fcd34d"/></svg>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-2.5">
            <a href="{{ route('admin.shop-reports.index') }}" class="m-card p-3!"><div class="text-[11px] text-slate-500">{{ __('সক্রিয় শপ') }}</div><div class="text-xl font-extrabold text-brand-600 dark:text-brand-300">{{ $stats['active_shops'] }}</div></a>
            <a href="{{ route('admin.payments.index') }}" class="m-card p-3!"><div class="text-[11px] text-slate-500">{{ __('মোট বকেয়া') }}</div><div class="text-lg font-extrabold text-amber-600 dark:text-amber-300">{{ $tk($stats['total_outstanding']) }}</div></a>
            <a href="{{ route('admin.installments.index', ['tab' => 'overdue']) }}" class="m-card p-3!"><div class="text-[11px] text-slate-500">{{ __('ওভারডিউ কিস্তি') }}</div><div class="text-xl font-extrabold text-rose-600 dark:text-rose-300">{{ $stats['overdue_count'] }}</div></a>
        </div>
        @if ($kycWait->isNotEmpty() || $stats['pending_orders'] || $stats['pending_payments'])
            <div class="font-extrabold text-slate-900 dark:text-white">{{ __('অনুমোদনের অপেক্ষায়') }}</div>
            @foreach ($kycWait as $k)
                <a href="{{ route('admin.kyc.show', $k) }}" class="m-card p-3! flex items-center gap-3"><span class="icon-tile tile-blue w-10! h-10!"><x-icon name="id-card" /></span><span class="flex-1 min-w-0"><span class="block font-bold text-sm truncate">{{ __('NID যাচাই') }} · {{ $k->user?->name }}</span><span class="block text-[11px] text-slate-500">{{ $k->user?->accountTypeLabel() }} · {{ $k->created_at->diffForHumans() }}</span></span><span class="btn-gold px-3! py-1.5! text-xs!">{{ __('দেখুন') }}</span></a>
            @endforeach
            @if ($stats['pending_orders'])
                <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="m-card p-3! flex items-center gap-3"><span class="icon-tile tile-amber w-10! h-10!"><x-icon name="clipboard-list" /></span><span class="flex-1 font-bold text-sm">{{ __(':count টি অর্ডার কনফার্ম করা বাকি', ['count' => $stats['pending_orders']]) }}</span><x-icon name="chevron-right" class="w-4 h-4 text-slate-400" /></a>
            @endif
            @if ($stats['pending_payments'] && $isAdmin)
                <a href="{{ route('admin.payment-requests.index') }}" class="m-card p-3! flex items-center gap-3"><span class="icon-tile tile-violet w-10! h-10!"><x-icon name="wallet" /></span><span class="flex-1 font-bold text-sm">{{ __(':count টি পেমেন্ট যাচাই বাকি', ['count' => $stats['pending_payments']]) }}</span><x-icon name="chevron-right" class="w-4 h-4 text-slate-400" /></a>
            @endif
        @endif
    </div>

    @include('partials.top-slider', ['role' => $isAdmin ? 'admin' : 'shop_manager', 'feature' => $isAdmin ? null : 'mg.w_banners', 'welcome' => $welcome])
@endfeature
@include('partials.notices', ['feature' => 'mg.w_notices'])

{{-- ===== ১. হিরো ব্যানার ===== --}}
@feature('mg.w_hero')
<section class="hero">
    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center gap-8">
        <div class="flex-1 min-w-0">
            <span class="chip"><x-icon name="calendar-days" class="w-3.5 h-3.5" /> {{ __('ড্যাশবোর্ড') }} · {{ now()->translatedFormat('l, j F Y') }}</span>
            <div class="mt-5 text-white/80 text-sm font-medium">{{ $isAdmin ? __('আজকের মোট বিক্রি') : __(':shop এর আজকের বিক্রি', ['shop' => $stats['shop_name']]) }}</div>
            <div class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight"><x-money :amount="$stats['today_sales']" /></div>
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="chip"><x-icon name="clipboard-list" class="w-3.5 h-3.5" /> {{ __('অর্ডার') }} {{ $stats['today_orders'] }}</span>
                <span class="chip"><x-icon name="hand-coins" class="w-3.5 h-3.5" /> {{ __('কালেকশন') }} <x-money :amount="$stats['today_collection']" :decimals="0" /></span>
                <span class="chip"><x-icon name="coins" class="w-3.5 h-3.5" /> {{ __('বকেয়া') }} <x-money :amount="$stats['total_outstanding']" :decimals="0" /></span>
            </div>
            <div class="mt-6 flex flex-wrap gap-3">
                @feature('mg.orders')
                    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn-light"><x-icon name="plus" class="w-4 h-4" /> {{ __('নতুন অর্ডার') }}</a>
                @endfeature
                @feature('mg.reports')
                    <a href="{{ route('admin.reports.show', ['report' => 'sales', 'export' => 'csv']) }}" class="btn-glass"><x-icon name="download" class="w-4 h-4" /> {{ __('রিপোর্ট ডাউনলোড') }}</a>
                @endfeature
            </div>
        </div>
        <div class="glass p-5 sm:p-6 flex items-center gap-6 lg:w-[380px]">
            <x-donut :pct="$mix['credit_pct']" :label="__('ক্রেডিট')" />
            <div class="space-y-4 min-w-0">
                <div class="text-sm font-semibold text-white/90">{{ __('আজকের বিক্রির ধরন') }}</div>
                <div>
                    <div class="flex items-center gap-2 text-xs text-white/75"><span class="w-2.5 h-2.5 rounded-full bg-amber-200"></span>{{ __('ক্রেডিটে বিক্রি') }}</div>
                    <div class="font-bold text-lg"><x-money :amount="$mix['credit']" :decimals="0" /></div>
                </div>
                <div>
                    <div class="flex items-center gap-2 text-xs text-white/75"><span class="w-2.5 h-2.5 rounded-full bg-white/40"></span>{{ __('ওয়ালেট / অনলাইন') }}</div>
                    <div class="font-bold text-lg"><x-money :amount="$mix['cash']" :decimals="0" /></div>
                </div>
            </div>
        </div>
    </div>
</section>
@endfeature

{{-- ===== ২. স্ট্যাট কার্ড (3D আইকন) ===== --}}
@feature('mg.w_stats')
<section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-5">
    <x-stat :label="__('আজকের অর্ডার')" i3d="clipboard" color="blue">
        {{ $stats['today_orders'] }}
        <x-slot:hint>{{ __(':a অপেক্ষমাণ · :b ডেলিভারড', ['a' => $stats['today_pending'], 'b' => $stats['today_delivered']]) }}</x-slot:hint>
    </x-stat>
    <x-stat :label="__('ডেলিভারড অর্ডার')" i3d="check_mark_button" color="green">
        {{ $stats['delivered_today'] }}
        <x-slot:hint>{{ __(':amount মূল্যের অর্ডার', ['amount' => $tk($stats['delivered_today_value'])]) }}</x-slot:hint>
    </x-stat>
    <x-stat :label="__('অপেক্ষমাণ অর্ডার')" i3d="alarm_clock" color="amber">
        {{ $stats['waiting_delivery'] }}
        <x-slot:hint><a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="hover:underline">{{ __('ডেলিভারির অপেক্ষায়') }}</a></x-slot:hint>
    </x-stat>
    <x-stat :label="__('আজকের কালেকশন')" i3d="purse" color="violet">
        <x-money :amount="$stats['today_collection']" />
        <x-slot:hint>{{ __('আজ আদায়কৃত') }}</x-slot:hint>
    </x-stat>
    <x-stat :label="__('আজকের ডিউ (বাকি)')" i3d="tear-off_calendar" color="cyan">
        <x-money :amount="$stats['today_due']" />
        <x-slot:hint>@if ($stats['today_due'] > 0)<a href="{{ route('admin.installments.index') }}" class="hover:underline">{{ __('ডিউ লিস্ট') }} →</a>@else<span class="pill-ok">{{ __('আজ কোনো বকেয়া নেই') }}</span>@endif</x-slot:hint>
    </x-stat>
    <x-stat :label="__('মোট বকেয়া')" i3d="credit_card" color="orange">
        <x-money :amount="$stats['total_outstanding']" />
        <x-slot:hint>{{ $isAdmin ? __('সব দোকানদার মিলিয়ে') : __('আপনার শপের মোট') }}</x-slot:hint>
    </x-stat>
    <x-stat :label="__('ওভারডিউ কিস্তি')" i3d="warning" color="red">
        {{ $stats['overdue_count'] }}
        <x-slot:hint>@if ($stats['overdue_count'] > 0)<a href="{{ route('admin.installments.index', ['tab' => 'overdue']) }}" class="text-rose-600 font-semibold hover:underline">{{ __('ফলোআপ করুন') }} →</a>@else<span class="pill-ok">{{ __('সব কিস্তি সময়মতো') }}</span>@endif</x-slot:hint>
    </x-stat>
    <x-stat :label="__('ভেরিফিকেশন বাকি')" i3d="shield" color="indigo">
        {{ $stats['pending_verifications'] }}
        <x-slot:hint><a href="{{ route('admin.shopkeepers.index', ['status' => 'pending']) }}" class="hover:underline">{{ __('রিভিউ প্রয়োজন') }}</a></x-slot:hint>
    </x-stat>
</section>
@endfeature

{{-- ===== v4: ব্যবসার পুরো চিত্র (অ্যাডমিন) ===== --}}
@if ($biz)
<section class="card space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-3"><x-i3d name="chart_increasing" class="w-10 h-10" />
            <div><div class="card-title">{{ __('ব্যবসার সারসংক্ষেপ') }}</div><div class="card-sub">{{ __('শুরু থেকে আজ পর্যন্ত মোট হিসাব') }}</div></div></div>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('admin.payments.gateway-report') }}" class="btn btn-sm">{{ __('গেটওয়ে রিপোর্ট') }}</a>
            <a href="{{ route('admin.cashback.index') }}" class="btn btn-sm">{{ __('ক্যাশব্যাক') }}</a>
            <a href="{{ route('admin.profit.index') }}" class="btn btn-sm">{{ __('প্রফিট') }}</a>
        </div>
    </div>
    @php
        $tiles = [
            ['busts_in_silhouette', __('মোট কাস্টমার (দোকানদার)'), number_format($biz['customers']), route('admin.shopkeepers.index')],
            ['check_mark_button', __('ভেরিফায়েড কাস্টমার'), number_format($biz['verified']), route('admin.shopkeepers.index')],
            ['hourglass_not_done', __('ভেরিফিকেশন বাকি'), number_format($biz['pending_field']) . ' · ' . __('অনুমোদন বাকি :n', ['n' => $biz['pending_approval']]), route('admin.field.verifications.index')],
            ['credit_card', __('মোট ক্রেডিট ইস্যু'), $tk($biz['credit_issued']), route('admin.reports.show', 'credit-exposure')],
            ['warning', __('মোট বকেয়া ক্রেডিট'), $tk($biz['credit_outstanding']), route('admin.installments.index')],
            ['money_bag', __('মোট মেইন ব্যালেন্স'), $tk($biz['main_balance']), route('admin.wallet.index')],
            ['bar_chart', __('মোট লেনদেন'), number_format($biz['transactions']), route('admin.payments.index')],
            ['shopping_bags', __('মোট বিক্রি'), $tk($biz['sales']) . ' · ' . __(':n অর্ডার', ['n' => $biz['orders']]), route('admin.orders.index')],
            ['coin', __('সার্ভিস চার্জ আদায়'), $tk($biz['service_charge']), route('admin.reports.show', 'sales')],
            ['wrapped_gift', __('ক্যাশব্যাক বিতরণ'), $tk($biz['cashback']), route('admin.cashback.index')],
            ['money_with_wings', __('প্রফিট বিতরণ'), $tk($biz['profit']), route('admin.profit.index')],
            ['shield', __('গেটওয়ে লেনদেন'), number_format($biz['gateway_count']) . ' · ' . $tk($biz['gateway_amount']), route('admin.payments.gateway-report')],
        ];
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3">
        @foreach ($tiles as [$ico, $label, $value, $href])
            <a href="{{ $href }}" class="flex items-center gap-3 rounded-2xl border border-slate-100 dark:border-white/5 p-3 hover:border-brand-300 hover:shadow-sm transition">
                <x-i3d :name="$ico" class="w-9 h-9 shrink-0" />
                <div class="min-w-0"><div class="text-xs text-slate-500 truncate">{{ $label }}</div><div class="font-extrabold text-slate-900 dark:text-white truncate">{{ $value }}</div></div>
            </a>
        @endforeach
    </div>

    <div>
        <div class="flex items-center justify-between mb-2">
            <div class="font-semibold text-sm">{{ __('ফিল্ড অফিসার পারফরম্যান্স (এই মাস)') }}</div>
            <a href="{{ route('admin.field.performance') }}" class="link-more text-xs">{{ __('সব দেখুন') }} →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>{{ __('অফিসার') }}</th><th>{{ __('দেওয়া কাজ') }}</th><th>{{ __('বাকি') }}</th><th>{{ __('ভিজিট') }}</th><th>{{ __('অনুমোদিত') }}</th><th>{{ __('অনুমোদনের হার') }}</th><th>{{ __('ক্রেডিট ইস্যু') }}</th></tr></thead>
                <tbody>
                @forelse ($fieldPerf as $r)
                    <tr>
                        <td>{{ $r['officer']->name }}<div class="text-xs text-slate-500">{{ $r['officer']->supervisor?->name }}</div></td>
                        <td>{{ $r['assigned'] }}</td>
                        <td>{{ $r['pending'] }}@if ($r['overdue'])<span class="text-rose-600 text-xs"> ({{ __(':n দেরি', ['n' => $r['overdue']]) }})</span>@endif</td>
                        <td>{{ $r['visits_period'] }}</td>
                        <td>{{ $r['approved'] }}</td>
                        <td>{{ $r['approval_rate'] !== null ? $r['approval_rate'] . '%' : '—' }}</td>
                        <td><x-money :amount="$r['credit_issued']" /></td>
                    </tr>
                @empty <tr><td colspan="7" class="text-center text-slate-500">{{ __('এখনো কোনো ফিল্ড অফিসার নেই') }}</td></tr> @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endif

{{-- ===== ৩. অর্ডার স্ট্যাটাস / আজকের করণীয় / দ্রুত অ্যাকশন ===== --}}
<section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
    @feature('mg.w_order_status')
    <div class="card">
        <div class="card-title">{{ __('অর্ডার স্ট্যাটাস') }}</div>
        <div class="mt-3 flex items-baseline gap-2"><span class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $statusTotal }}</span><span class="text-sm text-slate-500">{{ __('মোট অর্ডার আজ') }}</span></div>
        <div class="mt-4 flex gap-1 h-2.5">
            @foreach ($statusMeta as $key => [$color, $label])
                @if (($statusCounts[$key] ?? 0) > 0)
                    <span class="{{ $color }} h-full rounded-full" style="width: {{ $statusCounts[$key] / max(1, $statusTotal) * 100 }}%"></span>
                @endif
            @endforeach
            @if ($statusTotal === 0)<span class="w-full h-full rounded-full bg-slate-100 dark:bg-white/10"></span>@endif
        </div>
        <div class="mt-5 space-y-2.5">
            @foreach ($statusMeta as $key => [$color, $label])
                @if (($statusCounts[$key] ?? 0) > 0 || in_array($key, ['pending', 'delivered'], true))
                    <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="flex items-center justify-between text-sm hover:opacity-80">
                        <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><span class="w-2.5 h-2.5 rounded-sm {{ $color }}"></span>{{ __('status.' . $key) }}</span>
                        <span class="font-bold text-slate-900 dark:text-white">{{ $statusCounts[$key] ?? 0 }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
    @endfeature

    @feature('mg.w_todo')
    <div class="card">
        <div class="card-title">{{ __('আজকের করণীয়') }}</div>
        <div class="mt-4 space-y-2.5">
            @foreach ($todo as [$ico, $title, $url])
                <a href="{{ $url }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/70 dark:border-white/[.07] p-2.5 hover:bg-slate-50 dark:hover:bg-white/[.04] transition">
                    <span class="i3d-tile i3d-sm"><x-i3d :name="$ico" /></span>
                    <span class="flex-1 min-w-0 text-[13px] font-semibold text-slate-800 dark:text-slate-100 leading-snug">{{ $title }}</span>
                    <span class="text-xs font-bold text-brand-600 dark:text-brand-300 whitespace-nowrap">{{ __('দেখুন') }} →</span>
                </a>
            @endforeach
        </div>
    </div>
    @endfeature

    @feature('mg.w_quick')
    <div class="card">
        <div class="card-title">{{ __('দ্রুত অ্যাকশন') }}</div>
        <div class="mt-4 grid grid-cols-2 gap-2.5">
            @php
                $quick = [
                    [route('admin.orders.index', ['status' => 'pending']), 'plus', __('নতুন অর্ডার')],
                    [route('admin.installments.index'), 'tear-off_calendar', __('কিস্তি আদায়')],
                    [route('admin.shopkeepers.index', ['status' => 'pending']), 'shield', __('ভেরিফিকেশন')],
                    [route('admin.reports.index'), 'bar_chart', __('রিপোর্ট')],
                ];
                if ($isAdmin) {
                    $quick[] = [route('admin.payment-requests.index'), 'receipt', __('পেমেন্ট যাচাই')];
                    $quick[] = [route('admin.coupons.index'), 'wrapped_gift', __('কুপন')];
                }
            @endphp
            @foreach ($quick as [$url, $ico, $label])
                <a href="{{ $url }}" class="flex items-center gap-2.5 rounded-2xl border border-slate-200/70 dark:border-white/[.07] p-2.5 hover:shadow-md hover:-translate-y-0.5 transition bg-white dark:bg-white/[.02]">
                    <span class="i3d-tile i3d-sm"><x-i3d :name="$ico" /></span>
                    <span class="text-[13px] font-bold text-slate-700 dark:text-slate-200 leading-tight">{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </div>
    @endfeature
</section>

{{-- ===== ৪. শপ/পেমেন্ট ভিত্তিক বিক্রি + সাম্প্রতিক কার্যক্রম ===== --}}
<section class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    @feature('mg.w_sales')
    <div class="card">
        <div class="flex items-center justify-between gap-3">
            <div class="card-title">{{ $isAdmin ? __('শপ ভিত্তিক বিক্রি') : __('পেমেন্ট ভিত্তিক বিক্রি') }}</div>
            <div class="text-xs text-slate-500">{{ $isAdmin ? '' : $stats['shop_name'] . ' · ' }}{{ __('আজকের মোট :amount', ['amount' => $tk($stats['today_sales'])]) }}</div>
        </div>
        @php $bars = ['from-brand-500 to-violet-500', 'from-cyan-400 to-sky-500', 'from-emerald-400 to-teal-500', 'from-amber-400 to-orange-500', 'from-pink-500 to-rose-500', 'from-slate-400 to-slate-500']; @endphp
        <div class="mt-5 space-y-4">
            @forelse ($salesSplit as $i => $r)
                <div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $r['name'] }}</span>
                        <span class="font-bold text-slate-900 dark:text-white">{{ $tk($r['amount']) }}</span>
                    </div>
                    <div class="bar mt-2"><span class="bg-linear-to-r {{ $bars[$i % 6] }}" style="width: {{ max(2, $r['pct']) }}%"></span></div>
                </div>
            @empty
                <div class="text-sm text-slate-500 text-center py-6">{{ __('আজ এখনো কোনো বিক্রি নেই') }}</div>
            @endforelse
        </div>
        @if ($salesSplit)
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($salesSplit as $r)
                    <span class="badge bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200">{{ $r['name'] }} · {{ $r['pct'] }}%</span>
                @endforeach
            </div>
        @endif
    </div>
    @endfeature

    @feature('mg.w_activity')
    <div class="card">
        <div class="flex items-center justify-between">
            <div class="card-title">{{ __('সাম্প্রতিক কার্যক্রম') }}</div>
            @if ($isAdmin)<a href="{{ route('admin.activity-logs.index') }}" class="link-more text-xs!">{{ __('সব দেখুন') }} <x-icon name="arrow-right" class="w-3.5 h-3.5" /></a>@endif
        </div>
        <div class="mt-4 space-y-2.5">
            @forelse ($activities as [$ico, $text, $o])
                <a href="{{ route('admin.orders.show', $o) }}" class="flex items-center gap-3 rounded-2xl bg-slate-50 dark:bg-white/[.04] p-2.5 hover:bg-slate-100 dark:hover:bg-white/[.07] transition">
                    <span class="i3d-tile i3d-sm"><x-i3d :name="$ico" /></span>
                    <span class="flex-1 min-w-0">
                        <span class="block text-[13px] font-semibold text-slate-800 dark:text-slate-100 leading-snug">{{ $text }}</span>
                        <span class="block text-xs text-slate-500">{{ $o->order_no }} · {{ $o->updated_at?->diffForHumans() }}</span>
                    </span>
                </a>
            @empty
                <div class="text-sm text-slate-500 text-center py-6">{{ __('কিছু নেই') }}</div>
            @endforelse
        </div>
    </div>
    @endfeature
</section>

{{-- ===== ৫. সাম্প্রতিক অর্ডার ===== --}}
@feature('mg.w_recent')
<section class="card">
    <div class="flex items-center justify-between mb-4">
        <div>
            <div class="card-title">{{ __('সাম্প্রতিক অর্ডার') }}</div>
            <div class="card-sub">{{ __('সর্বশেষ :count টি অর্ডার', ['count' => $recentOrders->count()]) }}</div>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="link-more">{{ __('সব দেখুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>
    </div>
    <div class="overflow-x-auto -mx-2 px-2">
        <table class="tbl">
            <thead><tr><th>{{ __('অর্ডার নং') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('শপ') }}</th><th>{{ __('পেমেন্ট') }}</th><th>{{ __('মোট') }}</th><th>{{ __('স্ট্যাটাস') }}</th></tr></thead>
            <tbody>
            @forelse ($recentOrders as $o)
                <tr>
                    <td><a class="font-semibold text-brand-600 dark:text-brand-300 hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td>
                    <td>
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-full bg-linear-to-br from-brand-100 to-violet-100 text-brand-700 dark:from-brand-500/20 dark:to-violet-500/20 dark:text-brand-200 grid place-items-center text-xs font-bold">{{ mb_substr($o->shopkeeper->name, 0, 1) }}</span>
                            <span class="font-medium">{{ $o->shopkeeper->name }}</span>
                        </div>
                    </td>
                    <td class="text-slate-500">{{ $o->shop->name }}</td>
                    <td><x-status :value="$o->payment_type" :dot="false" /></td>
                    <td class="font-semibold"><x-money :amount="$o->total" /></td>
                    <td><x-status :value="$o->status" /></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-slate-500 py-8">{{ __('কোনো অর্ডার নেই') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endfeature
@endsection
