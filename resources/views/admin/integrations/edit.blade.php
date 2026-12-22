{{--
| সুপার অ্যাডমিন → সেটআপ (ট্যাব): পেমেন্ট গেটওয়ে · SMS · অ্যাপ · ব্র্যান্ডিং · নিয়ম · শর্তাবলী
| কন্ট্রোলার: app/Http/Controllers/Admin/IntegrationController.php
| গোপন key/পাসওয়ার্ড এনক্রিপ্ট হয়ে সেভ হয়; ফাঁকা রাখলে আগেরটাই থাকে।
--}}
@extends('layouts.admin')
@section('title', __('সেটআপ'))
@section('subtitle', __('পেমেন্ট গেটওয়ে, SMS API, অ্যাপ, লোগো ও নিয়ম — কোড ছাড়াই এখান থেকে'))
@section('content')
@php
    $tabs = ['payments' => [__('পেমেন্ট গেটওয়ে'), 'credit_card'], 'sms' => [__('SMS / OTP'), 'speech_balloon'], 'app' => [__('অ্যাপ ডাউনলোড'), 'mobile_phone_with_arrow'],
             'branding' => [__('লোগো ও নাম'), 'sparkles'], 'rules' => [__('নিয়ম (v1.1)'), 'gear'], 'legal' => [__('শর্তাবলী'), 'scroll']];
    $secret = fn ($k) => $secretSet[$k] ? __('সেভ করা আছে — বদলাতে নতুন লিখুন') : '';
