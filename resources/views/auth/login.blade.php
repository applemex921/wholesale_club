{{--
| দোকানদারের লগইন পেজ (/login)।
| দেশ বাছাই করলে সাথে সাথে ভাষা বদলায় (বাংলাদেশ → বাংলা, ভারত → हिन्दी, বাকি → English)।
| দেশের তালিকা ও ভাষা: countries টেবিল (database/seeders/CountrySeeder.php)।
| কন্ট্রোলার: app/Http/Controllers/Auth/ShopkeeperLoginController.php
--}}
@extends('layouts.guest')
@section('title', __('আবার স্বাগতম'))
@section('subtitle', __('আপনার দোকানদার অ্যাকাউন্টে লগইন করুন'))
@section('content')
<form method="POST" action="{{ route('login.submit') }}" class="space-y-5" x-data="{ show: false }">
    @csrf
    <div>
        <label class="label">{{ __('দেশ') }}</label>
        <div class="relative">
            <x-icon name="globe" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
            <select name="country_id" class="input pl-11! appearance-none"
                    onchange="if (this.value) window.location = '{{ url('/locale/country') }}/' + this.value">
                <option value="">{{ __('দেশ বাছাই করুন') }}</option>
                @foreach ($countries as $c)
                    <option value="{{ $c->id }}" @selected($selectedCountry === $c->id)>{{ $c->flag }} {{ $c->name_local ?: $c->name }}{{ $c->name_local && $c->name_local !== $c->name ? ' (' . $c->name . ')' : '' }}</option>
                @endforeach
            </select>
            <x-icon name="chevron-down" class="w-4 h-4 absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
        </div>
        <div class="mt-1.5 text-xs text-slate-500">{{ __('দেশ অনুযায়ী সাইটের ভাষা ঠিক হবে') }}</div>
    </div>
    <div>
        <label class="label">{{ __('মোবাইল নম্বর') }}</label>
        <div class="relative">
            <x-icon name="smartphone" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input name="phone" value="{{ old('phone') }}" class="input pl-11!" placeholder="01XXXXXXXXX" inputmode="numeric" autocomplete="username" required autofocus>
        </div>
        @error('phone')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div>
        <div class="flex items-center justify-between">
            <label class="label">{{ __('পাসওয়ার্ড') }}</label>
            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-600 dark:text-brand-300 hover:underline mb-1.5">{{ __('পাসওয়ার্ড ভুলে গেছেন?') }}</a>
        </div>
        <div class="relative">
            <x-icon name="lock" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input :type="show ? 'text' : 'password'" type="password" name="password" class="input pl-11! pr-11!" autocomplete="current-password" required>
            <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <x-icon name="eye" class="w-[18px] h-[18px]" x-show="!show" /><x-icon name="eye-off" class="w-[18px] h-[18px]" x-show="show" x-cloak />
            </button>
        </div>
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300"><input type="checkbox" name="remember" class="check"> {{ __('মনে রাখুন') }}</label>
    <button class="btn-primary w-full py-3! text-base">{{ __('লগইন') }} <x-icon name="arrow-right" class="w-4 h-4" /></button>
</form>
@endsection
@section('below')
<p class="mt-6 text-center text-sm text-slate-600 dark:text-slate-400">{{ __('অ্যাকাউন্ট নেই?') }} <a href="{{ route('register') }}" class="font-bold text-brand-600 dark:text-brand-300 hover:underline">{{ __('রেজিস্ট্রেশন করুন') }}</a></p>
<p class="mt-2 text-center text-xs text-slate-400"><a href="{{ route('admin.login') }}" class="hover:underline">{{ __('অ্যাডমিন / শপ ম্যানেজার লগইন') }} →</a></p>
@endsection
