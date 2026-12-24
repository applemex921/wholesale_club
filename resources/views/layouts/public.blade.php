{{-- v6.1 পাবলিক পেজের লেআউট (লগইন ছাড়া): /shop, /shop/{id}/{নাম} — SEO এর জন্য। হেডার: লোগো, অ্যাপ, ভাষা, থিম, লগইন --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>@include('partials.head')</head>
<body class="min-h-screen pb-mnav sm:pb-0">
@include('partials.body-start')
<header class="sticky top-0 z-30 bg-white/80 dark:bg-canvas-dark/80 backdrop-blur-xl border-b border-slate-200/70 dark:border-white/[.06]">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 h-[72px] flex items-center justify-between gap-2 sm:gap-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
            <img src="{{ \App\Support\Brand::logo() }}" alt="{{ \App\Support\Brand::name() }}" class="w-10 h-10 sm:w-11 sm:h-11 object-contain shrink-0">
            <span class="font-extrabold text-slate-900 dark:text-white text-lg truncate hidden sm:block">{{ \App\Support\Brand::name() }}</span>
        </a>
        <div class="flex items-center gap-1.5 sm:gap-2">
            @include('partials.get-app')
            @include('partials.lang-toggle')
            @include('partials.theme-toggle')
            @auth
                <a href="{{ route(auth()->user()->homeRoute()) }}" class="btn-primary"><x-icon name="layout-dashboard" class="w-4 h-4" /> <span class="hidden sm:inline">{{ __('ড্যাশবোর্ড') }}</span></a>
            @else
                <a href="{{ route('login') }}" class="btn">{{ __('লগইন') }}</a>
                <a href="{{ route('register') }}" class="btn-primary hidden sm:inline-flex">{{ __('রেজিস্ট্রেশন') }}</a>
            @endauth
        </div>
    </div>
</header>
<main class="max-w-7xl mx-auto px-3 sm:px-6 py-6 space-y-6">
    @include('partials.flash')
    @yield('content')
</main>
<footer class="border-t border-slate-200/70 dark:border-white/[.06] py-8 text-center text-sm text-slate-500">
    © {{ date('Y') }} {{ \App\Support\Brand::name() }} · <a href="{{ route('terms') }}" class="hover:underline">{{ __('শর্তাবলী') }}</a> · <a href="{{ route('privacy') }}" class="hover:underline">{{ __('প্রাইভেসি পলিসি') }}</a>
</footer>
<nav class="m-nav sm:hidden" style="grid-template-columns: repeat(4, minmax(0, 1fr))" aria-label="{{ __('মেনু') }}">
    <a href="{{ route('home') }}"><x-icon name="house" />{{ __('হোম') }}</a>
    <a href="{{ route('public.shop') }}" class="on"><x-icon name="store" />{{ __('শপ') }}</a>
    <a href="{{ route('register') }}"><x-icon name="user-plus" />{{ __('যোগ দিন') }}</a>
    <a href="{{ auth()->check() ? route(auth()->user()->homeRoute()) : route('login') }}"><x-icon name="user" />{{ auth()->check() ? __('প্যানেল') : __('লগইন') }}</a>
</nav>
</body>
</html>
