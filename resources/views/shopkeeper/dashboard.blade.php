{{--
|--------------------------------------------------------------------------
| দোকানদারের ড্যাশবোর্ড (হোম)
|--------------------------------------------------------------------------
| ডাটা আসে: app/Http/Controllers/Shopkeeper/DashboardController.php
| অংশগুলো: ০. স্লাইডার ব্যানার (partials/top-slider) + নোটিশ (partials/notices)
|          ১. হিরো + ক্রেডিট চার্ট  ২. ৪টা স্ট্যাট কার্ড  ৩. দ্রুত অ্যাকশন  ৪. ক্যাটাগরি + ট্র্যাকিং + ক্রেডিট ব্যবহার
|          ৫. কিস্তি প্ল্যান / আপনার শপ / সহায়তা  ৬. সাম্প্রতিক অর্ডার
| প্রতিটা অংশ সুপার অ্যাডমিন "ফিচার পারমিশন" (sk.w_*) থেকে লুকাতে পারে।
--}}
@extends('layouts.shop')
@section('title', __('হোম'))
@section('hide_title', '1')
@section('content')
@php
    $limit = (float) ($account->credit_limit ?? 0);
    $used = (float) ($account->credit_used ?? 0);
    $available = $account ? (float) $account->available() : 0;
    $availPct = $limit > 0 ? (int) round($available / $limit * 100) : 0;
    $usedPct = $limit > 0 ? 100 - $availPct : 0;
    $shop = $user->profile?->shop;
    $welcome = [
        'bg' => 'bg-linear-to-r from-[#6d28d9] via-[#c026d3] to-[#fb923c]',
        'chip' => __('দোকানদার পোর্টাল') . ($shop ? ' · ' . $shop->name : ''),
        'title' => __('কিনুন নিশ্চিন্তে, চুকান সহজ কিস্তিতে'),
        'sub' => __('পণ্য বাছুন, ক্রেডিটে কিনুন, নিজের সুবিধামতো পরিশোধ করুন।'),
        'pills' => [],
        'buttons' => array_values(array_filter([
            \App\Support\Features::on('sk.catalog') ? [route('catalog'), __('কেনাকাটা শুরু করুন'), 'light'] : null,
            \App\Support\Features::on('sk.orders') ? [route('orders.index'), __('আমার অর্ডার'), 'glass'] : null,
        ])),
        'icons' => ['shopping_cart', 'shopping_bags', 'wrapped_gift', 'coin'],
    ];
@endphp

{{-- v6.0: ফোনে অ্যাপের মতো হোম (বড় স্ক্রিনে নিচের আগের ডিজাইন) --}}
@include('shopkeeper.partials.mobile-home')

@include('partials.top-slider', ['role' => 'shopkeeper', 'feature' => 'sk.w_banners', 'welcome' => $welcome])
@include('partials.notices', ['feature' => 'sk.w_notices'])

