{{-- প্রোফাইল (শুধু দেখা) ও পাসওয়ার্ড বদল --}}
@extends('layouts.shop')
@section('title', __('প্রোফাইল'))
@section('content')
@php $p = $user->profile; @endphp
<div class="hero">
    <div class="relative z-10 flex flex-wrap items-center gap-5">
        <span class="w-20 h-20 rounded-3xl bg-white/20 border border-white/30 grid place-items-center text-3xl font-extrabold">{{ mb_substr($user->name, 0, 1) }}</span>
        <div class="flex-1 min-w-0">
            <div class="text-2xl font-extrabold">{{ $user->name }}</div>
            <div class="mt-1 text-white/80 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                <span class="flex items-center gap-1.5"><x-icon name="{{ $user->isCustomer() ? 'user' : 'store' }}" class="w-4 h-4" /> {{ $user->isCustomer() ? $user->accountTypeLabel() : $p?->business_name }}</span>
                <span class="flex items-center gap-1.5"><x-icon name="phone" class="w-4 h-4" /> {{ $user->phone }}</span>
            </div>
        </div>
        <span class="chip text-sm! py-1.5!"><x-icon name="badge-check" class="w-4 h-4" /> {{ __('status.' . ($p?->verification_status ?? 'pending')) }}</span>
    </div>
</div>
<div class="grid md:grid-cols-2 gap-5">
    <div class="card space-y-3 text-sm">
        <h2 class="card-title flex items-center gap-2"><x-icon name="circle-user" class="w-5 h-5 text-brand-500" /> {{ __('আমার তথ্য') }}</h2>
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('নাম') }}</span><span>{{ $user->name }}</span></div>
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('মোবাইল') }}</span><span>{{ $user->phone }}</span></div>
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('অ্যাকাউন্টের ধরন') }}</span><span>{{ $user->accountTypeLabel() }}</span></div>
        @unless ($user->isCustomer())<div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('দোকান') }}</span><span>{{ $p?->business_name }}</span></div>@endunless
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">NID</span><span>{{ $p?->maskedNid() }}</span></div>
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('ট্রেড লাইসেন্স') }}</span><span>{{ $p?->trade_license_no ?: '—' }}</span></div>
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('ঠিকানা') }}</span><span class="text-right">{{ $p?->address }}, {{ $p?->upazila?->label }}, {{ $p?->upazila?->district?->label }}</span></div>
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('শপ') }}</span><span>{{ $p?->shop?->name }}</span></div>
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('যাচাই') }}</span><x-status :value="$p?->verification_status ?? 'pending'" /></div>
        <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-white/[.06]"><span class="text-slate-500">{{ __('ক্রেডিট লিমিট') }}</span><x-money :amount="$user->creditAccount?->credit_limit ?? 0" /></div>
        <p class="text-xs text-slate-500 pt-2">{{ __('তথ্য বদলাতে চাইলে অফিস বা আপনার শপে যোগাযোগ করুন।') }}</p>
    </div>
    <form method="POST" action="{{ route('profile.password') }}" class="card space-y-3">
        @csrf @method('PUT')
        <h2 class="card-title flex items-center gap-2"><x-icon name="key-round" class="w-5 h-5 text-brand-500" /> {{ __('পাসওয়ার্ড বদলান') }}</h2>
        <div><label class="label">{{ __('বর্তমান পাসওয়ার্ড') }}</label><input type="password" name="current_password" class="input" required>@error('current_password')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label class="label">{{ __('নতুন পাসওয়ার্ড') }}</label><input type="password" name="password" class="input" required>@error('password')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label class="label">{{ __('নতুন পাসওয়ার্ড আবার') }}</label><input type="password" name="password_confirmation" class="input" required></div>
        <button class="btn-primary"><x-icon name="save" class="w-4 h-4" /> {{ __('সেভ করুন') }}</button>
    </form>
</div>
@endsection
