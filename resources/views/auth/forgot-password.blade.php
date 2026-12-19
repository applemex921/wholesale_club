{{-- পাসওয়ার্ড ভুলে গেলে: মোবাইল নম্বর দিলে OTP যায়। কন্ট্রোলার: Auth/PasswordResetController --}}
@extends('layouts.guest')
@section('title', __('পাসওয়ার্ড রিসেট'))
@section('subtitle', __('আপনার মোবাইলে একটি OTP পাঠানো হবে'))
@section('content')
<form method="POST" action="{{ route('password.otp') }}" class="space-y-5">
    @csrf
    <div>
        <label class="label">{{ __('আপনার মোবাইল নম্বর') }}</label>
        <div class="relative">
            <x-icon name="smartphone" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input name="phone" value="{{ old('phone') }}" class="input pl-11!" placeholder="01XXXXXXXXX" inputmode="numeric" required autofocus>
        </div>
        @error('phone')<div class="err">{{ $message }}</div>@enderror
    </div>
    <button class="btn-primary w-full py-3! text-base"><x-icon name="send" class="w-4 h-4" /> {{ __('OTP পাঠান') }}</button>
</form>
@endsection
@section('below')
<p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand-600 dark:text-brand-300 hover:underline">← {{ __('লগইনে ফিরুন') }}</a></p>
@endsection
