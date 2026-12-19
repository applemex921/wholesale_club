{{--
| দোকানদার রেজিস্ট্রেশন ফর্ম (PDF 6.1)। কন্ট্রোলার: Auth/RegisterController
| বিভাগ → জেলা → উপজেলা বাছলে ওই এলাকার শপ AJAX এ আসে (locationPicker, resources/js/app.js)।
| ছবি ও NID ছবি private storage এ সেভ হয়। এখন শুধু বাংলাদেশের এলাকা আছে।
--}}
@extends('layouts.guest')
@section('title', __('দোকানদার রেজিস্ট্রেশন'))
@section('subtitle', __('কয়েক মিনিটে অ্যাকাউন্ট খুলুন — অনুমোদনের পর বাকিতে কেনাকাটা করুন'))
@section('width', 'max-w-2xl')
@section('content')
{{-- ===== ধাপ ১: দেশ (সবার আগে)। বাছাই করলেই পেজ ওই দেশের ভাষায় বদলায় ===== --}}
<div class="mb-6">
    <label class="label">{{ __('দেশ *') }}</label>
    <div class="relative">
        <x-icon name="globe" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
        <select class="input pl-11! appearance-none" onchange="if (this.value) window.location = '{{ url('/locale/country') }}/' + this.value" aria-label="{{ __('দেশ') }}">
            <option value="">{{ __('দেশ বাছাই করুন') }}</option>
            @foreach ($countries as $c)
                <option value="{{ $c->id }}" @selected($countryId === $c->id)>{{ $c->flag }} {{ $c->name }}{{ $c->name_local && $c->name_local !== $c->name ? ' — ' . $c->name_local : '' }}</option>
            @endforeach
        </select>
        <x-icon name="chevron-down" class="w-4 h-4 absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
    </div>
    <div class="mt-1.5 text-xs text-slate-500">{{ __('দেশ বাছাই করলে ফর্মটি ওই দেশের ভাষায় দেখাবে') }}</div>
</div>

@if (! $countryId)
    <div class="alert alert-info"><x-icon name="info" class="w-5 h-5 mt-px" /><div>{{ __('রেজিস্ট্রেশন শুরু করতে আগে আপনার দেশ বাছাই করুন।') }}</div></div>
@elseif ($divisions->isEmpty())
    <div class="alert alert-info"><x-icon name="info" class="w-5 h-5 mt-px" /><div>{{ __('এই মুহূর্তে শুধু বাংলাদেশের দোকানদাররা রেজিস্ট্রেশন করতে পারবেন। অন্য দেশে শিগগিরই চালু হবে।') }}</div></div>