{{-- ===== ১. হিরো ===== --}}
@feature('sk.w_hero')
<section class="hero hidden! lg:block!">
    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center gap-8">
        <div class="flex-1 min-w-0">
            <span class="chip"><x-icon name="house" class="w-3.5 h-3.5" /> {{ __('হোম') }} · {{ now()->translatedFormat('l, j F Y') }}</span>
            <div class="mt-5 text-white/85 text-lg font-medium">{{ __('আসসালামু আলাইকুম,') }}</div>
            <div class="mt-1 text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $user->name }}</div>
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="chip"><x-icon name="store" class="w-3.5 h-3.5" /> {{ $user->profile?->business_name ?? __('দোকান') }}</span>
                @if ($shop)<span class="chip"><x-icon name="map-pin" class="w-3.5 h-3.5" /> {{ $shop->name }}</span>@endif
            </div>
            <div class="mt-6 flex flex-wrap gap-3">
                @feature('sk.catalog')<a href="{{ route('catalog') }}" class="btn-light">{{ __('প্রোডাক্ট দেখুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endfeature
                @feature('sk.orders')<a href="{{ route('orders.index') }}" class="btn-glass"><x-icon name="clipboard-list" class="w-4 h-4" /> {{ __('আমার অর্ডার') }}</a>@endfeature
            </div>
        </div>
        <div class="glass p-5 sm:p-6 flex items-center gap-6 lg:w-[400px]">
            <x-donut :pct="$availPct" :label="__('বাকি আছে')" />
            <div class="space-y-3 min-w-0">
                <div>
                    <div class="text-xs text-white/75">{{ __('ব্যবহারযোগ্য ক্রেডিট') }}</div>
                    <div class="font-extrabold text-xl"><x-money :amount="$available" :decimals="0" /></div>
                </div>
                <div class="flex gap-5">
                    <div><div class="text-xs text-white/75">{{ __('লিমিট') }}</div><div class="font-bold"><x-money :amount="$limit" :decimals="0" /></div></div>
                    <div><div class="text-xs text-white/75">{{ __('ব্যবহৃত') }}</div><div class="font-bold"><x-money :amount="$used" :decimals="0" /></div></div>
                </div>
                @unless ($account)<div class="text-xs text-white/80">{{ __('অনুমোদনের পর ক্রেডিট চালু হবে') }}</div>@endunless
            </div>
        </div>
    </div>
</section>
@endfeature

{{-- ===== ২. স্ট্যাট কার্ড ===== --}}
@feature('sk.w_stats')
<section class="hidden lg:grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-5">
    <x-stat :label="__('মেইন ব্যালেন্স (রিচার্জ)')" i3d="purse" color="violet">
        <x-money :amount="$user->wallet_balance" />
        <x-slot:hint>
            @feature('sk.wallet')<a href="{{ route('wallet.index') }}" class="link-more text-xs!">{{ __('টপআপ / স্টেটমেন্ট') }} <x-icon name="arrow-right" class="w-3.5 h-3.5" /></a>@endfeature
        </x-slot:hint>
    </x-stat>
    <x-stat :label="__('আজ পর্যন্ত বাকি কিস্তি')" i3d="tear-off_calendar" :color="$dueToday > 0 ? 'red' : 'green'">
        <span class="{{ $dueToday > 0 ? 'text-rose-600 dark:text-rose-400' : '' }}"><x-money :amount="$dueToday" /></span>
        <x-slot:hint>
            @if ($dueToday > 0)
                @feature('sk.installments')<a href="{{ route('pay') }}" class="btn-danger btn-sm">{{ __('এখনই পরিশোধ করুন') }}</a>@endfeature
            @else
                <span class="pill-ok"><x-icon name="check" class="w-3.5 h-3.5 mr-1" />{{ __('কোনো বকেয়া নেই') }}</span>
            @endif
        </x-slot:hint>
    </x-stat>
    <x-stat :label="__('চালু কিস্তি প্ল্যান')" i3d="memo" color="blue">
        {{ $activePlans }}
        <x-slot:hint>
            @feature('sk.installments')<a href="{{ route('installments.index') }}" class="link-more text-xs!">{{ __('সব কিস্তি') }} <x-icon name="arrow-right" class="w-3.5 h-3.5" /></a>@endfeature
        </x-slot:hint>
    </x-stat>
    <x-stat :label="__('ক্রেডিট ব্যালেন্স')" i3d="credit_card" color="cyan">
        <x-money :amount="$available" :decimals="0" />
        <x-slot:hint>{{ __('লিমিট') }} <b class="text-slate-700 dark:text-slate-200"><x-money :amount="$limit" :decimals="0" /></b> · {{ __('ব্যবহৃত') }} <x-money :amount="$used" :decimals="0" /> ({{ $usedPct }}%)</x-slot:hint>
    </x-stat>
</section>
@endfeature

{{-- ===== v5.0: রিওয়ার্ড ব্যালেন্স ===== --}}
@if (\App\Models\Setting::enabled('reward_enabled'))
@feature('sk.rewards')
<a href="{{ route('rewards.index') }}" class="card flex flex-wrap items-center gap-4 bg-gradient-to-r from-violet-50 to-amber-50 dark:from-violet-500/10 dark:to-amber-500/10 hover:shadow-lg transition">
    <x-i3d name="gem_stone" class="w-12 h-12" />
    <div class="flex-1 min-w-0">
        <div class="text-xs text-slate-500">{{ __('রিওয়ার্ড ব্যালেন্স') }}</div>
        <div class="text-2xl font-extrabold"><x-money :amount="$user->reward_balance" /></div>
        <div class="text-xs text-slate-500">{{ __('টাকা রাখা, কেনাকাটা, আগাম কিস্তি ও ক্যাশব্যাকে রিওয়ার্ড — মেইন ব্যালেন্সে নিতে পারবেন') }}</div>
    </div>
    <span class="btn-primary">{{ __('রিওয়ার্ড দেখুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></span>
</a>
@endfeature
@endif

{{-- ===== ৩. দ্রুত অ্যাকশন ===== --}}
@feature('sk.w_quick')
@php
    $quick = array_filter([
        \App\Support\Features::on('sk.catalog') ? [route('catalog'), 'plus', 'blue', __('নতুন অর্ডার'), __('প্রোডাক্ট বেছে কার্টে দিন')] : null,
        \App\Support\Features::on('sk.installments') ? [route('pay'), 'tear-off_calendar', 'green', __('কিস্তি পরিশোধ'), __('আজকের কিস্তি দিন')] : null,
        \App\Support\Features::on('sk.wallet_topup') && \App\Support\Features::on('sk.wallet') ? [route('wallet.index'), 'coin', 'amber', __('ওয়ালেট টপআপ'), __('অনলাইনে টাকা যোগ করুন')] : null,
        \App\Support\Features::on('sk.statement') ? [route('statement'), 'page_facing_up', 'violet', __('স্টেটমেন্ট'), __('সব লেনদেনের হিসাব')] : null,
    ]);
@endphp
<section class="hidden lg:grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-5">
    @foreach ($quick as [$url, $icon, $color, $title, $sub])
        <a href="{{ $url }}" class="card p-3.5! sm:p-4! flex items-center gap-3 hover:-translate-y-0.5 hover:shadow-xl hover:border-brand-200 dark:hover:border-brand-500/30 transition group">
            <span class="i3d-tile"><x-i3d :name="$icon" /></span>
            <span class="flex-1 min-w-0">
                <span class="block text-sm sm:text-base font-bold text-slate-900 dark:text-white leading-tight">{{ $title }}</span>
                <span class="block text-xs text-slate-500 truncate">{{ $sub }}</span>
            </span>
            <x-icon name="chevron-right" class="hidden sm:block w-5 h-5 text-slate-300 group-hover:text-brand-500 group-hover:translate-x-0.5 transition" />
        </a>
    @endforeach
</section>
@endfeature

{{-- ===== ৪. ক্যাটাগরি + ট্র্যাকিং | ক্রেডিট ব্যবহার ===== --}}
<section class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="xl:col-span-2 space-y-5">
        @if (\App\Support\Features::on('sk.w_categories') && \App\Support\Features::on('sk.catalog'))
        <div class="card">
            <div class="flex items-center justify-between">
                <div>
                    <div class="card-title">{{ __('ক্যাটাগরি অনুযায়ী কিনুন') }}</div>
                    <div class="card-sub">{{ __('আপনার শপে যা পাওয়া যায়') }}</div>
                </div>
                @feature('sk.categories')<a href="{{ route('categories') }}" class="link-more">{{ __('সব দেখুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endfeature
            </div>
            <div class="mt-5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @forelse ($categories as $c)
                    <a href="{{ route('catalog', ['category' => $c->id]) }}" class="group rounded-2xl border border-slate-200/80 dark:border-white/[.07] p-4 text-center hover:border-brand-300 hover:shadow-lg hover:-translate-y-0.5 transition">
                        <span class="icon-tile tile-{{ $c->colorName() }} w-12! h-12! mx-auto"><x-icon :name="$c->iconName()" class="w-6! h-6!" /></span>
                        <div class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $c->name }}</div>
                        <div class="mt-0.5 text-[11px] font-semibold text-brand-600 dark:text-brand-300">{{ __('দেখুন') }} →</div>
                    </a>
                @empty
                    <div class="col-span-full text-sm text-slate-500 text-center py-6">{{ __('কোনো ক্যাটাগরি নেই') }}</div>
                @endforelse
            </div>
        </div>
        @endif

        @feature('sk.w_tracking')
        <div class="card">
            <div class="flex items-center justify-between">
                <div>
                    <div class="card-title">{{ __('অর্ডার ট্র্যাকিং') }}</div>
                    <div class="card-sub">{{ $lastOrder ? __('শেষ অর্ডার') . ' · ' . $lastOrder->order_no : __('এখনো কোনো অর্ডার নেই।') }}</div>
                </div>
                @if ($lastOrder && \App\Support\Features::on('sk.orders'))<a href="{{ route('orders.show', $lastOrder) }}" class="link-more">{{ __('বিস্তারিত') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endif
            </div>
            @php
                $steps = [
                    ['placed_at', 'check_mark_button', __('অর্ডার দেওয়া হয়েছে')],
                    ['confirmed_at', 'alarm_clock', __('কনফার্মড')],
                    ['processing_at', 'gear', __('প্রসেসিং')],
                    ['shipped_at', 'delivery_truck', __('ডেলিভারির পথে')],
                    ['delivered_at', 'package', __('ডেলিভারড')],
                ];
                $reached = $lastOrder ? collect($steps)->filter(fn ($s) => $lastOrder->{$s[0]})->count() : 0;
            @endphp
            <div class="mt-6 grid grid-cols-5 relative">
                <div class="absolute top-5 left-[10%] right-[10%] h-1 rounded-full bg-slate-100 dark:bg-white/10"></div>
                <div class="absolute top-5 left-[10%] h-1 rounded-full bg-linear-to-r from-brand-500 to-violet-500 transition-all" style="width: {{ $reached > 1 ? ($reached - 1) / 4 * 80 : 0 }}%"></div>
                @foreach ($steps as $i => [$col, $icon, $label])
                    @php $done = $lastOrder && $lastOrder->{$col}; @endphp
                    <div class="relative flex flex-col items-center text-center px-1">
                        <span class="w-11 h-11 rounded-full grid place-items-center {{ $done ? 'bg-white dark:bg-slate-800 ring-2 ring-brand-500 shadow-lg shadow-brand-500/30' : 'bg-white dark:bg-slate-800 border-2 border-slate-200 dark:border-white/10 grayscale opacity-60' }}">
                            <x-i3d :name="$icon" class="w-6 h-6" />
                        </span>
                        <span class="mt-2 text-xs font-semibold {{ $done ? 'text-slate-800 dark:text-slate-100' : 'text-slate-400' }}">{{ $label }}</span>
                        @if ($done)<span class="text-[10px] text-slate-400">{{ $lastOrder->{$col}->format('d/m, h:i A') }}</span>@endif
                    </div>
                @endforeach
            </div>
            @if ($lastOrder?->status === 'cancelled')<div class="mt-4 alert alert-error">{{ __('অর্ডারটি বাতিল হয়েছে।') }}</div>@endif
        </div>
        @endfeature
    </div>

    @feature('sk.w_credit')
    <div class="card">
        <div class="flex items-center justify-between">
            <div>
                <div class="card-title">{{ __('ক্রেডিট ব্যবহার') }}</div>
                <div class="card-sub">{{ __('আপনার ক্রেডিট লিমিটের হিসাব') }}</div>
            </div>
            @if ($account)<x-status :value="$account->status" />@endif
        </div>
        <div class="mt-6 flex justify-center"><x-donut :pct="$usedPct" :label="__('ব্যবহৃত')" :light="true" :size="150" /></div>
        <div class="mt-6 bar h-3!"><span class="bg-linear-to-r from-brand-500 to-fuchsia-500" style="width: {{ $usedPct }}%"></span></div>
        <div class="mt-5 grid grid-cols-3 gap-2 text-center">
            <div class="rounded-xl bg-slate-50 dark:bg-white/[.04] p-3">
                <div class="text-[11px] text-slate-500">{{ __('লিমিট') }}</div>
                <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white"><x-money :amount="$limit" :decimals="0" /></div>
            </div>
            <div class="rounded-xl bg-rose-50 dark:bg-rose-500/10 p-3">
                <div class="text-[11px] text-slate-500">{{ __('ব্যবহৃত') }}</div>
                <div class="mt-1 text-sm font-bold text-rose-600 dark:text-rose-300"><x-money :amount="$used" :decimals="0" /></div>
            </div>
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-3">
                <div class="text-[11px] text-slate-500">{{ __('বাকি') }}</div>
                <div class="mt-1 text-sm font-bold text-emerald-600 dark:text-emerald-300"><x-money :amount="$available" :decimals="0" /></div>
            </div>
        </div>
    </div>
    @endfeature
</section>

{{-- ===== ৫. কিস্তি প্ল্যান / আপনার শপ / সহায়তা ===== --}}
<section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    @if (\App\Support\Features::on('sk.w_plans') && \App\Support\Features::on('sk.installments'))
    <div class="card">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3"><span class="i3d-tile i3d-sm"><x-i3d name="memo" /></span><div class="card-title">{{ __('কিস্তি প্ল্যান') }}</div></div>
            <a href="{{ route('installments.index') }}" class="link-more">{{ __('সব') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>
        </div>
        <div class="mt-4 space-y-4">
            @forelse ($plans as $p)
                @php $pp = $p->total_payable > 0 ? (int) round($p->paid_amount / $p->total_payable * 100) : 0; @endphp
                <a href="{{ route('installments.show', $p) }}" class="block">
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $p->order?->order_no }}</span>
                        <span class="text-xs text-slate-500">{{ __('দৈনিক') }} <x-money :amount="$p->daily_amount" :decimals="0" /></span>
                    </div>
                    <div class="bar mt-2"><span class="bg-linear-to-r from-emerald-400 to-teal-500" style="width: {{ $pp }}%"></span></div>
                    <div class="mt-1 flex justify-between text-[11px] text-slate-500">
                        <span>{{ __('পরিশোধ') }} {{ $pp }}%</span>
                        <span>{{ __('বাকি') }} <x-money :amount="$p->remaining()" :decimals="0" /></span>
                    </div>
                </a>
            @empty
                <div class="text-center py-6">
                    <x-icon name="calendar-check" class="w-10 h-10 mx-auto text-slate-300" />
                    <div class="mt-2 text-sm text-slate-500">{{ __('কোনো চালু কিস্তি নেই') }}</div>
                </div>
            @endforelse
        </div>
    </div>
    @endif

    @feature('sk.w_shop')
    <div class="card">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3"><span class="i3d-tile i3d-sm"><x-i3d name="convenience_store" /></span><div class="card-title">{{ __('আপনার শপ') }}</div></div>
            @feature('sk.my_shop')<a href="{{ route('my-shop') }}" class="link-more">{{ __('বিস্তারিত') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endfeature
        </div>
        @if ($shop)
            <div class="mt-4 flex items-center gap-3">
                <span class="i3d-tile"><x-i3d name="house" /></span>
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 dark:text-white truncate">{{ $shop->name }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ $shop->address }}</div>
                </div>
            </div>
            <div class="mt-4 space-y-2.5 text-sm">
                <div class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><x-icon name="user-cog" class="w-4 h-4 text-slate-400" /> {{ __('ম্যানেজার') }}: <b>{{ $shop->manager?->name ?? '—' }}</b></div>
                @if ($shop->phone)<a href="tel:{{ $shop->phone }}" class="flex items-center gap-2 text-slate-600 dark:text-slate-300 hover:text-brand-600"><x-icon name="phone" class="w-4 h-4 text-slate-400" /> {{ $shop->phone }}</a>@endif
                <div class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><x-icon name="map-pin" class="w-4 h-4 text-slate-400" /> {{ $user->profile?->upazila?->label }}</div>
            </div>
        @else
            <div class="mt-4 text-sm text-slate-500">{{ __('শপ নির্ধারিত নেই') }}</div>
        @endif
    </div>
    @endfeature

    @if (\App\Support\Features::on('sk.w_help') && \App\Support\Features::on('sk.support'))
    <div class="relative overflow-hidden rounded-2xl p-6 text-white bg-linear-to-br from-brand-600 via-violet-600 to-fuchsia-600 shadow-[0_24px_48px_-24px_rgba(124,58,237,.7)]">
        <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-white/10"></div>
        <div class="absolute -left-8 -bottom-12 w-32 h-32 rounded-full bg-fuchsia-300/20 blur-xl"></div>
        <div class="relative">
            <span class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 grid place-items-center"><x-i3d name="headphone" class="w-8 h-8" /></span>
            <div class="mt-4 text-xl font-extrabold">{{ __('সহায়তা লাগবে?') }}</div>
            <p class="mt-1 text-sm text-white/80">{{ __('অর্ডার, কিস্তি বা পেমেন্ট নিয়ে যেকোনো প্রশ্নে আপনার শপ ম্যানেজার সাহায্য করবেন।') }}</p>
            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('support.create') }}" class="btn-light py-2.5!"><x-icon name="message-circle" class="w-4 h-4" /> {{ __('সাপোর্টে যোগাযোগ') }}</a>
                <a href="{{ route('support.index') }}#faq" class="btn-glass py-2.5!"><x-icon name="circle-help" class="w-4 h-4" /> {{ __('সাধারণ প্রশ্ন') }}</a>
            </div>
        </div>
    </div>
    @endif
</section>

{{-- ===== ৬. সাম্প্রতিক অর্ডার ===== --}}
@if (\App\Support\Features::on('sk.w_recent') && \App\Support\Features::on('sk.orders'))
<section class="card">
    <div class="flex items-center justify-between mb-4">
        <div>
            <div class="card-title">{{ __('সাম্প্রতিক অর্ডার') }}</div>
            <div class="card-sub">{{ __('আপনার শেষ ৫টি অর্ডার') }}</div>
        </div>
        <a href="{{ route('orders.index') }}" class="link-more">{{ __('সব দেখুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>
    </div>
    <div class="overflow-x-auto -mx-2 px-2">
        <table class="tbl">
            <thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('তারিখ') }}</th><th>{{ __('পেমেন্ট') }}</th><th>{{ __('মোট') }}</th><th>{{ __('স্ট্যাটাস') }}</th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td><a href="{{ route('orders.show', $o) }}" class="font-semibold text-brand-600 dark:text-brand-300 hover:underline">{{ $o->order_no }}</a></td>
                    <td class="text-slate-500">{{ $o->placed_at?->format('d/m/Y') }}</td>
                    <td><x-status :value="$o->payment_type" :dot="false" /></td>
                    <td class="font-semibold"><x-money :amount="$o->total" /></td>
                    <td><x-status :value="$o->status" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-slate-500 py-8">{{ __('এখনো কোনো অর্ডার নেই।') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection
