{{--
|--------------------------------------------------------------------------
| দোকানদারের প্যানেলের লেআউট
|--------------------------------------------------------------------------
| বাম পাশে সাইডবার (মেনু + ক্রেডিট ব্যবহার + সহায়তা কার্ড), উপরে হেডার
| (সার্চ, ওয়ালেট, কার্ট, ভাষা, ডার্ক মোড, ঘণ্টা, ইউজার), মোবাইলে নিচে ৫টা বাটনের বার।
|
| কোথায় কী বদলাবেন:
|   মেনু আইটেম/ব্যাজ/নোটিফিকেশন → app/View/Composers/PanelComposer.php (shopMenu অংশ)
|   রং / কার্ড / বাটনের ডিজাইন     → resources/css/app.css
|   মোবাইলের নিচের বার             → এই ফাইলের একদম নিচে $bottom অ্যারে
| পেজে: @section('title'), @section('subtitle'), @section('actions'), @section('hide_title', '1')
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen pb-mnav" x-data="{ menu: false }">
@include('partials.body-start')
@use('App\Support\Features')
@php
    $u = auth()->user();
    $limit = $panel['credit_limit'];
    $used = $panel['credit_used'];
    $usedPct = $limit > 0 ? min(100, round($used / $limit * 100)) : 0;
@endphp

{{-- ===================== সাইডবার ===================== --}}
<aside data-keep-scroll="sidebar" class="sidebar fixed inset-y-0 left-0 z-40 w-[268px] flex flex-col overflow-y-auto scroll-thin transition-transform duration-300 lg:translate-x-0"
       :class="menu ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex items-center gap-3 px-5 pt-6 pb-5">
        @include('partials.brand', ['href' => route('dashboard'), 'subtitle' => __('দোকানদার পোর্টাল')])
        <button class="lg:hidden ml-auto text-slate-400 hover:text-white" @click="menu = false"><x-icon name="x" /></button>
    </div>

    <div class="mx-4 mb-1 flex items-center gap-3 rounded-2xl bg-white/[.05] border border-white/[.06] p-3">
        <span class="relative w-10 h-10 rounded-full bg-linear-to-br from-emerald-300 to-teal-600 grid place-items-center text-white font-bold">
            {{ mb_substr($u->name, 0, 1) }}
            <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-400 ring-2 ring-navy-900"></span>
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-semibold text-white truncate">{{ $u->name }}</span>
            <span class="block text-xs text-slate-400 truncate">{{ $panel['role_label'] }}@if ($u->profile?->shop) · {{ $u->profile->shop->name }}@endif</span>
        </span>
    </div>

    @include('partials.sidebar-menu')

    <div class="px-4 pb-4 space-y-3">
        @if ($limit > 0)
            <div class="rounded-2xl bg-white/[.05] border border-white/[.08] p-4">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">{{ __('ক্রেডিট ব্যবহার') }}</span>
                    <span class="font-bold text-white">{{ $usedPct }}%</span>
                </div>
                <div class="mt-2 h-2 rounded-full bg-white/10 overflow-hidden"><span class="block h-full rounded-full bg-linear-to-r from-brand-400 to-fuchsia-500" style="width: {{ $usedPct }}%"></span></div>
                <div class="mt-2 text-[11px] text-slate-400"><x-money :amount="$used" :decimals="0" /> / <x-money :amount="$limit" :decimals="0" /></div>
            </div>
        @endif
        @if (Features::on('sk.support'))
            @include('partials.sidebar-support', ['title' => __('সাপোর্ট লাগবে?'), 'text' => __('সমস্যা জানাতে ‘নেট সাপোর্ট’-এ ক্লিক করুন'), 'href' => route('support.create'), 'button' => __('নেট সাপোর্ট')])
        @endif
        <div class="text-[11px] text-slate-500 text-center">© {{ date('Y') }} {{ \App\Support\Brand::name() }} · v3.0</div>
    </div>
</aside>
<div class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-sm lg:hidden" x-show="menu" x-cloak x-transition.opacity @click="menu = false"></div>

{{-- ===================== মূল অংশ ===================== --}}
<div class="lg:pl-[268px] min-h-screen flex flex-col">
    <header class="sticky top-0 z-20 bg-white/80 dark:bg-canvas-dark/80 backdrop-blur-xl border-b border-slate-200/70 dark:border-white/[.06]">
        <div class="h-[72px] px-4 sm:px-6 lg:px-8 flex items-center gap-1.5 sm:gap-3">
            <button class="btn-icon lg:hidden" @click="menu = true"><x-icon name="menu" /></button>

            @if (Features::on('sk.search') && Features::on('sk.catalog'))
                <form action="{{ route('catalog') }}" class="hidden md:flex items-center flex-1 max-w-md relative">
                    <x-icon name="search" class="w-[18px] h-[18px] absolute left-3.5 text-slate-400" />
                    <input name="q" value="{{ request()->routeIs('catalog') ? request('q') : '' }}" class="input pl-10! bg-slate-50! dark:bg-slate-800/60! border-transparent!" placeholder="{{ __('প্রোডাক্ট খুঁজুন...') }}">
                </form>
            @endif
            <div class="flex-1"></div>

            @feature('sk.wallet')
                <a href="{{ route('wallet.index') }}" class="hidden sm:inline-flex items-center gap-2 rounded-xl bg-violet-50 text-violet-800 dark:bg-violet-500/10 dark:text-violet-200 px-3 py-2 text-sm font-bold">
                    <x-i3d name="purse" class="w-5 h-5" /> <x-money :amount="$u->wallet_balance" />
                </a>
            @endfeature
            @feature('sk.catalog')
                <a href="{{ route('cart.index') }}" class="btn-primary relative px-3! sm:px-4!">
                    <x-icon name="shopping-cart" class="w-[18px] h-[18px]" /><span class="hidden sm:inline">{{ __('কার্ট') }}</span>
                    @if ($panel['cart_count'])<span class="absolute -top-2 -right-2 count-badge bg-rose-500 text-white ring-2 ring-white dark:ring-slate-900">{{ $panel['cart_count'] }}</span>@endif
                </a>
            @endfeature
            @feature('sk.get_app') @include('partials.get-app') @endfeature
            @feature('sk.lang_toggle') @include('partials.lang-toggle') @endfeature
            @feature('sk.dark_mode') @include('partials.theme-toggle') @endfeature
            @feature('sk.notifications') @include('partials.notifications') @endfeature

            <a href="{{ route('profile') }}" class="hidden md:flex items-center gap-3 pl-3 ml-1 border-l border-slate-200 dark:border-white/10">
                <span class="w-10 h-10 rounded-full bg-linear-to-br from-emerald-400 to-teal-600 grid place-items-center text-white font-bold">{{ mb_substr($u->name, 0, 1) }}</span>
                <span class="hidden xl:block leading-tight">
                    <span class="block text-sm font-bold text-slate-900 dark:text-white">{{ $u->name }}</span>
                    <span class="block text-xs text-slate-500">{{ $panel['role_label'] }}</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn-icon hover:text-rose-600!" title="{{ __('লগআউট') }}"><x-icon name="log-out" class="w-[18px] h-[18px]" /></button>
            </form>
        </div>
    </header>

    <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        @if ($u->profile && ! $u->profile->isApproved())
            <div class="alert alert-warn">
                <x-icon name="{{ $u->profile->verification_status === 'rejected' ? 'circle-x' : 'hourglass' }}" class="w-5 h-5 mt-px" />
                <div>
                    @if ($u->profile->verification_status === 'rejected')
                        {{ __('আপনার অ্যাকাউন্ট অনুমোদন হয়নি। কারণ:') }} {{ $u->profile->rejection_reason }}। {{ __('অফিসে যোগাযোগ করুন।') }}
                    @else
                        <b>{{ __('আপনার অ্যাকাউন্ট এখনো যাচাই হয়নি।') }}</b> {{ __('অ্যাডমিন যাচাই করে অনুমোদন দিলে এখানে জানিয়ে দেওয়া হবে, SMS ও যাবে।') }}
                    @endif
                </div>
            </div>
        @elseif ($u->profile && ! $u->isCustomer() && $u->profile->verified_at?->gt(now()->subDays(7)) && $u->profile->verified_by)
            {{-- v6.1: অ্যাডমিন দোকানদারের অ্যাকাউন্ট অনুমোদন দেওয়ার পর ৭ দিন উপরে সবুজ লেখা --}}
            <div class="alert alert-success" x-data="{ open: localStorage.getItem('wc-verified-seen-{{ $u->id }}') !== '1' }" x-show="open">
                <x-icon name="badge-check" class="w-5 h-5 mt-px" />
                <div class="flex-1"><b>{{ __('আপনার অ্যাকাউন্ট যাচাই হয়েছে।') }}</b> {{ __('এখন সব সুবিধা ব্যবহার করতে পারবেন।') }}</div>
                <button type="button" class="text-xs font-semibold opacity-70 hover:opacity-100" @click="open = false; localStorage.setItem('wc-verified-seen-{{ $u->id }}', '1')">✕</button>
            </div>
        @endif

        @unless (View::hasSection('hide_title'))
            @hasSection('title')
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 class="page-title">@yield('title')</h1>
                        @hasSection('subtitle')<p class="mt-1 text-sm text-slate-500 dark:text-slate-400">@yield('subtitle')</p>@endif
                    </div>
                    @hasSection('actions')<div class="flex flex-wrap items-center gap-2">@yield('actions')</div>@endif
                </div>
            @endif
        @endunless

        @include('partials.flash')

        @yield('content')
    </main>
    @include('partials.footer')
</div>

{{-- মোবাইলের নিচের ভাসমান বার (v6.0): পণ্য · অর্ডার · [হোম বাবল] · কিস্তি · ওয়ালেট --}}
@php
    $bottom = array_values(array_filter([
        ['catalog', __('পণ্য'), 'shopping-bag', 'sk.catalog'],
        ['orders.index', __('অর্ডার'), 'clipboard-list', 'sk.orders'],
        ['dashboard', __('হোম'), 'house', null],
        ['installments.index', __('কিস্তি'), 'calendar-days', 'sk.installments'],
        ['wallet.index', __('ওয়ালেট'), 'wallet', 'sk.wallet'],
    ], fn ($i) => ! $i[3] || Features::on($i[3])));
@endphp
@unless (View::hasSection('hide_mnav')) {{-- চেকআউটে নিচে নিজের "অর্ডার করুন" বার থাকে, তাই মেনু লুকানো --}}
<nav class="m-nav lg:hidden" style="grid-template-columns: repeat({{ count($bottom) }}, minmax(0, 1fr))" aria-label="{{ __('মেনু') }}">
    @foreach ($bottom as [$route, $label, $icon])
        @php $on = request()->routeIs($route) || ($route !== 'dashboard' && request()->routeIs(\Illuminate\Support\Str::before($route, '.') . '.*')); @endphp
        @if ($route === 'dashboard')
            <a href="{{ route($route) }}" class="{{ $on ? 'on' : '' }}" aria-label="{{ $label }}"><span class="bubble"><x-icon :name="$icon" /></span><span class="sr-only">{{ $label }}</span></a>
        @else
            <a href="{{ route($route) }}" class="{{ $on ? 'on' : '' }}"><x-icon :name="$icon" />{{ $label }}</a>
        @endif
    @endforeach
</nav>
@endunless
</body>
</html>
