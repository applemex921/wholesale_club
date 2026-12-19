{{-- এরর পেজের কমন ডিজাইন (403, 404, 419, 429, 500, ফিচার বন্ধ)। --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen grid place-items-center p-6">
    <div class="card max-w-md w-full text-center p-10!">
        <span class="icon-tile tile-@yield('color', 'indigo') w-16! h-16! rounded-2xl! mx-auto"><x-icon :name="View::yieldContent('icon', 'circle-alert')" class="w-8! h-8!" /></span>
        <div class="mt-5 text-5xl font-extrabold bg-linear-to-r from-brand-600 to-violet-600 bg-clip-text text-transparent">@yield('code')</div>
        <h1 class="mt-3 text-xl font-bold text-slate-900 dark:text-white">@yield('message')</h1>
        <p class="mt-2 text-sm text-slate-500">@yield('hint')</p>
        <div class="mt-7 flex justify-center gap-2">
            <a href="javascript:history.back()" class="btn"><x-icon name="arrow-left" class="w-4 h-4" /> {{ __('পেছনে যান') }}</a>
            <a href="{{ auth()->check() ? (auth()->user()->isShopkeeper() ? route('dashboard') : route('admin.dashboard')) : url('/') }}" class="btn-primary"><x-icon name="house" class="w-4 h-4" /> {{ __('হোমে যান') }}</a>
        </div>
    </div>
</body>
</html>
