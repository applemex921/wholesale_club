{{--
|--------------------------------------------------------------------------
| অ্যাডমিন / শপ ম্যানেজার প্যানেলের লেআউট
|--------------------------------------------------------------------------
| বাম পাশে গাঢ় নেভি সাইডবার, উপরে হেডার (সার্চ, ভাষা, ডার্ক মোড, ঘণ্টা, ইউজার), মাঝে পেজ।
|
| কোথায় কী বদলাবেন:
|   মেনু আইটেম/ব্যাজ/নোটিফিকেশন → app/View/Composers/PanelComposer.php
|   সাইডবারের রং               → resources/css/app.css (.sidebar, .nav-link)
|   লোগো/নাম                   → নিচের "লোগো" অংশ (নাম আসে সেটিংসের company_name থেকে)
|   হেডারের বাটন                → নিচের <header> অংশ
|
| পেজে যা দেওয়া যায়:
|   @section('title', 'পেজের নাম')     → হেডার + ব্রাউজার ট্যাব
|   @section('subtitle', 'ছোট বর্ণনা') → টাইটেলের নিচে
|   @section('actions') ... @endsection → টাইটেলের ডান পাশে বাটন
|   @section('hide_title', '1')          → টাইটেল ব্লক লুকাবে (ড্যাশবোর্ডে হিরো ব্যানার আছে)
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen pb-mnav" x-data="{ menu: false }" :class="menu && 'overflow-hidden lg:overflow-auto'">
@php
    $u = auth()->user();
    $isAdmin = $u->isAdmin();
    $isField = $u->isFieldStaff() || $u->isZonalManager() || $u->isDeliveryMan() || $u->isSupplier(); // নিজস্ব প্যানেল (সার্চ/সাপোর্ট নেই)
@endphp

{{-- ===================== সাইডবার ===================== --}}
<aside data-keep-scroll="sidebar" class="sidebar fixed inset-y-0 left-0 z-40 w-[268px] flex flex-col overflow-y-auto scroll-thin transition-transform duration-300 lg:translate-x-0"
       :class="menu ? 'translate-x-0' : '-translate-x-full'">
    {{-- লোগো --}}
    <div class="flex items-center gap-3 px-5 pt-6 pb-5">
        @include('partials.brand', ['href' => route($u->homeRoute()), 'subtitle' => $isAdmin ? __('অ্যাডমিন প্যানেল') : ($isField ? $panel['subtitle'] : __('ম্যানেজার · ') . ($panel['shop']?->name ?? ''))])
        <button class="lg:hidden ml-auto text-slate-400 hover:text-white" @click="menu = false"><x-icon name="x" /></button>
    </div>

    {{-- ইউজার কার্ড --}}
    <div class="mx-4 mb-1 flex items-center gap-3 rounded-2xl bg-white/[.05] border border-white/[.06] p-3">
        <span class="relative w-10 h-10 rounded-full bg-linear-to-br from-amber-300 to-orange-500 grid place-items-center text-white font-bold">
            {{ mb_substr($u->name, 0, 1) }}
            <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-400 ring-2 ring-navy-900"></span>
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-semibold text-white truncate">{{ $u->name }}</span>
            <span class="block text-xs text-slate-400 truncate">{{ $panel['role_label'] }} · {{ __('অনলাইন') }}</span>
        </span>
    </div>
    {{-- v6.1: প্যানেল থেকে ওয়েবসাইটের হোম দেখা (নতুন ট্যাবে; আর অ্যাডমিনে ফিরে আসবে না) --}}
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="mx-4 mt-2 flex items-center justify-center gap-2 rounded-xl border border-white/10 px-3 py-2 text-xs font-bold text-slate-300 hover:bg-white/[.06] hover:text-white"><x-icon name="globe" class="w-4 h-4" /> {{ __('ওয়েবসাইট দেখুন') }} <x-icon name="external-link" class="w-3.5 h-3.5" /></a>

    @include('partials.sidebar-menu')

    {{-- নিচের কার্ড: ম্যানেজার → ভেরিফিকেশন বাকি, অ্যাডমিন → সাপোর্ট সেন্টার --}}
    <div class="px-4 pb-4 space-y-3">
        @if (! $isField && \App\Support\Features::on('mg.support'))
            @include('partials.sidebar-support', ['title' => __('সাপোর্ট টিকেট'), 'text' => $isAdmin ? __('দোকানদারদের জানানো সমস্যা দেখুন ও দ্রুত উত্তর দিন') : __('আপনার শপের দোকানদারদের সমস্যা দেখুন ও উত্তর দিন'), 'href' => route('admin.support.index'), 'button' => __('টিকেট দেখুন ও রিপ্লাই দিন')])
        @endif
        <div class="text-[11px] text-slate-500 text-center">© {{ date('Y') }} {{ \App\Support\Brand::name() }} · v5.0</div>
    </div>
</aside>
<div class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-sm lg:hidden" x-show="menu" x-cloak x-transition.opacity @click="menu = false"></div>

{{-- ===================== মূল অংশ ===================== --}}
<div class="lg:pl-[268px] min-h-screen flex flex-col">
    <header class="sticky top-0 z-20 bg-white/80 dark:bg-canvas-dark/80 backdrop-blur-xl border-b border-slate-200/70 dark:border-white/[.06]">
        <div class="h-[72px] px-4 sm:px-6 lg:px-8 flex items-center gap-1.5 sm:gap-3">
            <button class="btn-icon lg:hidden" @click="menu = true"><x-icon name="menu" /></button>

            {{-- সার্চ (দোকানদার / অর্ডার / প্রোডাক্ট) --}}
            @if (! $isField) @feature('mg.search')
                <form action="{{ route('admin.search') }}" class="hidden md:flex items-center flex-1 max-w-md relative">
                    <x-icon name="search" class="w-[18px] h-[18px] absolute left-3.5 text-slate-400" />
                    <input name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" class="input pl-10! bg-slate-50! dark:bg-slate-800/60! border-transparent!" placeholder="{{ __('দোকানদার, অর্ডার নং বা প্রোডাক্ট খুঁজুন...') }}">
                </form>
            @endfeature @endif
            <div class="flex-1 md:hidden"></div>
            <div class="hidden md:block flex-1"></div>

            @if (! $isAdmin && $panel['shop'])
                <span class="hidden xl:inline-flex items-center gap-2 rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-200 px-3 py-2 text-sm font-semibold">
                    <x-i3d name="convenience_store" class="w-5 h-5" /> {{ $panel['shop']->name }}
                </span>
            @endif
            @feature('mg.get_app') @include('partials.get-app') @endfeature
            @feature('mg.lang_toggle') @include('partials.lang-toggle') @endfeature
            @feature('mg.dark_mode') @include('partials.theme-toggle') @endfeature
            @feature('mg.notifications') @include('partials.notifications') @endfeature

            <div class="hidden sm:flex items-center gap-3 pl-3 ml-1 border-l border-slate-200 dark:border-white/10">
                <span class="w-10 h-10 rounded-full bg-linear-to-br from-brand-500 to-violet-600 grid place-items-center text-white font-bold">{{ mb_substr($u->name, 0, 1) }}</span>
                <span class="hidden lg:block leading-tight">
                    <span class="block text-sm font-bold text-slate-900 dark:text-white">{{ $u->name }}</span>
                    <span class="block text-xs text-slate-500">{{ $panel['role_label'] }}</span>
                </span>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="btn-icon hover:text-rose-600!" title="{{ __('লগআউট') }}"><x-icon name="log-out" class="w-[18px] h-[18px]" /></button>
            </form>
        </div>
    </header>

    <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        @unless (View::hasSection('hide_title'))
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="page-title">@yield('title', __('ড্যাশবোর্ড'))</h1>
                    @hasSection('subtitle')<p class="mt-1 text-sm text-slate-500 dark:text-slate-400">@yield('subtitle')</p>@endif
                </div>
                @hasSection('actions')<div class="flex flex-wrap items-center gap-2">@yield('actions')</div>@endif
            </div>
        @endunless

        @include('partials.flash')

        @yield('content')
    </main>
    @include('partials.footer')
</div>

{{-- v6.0: ফোনে নিচের ভাসমান বার (অ্যাডমিন / শপ ম্যানেজার): ড্যাশ · দোকানদার · [+ প্রোডাক্ট] · পেমেন্ট · রিপোর্ট --}}
@unless ($isField)
@php
    $mNav = array_values(array_filter([
        ['admin.dashboard', __('ড্যাশ'), 'layout-dashboard', null],
        ['admin.shopkeepers.index', __('দোকানদার'), 'store', 'mg.shopkeepers'],
        ['admin.products.create', __('প্রোডাক্ট'), 'plus', $isAdmin ? null : 'mg.product_add'],
        ['admin.orders.index', __('অর্ডার'), 'clipboard-list', 'mg.orders'],
        ['admin.reports.index', __('রিপোর্ট'), 'trending-up', 'mg.reports'],
    ], fn ($i) => ! $i[3] || \App\Support\Features::on($i[3])));
@endphp
<nav class="m-nav lg:hidden" style="grid-template-columns: repeat({{ count($mNav) }}, minmax(0, 1fr))" aria-label="{{ __('মেনু') }}">
    @foreach ($mNav as [$route, $label, $icon])
        @php $on = request()->routeIs($route) || ($route !== 'admin.dashboard' && $route !== 'admin.products.create' && request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.') . '.*')); @endphp
        @if ($icon === 'plus')
            <a href="{{ route($route) }}" aria-label="{{ __('নতুন প্রোডাক্ট') }}"><span class="bubble gold"><x-icon name="plus" /></span></a>
        @else
            <a href="{{ route($route) }}" class="{{ $on ? 'on' : '' }}"><x-icon :name="$icon" />{{ $label }}</a>
        @endif
    @endforeach
</nav>
@endunless
</body>
</html>
