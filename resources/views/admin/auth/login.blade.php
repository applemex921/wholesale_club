{{--
| অ্যাডমিন ও শপ ম্যানেজার লগইন পেজ (/admin/login)। লেআউট: layouts/guest.blade.php (panel = admin)
| কন্ট্রোলার: app/Http/Controllers/Auth/AdminLoginController.php
--}}
@extends('layouts.guest')
@section('panel', 'admin')
@section('title', __('অ্যাডমিন লগইন'))
@section('subtitle', __('সুপার অ্যাডমিন / শপ ম্যানেজার হিসেবে প্রবেশ করুন'))
@section('content')
<form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-5" x-data="{ show: false }">
    @csrf
    <div>
        <label class="label">{{ __('মোবাইল নম্বর') }}</label>
        <div class="relative">
            <x-icon name="smartphone" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input name="phone" value="{{ old('phone') }}" class="input pl-11!" placeholder="01XXXXXXXXX" autocomplete="username" required autofocus>
        </div>
        @error('phone')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div>
        <label class="label">{{ __('পাসওয়ার্ড') }}</label>
        <div class="relative">
            <x-icon name="lock" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input :type="show ? 'text' : 'password'" type="password" name="password" class="input pl-11! pr-11!" autocomplete="current-password" required>
            <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <x-icon name="eye" class="w-[18px] h-[18px]" x-show="!show" /><x-icon name="eye-off" class="w-[18px] h-[18px]" x-show="show" x-cloak />
            </button>
        </div>
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300"><input type="checkbox" name="remember" class="check"> {{ __('মনে রাখুন') }}</label>
    <button class="btn-primary w-full py-3! text-base"><x-icon name="shield-check" class="w-4 h-4" /> {{ __('লগইন') }}</button>
</form>
@endsection
@section('below')
<p class="mt-6 text-center text-xs text-slate-400"><a href="{{ route('login') }}" class="hover:underline">← {{ __('দোকানদার লগইন') }}</a></p>
@endsection
