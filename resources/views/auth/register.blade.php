{{--
| রেজিস্ট্রেশন (v6.0 সহজ) — কন্ট্রোলার: Auth/RegisterController
|   ১. আপনি কে? সাধারণ কাস্টমার / দোকানদার   ২. দেশ (বাছাই করলে ফর্ম ওই দেশের ভাষায়)
|   ৩. নাম, মোবাইল, (দোকানদার: দোকানের নাম — ঐচ্ছিক)   ৪. বিভাগ → জেলা → উপজেলা + ঠিকানা
|   → মোবাইলে OTP → বসালেই লগইন। পাসওয়ার্ড/NID/ছবি লাগে না।
| দোকানদার: এলাকায় (উপজেলা/জেলা) আমাদের শপ না থাকলে অ্যাকাউন্ট খোলা যাবে না। সাধারণ কাস্টমার: যেকোনো এলাকা।
| NID শুধু ক্রেডিট/কিস্তি চালুর সময় (ক্রেডিট পেজে জমা → অ্যাডমিন অনুমোদন)।
--}}
@extends('layouts.guest')
@section('title', __('রেজিস্ট্রেশন'))
@section('subtitle', __('১ মিনিটে অ্যাকাউন্ট খুলুন — মোবাইলের OTP দিয়েই লগইন'))
@section('width', 'max-w-xl')
@section('content')
<div x-data="{ type: {{ Js::from($type) }} }" class="space-y-5">
    @if ($customerOn)
        @include('auth.partials.type-toggle')
        <div class="text-xs text-slate-500 -mt-2" x-show="type === 'customer'" x-cloak>{{ __('নিজের বা পরিবারের জন্য কিনবেন — যেকোনো এলাকা থেকে খুলতে পারবেন।') }}</div>
        <div class="text-xs text-slate-500 -mt-2" x-show="type === 'shop'">{{ __('দোকানের জন্য পাইকারি দামে কিনবেন — আপনার এলাকায় আমাদের শপ থাকতে হবে।') }}</div>
    @endif

    {{-- দেশ (বাছাই করলেই পেজ ওই দেশের ভাষায় বদলায়) --}}
    <div>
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
    <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="country_id" value="{{ $countryId }}">
        <input type="hidden" name="account_type" :value="type">
        @error('account_type')<div class="err">{{ $message }}</div>@enderror
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">{{ __('আপনার নাম *') }}</label>
                <input name="name" value="{{ old('name') }}" class="input" autocomplete="name" required>
                @error('name')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="label">{{ __('মোবাইল নম্বর *') }}</label>
                <input name="phone" value="{{ old('phone') }}" class="input" placeholder="01XXXXXXXXX" inputmode="numeric" autocomplete="tel" required>
                @error('phone')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="sm:col-span-2" x-show="type === 'shop'">
                <label class="label">{{ __('দোকানের নাম (ঐচ্ছিক)') }}</label>
                <input name="business_name" value="{{ old('business_name') }}" class="input" :disabled="type !== 'shop'">
                @error('business_name')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white pt-1"><span class="icon-tile tile-teal w-8! h-8! rounded-lg!"><x-icon name="map-pin" class="w-4! h-4!" /></span> {{ __('ঠিকানা') }}</div>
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
                <label class="label">{{ __('উপজেলা / থানা *') }}</label>
                <select name="upazila_id" x-model="upazila" @change="loadShops()" class="input" required>
                    <option value="">{{ __('বাছাই করুন') }}</option>
                    <template x-for="u in upazilas" :key="u.id"><option :value="u.id" x-text="u.label" :selected="u.id == upazila"></option></template>
                </select>
                @error('upazila_id')<div class="err">{{ $message }}</div>@enderror
            </div>
            {{-- এলাকার শপ (থাকলে) --}}
            <div class="sm:col-span-3" x-show="upazila && shopsLoaded" x-cloak>
                <template x-if="shops.length">
                    <div>
                        <label class="label">{{ __('আপনার এলাকার শপ') }}</label>
                        <select name="shop_id" x-model="shop" class="input">
                            <template x-for="s in shops" :key="s.id"><option :value="s.id" x-text="s.name + (s.address ? ' — ' + s.address : '')" :selected="s.id == shop"></option></template>
                        </select>
                    </div>
                </template>
                <template x-if="!shops.length">
                    <div>
                        <div class="alert alert-error text-sm" x-show="type === 'shop'"><x-icon name="circle-x" class="w-4 h-4 mt-px" /><div>{{ __('দুঃখিত, আপনার এলাকায় এখনো আমাদের কোনো শপ নেই, তাই দোকানদার অ্যাকাউন্ট খোলা যাবে না। সাধারণ কাস্টমার হিসেবে রেজিস্ট্রেশন করতে পারেন।') }}</div></div>
                        <div class="alert alert-info text-sm" x-show="type === 'customer'"><x-icon name="info" class="w-4 h-4 mt-px" /><div>{{ __('আপনার এলাকায় শপ নেই — প্রধান শপ থেকে সার্ভিস পাবেন।') }}</div></div>
                    </div>
                </template>
                @error('shop_id')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>
        <div>
            <label class="label">{{ __('ঠিকানা (বাসা/রোড/গ্রাম/বাজার) *') }}</label>
            <input name="address" value="{{ old('address') }}" class="input" maxlength="255" required>
            @error('address')<div class="err">{{ $message }}</div>@enderror
        </div>

        {{-- v6.1: পাসওয়ার্ড বাছাই — পরে পাসওয়ার্ড বা OTP, দুইভাবেই লগইন --}}
        @php $pwReq = \App\Models\Setting::enabled('register_password'); @endphp
        <div class="grid sm:grid-cols-2 gap-4" x-data="{ show: false }">
            <div>
                <label class="label">{{ $pwReq ? __('পাসওয়ার্ড *') : __('পাসওয়ার্ড (ঐচ্ছিক)') }}</label>
                <div class="relative">
                    <input :type="show ? 'text' : 'password'" name="password" class="input pr-11!" minlength="6" autocomplete="new-password" @required($pwReq) placeholder="{{ __('কমপক্ষে ৬ অক্ষর') }}">
                    <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" @click="show = !show" :aria-label="show ? 'hide' : 'show'"><x-icon name="eye" class="w-4 h-4" /></button>
                </div>
                @error('password')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="label">{{ __('পাসওয়ার্ড আবার লিখুন') }}{{ $pwReq ? ' *' : '' }}</label>
                <input :type="show ? 'text' : 'password'" name="password_confirmation" class="input" minlength="6" autocomplete="new-password" @required($pwReq)>
            </div>
            <p class="sm:col-span-2 -mt-2 text-xs text-slate-500">{{ __('পরে লগইনের সময় এই পাসওয়ার্ড দিয়ে, অথবা মোবাইলে OTP নিয়ে — যেভাবে সুবিধা ঢুকতে পারবেন।') }}</p>
        </div>

        <label class="flex items-start gap-2 text-sm text-slate-600 dark:text-slate-300 rounded-xl bg-slate-50 dark:bg-white/[.04] p-3">
            <input type="checkbox" name="terms" value="1" class="check mt-0.5" @checked(old('terms', true))>
            <span>{{ __('আমি কোম্পানির নিয়ম ও শর্তাবলী মেনে চলব।') }} <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-brand-600">{{ __('শর্তাবলী') }}</a> · <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-brand-600">{{ __('প্রাইভেসি') }}</a></span>
        </label>
        @error('terms')<div class="err">{{ $message }}</div>@enderror

        @if (\App\Models\Setting::enabled('otp_register'))
            <button class="btn-primary w-full py-3! text-base"><x-icon name="send" class="w-4 h-4" /> {{ __('OTP পাঠান') }}</button>
            <p class="text-xs text-center text-slate-500">{{ __('মোবাইলে ৬ ডিজিটের OTP যাবে — বসালেই অ্যাকাউন্ট চালু ও লগইন।') }}</p>
        @else
            <button class="btn-primary w-full py-3! text-base"><x-icon name="user-plus" class="w-4 h-4" /> {{ __('অ্যাকাউন্ট খুলুন') }}</button>
        @endif
    </form>
    @endif
</div>
@endsection
@section('below')
<p class="mt-6 text-center text-sm text-slate-600 dark:text-slate-400">{{ __('আগেই অ্যাকাউন্ট আছে?') }} <a href="{{ route('login') }}" class="font-bold text-brand-600 dark:text-brand-300 hover:underline">{{ __('লগইন') }}</a></p>
@include('auth.partials.get-app-banner')
@endsection
