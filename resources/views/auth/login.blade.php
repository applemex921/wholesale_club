{{--
| লগইন পেজ (/login) — দোকানদার ও সাধারণ কাস্টমার।
| v6.0: উপরে "সাধারণ কাস্টমার / দোকানদার" → দেশ → মোবাইল নম্বর → OTP (পাসওয়ার্ড লাগে না)।
|       "পাসওয়ার্ড দিয়ে লগইন" ট্যাবও আছে (পুরনো অ্যাকাউন্টের জন্য)। নিচে বড় "অ্যাপ নিন" ব্যানার।
| দেশ বাছাই করলে সাথে সাথে ভাষা বদলায় (countries টেবিল)। কন্ট্রোলার: Auth/ShopkeeperLoginController
| OTP লগইন চালু/বন্ধ: সুপার অ্যাডমিন → ব্যবসার নিয়ম → "OTP দিয়ে লগইন"
--}}
@extends('layouts.guest')
@section('title', __('আবার স্বাগতম'))
@section('subtitle', $otpLogin ? __('মোবাইল নম্বর দিন — OTP দিয়ে লগইন করুন') : __('আপনার অ্যাকাউন্টে লগইন করুন'))
@section('content')
<form method="POST" action="{{ route('login.submit') }}" class="space-y-5" x-data="{ type: {{ Js::from(old('account_type', request('type', 'shop'))) }}, mode: {{ Js::from($otpLogin && ! $errors->has('password') && ! old('password_mode') ? 'otp' : 'password') }}, show: false }">
    @csrf
    @if ($customerOn)
        @include('auth.partials.type-toggle')
    @endif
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

    @if ($otpLogin)
        <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100 dark:bg-white/[.06] text-xs font-bold">
            <button type="button" @click="mode = 'otp'" :class="mode === 'otp' ? 'bg-white dark:bg-white/10 shadow text-slate-900 dark:text-white' : 'text-slate-500'" class="rounded-lg py-2"><x-icon name="message-square-text" class="w-3.5 h-3.5 inline" /> {{ __('OTP দিয়ে') }}</button>
            <button type="button" @click="mode = 'password'" :class="mode === 'password' ? 'bg-white dark:bg-white/10 shadow text-slate-900 dark:text-white' : 'text-slate-500'" class="rounded-lg py-2"><x-icon name="key-round" class="w-3.5 h-3.5 inline" /> {{ __('পাসওয়ার্ড দিয়ে') }}</button>
        </div>
    @endif

    <div x-show="mode === 'password'" @if ($otpLogin) x-cloak @endif>
        <div class="flex items-center justify-between">
            <label class="label">{{ __('পাসওয়ার্ড') }}</label>
            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-600 dark:text-brand-300 hover:underline mb-1.5">{{ __('পাসওয়ার্ড ভুলে গেছেন?') }}</a>
        </div>
        <div class="relative">
            <x-icon name="lock" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input :type="show ? 'text' : 'password'" type="password" name="password" class="input pl-11! pr-11!" autocomplete="current-password" :disabled="mode !== 'password'" :required="mode === 'password'" @if (! $otpLogin) required @endif>
            <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <x-icon name="eye" class="w-[18px] h-[18px]" x-show="!show" /><x-icon name="eye-off" class="w-[18px] h-[18px]" x-show="show" x-cloak />
            </button>
        </div>
        <input type="hidden" name="password_mode" value="1" :disabled="mode !== 'password'">
        <label class="mt-3 flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300"><input type="checkbox" name="remember" class="check"> {{ __('মনে রাখুন') }}</label>
    </div>

    <button class="btn-primary w-full py-3! text-base">
        <span x-show="mode === 'otp'" @if (! $otpLogin) x-cloak @endif class="inline-flex items-center gap-2"><x-icon name="send" class="w-4 h-4" /> {{ __('OTP পাঠান') }}</span>
        <span x-show="mode === 'password'" @if ($otpLogin) x-cloak @endif class="inline-flex items-center gap-2">{{ __('লগইন') }} <x-icon name="arrow-right" class="w-4 h-4" /></span>
    </button>
</form>
@endsection
@section('below')
<p class="mt-6 text-center text-sm text-slate-600 dark:text-slate-400">{{ __('অ্যাকাউন্ট নেই?') }} <a href="{{ route('register') }}" class="font-bold text-brand-600 dark:text-brand-300 hover:underline">{{ __('রেজিস্ট্রেশন করুন') }}</a></p>
@include('auth.partials.get-app-banner')
<p class="mt-4 text-center text-xs text-slate-400"><a href="{{ route('admin.login') }}" class="hover:underline">{{ __('অ্যাডমিন / শপ ম্যানেজার লগইন') }} →</a></p>
@endsection
