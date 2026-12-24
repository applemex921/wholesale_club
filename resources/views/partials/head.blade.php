{{--
| সব লেআউটের <head> অংশ: মেটা, ফন্ট, ডার্ক মোড স্ক্রিপ্ট, CSS/JS।
| ফন্ট বদলাতে: এখানের Google Fonts লিংক + resources/css/app.css এর --font-sans
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@auth<meta name="wc-auth" content="1">@endauth
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#4f46e5">
<link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ rescue(fn () => \App\Support\PwaKit::appleIcon(), null, false) ?: asset('apple-touch-icon.png') }}">
@if (rescue(fn () => \App\Models\Setting::enabled('pwa_enabled') || \App\Support\PwaKit::current(), false, false))<link rel="manifest" href="{{ route('app.manifest') }}"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="{{ rescue(fn () => \App\Support\Brand::name(), 'Wholesale Club', false) }}">@endif
{{-- v6.1 SEO + Pixel/GA (সুপার অ্যাডমিন → SEO ও ট্র্যাকিং) — App\Support\Seo --}}
@php
    $__seo = rescue(function () {
        $t = \App\Support\Seo::title(trim(View::yieldContent('title', __('ড্যাশবোর্ড'))));
        return ['title' => $t, 'desc' => \App\Support\Seo::description(trim(View::yieldContent('meta_description')) ?: null), 'img' => \App\Support\Seo::image(trim(View::yieldContent('meta_image')) ?: null),
            'robots' => \App\Support\Seo::robots(), 'page' => \App\Support\Seo::page(), 'site' => \App\Support\Seo::siteName(), 'track' => \App\Support\Seo::tracking(), 'pixel' => \App\Support\Seo::pixelId(),
            'ga' => trim((string) \App\Models\Setting::get('ga4_id')), 'gtm' => trim((string) \App\Models\Setting::get('gtm_id')), 'kw' => (string) \App\Models\Setting::get('seo_keywords')];
    }, null, false);
@endphp
@if ($__seo)
<title>{{ $__seo['title'] }}</title>
<meta name="description" content="{{ $__seo['desc'] }}">
@if ($__seo['kw'])<meta name="keywords" content="{{ $__seo['kw'] }}">@endif
<meta name="robots" content="{{ $__seo['robots'] }}">
<link rel="canonical" href="{{ trim(View::yieldContent('canonical')) ?: url()->current() }}">
<meta property="og:type" content="{{ trim(View::yieldContent('og_type')) ?: 'website' }}">
<meta property="og:site_name" content="{{ $__seo['site'] }}">
<meta property="og:title" content="{{ $__seo['title'] }}">
<meta property="og:description" content="{{ $__seo['desc'] }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $__seo['img'] }}">
<meta property="og:locale" content="{{ app()->getLocale() === 'bn' ? 'bn_BD' : 'en_US' }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $__seo['title'] }}">
<meta name="twitter:description" content="{{ $__seo['desc'] }}">
<meta name="twitter:image" content="{{ $__seo['img'] }}">
@if ($v = \App\Models\Setting::get('seo_google_verify'))<meta name="google-site-verification" content="{{ $v }}">@endif
@if ($v = \App\Models\Setting::get('seo_bing_verify'))<meta name="msvalidate.01" content="{{ $v }}">@endif
@if ($v = \App\Models\Setting::get('seo_fb_domain_verify'))<meta name="facebook-domain-verification" content="{{ $v }}">@endif
@if ($__seo['page'] === 'home')<script type="application/ld+json">{!! \App\Support\Seo::organizationJson() !!}</script>@endif
@stack('jsonld')
@if ($__seo['track'])
    @if ($__seo['gtm'])
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@json($__seo['gtm']));</script>
    @endif
    @if ($__seo['ga'])
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $__seo['ga'] }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json($__seo['ga']));</script>
    @endif
    @if ($__seo['pixel'])
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@json($__seo['pixel']));fbq('track','PageView');</script>
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ $__seo['pixel'] }}&ev=PageView&noscript=1"></noscript>
    @endif
    @foreach ((array) session('px_events', []) as $ev)
<script>(function(){var n=@json($ev['n']),d=@json((object) $ev['d']);if(window.fbq)fbq('track',n,d);if(window.gtag){var m={Purchase:'purchase',AddToCart:'add_to_cart',InitiateCheckout:'begin_checkout',CompleteRegistration:'sign_up',ViewContent:'view_item',Lead:'generate_lead'};gtag('event',m[n]||n,{value:d.value,currency:d.currency});}if(window.dataLayer)dataLayer.push({event:n,ecommerce:d});})();</script>
    @endforeach
    @stack('px')
    {!! \App\Models\Setting::get('seo_head_code') !!}
@endif
@else
<title>@yield('title', __('ড্যাশবোর্ড')) — Wholesale Club</title>
@endif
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
