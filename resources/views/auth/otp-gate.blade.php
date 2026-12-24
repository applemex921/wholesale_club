{{-- v6.1 পেজে ঢোকার আগে OTP (অ্যাডমিন → OTP ও SMS → "পেজে ঢোকার আগে OTP")। কন্ট্রোলার: OtpGateController --}}
@extends('layouts.guest')
@section('title', __('OTP দিয়ে নিশ্চিত করুন'))
@section('subtitle', __(':page খুলতে :phone নম্বরে পাঠানো ৬ ডিজিটের OTP লিখুন।', ['page' => $gate['label'], 'phone' => $phone]))
@section('content')
<div class="flex justify-center mb-6"><span class="icon-tile tile-indigo w-16! h-16! rounded-2xl!"><x-icon name="shield-check" class="w-8! h-8!" /></span></div>
<form method="POST" action="{{ route('otp-gate.verify') }}" class="space-y-5">
    @csrf
    <input type="hidden" name="g" value="{{ $gate['id'] }}">
    <div>
        <input name="code" class="input text-center text-3xl! font-bold tracking-[0.6em] py-4!" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="••••••" required autofocus>
        @error('code')<div class="err text-center">{{ $message }}</div>@enderror
    </div>
    <button class="btn-primary w-full py-3! text-base"><x-icon name="badge-check" class="w-4 h-4" /> {{ __('যাচাই করে এগিয়ে যান') }}</button>
</form>
<form method="POST" action="{{ route('otp-gate.resend') }}" class="mt-5 text-center" x-data="{ left: 60 }" x-init="setInterval(() => { if (left > 0) left-- }, 1000)">
    @csrf
    <button class="text-sm font-semibold text-brand-600 dark:text-brand-300 hover:underline disabled:opacity-50" :disabled="left > 0">{{ __('OTP পাননি? আবার পাঠান') }} <span x-show="left > 0" x-text="'(' + left + ')'"></span></button>
</form>
<p class="mt-3 text-center text-xs"><a href="{{ url()->previous() === url()->current() ? '/' : url()->previous() }}" class="text-slate-500 hover:underline">{{ __('← ফিরে যান') }}</a></p>
@endsection
