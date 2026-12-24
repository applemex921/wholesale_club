{{--
| v6.1 সুপার অ্যাডমিন: SEO ও ট্র্যাকিং (কন্ট্রোলার: Admin/SiteController@seo)
|   গুগল টাইটেল/ডিসক্রিপশন/কিওয়ার্ড, শেয়ারের ছবি, প্রতিটা পাবলিক পেজের আলাদা টাইটেল, গুগলে দেখানো (index),
|   পাবলিক প্রোডাক্ট পেজ (/shop), Search Console/Bing/Facebook ভেরিফিকেশন, প্রতিষ্ঠানের তথ্য (JSON-LD), সোশ্যাল লিংক,
|   robots.txt ও sitemap.xml (অটো), পুরনো লিংক রিডাইরেক্ট, Facebook Pixel, Google Analytics 4, Tag Manager, নিজের কোড
--}}
@extends('layouts.admin')
@section('title', __('SEO ও Facebook Pixel'))
@section('subtitle', __('গুগলে র‍্যাংক আর বিজ্ঞাপনের জন্য যা যা লাগে — কোড ছাড়াই এখান থেকে'))
@section('content')
@php $on = fn ($k) => (string) ($v[$k] ?? '0') === '1'; $done = collect($checks)->where(0, true)->count(); @endphp
<form method="POST" action="{{ route('admin.seo.update') }}" enctype="multipart/form-data" class="grid xl:grid-cols-[1fr_340px] gap-5 items-start">
    @csrf @method('PUT')
    <div class="space-y-5">
        @if ($errors->any())<div class="alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif

        <div class="card space-y-4" x-data="{ t: {{ Js::from(old('seo_title', $v['seo_title'])) }}, d: {{ Js::from(old('seo_description', $v['seo_description'])) }} }">
            <div class="flex items-center gap-3"><x-i3d name="globe_with_meridians" class="w-10 h-10" /><div><div class="card-title">{{ __('গুগলে কেমন দেখাবে') }}</div><div class="text-sm text-slate-500">{{ __('হোম পেজের টাইটেল ও বিবরণ — গুগলের সার্চ রেজাল্টে এটাই দেখায়') }}</div></div></div>
            <div><label class="label">{{ __('সাইটের টাইটেল') }} <span class="text-xs" :class="(t || '').length > 60 ? 'text-rose-600' : 'text-slate-400'" x-text="(t || '').length + '/60'"></span></label><input name="seo_title" x-model="t" maxlength="70" class="input" placeholder="{{ \App\Models\Setting::get('company_name') }} — {{ __('পাইকারি দামে কিনুন, কিস্তিতে শোধ করুন') }}"></div>
            <div><label class="label">{{ __('বিবরণ (Meta description)') }} <span class="text-xs" :class="(d || '').length > 160 ? 'text-rose-600' : 'text-slate-400'" x-text="(d || '').length + '/160'"></span></label><textarea name="seo_description" x-model="d" rows="3" maxlength="300" class="input"></textarea></div>
            <div><label class="label">{{ __('কিওয়ার্ড (কমা দিয়ে)') }}</label><input name="seo_keywords" value="{{ old('seo_keywords', $v['seo_keywords']) }}" class="input" placeholder="{{ __('পাইকারি, হোলসেল, কিস্তি, দোকানদার') }}"></div>
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 p-4 bg-white dark:bg-slate-900">
                <div class="text-xs text-slate-500">{{ __('গুগলে এমন দেখাবে') }}</div>
                <div class="mt-1 text-[13px] text-emerald-700 dark:text-emerald-400 truncate">{{ url('/') }}</div>
                <div class="text-lg text-[#1a0dab] dark:text-sky-300 truncate" x-text="t || {{ Js::from(\App\Models\Setting::get('company_name')) }}"></div>
                <div class="text-sm text-slate-600 dark:text-slate-400 line-clamp-2" x-text="d || {{ Js::from(\App\Models\Setting::get('company_tagline')) }}"></div>
            </div>
        </div>

        <div class="card space-y-4">
            <div class="card-title">{{ __('প্রতিটা পেজের আলাদা টাইটেল (ঐচ্ছিক)') }}</div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="label">{{ __('হোম পেজ টাইটেল') }}</label><input name="seo_home_title" value="{{ old('seo_home_title', $v['seo_home_title']) }}" maxlength="70" class="input" placeholder="{{ __('ফাঁকা = উপরের সাইটের টাইটেল') }}"></div>
                <div><label class="label">{{ __('হোম পেজ বিবরণ') }}</label><input name="seo_home_description" value="{{ old('seo_home_description', $v['seo_home_description']) }}" maxlength="300" class="input"></div>
                <div><label class="label">{{ __('লগইন পেজ টাইটেল') }}</label><input name="seo_login_title" value="{{ old('seo_login_title', $v['seo_login_title']) }}" maxlength="70" class="input"></div>
                <div><label class="label">{{ __('রেজিস্ট্রেশন পেজ টাইটেল') }}</label><input name="seo_register_title" value="{{ old('seo_register_title', $v['seo_register_title']) }}" maxlength="70" class="input"></div>
                <div><label class="label">{{ __('শপ পেজ (/shop) টাইটেল') }}</label><input name="seo_shop_title" value="{{ old('seo_shop_title', $v['seo_shop_title']) }}" maxlength="70" class="input"></div>
                <div><label class="label">{{ __('শপ পেজ বিবরণ') }}</label><input name="seo_shop_description" value="{{ old('seo_shop_description', $v['seo_shop_description']) }}" maxlength="300" class="input"></div>
            </div>
        </div>

        <div class="card space-y-4">
            <div class="card-title">{{ __('গুগলে দেখানো ও পাবলিক প্রোডাক্ট পেজ') }}</div>
            <label class="flex items-center justify-between gap-4"><span><b>{{ __('গুগলে সাইট দেখাবে (index)') }}</b><span class="block text-xs text-slate-500">{{ __('বন্ধ করলে গুগল সাইট দেখাবে না (টেস্টের সময়)। অ্যাডমিন প্যানেল আর লগইনের পরের পেজ কখনো গুগলে যায় না।') }}</span></span><input type="checkbox" name="seo_index" value="1" class="toggle" @checked($on('seo_index'))></label>
            <label class="flex items-center justify-between gap-4"><span><b>{{ __('পাবলিক প্রোডাক্ট পেজ') }}</b> <a href="{{ route('public.shop') }}" target="_blank" class="link-more text-xs">/shop</a><span class="block text-xs text-slate-500">{{ __('লগইন ছাড়াই প্রোডাক্টের ছবি, নাম, বিবরণ দেখা যাবে — গুগলে প্রোডাক্ট র‍্যাংক করার জন্য সবচেয়ে জরুরি। কিনতে লগইন লাগবে। শুধু "সবাই + সারা বাংলাদেশ" প্রোডাক্ট দেখায়।') }}</span></span><input type="checkbox" name="seo_public_products" value="1" class="toggle" @checked($on('seo_public_products'))></label>
            <label class="flex items-center justify-between gap-4"><span><b>{{ __('পাবলিক পেজে দাম দেখাবে') }}</b><span class="block text-xs text-slate-500">{{ __('সাধারণ কাস্টমারের দাম দেখায়; দোকানদারের পাইকারি দাম লগইন ছাড়া দেখা যায় না।') }}</span></span><input type="checkbox" name="seo_public_prices" value="1" class="toggle" @checked($on('seo_public_prices'))></label>
            <div class="grid sm:grid-cols-2 gap-3 text-sm">
                <a href="{{ route('seo.sitemap') }}" target="_blank" class="btn justify-center"><x-icon name="file-text" class="w-4 h-4" /> sitemap.xml</a>
                <a href="{{ route('seo.robots') }}" target="_blank" class="btn justify-center"><x-icon name="file-text" class="w-4 h-4" /> robots.txt</a>
            </div>
            <p class="text-xs text-slate-500">{{ __('Google Search Console এ "Sitemaps" এ গিয়ে এই লিংক দিন:') }} <code>{{ route('seo.sitemap') }}</code></p>
        </div>

        <div class="card space-y-4">
            <div class="card-title">{{ __('শেয়ারের ছবি ও প্রতিষ্ঠানের তথ্য') }}</div>
            <div class="flex flex-wrap items-center gap-4">
                <img src="{{ \App\Support\Seo::image() }}" alt="" class="w-48 aspect-[1200/630] object-cover rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                <div class="flex-1 min-w-[200px] space-y-2">
                    <input type="file" name="og_image" accept="image/*" class="input">
                    <div class="text-xs text-slate-500">{{ __('ফেসবুক/হোয়াটসঅ্যাপে লিংক শেয়ার করলে এই ছবি দেখায়। ১২০০×৬৩০ এ অটো কাটা হয়।') }}</div>
                    @if ($v['seo_og_image'] ?? \App\Models\Setting::get('seo_og_image'))<label class="text-xs flex items-center gap-1.5"><input type="checkbox" name="remove_og" value="1" class="check"> {{ __('ছবি সরিয়ে লোগো দেখান') }}</label>@endif
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="label">{{ __('ব্যবসার ধরন') }}</label><select name="seo_org_type" class="input">@foreach (['Organization' => 'প্রতিষ্ঠান', 'Store' => 'দোকান', 'OnlineStore' => 'অনলাইন শপ', 'LocalBusiness' => 'স্থানীয় ব্যবসা'] as $k => $l)<option value="{{ $k }}" @selected(($v['seo_org_type'] ?: 'Organization') === $k)>{{ __($l) }}</option>@endforeach</select></div>
                <div><label class="label">{{ __('ছোট পরিচিতি (ট্যাগলাইন)') }}</label><input name="company_tagline" value="{{ old('company_tagline', $v['company_tagline']) }}" class="input"></div>
                <div><label class="label">{{ __('ফোন') }}</label><input name="company_phone" value="{{ old('company_phone', $v['company_phone']) }}" class="input"></div>
                <div><label class="label">{{ __('ঠিকানা') }}</label><input name="company_address" value="{{ old('company_address', $v['company_address']) }}" class="input"></div>
                @foreach (['seo_facebook' => 'Facebook পেজ', 'seo_youtube' => 'YouTube', 'seo_instagram' => 'Instagram', 'seo_twitter' => 'X / Twitter', 'seo_linkedin' => 'LinkedIn'] as $k => $l)
                    <div><label class="label">{{ $l }}</label><input name="{{ $k }}" value="{{ old($k, $v[$k]) }}" class="input" placeholder="https://"></div>
                @endforeach
                <div><label class="label">WhatsApp</label><input name="seo_whatsapp" value="{{ old('seo_whatsapp', $v['seo_whatsapp']) }}" class="input" placeholder="8801XXXXXXXXX"></div>
            </div>
        </div>

        <div class="card space-y-4">
            <div class="flex items-center gap-3"><span class="w-10 h-10 rounded-xl bg-[#1877f2] text-white grid place-items-center"><x-icon name="facebook" class="w-5 h-5" /></span><div><div class="card-title">{{ __('Facebook Pixel') }}</div><div class="text-sm text-slate-500">{{ __('ফেসবুক বিজ্ঞাপনের জন্য — PageView, ViewContent, AddToCart, InitiateCheckout, Purchase, CompleteRegistration অটো যায়') }}</div></div></div>
            <div class="grid sm:grid-cols-[1fr_auto] gap-4 items-end">
                <div><label class="label">{{ __('Pixel ID') }}</label><input name="fb_pixel_id" value="{{ old('fb_pixel_id', $v['fb_pixel_id']) }}" class="input" inputmode="numeric" placeholder="1234567890123456"></div>
                <label class="flex items-center gap-2 font-semibold pb-2.5"><input type="checkbox" name="fb_pixel_enabled" value="1" class="toggle" @checked($on('fb_pixel_enabled'))> {{ __('চালু') }}</label>
            </div>
            <div><label class="label">{{ __('Facebook ডোমেইন ভেরিফিকেশন কোড') }}</label><input name="seo_fb_domain_verify" value="{{ old('seo_fb_domain_verify', $v['seo_fb_domain_verify']) }}" class="input" placeholder="{{ __('meta ট্যাগের content="..." অংশটা') }}"></div>
            <p class="text-xs text-slate-500">{{ __('Pixel ID পাবেন: Meta Business Suite → Events Manager → Data sources → আপনার Pixel। টেস্ট করতে Events Manager এর "Test events" এ সাইটের লিংক দিন।') }}</p>
        </div>

        <div class="card space-y-4">
            <div class="card-title">{{ __('Google') }}</div>
            <div class="grid sm:grid-cols-3 gap-4">
                <div><label class="label">{{ __('Search Console কোড') }}</label><input name="seo_google_verify" value="{{ old('seo_google_verify', $v['seo_google_verify']) }}" class="input" placeholder="{{ __('content="..." অংশটা') }}"></div>
                <div><label class="label">Google Analytics 4</label><input name="ga4_id" value="{{ old('ga4_id', $v['ga4_id']) }}" class="input" placeholder="G-XXXXXXXXXX"></div>
                <div><label class="label">Google Tag Manager</label><input name="gtm_id" value="{{ old('gtm_id', $v['gtm_id']) }}" class="input" placeholder="GTM-XXXXXXX"></div>
                <div><label class="label">{{ __('Bing ভেরিফিকেশন কোড') }}</label><input name="seo_bing_verify" value="{{ old('seo_bing_verify', $v['seo_bing_verify']) }}" class="input"></div>
            </div>
        </div>

        <div class="card space-y-4">
            <div class="card-title">{{ __('উন্নত (ঐচ্ছিক)') }}</div>
            <div><label class="label">{{ __('পুরনো লিংক রিডাইরেক্ট (301) — প্রতি লাইনে: /purono => /notun') }}</label><textarea name="seo_redirects" rows="3" class="input font-mono text-xs!" placeholder="/old-page => /shop">{{ old('seo_redirects', $v['seo_redirects']) }}</textarea></div>
            <div><label class="label">{{ __('robots.txt এ বাড়তি লাইন') }}</label><textarea name="seo_robots_extra" rows="2" class="input font-mono text-xs!">{{ old('seo_robots_extra', $v['seo_robots_extra']) }}</textarea></div>
            <div><label class="label">{{ __('<head> এ নিজের কোড (TikTok Pixel, অন্য ট্র্যাকিং...)') }}</label><textarea name="seo_head_code" rows="3" class="input font-mono text-xs!">{{ old('seo_head_code', $v['seo_head_code']) }}</textarea></div>
            <div><label class="label">{{ __('<body> এর শুরুতে নিজের কোড') }}</label><textarea name="seo_body_code" rows="2" class="input font-mono text-xs!">{{ old('seo_body_code', $v['seo_body_code']) }}</textarea></div>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="analytics_enabled" value="1" class="toggle" @checked($on('analytics_enabled'))> {{ __('নিজেদের ভিজিটর গোনা চালু (ভিজিটর রিপোর্টের জন্য)') }}</label>
        </div>
    </div>

    <div class="space-y-5 xl:sticky xl:top-24">
        <div class="card space-y-3">
            <div class="flex items-center justify-between"><div class="card-title">{{ __('SEO চেকলিস্ট') }}</div><span class="badge bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200">{{ $done }}/{{ count($checks) }}</span></div>
            <div class="bar"><span class="bg-linear-to-r from-brand-500 to-emerald-500" style="width: {{ (int) round($done / max(1, count($checks)) * 100) }}%"></span></div>
            <ul class="space-y-1.5 text-sm">
                @foreach ($checks as [$ok, $label])
                    <li class="flex items-start gap-2"><x-icon :name="$ok ? 'circle-check' : 'circle-alert'" class="w-4 h-4 mt-0.5 {{ $ok ? 'text-emerald-500' : 'text-amber-500' }}" /><span class="{{ $ok ? 'text-slate-500' : 'font-semibold' }}">{{ $label }}</span></li>
                @endforeach
            </ul>
            <p class="text-xs text-slate-500">{{ __('এছাড়া সব পেজে অটো: মোবাইল-বান্ধব ডিজাইন, canonical লিংক, Open Graph, sitemap.xml, robots.txt, প্রতিষ্ঠানের JSON-LD, প্রোডাক্টের Product schema।') }}</p>
        </div>
        <button class="btn-primary w-full">{{ __('সেভ করুন') }}</button>
    </div>
</form>
@endsection