@endphp
<div class="flex gap-2 overflow-x-auto pb-1 scroll-thin">
    @foreach ($tabs as $k => [$label, $icon])
        <a href="{{ route('admin.integrations.edit', $k) }}" class="shrink-0 inline-flex items-center gap-2 rounded-2xl px-4 py-2.5 text-sm font-bold border transition {{ $tab === $k ? 'bg-linear-to-r from-brand-600 to-violet-600 text-white border-transparent shadow-lg shadow-brand-500/30' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10 hover:border-brand-300' }}">
            <x-i3d :name="$icon" class="w-6 h-6" /> {{ $label }}
        </a>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.integrations.update', $tab) }}" enctype="multipart/form-data" class="space-y-5">
    @csrf @method('PUT')
    @if ($errors->any())<div class="alert alert-error"><x-icon name="circle-alert" class="w-5 h-5" /><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif

    @if ($tab === 'payments')
        {{-- সারাংশ: কোন গেটওয়ে চালু --}}
        <div class="card">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-bold mr-1">{{ __('এখন চালু:') }}</span>
                @foreach ($gateways as $gk => $g)
                    <a href="#gw-{{ $gk }}" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold {{ $g['ready'] ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 text-slate-500 dark:border-white/10' }}">
                        <span class="w-2 h-2 rounded-full {{ $g['ready'] ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>{{ $g['name'] }}</a>
                @endforeach
                <a href="#gw-cards" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold {{ $cards->where('is_active', true)->count() ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 text-slate-500 dark:border-white/10' }}">
                    <span class="w-2 h-2 rounded-full {{ $cards->where('is_active', true)->count() ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>{{ __('ব্যাংক কার্ড') }} ({{ $cards->where('is_active', true)->count() }})</a>
                <a href="#gw-manual" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold {{ $s['manual_payment_enabled'] === '1' ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 text-slate-500 dark:border-white/10' }}">
                    <span class="w-2 h-2 rounded-full {{ $s['manual_payment_enabled'] === '1' ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>{{ __('ম্যানুয়াল (TrxID)') }}</a>
            </div>
            <p class="text-xs text-slate-500 mt-3">{{ __('যেটার তথ্য দিয়ে “চালু” টিক দেবেন, দোকানদারের চেকআউট, ওয়ালেট ও কিস্তি পেজে সেটাই দেখাবে। গোপন ফিল্ড ফাঁকা রাখলে আগের মান থেকে যায়। রকেট ও উপায় এর সরাসরি পাবলিক API নেই — এগুলো SSLCommerz / aamarPay / shurjoPay দিয়ে চলে।') }}</p>
        </div>

        <div class="grid xl:grid-cols-2 gap-5">
            @foreach ($gateways as $gk => $g)
                <div id="gw-{{ $gk }}" class="card space-y-4 scroll-mt-24 relative overflow-hidden">
                    <div class="absolute inset-x-0 top-0 h-1" style="background: {{ $g['color'] }}"></div>
                    <div class="flex items-start gap-3">
                        <span class="w-12 h-12 rounded-2xl grid place-items-center shrink-0" style="background: {{ $g['color'] }}14"><img src="{{ asset($g['logo']) }}" alt="" class="w-9 h-9 object-contain"></span>
                        <div class="flex-1 min-w-0"><h2 class="card-title">{{ $g['title'] }}</h2><p class="card-sub">{{ $g['desc'] }}</p></div>
                        <span class="badge badge-dot shrink-0 {{ $g['ready'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $g['ready'] ? __('চালু') : __('বন্ধ') }}</span>
                    </div>
                    <div class="flex flex-wrap gap-x-6 gap-y-2">
                        <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="{{ $g['enabled'] }}" value="1" class="check" @checked($s[$g['enabled']] === '1')> {{ __('চালু করুন') }}</label>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $g['sandbox'] }}" value="1" class="check" @checked($gk === 'sslcommerz' ? \App\Support\Gateway::sslc()['sandbox'] : $s[$g['sandbox']] === '1')> {{ __('স্যান্ডবক্স (টেস্ট) মোড') }}</label>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach ($g['fields'] as $f)
                            <div class="{{ ! empty($f['textarea']) ? 'sm:col-span-2' : '' }}">
                                <label class="label flex items-center gap-1.5">{{ $f['label'] }} @if (! empty($f['secret']))<x-icon name="lock" class="w-3 h-3 text-slate-400" />@endif</label>
                                @if (! empty($f['textarea']))
                                    <textarea name="{{ $f['key'] }}" rows="3" class="input font-mono text-xs" spellcheck="false" autocomplete="off" placeholder="{{ ! empty($f['secret']) ? ($secret($f['key']) ?: ($f['placeholder'] ?? '')) : ($f['placeholder'] ?? '') }}">{{ ! empty($f['secret']) ? '' : $s[$f['key']] }}</textarea>
                                @else
                                    <input name="{{ $f['key'] }}" type="{{ ! empty($f['secret']) ? 'password' : 'text' }}" value="{{ ! empty($f['secret']) ? '' : $s[$f['key']] }}" class="input font-mono" autocomplete="{{ ! empty($f['secret']) ? 'new-password' : 'off' }}"
                                           placeholder="{{ ! empty($f['secret']) ? ($secret($f['key']) ?: ($f['placeholder'] ?? '')) : ($f['placeholder'] ?? '') }}">
                                @endif
                                @if (! empty($f['secret']) && $secretSet[$f['key']])<label class="flex items-center gap-1.5 text-[11px] text-slate-500 mt-1"><input type="checkbox" name="clear_{{ $f['key'] }}" value="1" class="check"> {{ __('মুছে ফেলুন') }}</label>@endif
                            </div>
                        @endforeach
                    </div>
                    {{-- দেখানো নাম, লোগো, চার্জ, ডিপোজিট লিমিট --}}
                    @php $gx = fn ($f) => old('gw_' . $gk . '_' . $f, $s['gw_' . $gk . '_' . $f] ?? ''); @endphp
                    <details class="rounded-xl border border-slate-200 dark:border-white/10 p-3" @if ($gx('label') || $gx('fee_percent') || $gx('min') || $gx('max')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold flex items-center gap-2"><x-icon name="sliders-horizontal" class="w-4 h-4 text-brand-600" /> {{ __('নাম, লোগো, চার্জ ও ডিপোজিট লিমিট') }}</summary>
                        <div class="grid sm:grid-cols-2 gap-3 mt-3">
                            <div><label class="label">{{ __('চেকআউটে দেখানো নাম') }}</label><input name="gw_{{ $gk }}_label" value="{{ $gx('label') }}" class="input" maxlength="80" placeholder="{{ $g['name'] }}"></div>
                            <div x-data="filePreview()"><label class="label">{{ __('নিজের লোগো') }}</label>
                                <div class="flex items-center gap-2"><img :src="url || @js(\App\Support\GatewayCatalog::customLogo($gk) ?? asset($g['logo']))" alt="" class="w-10 h-10 rounded-lg object-contain bg-slate-50 dark:bg-white/5 p-1 shrink-0">
                                    <input type="file" name="gw_{{ $gk }}_logo_file" accept="image/*" class="input text-xs" @change="pick"></div>
                                @if ($gx('logo'))<label class="flex items-center gap-1.5 text-[11px] text-slate-500 mt-1"><input type="checkbox" name="remove_gw_{{ $gk }}_logo" value="1" class="check"> {{ __('ডিফল্ট লোগো ফেরত') }}</label>@endif</div>
                            <div><label class="label">{{ __('ট্রানজ্যাকশন চার্জ %') }}</label><input type="number" step="0.01" min="0" max="20" name="gw_{{ $gk }}_fee_percent" value="{{ $gx('fee_percent') }}" class="input" placeholder="{{ $s['gateway_fee_percent'] }}"></div>
                            <div><label class="label">{{ __('চার্জ (ফিক্সড ৳)') }}</label><input type="number" step="0.01" min="0" name="gw_{{ $gk }}_fee_fixed" value="{{ $gx('fee_fixed') }}" class="input" placeholder="0"></div>
                            <div><label class="label">{{ __('সর্বনিম্ন জমা (ডিপোজিট) ৳') }}</label><input type="number" step="0.01" min="0" name="gw_{{ $gk }}_min" value="{{ $gx('min') }}" class="input" placeholder="{{ __('সীমা নেই') }}"></div>
                            <div><label class="label">{{ __('সর্বোচ্চ জমা (ডিপোজিট) ৳') }}</label><input type="number" step="0.01" min="0" name="gw_{{ $gk }}_max" value="{{ $gx('max') }}" class="input" placeholder="{{ __('সীমা নেই') }}"></div>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-2">{{ __('চার্জ শুধু তখনই দোকানদারের কাছ থেকে নেওয়া হবে যখন নিচে “চার্জ কে দেবে = দোকানদার”। ফাঁকা % = সাধারণ গেটওয়ে ফি %।') }}</p>
                    </details>
                    <div class="rounded-xl bg-slate-50 dark:bg-white/[.03] p-3 space-y-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('গেটওয়েকে এই URL দিন') }}</div>
                        @foreach ($g['urls'] as $ul => $u)
                            <div class="flex items-center gap-2 text-xs" x-data="{ done: false }"><span class="w-24 shrink-0 text-slate-500">{{ $ul }}</span><code class="flex-1 truncate select-all">{{ $u }}</code>
                                <button type="button" class="btn btn-sm px-2!" @click="navigator.clipboard.writeText(@js($u)); done = true; setTimeout(() => done = false, 1500)"><x-icon name="copy" class="w-3.5 h-3.5" /><span x-show="done" x-cloak>✓</span></button></div>
                        @endforeach
                    </div>
                    <details class="group rounded-xl border border-slate-200 dark:border-white/10 p-3">
                        <summary class="cursor-pointer text-sm font-semibold flex items-center gap-2"><x-icon name="circle-help" class="w-4 h-4 text-brand-600" /> {{ __('এই তথ্যগুলো কোথা থেকে পাবেন?') }}</summary>
                        <ol class="list-decimal pl-5 mt-2 space-y-1.5 text-sm text-slate-600 dark:text-slate-300">@foreach ($g['steps'] as $st)<li>{{ $st }}</li>@endforeach</ol>
                        @if (! empty($g['command']))<pre class="mt-2 rounded-lg bg-slate-900 text-slate-100 p-3 text-xs overflow-x-auto">{{ $g['command'] }}</pre>@endif
                        <a href="{{ $g['docs'] }}" target="_blank" rel="noopener" class="link-more text-xs mt-2">{{ __('অফিসিয়াল ডকুমেন্টেশন') }} <x-icon name="external-link" class="w-3.5 h-3.5" /></a>
                    </details>
                    <div class="flex justify-end"><button form="gw-test-{{ $gk }}" class="btn btn-sm"><x-icon name="plug" class="w-3.5 h-3.5" /> {{ __('সংযোগ পরীক্ষা') }}</button></div>
                </div>
            @endforeach
        </div>

        {{-- ব্যাংক কার্ড গেটওয়ে (যত খুশি) --}}
        <div id="gw-cards" class="card space-y-4 scroll-mt-24">
            <div class="flex flex-wrap items-center gap-3">
                <x-i3d name="credit_card" class="w-10 h-10" />
                <div class="flex-1 min-w-0"><h2 class="card-title">{{ __('ব্যাংক কার্ড গেটওয়ে (Visa / Mastercard / Amex)') }}</h2><p class="card-sub">{{ __('যেকোনো ব্যাংকের মার্চেন্ট গেটওয়ে — যত খুশি ব্যাংক যোগ করুন') }}</p></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="card_payment_enabled" value="1" class="check" @checked($s['card_payment_enabled'] === '1')> {{ __('চেকআউটে দেখাবে') }}</label>
                <a href="{{ route('admin.card-gateways.create') }}" class="btn-primary btn-sm">{{ __('+ ব্যাংক যোগ করুন') }}</a>
            </div>
            @if ($cards->isEmpty())
                <div class="rounded-2xl border-2 border-dashed border-slate-200 dark:border-white/10 p-6 text-center text-sm text-slate-500">{{ __('এখনো কোনো ব্যাংক যোগ করা হয়নি।') }}</div>
            @else
                <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-3">
                    @foreach ($cards as $c)
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 p-3 flex items-center gap-3">
                            <img src="{{ $c->logoUrl() }}" alt="" class="w-11 h-11 rounded-xl object-contain bg-slate-50 dark:bg-white/5 p-1">
                            <div class="flex-1 min-w-0"><div class="font-bold text-sm truncate">{{ $c->bank_name }}</div><div class="text-xs text-slate-500 truncate font-mono">{{ $c->merchant_id }} · {{ parse_url($c->base_url, PHP_URL_HOST) }}</div></div>
                            <span class="badge {{ $c->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $c->is_active ? __('চালু') : __('বন্ধ') }}</span>
                            <div class="flex flex-col gap-1">
                                <a href="{{ route('admin.card-gateways.edit', $c) }}" class="btn btn-sm px-2!" title="{{ __('এডিট') }}"><x-icon name="pencil" class="w-3.5 h-3.5" /></a>
                                <button form="card-test-{{ $c->id }}" class="btn btn-sm px-2!" title="{{ __('সংযোগ পরীক্ষা') }}"><x-icon name="plug" class="w-3.5 h-3.5" /></button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div id="gw-manual" class="card space-y-4 scroll-mt-24">
            <div class="flex items-center gap-3"><x-i3d name="mobile_phone" class="w-9 h-9" /><div><h2 class="card-title">{{ __('ম্যানুয়াল পেমেন্ট ও অন্যান্য') }}</h2><p class="card-sub">{{ __('API ছাড়া: দোকানদার আপনার বিকাশ/নগদ/রকেট/ব্যাংক অ্যাকাউন্টে টাকা পাঠিয়ে TrxID দেয়, আপনি যাচাই করেন') }}</p></div></div>
            <div class="grid sm:grid-cols-3 gap-4">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="manual_payment_enabled" value="1" class="check" @checked($s['manual_payment_enabled'] === '1')> {{ __('ম্যানুয়াল পেমেন্ট (TrxID) চালু') }}</label>
                <div><label class="label">{{ __('অনলাইন অর্ডারে পেমেন্টের সময় (মিনিট)') }}</label><input type="number" name="online_order_expiry_minutes" value="{{ $s['online_order_expiry_minutes'] }}" class="input" min="5" max="1440"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">{{ __('সাধারণ গেটওয়ে ফি %') }}</label><input type="number" step="0.01" name="gateway_fee_percent" value="{{ $s['gateway_fee_percent'] }}" class="input" min="0" max="10"></div>
                    <div><label class="label">{{ __('চার্জ কে দেবে') }}</label><select name="gateway_fee_payer" class="input"><option value="company" @selected($s['gateway_fee_payer'] === 'company')>{{ __('কোম্পানি') }}</option><option value="shopkeeper" @selected($s['gateway_fee_payer'] === 'shopkeeper')>{{ __('দোকানদার') }}</option></select></div>
                </div>
            </div>
            <a href="{{ route('admin.payment-methods.index') }}" class="link-more">{{ __('বিকাশ/নগদ/রকেট নম্বর ও যেকোনো ব্যাংক অ্যাকাউন্ট যোগ করুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>
        </div>
    @endif

    @if ($tab === 'sms')
        <div class="grid xl:grid-cols-[1fr_380px] gap-5 items-start">
            @php
                $providers = [
                    'log' => [__('টেস্ট মোড'), __('আসল SMS যায় না')],
                    'mram' => ['MRAM SMS', 'msg.mram.com.bd'],
                    'bulksmsbd' => ['BulkSMSBD', 'bulksmsbd.net'],
                    'smsnetbd' => ['Alpha SMS', 'sms.net.bd'],
                    'greenweb' => ['Greenweb', 'greenweb.com.bd'],
                    'sslwireless' => ['SSL Wireless', 'sslwireless.com'],
                    'twilio' => ['Twilio', __('বিদেশি নম্বর')],
                    'custom' => [__('অন্য যেকোনো'), 'MiMSMS, Muthofun, ElitBuzz…'],
                ];
                $help = [
                    'mram' => __('msg.mram.com.bd এ লগইন → Developers → API থেকে API Key কপি করে বসান। Sender ID অনুমোদিত হলে দিন (না দিলে ডিফল্ট)। SMS না গেলে SMS লগে কোড দেখুন: 1007 = ব্যালেন্স নেই, 1016 = সার্ভারের IP অনুমোদিত না (MRAM সাপোর্টে IP দিন), 1002 = Sender ID ভুল।'),
                    'bulksmsbd' => __('bulksmsbd.net এ অ্যাকাউন্ট → API Key ও অনুমোদিত Sender ID নিন। জরুরি: Phone Book → IP White List “disabled” করুন, নাহলে SMS যাবে না।'),
                    'smsnetbd' => __('sms.net.bd (Alpha SMS) এ অ্যাকাউন্ট → API থেকে API Key নিন। Sender ID ঐচ্ছিক (অনুমোদিত থাকলে দিন)।'),
                    'greenweb' => __('greenweb.com.bd → SMS প্যানেল থেকে Token নিন এবং API Key ঘরে বসান।'),
                    'sslwireless' => __('SSL Wireless থেকে API Token ও SID (Sender ID) নিন।'),
                    'twilio' => __('twilio.com কনসোল থেকে Account SID, Auth Token ও একটা From নম্বর (বা MG… Messaging Service SID) নিন।'),
                    'custom' => __('প্রোভাইডারের API ডকুমেন্টে যে URL ও প্যারামিটার আছে, হুবহু বসান। নিচের প্লেসহোল্ডার ব্যবহার করুন।'),
                ];
            @endphp
            <div class="card space-y-4" x-data="{ d: '{{ $s['sms_driver'] ?: $sms['driver'] }}', auth: '{{ $s['sms_custom_auth'] ?: 'none' }}', m: '{{ $s['sms_custom_method'] ?: 'GET' }}' }">
                <div class="flex items-center gap-3"><x-i3d name="speech_balloon" class="w-9 h-9" /><div><h2 class="card-title">{{ __('SMS প্রোভাইডার (OTP ফোনে যাওয়ার জন্য)') }}</h2><p class="card-sub">{{ __('যেকোনো SMS কোম্পানি থেকে কেনা API key এখানে দিন') }}</p></div></div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach ($providers as $k => [$l, $sub])
                        <label class="rounded-xl border-2 px-3 py-2.5 text-center cursor-pointer transition" :class="d === '{{ $k }}' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10 hover:border-brand-300'">
                            <input type="radio" name="sms_driver" value="{{ $k }}" x-model="d" class="sr-only"><span class="block text-sm font-bold">{{ $l }}</span><span class="block text-[10px] text-slate-500 truncate">{{ $sub }}</span></label>
                    @endforeach
                </div>
                <div class="alert alert-warn" x-show="d === 'log'"><x-icon name="triangle-alert" class="w-5 h-5" /><div>{{ __('টেস্ট মোডে আসল SMS যায় না, তাই দোকানদার OTP পাবে না। লাইভে যাওয়ার আগে একটা প্রোভাইডার বাছাই করে API key দিন।') }}</div></div>
                @foreach ($help as $k => $h)
                    <div x-show="d === '{{ $k }}'" x-cloak class="rounded-xl bg-sky-50 dark:bg-sky-500/10 text-sky-800 dark:text-sky-200 text-xs p-3 flex gap-2"><x-icon name="info" class="w-4 h-4 shrink-0" /><span>{{ $h }}</span></div>
                @endforeach

                <div class="grid sm:grid-cols-2 gap-3" x-show="! ['log', 'twilio'].includes(d)" x-cloak>
                    <div><label class="label flex items-center gap-1.5">API Key / Token <x-icon name="lock" class="w-3 h-3 text-slate-400" /></label><input type="password" name="sms_api_key" class="input font-mono" autocomplete="new-password" placeholder="{{ $secret('sms_api_key') ?: (config('wholesale.sms.api_key') ? __('.env থেকে') : '') }}">
                        @if ($secretSet['sms_api_key'])<label class="flex items-center gap-1.5 text-[11px] text-slate-500 mt-1"><input type="checkbox" name="clear_sms_api_key" value="1" class="check"> {{ __('মুছে ফেলুন') }}</label>@endif</div>
                    <div><label class="label">Sender ID / Masking</label><input name="sms_sender_id" value="{{ $s['sms_sender_id'] }}" class="input font-mono" placeholder="{{ config('wholesale.sms.sender_id') ?: '8809XXXXXXXXX' }}"></div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3" x-show="d === 'custom'" x-cloak>
                    <div><label class="label">Username</label><input name="sms_username" value="{{ $s['sms_username'] }}" class="input font-mono" autocomplete="off"></div>
                    <div><label class="label flex items-center gap-1.5">Password <x-icon name="lock" class="w-3 h-3 text-slate-400" /></label><input type="password" name="sms_password" class="input font-mono" autocomplete="new-password" placeholder="{{ $secret('sms_password') }}"></div>
                </div>
                <div class="grid sm:grid-cols-3 gap-3" x-show="d === 'twilio'" x-cloak>
                    <div><label class="label">Account SID</label><input name="sms_twilio_sid" value="{{ $s['sms_twilio_sid'] }}" class="input font-mono" placeholder="AC..."></div>
                    <div><label class="label flex items-center gap-1.5">Auth Token <x-icon name="lock" class="w-3 h-3 text-slate-400" /></label><input type="password" name="sms_twilio_token" class="input font-mono" autocomplete="new-password" placeholder="{{ $secret('sms_twilio_token') }}"></div>
                    <div><label class="label">From / Messaging SID</label><input name="sms_twilio_from" value="{{ $s['sms_twilio_from'] }}" class="input font-mono" placeholder="+1415XXXXXXX / MG..."></div>
                </div>

                <div class="space-y-3 rounded-2xl border border-slate-200 dark:border-white/10 p-4" x-show="d === 'custom'" x-cloak>
                    <div class="grid sm:grid-cols-[1fr_110px_150px] gap-3">
                        <div><label class="label">API URL</label><input name="sms_custom_url" value="{{ $s['sms_custom_url'] }}" class="input font-mono" placeholder="https://api.provider.com/sms/send"></div>
                        <div><label class="label">Method</label><select name="sms_custom_method" x-model="m" class="input"><option>GET</option><option>POST</option></select></div>
                        <div x-show="m === 'POST'"><label class="label">Body</label><select name="sms_custom_body" class="input">
                            @foreach (['form' => 'Form (x-www-form)', 'json' => 'JSON', 'query' => 'URL query'] as $k => $l)<option value="{{ $k }}" @selected(($s['sms_custom_body'] ?: 'query') === $k)>{{ $l }}</option>@endforeach</select></div>
                    </div>
                    <div><label class="label">{{ __('প্যারামিটার (প্রতি লাইনে key=value)') }}</label><textarea name="sms_custom_params" rows="5" class="input font-mono text-xs" spellcheck="false">{{ str_replace('&', "
", (string) $s['sms_custom_params']) }}</textarea></div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div><label class="label">{{ __('হেডার (ঐচ্ছিক, প্রতি লাইনে Name: value)') }}</label><textarea name="sms_custom_headers" rows="3" class="input font-mono text-xs" spellcheck="false" placeholder="Accept: application/json">{{ $s['sms_custom_headers'] }}</textarea></div>
                        <div class="space-y-3">
                            <div><label class="label">{{ __('অথেনটিকেশন') }}</label><select name="sms_custom_auth" x-model="auth" class="input"><option value="none">{{ __('নেই') }}</option><option value="basic">Basic (Username:Password)</option><option value="bearer">Bearer (API Key)</option></select></div>
                            <div><label class="label">{{ __('সফল হলে উত্তরে যে লেখা থাকে') }}</label><input name="sms_custom_success" value="{{ $s['sms_custom_success'] }}" class="input font-mono" placeholder="202 / success / 1000"></div>
                        </div>
                    </div>
                    <div class="text-xs text-slate-500 leading-6">{{ __('প্লেসহোল্ডার:') }} <code>{api_key}</code> <code>{sender_id}</code> <code>{username}</code> <code>{password}</code> <code>{phone}</code> (8801…) <code>{phone11}</code> (01…) <code>{phone_plus}</code> (+880…) <code>{message}</code> <code>{type}</code> (unicode/text) <code>{unicode}</code> (1/0)</div>
                </div>
                <div class="flex flex-wrap gap-x-6 gap-y-2 border-t border-slate-100 dark:border-white/5 pt-4">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="sms_unicode" value="1" class="check" @checked($s['sms_unicode'] !== '0')> {{ __('বাংলা SMS (Unicode)') }}</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="otp_show_on_screen" value="1" class="check" @checked($s['otp_show_on_screen'] === '1')> {{ __('টেস্ট মোডে OTP স্ক্রিনে দেখাবে (লাইভে বন্ধ রাখুন)') }}</label>
                </div>
            </div>
            <div class="card space-y-3">
                <h3 class="card-title flex items-center gap-2"><x-i3d name="rocket" class="w-7 h-7" /> {{ __('টেস্ট SMS পাঠান') }}</h3>
                <p class="text-xs text-slate-500">{{ __('আগে সেভ করুন, তারপর নিজের নম্বরে টেস্ট করুন। SMS না গেলে') }} <a href="{{ route('admin.sms-logs.index') }}" class="link-more">{{ __('SMS লগ') }}</a> {{ __('এ প্রোভাইডারের উত্তর দেখুন।') }}</p>
                <div class="flex gap-2"><input form="sms-test" name="phone" class="input" placeholder="01XXXXXXXXX" required pattern="01[3-9][0-9]{8}"><button form="sms-test" class="btn-primary">{{ __('পাঠান') }}</button></div>
                <div class="text-xs text-slate-500 border-t border-slate-100 dark:border-white/5 pt-3">{{ __('বর্তমান প্রোভাইডার:') }} <b>{{ $sms['driver'] }}</b></div>
                @if ($smsBalance)<div class="text-xs text-slate-500">{{ __('SMS ব্যালেন্স:') }} <b class="text-emerald-600">{{ $smsBalance }}</b></div>@endif
            </div>
        </div>
        <div class="card space-y-4">
            <div class="flex items-center gap-3"><x-i3d name="envelope" class="w-9 h-9" /><div><h2 class="card-title">{{ __('SMS এর লেখা (টেমপ্লেট)') }}</h2><p class="card-sub">{{ __('ফাঁকা রাখলে ডিফল্ট লেখা যাবে। বাংলা SMS এ ৭০ অক্ষরে এক SMS।') }}</p></div></div>
            <div class="grid lg:grid-cols-2 gap-4">
                @foreach ($templates as $key => $t)
                    <div x-data="{ v: @js($t['value']) }">
                        <label class="label flex justify-between"><span>{{ __($t['label']) }}</span><span class="text-xs font-normal" :class="v.length > 70 ? 'text-amber-600' : 'text-slate-400'"><span x-text="v.length"></span> / 70</span></label>
                        <textarea name="tpl[{{ $key }}]" rows="2" class="input text-sm" x-model="v" maxlength="480"></textarea>
                        <button type="button" class="text-xs text-brand-600 mt-1" @click="v = @js($t['default'])">{{ __('ডিফল্টে ফেরত') }}</button>
                    </div>
                @endforeach
            </div>
            <div class="text-xs text-slate-500">{{ __('প্লেসহোল্ডার:') }} <code>{code} {name} {order} {amount} {status} {voucher} {daily} {due} {remaining} {receipt} {link} {count} {reason} {date} {total} {company}</code></div>
        </div>
    @endif

    @if ($tab === 'app')
        @php
            // v5.1: ল্যাপটপ + ফোন মিলে একটাই "অ্যাপ ইনস্টল" অপশন। ল্যাপটপ/আইফোনে ওয়েব অ্যাপ কিট দিয়ে ইনস্টল, Android ফোনে APK।
            // পুরনো ডেস্কটপ ফাইল থাকলে শুধু মুছে ফেলার জন্য ঘরটা দেখায়।
            $slots = array_filter([
                'apk' => ['mobile_phone_with_arrow', __('Android ফোনের অ্যাপ (APK)'), __('Android ফোনে “অ্যাপ ইনস্টল করুন” চাপলে এটা ডাউনলোড হয়ে ইনস্টল হবে'), '.apk,.aab,application/vnd.android.package-archive', __('.apk ফাইল বাছাই করুন (সর্বোচ্চ ২০০ MB)'), 'from-emerald-500 to-teal-600', route('app.download')],
                'desktop' => $files['desktop'] ? ['laptop', __('পুরনো ল্যাপটপ অ্যাপ ফাইল'), __('এখন থেকে ল্যাপটপে ওয়েব অ্যাপ কিট দিয়েই ইনস্টল হয়। চাইলে এটা মুছে দিন।'), '.exe,.msi,.dmg,.appimage,.deb', __('.exe / .msi / .dmg ফাইল বাছাই করুন (সর্বোচ্চ ২০০ MB)'), 'from-sky-500 to-indigo-600', route('app.download.desktop')] : null,
            ]);
        @endphp
        <div class="grid xl:grid-cols-3 gap-5">
            <div class="card space-y-4 relative overflow-hidden" id="pwa-kit">
                <div class="absolute inset-x-0 top-0 h-1 bg-linear-to-r from-violet-500 to-fuchsia-600"></div>
                <div class="flex items-center gap-3"><span class="w-12 h-12 rounded-2xl grid place-items-center bg-linear-to-br from-violet-500 to-fuchsia-600"><x-i3d name="sparkles" class="w-9 h-9" /></span><div><h2 class="card-title">{{ __('ওয়েব অ্যাপ কিট (Laravel PWA Kit .zip)') }}</h2><p class="card-sub">{{ __('“অ্যাপ নিন” এ “ডাউনলোড অ্যাপ” চাপলেই যেকোনো ডিভাইসে অ্যাপের মতো ইনস্টল হবে') }}</p></div></div>
                @if ($kit)
                    <div class="flex items-center gap-3 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 p-3">
                        <img src="{{ route('app.icon', collect($kit['icons'])->last()['path']) }}" alt="" class="w-12 h-12 rounded-xl object-contain">
                        <div class="flex-1 min-w-0 text-sm"><div class="font-bold truncate">{{ $kit['file'] }}</div>
                            <div class="text-xs text-slate-500">{{ __(':n টি আইকন', ['n' => count($kit['icons'])]) }}@if ($kit['assetlinks']) · assetlinks.json ✓@endif · {{ $kit['uploaded_at'] }}</div></div>
                        <span class="pill-ok">{{ __('চালু') }}</span>
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_pwa_kit" value="1" class="check"> {{ __('কিটটি মুছে ফেলুন (ডিফল্ট আইকনে ফেরত)') }}</label>
                @endif
                {{-- v6.0: যত বড় কিটই হোক — ১ MB করে টুকরো আপলোড, অগ্রগতির বার, শেষে নিজে থেকে বসে যায় --}}
                <div x-data="kitUpload(@js(['url' => route('admin.integrations.kit-chunk'), 'tooBig' => __('ফাইলটা .zip হতে হবে।'), 'fail' => __('আপলোড হয়নি। নেট দেখে আবার চেষ্টা করুন।')]))" class="space-y-2">
                    <label class="flex items-center gap-3 rounded-2xl border-2 border-dashed border-slate-300 dark:border-white/15 px-4 py-5 cursor-pointer hover:border-brand-400" :class="busy && 'pointer-events-none opacity-70'">
                        <x-icon name="upload" class="w-6 h-6 text-brand-600" />
                        <span class="text-sm"><span class="font-semibold" x-text="name || @js(__('PWA Kit .zip ফাইল বাছাই করুন (যত MB এরই হোক)'))"></span></span>
                        <input type="file" accept=".zip,application/zip,application/x-zip-compressed" class="sr-only" @change="pick" x-ref="file">
                    </label>
                    <div x-show="busy || pct > 0" x-cloak class="space-y-1">
                        <div class="h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-linear-to-r from-violet-500 to-fuchsia-600 transition-all" :style="'width:' + pct + '%'"></div></div>
                        <div class="flex justify-between text-xs text-slate-500"><span x-text="status"></span><span x-text="pct + '%'"></span></div>
                    </div>
                    <div x-show="error" x-cloak class="err" x-text="error"></div>
                    <div x-show="done" x-cloak class="text-sm font-semibold text-emerald-600" x-text="done"></div>
                    @error('pwa_kit')<div class="err">{{ $message }}</div>@enderror
                </div>
                <p class="text-xs text-slate-500">{{ __('zip এর ভেতরের আইকন (192, 512, maskable, iOS 180), manifest ও .well-known/assetlinks.json নিজে থেকে বসে যায়। zip টা কাউকে ডাউনলোড করতে দেওয়া হয় না, আর ভেতরের sw.js / APK নেওয়া হয় না।') }}</p>
            </div>
            @foreach ($slots as $slot => [$ic, $title, $sub, $accept, $pickText, $grad, $dl])
                <div class="card space-y-4 relative overflow-hidden">
                    <div class="absolute inset-x-0 top-0 h-1 bg-linear-to-r {{ $grad }}"></div>
                    <div class="flex items-center gap-3"><span class="w-12 h-12 rounded-2xl grid place-items-center bg-linear-to-br {{ $grad }}"><x-i3d :name="$ic" class="w-9 h-9" /></span><div><h2 class="card-title">{{ $title }}</h2><p class="card-sub">{{ $sub }}</p></div></div>
                    @if ($files[$slot])
                        <div class="flex items-center gap-3 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 p-3">
                            <x-i3d name="package" class="w-10 h-10" />
                            <div class="flex-1 min-w-0 text-sm"><div class="font-bold truncate">{{ $s['app_' . $slot . '_name'] }}</div><div class="text-xs text-slate-500">{{ round(((int) $s['app_' . $slot . '_size']) / 1048576, 2) }} MB @if ($s['app_' . $slot . '_version']) · v{{ $s['app_' . $slot . '_version'] }}@endif</div></div>
                            <a href="{{ $dl }}" class="btn btn-sm"><x-icon name="download" class="w-3.5 h-3.5" /> {{ __('টেস্ট') }}</a>
                        </div>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_{{ $slot }}" value="1" class="check"> {{ __('ফাইলটি মুছে ফেলুন') }}</label>
                    @endif
                    <div x-data="filePreview()">
                        <label class="flex items-center gap-3 rounded-2xl border-2 border-dashed border-slate-300 dark:border-white/15 px-4 py-5 cursor-pointer hover:border-brand-400">
                            <x-icon name="upload" class="w-6 h-6 text-brand-600" />
                            <span class="text-sm"><span class="font-semibold" x-text="name || @js($pickText)"></span></span>
                            <input type="file" name="{{ $slot }}" accept="{{ $accept }}" class="sr-only" @change="pick">
                        </label>
                    </div>
                    <div><label class="label">{{ __('ভার্সন (ঐচ্ছিক)') }}</label><input name="app_{{ $slot }}_version" value="{{ $s['app_' . $slot . '_version'] }}" class="input w-40" placeholder="1.0.0"></div>
                    @if ($slot === 'desktop')
                        <div><label class="label">{{ __('অথবা বাইরের লিংক (ফাইল না দিলে)') }}</label><input name="app_desktop_url" value="{{ $s['app_desktop_url'] }}" class="input font-mono" placeholder="https://apps.microsoft.com/... / https://drive.google.com/..."></div>
                    @endif
                </div>
            @endforeach
            <div class="card space-y-4 relative overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-1 bg-linear-to-r from-amber-500 to-rose-500"></div>
                <div class="flex items-center gap-3"><span class="w-12 h-12 rounded-2xl grid place-items-center bg-linear-to-br from-amber-500 to-rose-500"><x-i3d name="shopping_bags" class="w-9 h-9" /></span><div><h2 class="card-title">{{ __('Google Play Store লিংক') }}</h2><p class="card-sub">{{ __('অ্যাপ প্লে-স্টোরে থাকলে লিংক দিন') }}</p></div></div>
                <input name="app_playstore_url" value="{{ $s['app_playstore_url'] }}" class="input font-mono" placeholder="https://play.google.com/store/apps/details?id=...">
                <div class="border-t border-slate-100 dark:border-white/5 pt-4 space-y-3">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="app_button_enabled" value="1" class="check" @checked($s['app_button_enabled'] === '1')> {{ __('হেডারে “অ্যাপ নিন” বাটন দেখাবে') }}</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="pwa_enabled" value="1" class="check" @checked($s['pwa_enabled'] === '1')> {{ __('ওয়েব অ্যাপ (PWA) — ডাউনলোড ছাড়াই “Install app”') }}</label>
                </div>
            </div>
        </div>
        <div class="card space-y-4">
            <div class="flex items-center gap-3"><x-i3d name="mobile_phone" class="w-9 h-9" /><div><h2 class="card-title">{{ __('অ্যাপের ভেতরে “অ্যাপ নিন” বাটন লুকানো') }}</h2><p class="card-sub">{{ __('APK বা ডেস্কটপ (WebView) অ্যাপের ভেতরে সাইট খুললে বাটনটা দেখাবে না, বাকি সব একই থাকবে') }}</p></div></div>
            <div class="grid lg:grid-cols-2 gap-4 text-sm">
                <div class="rounded-2xl bg-slate-50 dark:bg-white/[.03] p-4 space-y-2">
                    <div class="font-bold">{{ __('উপায় ১ (সবচেয়ে সহজ): অ্যাপের Start URL') }}</div>
                    <p class="text-slate-600 dark:text-slate-300">{{ __('Google AI Studio / যেকোনো WebView বিল্ডারে ওয়েবসাইটের লিংক হিসেবে এটা দিন:') }}</p>
                    <div class="flex items-center gap-2" x-data="{ done: false }"><code class="flex-1 truncate rounded-lg bg-white dark:bg-slate-900 px-3 py-2 select-all">{{ url('/') }}/?app=1</code>
                        <button type="button" class="btn btn-sm" @click="navigator.clipboard.writeText(@js(url('/') . '/?app=1')); done = true; setTimeout(() => done = false, 1500)"><x-icon name="copy" class="w-3.5 h-3.5" /><span x-show="done" x-cloak>✓</span></button></div>
                    <p class="text-xs text-slate-500">{{ __('একবার ?app=1 দিয়ে খুললে অ্যাপ সেটা মনে রাখে, লগইনের পরের পেজেও বাটন আসবে না।') }}</p>
                </div>
                <div class="rounded-2xl bg-slate-50 dark:bg-white/[.03] p-4 space-y-2">
                    <div class="font-bold">{{ __('উপায় ২: User-Agent টোকেন') }}</div>
                    <p class="text-slate-600 dark:text-slate-300">{{ __('অ্যাপের WebView এর User-Agent এ এই লেখাটা যোগ করলেও চিনবে। Android WebView ও Electron নিজে থেকেই চেনা যায়।') }}</p>
                    <input name="app_ua_token" value="{{ $s['app_ua_token'] }}" class="input font-mono" maxlength="60" placeholder="WholesaleClubApp">
                </div>
            </div>
            <p class="text-xs text-slate-500">{{ __('বড় ফাইল আপলোড না হলে XAMPP এর php.ini তে upload_max_filesize ও post_max_size বাড়ান (যেমন 256M), তারপর Apache রিস্টার্ট করুন।') }}</p>
        </div>
    @endif

    @if ($tab === 'branding')
        <div class="card max-w-3xl space-y-4">
            <div class="flex items-center gap-4">
                <img src="{{ \App\Support\Brand::logo() }}" alt="" class="w-20 h-20 object-contain">
                <div x-data="filePreview()" class="flex-1">
                    <label class="label">{{ __('লোগো (PNG/JPG/WEBP/SVG, বর্গাকার, সর্বোচ্চ ২ MB)') }}</label>
                    <input type="file" name="logo" accept="image/*,.svg" class="input" @change="pick">
                    <img :src="url" x-show="url" class="mt-2 w-16 h-16 rounded-xl" alt="">
                    @if ($s['company_logo'])<label class="flex items-center gap-2 text-xs mt-2"><input type="checkbox" name="remove_logo" value="1" class="check"> {{ __('ডিফল্ট লোগোতে ফেরত যান') }}</label>@endif
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="label">{{ __('কোম্পানির নাম') }}</label><input name="company_name" value="{{ $s['company_name'] }}" class="input" required maxlength="80"></div>
                <div><label class="label">{{ __('ট্যাগলাইন') }}</label><input name="company_tagline" value="{{ $s['company_tagline'] }}" class="input" maxlength="120"></div>
            </div>
        </div>
    @endif

    @if ($tab === 'rules')
        <div class="grid lg:grid-cols-2 gap-5">
            <div class="card space-y-3">
                <h2 class="card-title flex items-center gap-2"><x-i3d name="delivery_truck" class="w-7 h-7" /> {{ __('ডেলিভারি ও অর্ডার') }}</h2>
                <div><label class="label">{{ __('ডেলিভারি কোড (OTP) লাগবে') }}</label><select name="delivery_otp_mode" class="input">
                    <option value="credit" @selected($s['delivery_otp_mode'] === 'credit')>{{ __('শুধু ক্রেডিট অর্ডারে') }}</option><option value="all" @selected($s['delivery_otp_mode'] === 'all')>{{ __('সব অর্ডারে') }}</option><option value="none" @selected($s['delivery_otp_mode'] === 'none')>{{ __('লাগবে না') }}</option></select></div>
                <div><label class="label">{{ __('ক্রেডিট অর্ডারে ডাউন-পেমেন্ট (%)') }}</label><input type="number" step="0.01" name="down_payment_percent" value="{{ $s['down_payment_percent'] }}" class="input" min="0" max="90"><div class="text-xs text-slate-500 mt-1">{{ __('০ = লাগবে না। থাকলে ওয়ালেট থেকে কাটবে।') }}</div></div>
                <div><label class="label">{{ __('কম স্টক সতর্কতা (এর কম হলে)') }}</label><input type="number" name="low_stock_threshold" value="{{ $s['low_stock_threshold'] }}" class="input" min="0"></div>
            </div>
            <div class="card space-y-3">
                <h2 class="card-title flex items-center gap-2"><x-i3d name="purse" class="w-7 h-7" /> {{ __('ওয়ালেট টপআপ সীমা') }}</h2>
                <div class="grid grid-cols-3 gap-2">
                    <div><label class="label">{{ __('সর্বনিম্ন') }}</label><input type="number" name="topup_min" value="{{ $s['topup_min'] }}" class="input" min="1"></div>
                    <div><label class="label">{{ __('একবারে সর্বোচ্চ') }}</label><input type="number" name="topup_max" value="{{ $s['topup_max'] }}" class="input"></div>
                    <div><label class="label">{{ __('দিনে সর্বোচ্চ') }}</label><input type="number" name="topup_daily_max" value="{{ $s['topup_daily_max'] }}" class="input"></div>
                </div>
                <h2 class="card-title flex items-center gap-2 pt-2"><x-i3d name="warning" class="w-7 h-7" /> {{ __('খেলাপি') }}</h2>
                <div><label class="label">{{ __('কত দিন বকেয়া থাকলে প্ল্যান “খেলাপি”') }}</label><input type="number" name="default_after_days" value="{{ $s['default_after_days'] }}" class="input" min="7" max="365"></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="require_guarantor" value="1" class="check" @checked($s['require_guarantor'] === '1')> {{ __('রেজিস্ট্রেশনে গ্যারান্টরের নাম ও নম্বর বাধ্যতামূলক') }}</label>
            </div>
            <div class="card space-y-3 lg:col-span-2">
                <h2 class="card-title flex items-center gap-2"><x-i3d name="locked" class="w-7 h-7" /> {{ __('নিরাপত্তা') }}</h2>
                <div class="grid sm:grid-cols-3 gap-3">
                    <div><label class="label">{{ __('অ্যাডমিন/ম্যানেজার অটো লগআউট (মিনিট)') }}</label><input type="number" name="admin_session_minutes" value="{{ $s['admin_session_minutes'] }}" class="input" min="5"></div>
                    <div><label class="label">{{ __('দোকানদার অটো লগআউট (মিনিট)') }}</label><input type="number" name="shopkeeper_session_minutes" value="{{ $s['shopkeeper_session_minutes'] }}" class="input" min="5"></div>
                    <label class="flex items-center gap-2 text-sm pt-7"><input type="checkbox" name="admin_2fa" value="1" class="check" @checked($s['admin_2fa'] === '1')> {{ __('সুপার অ্যাডমিন লগইনে ফোনে OTP (২-ধাপ)') }}</label>
                </div>
            </div>
        </div>
    @endif

    @if ($tab === 'legal')
        <div class="card space-y-4">
            <div class="grid sm:grid-cols-[200px_1fr] gap-3 items-end">
                <div><label class="label">{{ __('শর্তাবলীর ভার্সন') }}</label><input name="terms_version" value="{{ $s['terms_version'] }}" class="input" required maxlength="20"></div>
                <div class="text-xs text-slate-500 pb-3">{{ __('শর্তাবলী বদলালে ভার্সন বাড়ান (যেমন v1.2)। প্রতিটি অর্ডারে কোন ভার্সনে সম্মতি দিয়েছে তা সেভ থাকে।') }}</div>
            </div>
            <div><label class="label">{{ __('শর্তাবলী') }} <a href="{{ route('terms') }}" target="_blank" class="link-more text-xs">{{ __('দেখুন') }}</a></label><textarea name="terms_text" rows="10" class="input">{{ $s['terms_text'] }}</textarea></div>
            <div><label class="label">{{ __('প্রাইভেসি পলিসি') }} <a href="{{ route('privacy') }}" target="_blank" class="link-more text-xs">{{ __('দেখুন') }}</a></label><textarea name="privacy_text" rows="8" class="input">{{ $s['privacy_text'] }}</textarea></div>
        </div>
    @endif

    <div class="sticky bottom-4 z-10 flex justify-end"><button class="btn-primary px-8! py-3! shadow-xl"><x-icon name="save" class="w-4 h-4" /> {{ __('সেভ করুন') }}</button></div>
</form>
@if ($tab === 'sms')<form id="sms-test" method="POST" action="{{ route('admin.sms-test') }}">@csrf</form>@endif
@if ($tab === 'payments')
    @foreach ($gateways as $gk => $g)<form id="gw-test-{{ $gk }}" method="POST" action="{{ route('admin.integrations.test', $gk) }}">@csrf</form>@endforeach
    @foreach ($cards as $c)<form id="card-test-{{ $c->id }}" method="POST" action="{{ route('admin.card-gateways.test', $c) }}">@csrf</form>@endforeach
@endif
@endsection