@else
<form method="POST" action="{{ route('register.submit') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    <input type="hidden" name="country_id" value="{{ $countryId }}">
    <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white"><span class="icon-tile tile-blue w-8! h-8! rounded-lg!"><x-icon name="user" class="w-4! h-4!" /></span> {{ __('ব্যক্তিগত ও দোকানের তথ্য') }}</div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="label">{{ __('আপনার নাম *') }}</label>
            <input name="name" value="{{ old('name') }}" class="input" required>
            @error('name')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">{{ __('দোকানের নাম *') }}</label>
            <input name="business_name" value="{{ old('business_name') }}" class="input" required>
            @error('business_name')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">{{ __('মোবাইল নম্বর *') }}</label>
            <input name="phone" value="{{ old('phone') }}" class="input" placeholder="01XXXXXXXXX" inputmode="numeric" required>
            @error('phone')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">{{ __('NID নম্বর *') }}</label>
            <input name="nid_no" value="{{ old('nid_no') }}" class="input" inputmode="numeric" required>
            @error('nid_no')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">{{ __('পাসওয়ার্ড * (কমপক্ষে ৮ অক্ষর)') }}</label>
            <input type="password" name="password" class="input" required>
            @error('password')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">{{ __('পাসওয়ার্ড আবার লিখুন *') }}</label>
            <input type="password" name="password_confirmation" class="input" required>
        </div>
    </div>

    <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white pt-2"><span class="icon-tile tile-teal w-8! h-8! rounded-lg!"><x-icon name="map-pin" class="w-4! h-4!" /></span> {{ __('এলাকা ও শপ') }}</div>
    <div x-data="locationPicker({division: '{{ old('division_id') }}', district: '{{ old('district_id') }}', upazila: '{{ old('upazila_id') }}', shop: '{{ old('shop_id') }}', withShops: true})" class="grid sm:grid-cols-3 gap-4">
        <div>
            <label class="label">{{ __('বিভাগ *') }}</label>
            <select name="division_id" x-model="division" @change="loadDistricts()" class="input" required>
                <option value="">{{ __('বাছাই করুন') }}</option>
                @foreach ($divisions as $d)<option value="{{ $d->id }}">{{ $d->label }}</option>@endforeach
            </select>
            @error('division_id')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">{{ __('জেলা *') }}</label>
            <select name="district_id" x-model="district" @change="loadUpazilas()" class="input" required>
                <option value="">{{ __('বাছাই করুন') }}</option>
                <template x-for="d in districts" :key="d.id"><option :value="d.id" x-text="d.label" :selected="d.id == district"></option></template>
            </select>
            @error('district_id')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">{{ __('উপজেলা *') }}</label>
            <select name="upazila_id" x-model="upazila" @change="loadShops()" class="input" required>
                <option value="">{{ __('বাছাই করুন') }}</option>
                <template x-for="u in upazilas" :key="u.id"><option :value="u.id" x-text="u.label" :selected="u.id == upazila"></option></template>
            </select>
            @error('upazila_id')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="sm:col-span-3">
            <label class="label">{{ __('আপনার এলাকার শপ *') }}</label>
            <select name="shop_id" x-model="shop" class="input" :disabled="!shops.length" required>
                <template x-for="s in shops" :key="s.id"><option :value="s.id" x-text="s.name + (s.address ? ' — ' + s.address : '')" :selected="s.id == shop"></option></template>
            </select>
            <div class="text-xs text-slate-500 mt-1" x-show="!upazila">{{ __('আগে উপজেলা বাছাই করুন।') }}</div>
            <div class="err" x-show="shopsLoaded && !shops.length">{{ __('দুঃখিত, আপনার জেলায় এখনো কোনো শপ নেই।') }}</div>
            @error('shop_id')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>

    <div>
        <label class="label">{{ __('ঠিকানা (বাজার/রোড/গ্রাম) *') }}</label>
        <input name="address" value="{{ old('address') }}" class="input" required>
        @error('address')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div>
        <label class="label">{{ __('ট্রেড লাইসেন্স নম্বর') }} {{ $tradeLicenseRequired ? '*' : __('(ঐচ্ছিক)') }}</label>
        <input name="trade_license_no" value="{{ old('trade_license_no') }}" class="input" @required($tradeLicenseRequired)>
        @error('trade_license_no')<div class="err">{{ $message }}</div>@enderror
    </div>
    @php $gReq = \App\Models\Setting::enabled('require_guarantor'); @endphp
    <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white pt-2"><x-i3d name="busts_in_silhouette" class="w-8 h-8" /> {{ __('গ্যারান্টর ও রেফারেন্স') }} @unless ($gReq)<span class="text-xs font-normal text-slate-500">{{ __('(ঐচ্ছিক, দিলে দ্রুত অনুমোদন হয়)') }}</span>@endunless</div>
    <div class="grid sm:grid-cols-3 gap-4">
        <div><label class="label">{{ __('গ্যারান্টরের নাম') }} {{ $gReq ? '*' : '' }}</label><input name="guarantor_name" value="{{ old('guarantor_name') }}" class="input" maxlength="100" @required($gReq)>@error('guarantor_name')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label class="label">{{ __('গ্যারান্টরের মোবাইল') }} {{ $gReq ? '*' : '' }}</label><input name="guarantor_phone" value="{{ old('guarantor_phone') }}" class="input" inputmode="tel" placeholder="01XXXXXXXXX" @required($gReq)>@error('guarantor_phone')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label class="label">{{ __('সম্পর্ক') }}</label><input name="guarantor_relation" value="{{ old('guarantor_relation') }}" class="input" maxlength="50" placeholder="{{ __('ভাই / প্রতিবেশী') }}"></div>
        <div><label class="label">{{ __('রেফারেন্সের নাম') }}</label><input name="reference_name" value="{{ old('reference_name') }}" class="input" maxlength="100"></div>
        <div><label class="label">{{ __('রেফারেন্সের মোবাইল') }}</label><input name="reference_phone" value="{{ old('reference_phone') }}" class="input" inputmode="tel" placeholder="01XXXXXXXXX">@error('reference_phone')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label class="label">{{ __('বিকল্প মোবাইল (নিজের)') }}</label><input name="alt_phone" value="{{ old('alt_phone') }}" class="input" inputmode="tel" placeholder="01XXXXXXXXX">@error('alt_phone')<div class="err">{{ $message }}</div>@enderror</div>
    </div>
    <div class="rounded-xl bg-slate-50 dark:bg-white/[.04] p-3 flex flex-wrap items-center gap-3" x-data="{ lat: '{{ old('shop_lat') }}', lng: '{{ old('shop_lng') }}', msg: '' }">
        <x-i3d name="globe_with_meridians" class="w-8 h-8" />
        <div class="flex-1 text-sm"><div class="font-semibold">{{ __('দোকানের লোকেশন (GPS)') }}</div><div class="text-xs text-slate-500" x-text="lat ? (lat + ', ' + lng) : (msg || {{ Js::from(__('দোকানে দাঁড়িয়ে বাটন চাপুন — ডেলিভারি সহজ হবে')) }})"></div></div>
        <input type="hidden" name="shop_lat" :value="lat"><input type="hidden" name="shop_lng" :value="lng">
        <button type="button" class="btn btn-sm" @click="navigator.geolocation ? navigator.geolocation.getCurrentPosition(p => { lat = p.coords.latitude.toFixed(6); lng = p.coords.longitude.toFixed(6) }, () => msg = {{ Js::from(__('লোকেশন পাওয়া যায়নি, ব্রাউজারে অনুমতি দিন')) }}, { enableHighAccuracy: true, timeout: 10000 }) : msg = {{ Js::from(__('এই ব্রাউজারে GPS নেই')) }}"><x-icon name="map-pin" class="w-4 h-4" /> {{ __('লোকেশন নিন') }}</button>
    </div>
    <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white pt-2"><span class="icon-tile tile-violet w-8! h-8! rounded-lg!"><x-icon name="camera" class="w-4! h-4!" /></span> {{ __('ছবি ও ডকুমেন্ট') }}</div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="label">{{ __('আপনার ছবি * (সর্বোচ্চ ৩ MB)') }}</label>
            <input type="file" name="photo" accept="image/*" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-brand-700 file:font-semibold" required>
            @error('photo')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label">{{ __('NID কার্ডের ছবি * (সর্বোচ্চ ৩ MB)') }}</label>
            <input type="file" name="nid_photo" accept="image/*" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-brand-700 file:font-semibold" required>
            @error('nid_photo')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="sm:col-span-2">
            <label class="label">{{ __('দোকানের ছবি (ঐচ্ছিক)') }}</label>
            <input type="file" name="shop_photo" accept="image/*" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-brand-700 file:font-semibold">
            @error('shop_photo')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>
    <label class="flex items-start gap-2 text-sm text-slate-600 dark:text-slate-300 rounded-xl bg-slate-50 dark:bg-white/[.04] p-3">
        <input type="checkbox" name="terms" value="1" class="check mt-0.5" @checked(old('terms'))>
        <span>{{ __('আমি নিশ্চিত করছি যে উপরের সব তথ্য সঠিক, এবং কোম্পানির নিয়ম ও শর্তাবলী মেনে চলব।') }} <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-brand-600">{{ __('শর্তাবলী') }}</a> · <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-brand-600">{{ __('প্রাইভেসি') }}</a></span>
    </label>
    @error('terms')<div class="err">{{ $message }}</div>@enderror

    <button class="btn-primary w-full py-3! text-base"><x-icon name="user-plus" class="w-4 h-4" /> {{ __('রেজিস্ট্রেশন করুন') }}</button>
</form>
@endif
@endsection
@section('below')
<p class="mt-6 text-center text-sm text-slate-600 dark:text-slate-400">{{ __('আগেই অ্যাকাউন্ট আছে?') }} <a href="{{ route('login') }}" class="font-bold text-brand-600 dark:text-brand-300 hover:underline">{{ __('লগইন') }}</a></p>
@endsection
