{{--
| সব লেআউটের <head> অংশ: মেটা, ফন্ট, ডার্ক মোড স্ক্রিপ্ট, CSS/JS।
| ফন্ট বদলাতে: এখানের Google Fonts লিংক + resources/css/app.css এর --font-sans
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#4f46e5">
<link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ rescue(fn () => \App\Support\PwaKit::appleIcon(), null, false) ?: asset('apple-touch-icon.png') }}">
@if (rescue(fn () => \App\Models\Setting::enabled('pwa_enabled') || \App\Support\PwaKit::current(), false, false))<link rel="manifest" href="{{ route('app.manifest') }}"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="{{ rescue(fn () => \App\Support\Brand::name(), 'Wholesale Club', false) }}">@endif
<title>@yield('title', __('ড্যাশবোর্ড')) — {{ rescue(fn () => \App\Models\Setting::get('company_name'), 'Wholesale Club', false) }}</title>
{{-- ব্রাউজারের "Install app" সুযোগটা পেজ লোডের শুরুতেই ধরে রাখা (পরে ধরলে মিস হতে পারে) --}}
<script>window.__pwaPrompt = null; window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); window.__pwaPrompt = e; window.dispatchEvent(new Event('pwa-ready')); });</script>
{{-- পেজ আঁকার আগেই ডার্ক/লাইট থিম বসানো, যেন রিলোডে সাদা ঝলক না দেখায় --}}
<script>
    (function () {
        try {
            if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark');
        } catch (e) {}
    })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Hind:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
