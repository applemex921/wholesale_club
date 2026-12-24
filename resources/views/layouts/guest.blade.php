{{--
|--------------------------------------------------------------------------
| লগইন / রেজিস্ট্রেশন / OTP / পাসওয়ার্ড রিসেট পেজের লেআউট
|--------------------------------------------------------------------------
| বড় স্ক্রিনে বাম পাশে গাঢ় নেভি-ইন্ডিগো ব্র্যান্ড প্যানেল, ডান পাশে ফর্ম কার্ড।
| মোবাইলে শুধু ফর্ম (উপরে লোগো)। উপরের ডানে ভাষা (বাং/EN) ও ডার্ক মোড বাটন।
|
| পেজে: @section('title'), @section('subtitle'), @section('width', 'max-w-2xl') (চওড়া ফর্ম),
|       @section('panel', 'admin') → বাম প্যানেলের লেখা অ্যাডমিনের জন্য
| বাম প্যানেলের লেখা/আইকন বদলাতে: নিচের $points অ্যারে।
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen">
@include('partials.body-start')
@php
    $company = \App\Models\Setting::get('company_name');
    $isAdminPanel = View::getSection('panel') === 'admin';
    $points = $isAdminPanel ? [
        ['layout-dashboard', __('এক নজরে পুরো ব্যবসা'), __('বিক্রি, কালেকশন, বকেয়া — সব লাইভ')],
        ['shield-check', __('দোকানদার ভেরিফিকেশন'), __('NID ও ছবি দেখে অনুমোদন')],
        ['calendar-days', __('কিস্তি ও ডিউ ট্র্যাকিং'), __('ওভারডিউ হলে সাথে সাথে জানবেন')],
        ['headset', __('সাপোর্ট টিকেট'), __('দোকানদারের প্রশ্নের উত্তর এক জায়গায়')],
    ] : [
        ['user-plus', __('সহজ রেজিস্ট্রেশন'), __('নাম, মোবাইল, ঠিকানা — OTP দিয়েই লগইন')],
        ['credit-card', __('বাকিতে পাইকারি কেনাকাটা'), __('NID অনুমোদনের পর ক্রেডিট/কিস্তি')],
        ['calendar-days', __('সহজ দৈনিক কিস্তি'), __('নিজের সুবিধামতো কিস্তি বাছাই')],
        ['wallet', __('ওয়ালেট ও অনলাইন পেমেন্ট'), __('বিকাশ, নগদ, রকেট ও সব ব্যাংকের কার্ড')],
    ];
@endphp
<div class="min-h-screen grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
    {{-- ===== বাম: ব্র্যান্ড প্যানেল ===== --}}
    <aside class="hidden lg:flex relative overflow-hidden flex-col justify-between p-12 xl:p-16 text-white bg-linear-to-br from-navy-950 via-[#1b1f5e] to-[#3b1d78]">
        <div class="absolute -top-32 -left-32 w-[28rem] h-[28rem] rounded-full bg-brand-600/30 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-24 w-[32rem] h-[32rem] rounded-full bg-fuchsia-600/25 blur-3xl"></div>
        <div class="absolute inset-0 opacity-[.07]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 28px 28px;"></div>

        <a href="{{ route('home') }}" class="relative flex items-center gap-3">
            <img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-14 h-14 object-contain drop-shadow-[0_8px_20px_rgba(139,92,246,.45)]">
            <span>
                <span class="block text-xl font-extrabold">{{ $company }}</span>
                <span class="block text-xs text-white/60">{{ $isAdminPanel ? __('অ্যাডমিন প্যানেল') : __('দোকানদারদের পাইকারি ক্লাব') }}</span>
            </span>
        </a>

        <div class="relative max-w-lg">
            <h2 class="text-4xl xl:text-5xl font-extrabold leading-tight">
                {{ $isAdminPanel ? __('আপনার পাইকারি ব্যবসা,') : __('দোকানের মাল কিনুন,') }}
                <span class="bg-linear-to-r from-amber-200 via-pink-200 to-violet-200 bg-clip-text text-transparent">{{ $isAdminPanel ? __('এক ড্যাশবোর্ডে') : __('কিস্তিতে পরিশোধ করুন') }}</span>
            </h2>
            <div class="mt-10 grid grid-cols-2 gap-4">
                @foreach ($points as [$icon, $title, $sub])
                    <div class="rounded-2xl bg-white/[.06] border border-white/10 backdrop-blur p-4">
                        <span class="w-10 h-10 rounded-xl bg-linear-to-br from-brand-500 to-violet-600 grid place-items-center shadow-lg shadow-brand-600/30"><x-icon :name="$icon" class="w-5 h-5" /></span>
                        <div class="mt-3 font-bold text-sm">{{ $title }}</div>
                        <div class="mt-0.5 text-xs text-white/60">{{ $sub }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="relative flex items-center justify-between text-xs text-white/50">
            <span>© {{ date('Y') }} {{ $company }}</span>
            <span class="flex items-center gap-1.5"><x-icon name="lock" class="w-3.5 h-3.5" /> {{ __('নিরাপদ ও এনক্রিপ্টেড') }}</span>
        </div>
    </aside>

    {{-- ===== ডান: ফর্ম ===== --}}
    <main class="relative flex flex-col min-h-screen">
        <div class="flex items-center justify-between gap-3 p-5 sm:p-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 lg:invisible min-w-0">
                <img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-11 h-11 object-contain shrink-0">
                <span class="font-extrabold text-slate-900 dark:text-white truncate hidden sm:block">{{ $company }}</span>
            </a>
            <div class="flex items-center gap-1.5 sm:gap-2">
                @unless ($isAdminPanel) @include('partials.get-app') @endunless
                @include('partials.lang-toggle')
                @include('partials.theme-toggle')
            </div>
        </div>

        <div class="flex-1 flex items-center justify-center px-4 sm:px-6 pb-10">
            <div class="w-full @yield('width', 'max-w-md')">
                <div class="mb-7">
                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">@yield('title')</h1>
                    @hasSection('subtitle')<p class="mt-2 text-slate-500 dark:text-slate-400">@yield('subtitle')</p>@endif
                </div>
                <div class="space-y-4 mb-5">@include('partials.flash', ['skipErrors' => true])</div>
                <div class="card p-6! sm:p-8!">
                    @yield('content')
                </div>
                @yield('below')
            </div>
        </div>
    </main>
</div>
</body>
</html>
