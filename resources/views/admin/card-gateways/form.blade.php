{{-- ব্যাংক কার্ড গেটওয়ে (MPGS) যোগ/এডিট। কন্ট্রোলার: Admin/CardGatewayController --}}
@extends('layouts.admin')
@section('title', $g->exists ? __('কার্ড গেটওয়ে এডিট') : __('নতুন ব্যাংক কার্ড গেটওয়ে'))
@section('subtitle', __('ব্যাংক মার্চেন্ট অ্যাকাউন্ট খুললে যে তথ্য দেয়, সেগুলো বসান'))
@section('content')
<div class="grid xl:grid-cols-[1fr_380px] gap-5 items-start">
<form method="POST" action="{{ $g->exists ? route('admin.card-gateways.update', $g) : route('admin.card-gateways.store') }}" enctype="multipart/form-data" class="card grid sm:grid-cols-2 gap-4">
    @csrf @if ($g->exists) @method('PUT') @endif
    @if ($errors->any())<div class="sm:col-span-2 alert alert-error"><x-icon name="circle-alert" class="w-5 h-5" /><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
    <div><label class="label">{{ __('ব্যাংক *') }}</label><input name="bank_name" value="{{ old('bank_name', $g->bank_name) }}" class="input" required maxlength="120" list="bd-banks" placeholder="Eastern Bank PLC (EBL)"></div>
    <div><label class="label">{{ __('চেকআউটে যে নাম দেখাবে') }}</label><input name="display_name" value="{{ old('display_name', $g->display_name) }}" class="input" maxlength="120" placeholder="Visa / Mastercard (EBL)"></div>
    <div class="sm:col-span-2"><label class="label">{{ __('গেটওয়ে URL (ব্যাংক দেবে) *') }}</label><input name="base_url" value="{{ old('base_url', $g->base_url) }}" class="input font-mono" required list="mpgs-urls" placeholder="https://test-gateway.mastercard.com">
        <div class="text-xs text-slate-500 mt-1">{{ __('টেস্টে test-gateway.mastercard.com; লাইভে ব্যাংক যে URL দেয় সেটাই।') }}</div></div>
    <div><label class="label">Merchant ID *</label><input name="merchant_id" value="{{ old('merchant_id', $g->merchant_id) }}" class="input font-mono" required maxlength="100" placeholder="TESTEBLXXXX"></div>
    <div><label class="label">API Password *</label><input type="password" name="api_password" class="input font-mono" autocomplete="new-password" @unless ($g->exists) required @endunless placeholder="{{ $g->exists ? __('সেভ করা আছে — বদলাতে নতুন লিখুন') : '' }}"></div>
    <div><label class="label">API Version</label><input type="number" name="api_version" value="{{ old('api_version', $g->api_version) }}" class="input" min="50" max="120"></div>
    <div><label class="label">{{ __('লেনদেনের ধরন') }}</label><select name="operation" class="input">
        <option value="PURCHASE" @selected(old('operation', $g->operation) === 'PURCHASE')>PURCHASE ({{ __('সাথে সাথে টাকা কাটা') }})</option>
        <option value="PAY" @selected(old('operation', $g->operation) === 'PAY')>PAY</option></select></div>
    <div><label class="label">{{ __('পেমেন্ট পেজে মার্চেন্টের নাম') }}</label><input name="merchant_name" value="{{ old('merchant_name', $g->merchant_name) }}" class="input" maxlength="40" placeholder="{{ \App\Support\Brand::name() }}"></div>
    <div><label class="label">{{ __('সিরিয়াল') }}</label><input type="number" name="sort" value="{{ old('sort', $g->sort) }}" class="input"></div>
    <div x-data="filePreview()"><label class="label">{{ __('ব্যাংকের লোগো') }}</label><input type="file" name="logo" accept="image/*" class="input" @change="pick">
        <img :src="url || @js($g->logo_path ? $g->logoUrl() : null)" x-show="url || {{ $g->logo_path ? 'true' : 'false' }}" class="mt-2 h-12 rounded" alt=""></div>
    <div class="sm:col-span-2 rounded-2xl border border-slate-200 dark:border-white/10 p-4 grid sm:grid-cols-4 gap-3">
        <div class="sm:col-span-4 text-sm font-semibold">{{ __('ট্রানজ্যাকশন চার্জ ও ডিপোজিট লিমিট') }} <span class="text-xs font-normal text-slate-500">{{ __('(চার্জ দোকানদারের কাছ থেকে নেওয়া হবে যদি সেটআপে “চার্জ কে দেবে = দোকানদার” থাকে)') }}</span></div>
        <div><label class="label">{{ __('চার্জ %') }}</label><input type="number" step="0.01" min="0" max="20" name="fee_percent" value="{{ old('fee_percent', $g->fee_percent ?? 0) }}" class="input"></div>
        <div><label class="label">{{ __('চার্জ (ফিক্সড ৳)') }}</label><input type="number" step="0.01" min="0" name="fee_fixed" value="{{ old('fee_fixed', $g->fee_fixed ?? 0) }}" class="input"></div>
        <div><label class="label">{{ __('সর্বনিম্ন জমা ৳') }}</label><input type="number" step="0.01" min="0" name="min_amount" value="{{ old('min_amount', $g->min_amount) }}" class="input" placeholder="{{ __('সীমা নেই') }}"></div>
        <div><label class="label">{{ __('সর্বোচ্চ জমা ৳') }}</label><input type="number" step="0.01" min="0" name="max_amount" value="{{ old('max_amount', $g->max_amount) }}" class="input" placeholder="{{ __('সীমা নেই') }}"></div>
    </div>
    <label class="flex items-center gap-2 text-sm pt-7"><input type="checkbox" name="is_active" value="1" class="check" @checked(old('is_active', $g->is_active))> {{ __('চালু (চেকআউটে দেখাবে)') }}</label>
    <div class="sm:col-span-2 flex gap-2"><button class="btn-primary">{{ __('সেভ') }}</button><a href="{{ route('admin.integrations.edit', 'payments') }}" class="btn">{{ __('বাতিল') }}</a></div>
    <datalist id="bd-banks">@foreach (\App\Support\BdBanks::BANKS as $b)<option value="{{ $b }}">@endforeach</datalist>
    <datalist id="mpgs-urls">@foreach (\App\Support\BdBanks::MPGS_URLS as $u)<option value="{{ $u }}">@endforeach</datalist>
