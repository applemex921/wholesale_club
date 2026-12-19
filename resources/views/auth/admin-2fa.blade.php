{{-- সুপার অ্যাডমিনের ২-ধাপ যাচাই: পাসওয়ার্ডের পর ফোনে আসা ৬ ডিজিট কোড (সেটিং: সেটআপ → নিয়ম → admin_2fa) --}}
@extends('layouts.guest')
@section('panel', 'admin')
@section('title', __('২-ধাপ যাচাই'))
@section('subtitle', __(':phone নম্বরে পাঠানো ৬ ডিজিটের কোড দিন', ['phone' => $phone]))
@section('content')
<form method="POST" action="{{ route('admin.2fa.submit') }}" class="space-y-5">
    @csrf
    <input name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" class="input text-center text-2xl tracking-[.5em] font-mono" autocomplete="one-time-code" required autofocus>
    @error('code')<div class="err">{{ $message }}</div>@enderror
    <button class="btn-primary w-full py-3!"><x-icon name="shield-check" class="w-4 h-4" /> {{ __('যাচাই করুন') }}</button>
</form>
@endsection
