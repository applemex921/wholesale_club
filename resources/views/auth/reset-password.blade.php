{{-- OTP + নতুন পাসওয়ার্ড দিয়ে রিসেট। কন্ট্রোলার: Auth/PasswordResetController --}}
@extends('layouts.guest')
@section('title', __('নতুন পাসওয়ার্ড দিন'))
@section('subtitle', __(':phone নম্বরে পাঠানো OTP এবং নতুন পাসওয়ার্ড দিন।', ['phone' => $phone]))
@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-5">
    @csrf
    <div>
        <label class="label">OTP</label>
        <input name="code" class="input text-center text-2xl! font-bold tracking-[0.5em]" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="••••••" required autofocus>
        @error('code')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div>
        <label class="label">{{ __('নতুন পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর)') }}</label>
        <input type="password" name="password" class="input" autocomplete="new-password" required>
        @error('password')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div>
        <label class="label">{{ __('নতুন পাসওয়ার্ড আবার লিখুন') }}</label>
        <input type="password" name="password_confirmation" class="input" autocomplete="new-password" required>
    </div>
    <button class="btn-primary w-full py-3! text-base"><x-icon name="key-round" class="w-4 h-4" /> {{ __('পাসওয়ার্ড বদলান') }}</button>
</form>
@endsection
@section('below')
<p class="mt-6 text-center text-sm"><a href="{{ route('password.request') }}" class="font-semibold text-brand-600 dark:text-brand-300 hover:underline">{{ __('OTP আবার পাঠান') }}</a></p>
@endsection