</form>
<div class="card space-y-3 text-sm">
    <h3 class="card-title flex items-center gap-2"><x-i3d name="bank" class="w-7 h-7" /> {{ __('ব্যাংক থেকে কী আনবেন') }}</h3>
    <ol class="list-decimal pl-5 space-y-2 text-slate-600 dark:text-slate-300">
        <li>{{ __('ব্যাংকে “ই-কমার্স মার্চেন্ট / পেমেন্ট গেটওয়ে” অ্যাকাউন্টের আবেদন করুন (ট্রেড লাইসেন্স, ব্যাংক অ্যাকাউন্ট, ওয়েবসাইট)।') }}</li>
        <li>{{ __('জিজ্ঞেস করুন “Mastercard Gateway (MPGS) Hosted Checkout” দেয় কিনা। EBL, City, BRAC, Prime, MTB সহ অনেক ব্যাংক এটা দেয়।') }}</li>
        <li>{{ __('ব্যাংক দেবে: Gateway URL, Merchant ID, API Password (Merchant Administration → Admin → Integration Settings থেকে বানানো যায়)।') }}</li>
        <li>{{ __('প্রথমে টেস্ট Merchant ID দিয়ে সেভ করে “সংযোগ পরীক্ষা” চাপুন, তারপর লাইভ তথ্য বসান।') }}</li>
    </ol>
    <div class="rounded-xl bg-amber-50 dark:bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-200">{{ __('যেসব ব্যাংক MPGS দেয় না (যেমন ডাচ-বাংলা নেক্সাস, ইসলামী ব্যাংক): তাদের কার্ড ও ইন্টারনেট ব্যাংকিং SSLCommerz / aamarPay / shurjoPay দিয়ে চালু হয়ে যায়। আর সরাসরি ব্যাংক ট্রান্সফারের জন্য “পেমেন্ট অ্যাকাউন্ট” এ ব্যাংক অ্যাকাউন্ট যোগ করুন।') }}</div>
</div>
</div>
@endsection
