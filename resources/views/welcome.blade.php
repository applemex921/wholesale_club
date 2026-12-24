{{--
| পাবলিক হোমপেজ (/) — v5.0 (কোনো প্রোডাক্ট নেই)
|   ১. হেডার: লোগো, ভাষা, থিম, "অ্যাপ নিন" বাটন (partials/get-app), লগইন/রেজিস্ট্রেশন
|   ২. ব্যানার স্লাইডার: অ্যাডমিন → ব্যানার → জায়গা "হোম পেজ" বা "দুটোই" (না থাকলে ডিফল্ট হিরো)
|   ৩. মাঝখানে বড় Get App অংশ: যেকোনো বাটন চাপলে হেডারের একই পপআপ খোলে (open-get-app ইভেন্ট)
|      শিরোনাম/লেখা → সুপার অ্যাডমিন → ব্যবসার নিয়ম (home_getapp_title / home_getapp_text)
|   ৪. সুবিধা: দুই ব্যালেন্স, রিওয়ার্ড, লোনের মেয়াদ, জেলাভিত্তিক ডেলিভারি
| কন্ট্রোলার: app/Http/Controllers/Shopkeeper/HomeController.php
--}}
@section('title', __('দোকানদারদের পাইকারি ক্লাব'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen pb-mnav sm:pb-0">
@include('partials.body-start')
@php
    $company = \App\Models\Setting::get('company_name');
    $hasApp = $app['enabled'] && ($app['apk'] || $app['playstore'] || $app['kit']); // যেটা সেট করা আছে শুধু সেটাই
    $gaTitle = \App\Models\Setting::get('home_getapp_title') ?: __('আমাদের অ্যাপ ডাউনলোড করুন');
    $gaText = \App\Models\Setting::get('home_getapp_text') ?: __('অর্ডার, কিস্তি, রিওয়ার্ড আর অফার — সবকিছু এক অ্যাপে। মোবাইল বা কম্পিউটারে এখনই ইনস্টল করুন।');
    $count = $banners->count();
@endphp
<header class="sticky top-0 z-30 bg-white/80 dark:bg-canvas-dark/80 backdrop-blur-xl border-b border-slate-200/70 dark:border-white/[.06]">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 h-[72px] flex items-center justify-between gap-2 sm:gap-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
            <img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-10 h-10 sm:w-11 sm:h-11 object-contain shrink-0">
            <span class="font-extrabold text-slate-900 dark:text-white text-lg truncate hidden sm:block">{{ $company }}</span>
        </a>
        <div class="flex items-center gap-1.5 sm:gap-2">
            @include('partials.get-app')
            @include('partials.lang-toggle')
            @include('partials.theme-toggle')
            @auth
                <a href="{{ auth()->user()->isShopkeeper() ? route('dashboard') : route(auth()->user()->homeRoute()) }}" class="btn-primary"><x-icon name="layout-dashboard" class="w-4 h-4" /> <span class="hidden sm:inline">{{ __('ড্যাশবোর্ড') }}</span></a>
            @else
                <a href="{{ route('login') }}" class="btn hidden sm:inline-flex">{{ __('লগইন') }}</a>
                <a href="{{ route('register') }}" class="btn-primary hidden sm:inline-flex">{{ __('রেজিস্ট্রেশন') }}</a>
            @endauth
        </div>
    </div>
</header>

{{-- v6.1: অ্যাডমিন/স্টাফ লগইন অবস্থায় দোকানদারের লগইন/রেজিস্ট্রেশনে গেলে — সরাসরি অ্যাডমিনে না পাঠিয়ে এখানে জানানো --}}
@if (session('staff_notice') && auth()->check() && ! auth()->user()->isShopkeeper())
    <div class="max-w-7xl mx-auto px-3 sm:px-6 pt-4">
        <div class="alert alert-info flex-wrap"><x-icon name="info" class="w-5 h-5 shrink-0" />
            <div class="flex-1 min-w-0">{{ __('আপনি এখন :role হিসেবে লগইন আছেন (:name)। দোকানদার/কাস্টমার হিসেবে ঢুকতে আগে লগআউট করুন।', ['role' => auth()->user()->roleLabel(), 'name' => auth()->user()->name]) }}</div>
            <div class="flex gap-2"><a href="{{ route(auth()->user()->homeRoute()) }}" class="btn btn-sm">{{ __('প্যানেলে যান') }}</a>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn-primary btn-sm">{{ __('লগআউট') }}</button></form></div>
        </div>
    </div>
@endif

{{-- ===== v6.0: ফোনের হিরো (অ্যাপের মতো) — বড় স্ক্রিনে আগের ব্যানার/হিরো ===== --}}
<section class="sm:hidden px-4 pt-4">
    <div class="relative overflow-hidden rounded-[30px] p-5 text-white bg-linear-to-br from-[#6d4af2] via-[#7c4dff] to-[#a855f7] dark:from-[#1a1748] dark:via-[#221a5c] dark:to-[#2d1b69] ring-1 ring-white/15 shadow-[0_30px_60px_-30px_rgba(109,74,242,.9)]">
        <div class="absolute -top-20 -right-16 w-64 h-64 rounded-full bg-white/15 dark:bg-fuchsia-500/25 blur-3xl"></div>
        <div class="absolute -bottom-24 -left-16 w-64 h-64 rounded-full bg-amber-300/20 dark:bg-amber-400/10 blur-3xl"></div>
        <div class="relative">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 ring-1 ring-white/20 px-3 py-1 text-[11px] font-bold"><x-icon name="sparkles" class="w-3.5 h-3.5 text-amber-200" /> {{ __('দোকানদারদের হোলসেল ক্লাব') }}</span>
            <h1 class="mt-4 text-[27px] leading-[1.25] font-extrabold tracking-tight">{{ __('পাইকারি দামে কিনুন,') }}<br><span class="bg-linear-to-r from-amber-200 via-amber-300 to-pink-200 bg-clip-text text-transparent">{{ __('প্রতিদিনের কিস্তিতে শোধ করুন') }}</span></h1>
            <p class="mt-3 text-[13px] text-white/80 leading-relaxed">{{ __('আপনার জেলার শপ থেকে পণ্য নিন। মেইন ব্যালেন্স, অনলাইন বা বাকিতে কিনুন — প্রতিটি কেনায় রিওয়ার্ড।') }}</p>
            <div class="mt-5 grid grid-cols-[1.4fr_1fr] gap-2.5">
                @auth
                    <a href="{{ auth()->user()->isShopkeeper() ? route('dashboard') : route(auth()->user()->homeRoute()) }}" class="btn-gold col-span-2">{{ __('ড্যাশবোর্ড') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>
                @else
                    <a href="{{ route('register') }}" class="btn-gold">{{ __('যোগ দিন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>
                    <a href="{{ route('login') }}" class="btn-frost">{{ __('লগইন') }}</a>
                @endauth
            </div>
            {{-- কার্ড ভিজ্যুয়াল --}}
            <div class="relative mt-7 mb-2 h-[170px]">
                <div class="absolute left-6 right-2 top-0 h-[150px] rounded-3xl bg-linear-to-br from-amber-200 to-amber-400 rotate-[-6deg] opacity-90"></div>
                <div class="absolute left-0 right-4 top-4 h-[150px] rounded-3xl p-4 bg-linear-to-br from-[#4f3bd6] to-[#7c3aed] dark:from-[#2b2373] dark:to-[#4c1d95] ring-1 ring-white/25 shadow-2xl">
                    <div class="flex items-center justify-between"><span class="flex items-center gap-2 text-xs font-bold"><img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-6 h-6 object-contain">{{ $company }}</span><x-icon name="wifi" class="w-4 h-4 rotate-90 text-white/70" /></div>
                    <div class="mt-3 w-9 h-7 rounded-md bg-linear-to-br from-amber-200 to-amber-400"></div>
                    <div class="mt-2 text-[10px] text-white/70">{{ __('মেইন ব্যালেন্স') }}</div>
                    <div class="text-xl font-extrabold">৳24,500</div>
                </div>
                <span class="absolute -top-3 right-0 inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[11px] font-bold text-slate-800 shadow-lg"><x-icon name="circle-check" class="w-4 h-4 text-emerald-500" /> {{ __('আজকের কিস্তি শোধ হয়েছে') }}</span>
                <span class="absolute -bottom-2 right-6 grid place-items-center w-14 h-14 rounded-full bg-linear-to-b from-amber-200 to-amber-400 text-navy-950 text-[11px] font-extrabold leading-tight text-center shadow-lg ring-4 ring-white/20">+250<br><span class="text-[8px]">{{ __('পয়েন্ট') }}</span></span>
            </div>
        </div>
    </div>
    <div class="mt-3 grid grid-cols-3 gap-2.5">
        @foreach ([['shopping-cart', 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-200', __('পাইকারি দাম')], ['clock', 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-200', __('দৈনিক কিস্তি')], ['gift', 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-200', __('প্রতি কেনায় রিওয়ার্ড')]] as [$ic, $cl, $t])
            <div class="m-tile items-start! px-3! text-left!"><span class="{{ $cl }} w-9! h-9! rounded-xl!"><x-icon :name="$ic" class="w-4 h-4" /></span>{{ $t }}</div>
        @endforeach
    </div>
</section>

{{-- ===== ২. ব্যানার ===== --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 sm:pt-8 {{ $count > 0 ? '' : 'hidden sm:block' }}">
    @if ($count > 0)
        <div class="top-banner min-h-[260px] sm:min-h-[380px]" x-data="bannerSlider({{ $count }}, {{ $interval }})" @touchstart.passive="ts" @touchend="te" @mouseenter="stop" @mouseleave="play" aria-roledescription="carousel">
            <div class="grid h-full">
                @foreach ($banners as $k => $b)
                    <div class="[grid-area:1/1] relative banner-theme-{{ $b->theme ?: 'violet' }} p-7 pb-14 sm:p-12 flex items-center min-h-[260px] sm:min-h-[380px]" x-show="i === {{ $k }}" @if ($k) x-cloak @endif x-transition.opacity.duration.600ms>
                        @if ($b->imageUrl())
                            <img src="{{ $b->imageUrl() }}" alt="" class="absolute inset-0 w-full h-full object-cover" @if ($k) loading="lazy" @endif decoding="async">
                            <div class="absolute inset-0 bg-linear-to-r from-black/70 via-black/35 to-transparent"></div>
                        @else
                            <div class="dots-bg"></div>
                        @endif
                        <div class="relative z-10 w-full grid lg:grid-cols-[1.2fr_1fr] gap-8 items-center">
                            <div class="max-w-2xl">
                                <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight">{{ $b->title }}</h1>
                                @if ($b->subtitle)<p class="mt-3 text-base sm:text-lg text-white/85">{{ $b->subtitle }}</p>@endif
                                <div class="mt-6 flex flex-wrap gap-3">
                                    @if ($b->link_url)<a href="{{ $b->link_url }}" class="btn-light">{{ $b->button_text ?: __('এখনই দেখুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endif
                                    @guest @unless ($b->link_url)<a href="{{ route('register') }}" class="btn-light">{{ __('এখনই যোগ দিন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endunless @endguest
                                    {{-- v5.2: "অ্যাপ নিন" → হেডারের একই Get App পপআপ (অ্যাপের ভেতরে $hasApp = false, তাই দেখায় না) --}}
                                    @if ($hasApp && $b->show_app_button)<button type="button" class="btn-glass get-app-wrap" @click="$dispatch('open-get-app')"><x-icon name="download" class="w-4 h-4" /> {{ __('অ্যাপ নিন') }}</button>@endif
                                </div>
                            </div>
                            @if ($side = $b->sideLogoUrl())
                                <div class="relative hidden sm:grid place-items-center">
                                    <div class="absolute w-64 h-64 lg:w-72 lg:h-72 rounded-full bg-white/10 blur-2xl"></div>
                                    <img src="{{ $side }}" alt="" class="relative w-40 h-40 lg:w-56 lg:h-56 object-contain drop-shadow-2xl" @if ($k) loading="lazy" @endif>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($count > 1)
                <div class="absolute bottom-4 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5">
                    @for ($d = 0; $d < $count; $d++)
                        <button type="button" class="slider-dot w-2" :class="i === {{ $d }} && 'on'" @click="go({{ $d }})" aria-label="{{ __('স্লাইড') }} {{ $d + 1 }}"></button>
                    @endfor
                </div>
                <button type="button" @click="prev(); play()" class="hidden md:grid absolute right-16 bottom-4 z-20 w-10 h-10 place-items-center rounded-full bg-black/25 hover:bg-black/40 text-white" aria-label="{{ __('আগের') }}"><x-icon name="chevron-left" class="w-5 h-5" /></button>
                <button type="button" @click="next(); play()" class="hidden md:grid absolute right-4 bottom-4 z-20 w-10 h-10 place-items-center rounded-full bg-black/25 hover:bg-black/40 text-white" aria-label="{{ __('পরের') }}"><x-icon name="chevron-right" class="w-5 h-5" /></button>
            @endif
        </div>
    @else
        <div class="hero p-8! sm:p-12!">
            <div class="relative z-10 grid lg:grid-cols-[1.2fr_1fr] gap-10 items-center">
                <div>
                    <span class="chip"><x-icon name="sparkles" class="w-3.5 h-3.5" /> {{ __('দোকানদারদের পাইকারি ক্লাব') }}</span>
                    <h1 class="mt-5 text-4xl sm:text-5xl font-extrabold leading-tight">{{ __('পাইকারি দামে মাল কিনুন,') }}<br><span class="text-amber-200">{{ __('দাম দিন দৈনিক কিস্তিতে') }}</span></h1>
                    <p class="mt-4 text-white/85 max-w-xl">{{ __('নিজের জেলার শপ থেকে মাল নিন। মেইন ব্যালেন্স, অনলাইন বা ক্রেডিটে কিনুন — প্রতিটি কেনাকাটায় রিওয়ার্ড।') }}</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        @guest<a href="{{ route('register') }}" class="btn-light">{{ __('এখনই যোগ দিন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endguest
                        @if ($hasApp)<button type="button" class="btn-glass get-app-wrap" @click="$dispatch('open-get-app')" x-data><x-icon name="download" class="w-4 h-4" /> {{ __('অ্যাপ নিন') }}</button>@endif
                    </div>
                </div>
                <div class="relative hidden lg:grid place-items-center">
                    <div class="absolute w-72 h-72 rounded-full bg-white/10 blur-2xl"></div>
                    <img src="{{ \App\Support\Brand::logo() }}" alt="" class="relative w-56 h-56 object-contain drop-shadow-2xl">
                </div>
            </div>
        </div>
    @endif
</section>

{{-- ===== ৩. বড় Get App অংশ — অ্যাপের ভেতরে (APK / WebView / ইনস্টল করা অ্যাপ) পুরো অংশটাই দেখায় না ===== --}}
@unless (\App\Support\Brand::inApp())
<section class="get-app-wrap max-w-7xl mx-auto px-4 sm:px-6 py-12 sm:py-16" x-data>
    <div class="relative overflow-hidden rounded-[2rem] bg-linear-to-br from-[#1e1b4b] via-[#3730a3] to-[#7c3aed] text-white shadow-2xl shadow-indigo-900/30">
        <div class="absolute -left-20 -top-20 w-80 h-80 rounded-full bg-fuchsia-500/30 blur-3xl"></div>
        <div class="absolute -right-16 -bottom-24 w-96 h-96 rounded-full bg-sky-400/25 blur-3xl"></div>
        <div class="dots-bg opacity-40"></div>
        <div class="relative grid lg:grid-cols-[1.15fr_1fr] gap-10 items-center p-8 sm:p-14">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-xs font-bold backdrop-blur"><span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> {{ __('ফ্রি ডাউনলোড') }}</span>
                <h2 class="mt-5 text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight">{{ $gaTitle }}</h2>
                <p class="mt-4 text-base sm:text-lg text-white/80 max-w-xl">{{ $gaText }}</p>
                <div class="mt-6 grid sm:grid-cols-2 gap-3 max-w-xl text-sm">
                    @foreach ([['zap', __('এক ট্যাপে অর্ডার')], ['bell', __('কিস্তি ও অফারের নোটিফিকেশন')], ['gift', __('রিওয়ার্ড ও ক্যাশব্যাক')], ['shield-check', __('নিরাপদ লগইন')]] as [$ic, $t])
                        <div class="flex items-center gap-2.5"><span class="w-8 h-8 rounded-lg bg-white/15 grid place-items-center"><x-icon :name="$ic" class="w-4 h-4" /></span>{{ $t }}</div>
                    @endforeach
                </div>
                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($hasApp)
                        @if ($app['apk'])
                            <a href="{{ $app['apk'] }}" class="group inline-flex items-center gap-3 rounded-2xl bg-white text-slate-900 px-5 py-3 shadow-xl hover:-translate-y-0.5 transition">
                                <x-i3d name="mobile_phone_with_arrow" class="w-9 h-9" />
                                <span class="text-left leading-tight"><span class="block text-[11px] text-slate-500 font-semibold">{{ __('Android ফোনের জন্য') }}</span><span class="block font-extrabold">{{ __('ফোনের অ্যাপ') }}</span></span>
                            </a>
                        @endif
                        @if ($app['kit'])
                            <button type="button" @click="$dispatch('install-web')" class="group inline-flex items-center gap-3 rounded-2xl {{ $app['apk'] ? 'bg-black/40 border border-white/20' : 'bg-white text-slate-900 shadow-xl' }} px-5 py-3 hover:-translate-y-0.5 transition">
                                <x-i3d name="mobile_phone_with_arrow" class="w-9 h-9" />
                                <span class="text-left leading-tight"><span class="block font-extrabold">{{ __('ডাউনলোড অ্যাপ') }}</span></span>
                            </button>
                        @endif
                        @if ($app['playstore'])
                            <a href="{{ $app['playstore'] }}" target="_blank" rel="noopener" class="group inline-flex items-center gap-3 rounded-2xl bg-black/40 border border-white/20 px-5 py-3 hover:-translate-y-0.5 transition">
                                <svg viewBox="0 0 24 24" class="w-8 h-8"><path fill="#34A853" d="M3.6 1.8 13.8 12 3.6 22.2c-.4-.2-.6-.6-.6-1.1V2.9c0-.5.2-.9.6-1.1z"/><path fill="#FBBC04" d="m17.2 8.6-3.4 3.4 3.4 3.4 3.8-2.2c.7-.4.7-1.5 0-1.9z"/><path fill="#4285F4" d="M3.6 1.8c.3-.2.8-.2 1.2 0l12.4 6.8-3.4 3.4z"/><path fill="#EA4335" d="m13.8 12 3.4 3.4-12.4 6.8c-.4.2-.9.2-1.2 0z"/></svg>
                                <span class="text-left leading-tight"><span class="block text-[11px] text-white/70 font-semibold">{{ __('Google Play Store থেকে') }}</span><span class="block font-extrabold">{{ __('ডাউনলোড') }}</span></span>
                            </a>
                        @endif
                    @else
                        @guest<a href="{{ route('register') }}" class="btn-light">{{ __('এখনই যোগ দিন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>@endguest
                        <span class="text-sm text-white/70 self-center">{{ __('অ্যাপ শীঘ্রই আসছে — ততক্ষণ ব্রাউজারেই ব্যবহার করুন।') }}</span>
                    @endif
                </div>
            </div>
            {{-- ফোন মকআপ --}}
            <div class="relative grid place-items-center py-4">
                <div class="absolute w-72 h-72 sm:w-96 sm:h-96 rounded-full bg-white/10"></div>
                <div class="relative w-[230px] sm:w-[260px] aspect-[9/18.5] rounded-[2.6rem] bg-slate-950 p-2.5 shadow-2xl ring-1 ring-white/20 rotate-[-4deg] hover:rotate-0 transition duration-500">
                    <div class="absolute top-3 left-1/2 -translate-x-1/2 w-20 h-5 rounded-full bg-black z-10"></div>
                    <div class="h-full w-full rounded-[2.1rem] overflow-hidden bg-linear-to-b from-indigo-50 to-white dark:from-slate-800 dark:to-slate-900 text-slate-900 dark:text-white">
                        <div class="px-4 pt-9 pb-4 bg-linear-to-br from-[#3a55f5] to-[#7c3aed] text-white">
                            <div class="flex items-center gap-2"><img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-7 h-7 object-contain"><span class="text-xs font-bold truncate">{{ $company }}</span></div>
                            <div class="mt-3 text-[10px] text-white/75">{{ __('মেইন ব্যালেন্স') }}</div>
                            <div class="text-xl font-extrabold">৳ 12,450</div>
                            <div class="mt-2 grid grid-cols-2 gap-1.5 text-[9px]">
                                <div class="rounded-lg bg-white/15 px-2 py-1">{{ __('ক্রেডিট') }}<div class="font-bold text-[11px]">৳ 25,000</div></div>
                                <div class="rounded-lg bg-white/15 px-2 py-1">{{ __('রিওয়ার্ড') }}<div class="font-bold text-[11px]">৳ 320</div></div>
                            </div>
                        </div>
                        <div class="p-3 grid grid-cols-3 gap-2">
                            @foreach (['shopping_bags', 'tear-off_calendar', 'gem_stone', 'delivery_truck', 'money_bag', 'bell'] as $ic)
                                <div class="aspect-square rounded-xl bg-white dark:bg-white/5 shadow-sm grid place-items-center"><x-i3d :name="$ic" class="w-8 h-8" /></div>
                            @endforeach
                        </div>
                        <div class="mx-3 rounded-xl bg-amber-100 dark:bg-amber-500/15 p-2.5 text-[10px] font-semibold text-amber-900 dark:text-amber-200 flex items-center gap-2"><x-i3d name="wrapped_gift" class="w-6 h-6" /> {{ __('আজকের অফার দেখুন') }}</div>
                    </div>
                </div>
                <x-i3d name="sparkles" class="absolute top-2 right-8 w-10 h-10 animate-bounce" />
            </div>
        </div>
    </div>
</section>
@endunless

{{-- ===== ৪. সুবিধা ===== --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-14 {{ \App\Support\Brand::inApp() ? 'pt-10' : '' }}">
    <div class="text-center max-w-2xl mx-auto">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('কেন আমাদের সাথে কিনবেন') }}</h2>
        <p class="mt-2 text-slate-500">{{ __('আপনার জেলার নিজস্ব শপ থেকে মাল, সহজ কিস্তি আর প্রতিটি লেনদেনে রিওয়ার্ড।') }}</p>
    </div>
    <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @php
            $tenorText = $tenors ? collect($tenors)->pluck('days')->map(fn ($d) => __(':d দিন', ['d' => $d]))->implode(' / ') : __('দৈনিক কিস্তি');
            $features = [
                ['purse', 'from-violet-500 to-indigo-600', __('দুই ব্যালেন্স'), __('মেইন ব্যালেন্সে রিচার্জ করে কিনুন, আর লেনদেনের সাথে বাড়তে থাকা ক্রেডিট ব্যালেন্স।')],
                ['gem_stone', 'from-amber-400 to-rose-500', __('রিওয়ার্ড'), __('টাকা রাখা, কেনাকাটা, আগাম কিস্তি ও ক্যাশব্যাক — সব থেকে রিওয়ার্ড।')],
                ['tear-off_calendar', 'from-emerald-500 to-teal-600', __('লোনের মেয়াদ'), $tenorText . ' — ' . __('ডেলিভারির পর থেকে কিস্তি শুরু।')],
                ['delivery_truck', 'from-sky-500 to-blue-600', __('জেলাভিত্তিক ডেলিভারি'), __('৬৪ জেলায় নিজস্ব শপ ও ডেলিভারি ম্যান — আপনার জেলার প্রোডাক্টই দেখবেন।')],
            ];
        @endphp
        @foreach ($features as [$ic, $grad, $t, $d])
            <div class="card group hover:-translate-y-1 hover:shadow-xl transition">
                <span class="w-14 h-14 rounded-2xl grid place-items-center bg-linear-to-br {{ $grad }} shadow-lg"><x-i3d :name="$ic" class="w-9 h-9" /></span>
                <div class="mt-4 font-extrabold text-slate-900 dark:text-white">{{ $t }}</div>
                <div class="mt-1 text-sm text-slate-500">{{ $d }}</div>
            </div>
        @endforeach
    </div>
    @guest
        <div class="mt-10 card flex flex-col sm:flex-row items-center justify-between gap-4 bg-linear-to-r from-brand-50 to-violet-50 dark:from-brand-500/10 dark:to-violet-500/10">
            <div><div class="font-extrabold text-lg">{{ __('আজই যোগ দিন') }}</div><div class="text-sm text-slate-500">{{ __('রেজিস্ট্রেশনের সময় আপনার জেলা বাছাই করুন — সেই জেলার প্রোডাক্ট ও অফার দেখবেন।') }}</div></div>
            <div class="flex gap-2"><a href="{{ route('login') }}" class="btn">{{ __('লগইন') }}</a><a href="{{ route('register') }}" class="btn-primary">{{ __('রেজিস্ট্রেশন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a></div>
        </div>
    @endguest
</section>

<footer class="border-t border-slate-200/70 dark:border-white/[.06] py-8 text-center text-sm text-slate-500">
    © {{ date('Y') }} {{ $company }} · v5.0 @if (\App\Models\Setting::get('company_phone')) · {{ \App\Models\Setting::get('company_phone') }}@endif
</footer>

{{-- v6.0: ফোনের নিচের ভাসমান বার (মাঝে + = যোগ দিন / কার্ট)
     v6.1: অ্যাডমিন/স্টাফ লগইন থাকলে বাটনগুলো আর লুকিয়ে অ্যাডমিন প্যানেলে নিয়ে যায় না — স্পষ্ট "প্যানেল" আর "লগআউট" --}}
@php $me = auth()->user(); $sk = $me?->isShopkeeper(); @endphp
<nav class="m-nav sm:hidden" style="grid-template-columns: repeat(5, minmax(0, 1fr))" aria-label="{{ __('মেনু') }}">
    <a href="{{ route('home') }}" class="on"><x-icon name="house" />{{ __('হোম') }}</a>
    @if ($me && ! $sk)
        <a href="{{ \App\Models\Setting::enabled('seo_public_products') ? route('public.shop') : route('home') }}"><x-icon name="store" />{{ __('শপ') }}</a>
        <a href="{{ route($me->homeRoute()) }}" aria-label="{{ __('প্যানেল') }}"><span class="bubble gold"><x-icon name="layout-dashboard" /></span></a>
        <a href="{{ route($me->homeRoute()) }}"><x-icon name="shield-check" />{{ __('প্যানেল') }}</a>
        <form method="POST" action="{{ route('admin.logout') }}" class="contents">@csrf<button class="flex flex-col items-center justify-center gap-0.5 h-16 text-[10.5px] leading-none font-bold text-slate-500 dark:text-slate-400"><x-icon name="log-out" class="w-[21px] h-[21px]" />{{ __('লগআউট') }}</button></form>
    @else
    <a href="{{ $sk ? route('catalog') : (\App\Models\Setting::enabled('seo_public_products') ? route('public.shop') : route('login')) }}"><x-icon name="store" />{{ __('শপ') }}</a>
    <a href="{{ $me ? route('cart.index') : route('register') }}" aria-label="{{ $me ? __('কার্ট') : __('যোগ দিন') }}"><span class="bubble gold"><x-icon name="{{ $sk ? 'shopping-cart' : 'plus' }}" /></span></a>
    <a href="{{ $sk ? route('wallet.index') : route('login') }}"><x-icon name="wallet" />{{ __('ওয়ালেট') }}</a>
    <a href="{{ $me ? route('profile') : route('login') }}"><x-icon name="user" />{{ $me ? __('প্রোফাইল') : __('লগইন') }}</a>
    @endif
</nav>
</body>
</html>
