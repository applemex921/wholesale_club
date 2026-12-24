{{-- v6.1: <body> এর শুরুতে — Google Tag Manager (noscript) + সুপার অ্যাডমিনের নিজের কোড (SEO ও ট্র্যাকিং → body কোড)। অ্যাডমিন প্যানেলে চলে না। --}}
@if (rescue(fn () => \App\Support\Seo::tracking(), false, false))
    @if ($__gtm = trim((string) \App\Models\Setting::get('gtm_id')))<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $__gtm }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
    {!! \App\Models\Setting::get('seo_body_code') !!}
@endif
