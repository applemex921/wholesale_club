{{-- মোবাইল OTP যাচাই (রেজিস্ট্রেশনের পরে, বা যাচাই না হওয়া অবস্থায় লগইন করলে)। কন্ট্রোলার: Auth/RegisterController --}}
@extends('layouts.guest')
@section('title', ($purpose ?? '') === 'login' ? __('OTP দিয়ে লগইন') : __('মোবাইল নম্বর যাচাই'))
@section('subtitle', __(':phone নম্বরে ৬ ডিজিটের OTP পাঠানো হয়েছে। ৫ মিনিটের মধ্যে নিচে লিখুন।', ['phone' => $phone]))
@section('content')
<div class="flex justify-center mb-6"><span class="icon-tile tile-indigo w-16! h-16! rounded-2xl!"><x-icon name="message-square-text" class="w-8! h-8!" /></span></div>
<form method="POST" action="{{ route('otp.verify') }}" class="space-y-5">
    @csrf
    <div>
        <input name="code" class="input text-center text-3xl! font-bold tracking-[0.6em] py-4!" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="••••••" required autofocus>
        @error('code')<div class="err text-center">{{ $message }}</div>@enderror
    </div>
    <button class="btn-primary w-full py-3! text-base"><x-icon name="badge-check" class="w-4 h-4" /> {{ __('যাচাই করুন') }}</button>
</form>
<form method="POST" action="{{ route('otp.resend') }}" class="mt-5 text-center" x-data="{ left: 60, t: null }" x-init="t = setInterval(() => { if (left > 0) left-- }, 1000)">
    @csrf
    <button class="text-sm font-semibold text-brand-600 dark:text-brand-300 hover:underline disabled:opacity-50 disabled:no-underline" :disabled="left > 0">
        {{ __('OTP পাননি? আবার পাঠান') }} <span x-show="left > 0" x-text="'(' + left + ')'"></span>
    </button>
</form>
<p class="mt-3 text-center text-xs"><a href="{{ route('login') }}" class="text-slate-500 hover:underline">{{ __('অন্য নম্বর দিয়ে চেষ্টা করুন') }}</a></p>
@endsection
