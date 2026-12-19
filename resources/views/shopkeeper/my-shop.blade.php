{{-- দোকানদার → আমার শপ: যে শপের অধীনে রেজিস্ট্রেশন, তার ঠিকানা/ম্যানেজার/যোগাযোগ। কন্ট্রোলার: Shopkeeper/AccountController@myShop --}}
@extends('layouts.shop')
@section('title', __('আমার শপ'))
@section('subtitle', __('যে শপ থেকে আপনার অর্ডার ডেলিভারি ও কিস্তি আদায় হয়'))
@section('content')
@if ($shop)
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="hero xl:col-span-2">
        <div class="relative z-10">
            <span class="chip"><x-icon name="store" class="w-3.5 h-3.5" /> {{ __('আপনার শপ') }}</span>
            <div class="mt-4 text-3xl font-extrabold">{{ $shop->name }}</div>
            <div class="mt-2 text-white/80 flex items-center gap-2"><x-icon name="map-pin" class="w-4 h-4" /> {{ $shop->address }} · {{ $shop->upazila?->label }}, {{ $shop->upazila?->district?->label }}</div>
            <div class="mt-6 flex flex-wrap gap-3">
                @if ($shop->phone)<a href="tel:{{ $shop->phone }}" class="btn-light"><x-icon name="phone" class="w-4 h-4" /> {{ __('কল করুন') }}</a>@endif
                @feature('sk.support')<a href="{{ route('support.create') }}" class="btn-glass"><x-icon name="message-circle" class="w-4 h-4" /> {{ __('মেসেজ পাঠান') }}</a>@endfeature
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-title mb-4">{{ __('শপ ম্যানেজার') }}</div>
        @if ($shop->manager)
            <div class="flex items-center gap-3">
                <span class="w-14 h-14 rounded-2xl bg-linear-to-br from-brand-500 to-violet-600 grid place-items-center text-white text-xl font-bold">{{ mb_substr($shop->manager->name, 0, 1) }}</span>
                <div>
                    <div class="font-bold text-slate-900 dark:text-white">{{ $shop->manager->name }}</div>
                    <div class="text-sm text-slate-500">{{ $shop->manager->phone }}</div>
                </div>
            </div>
        @else
            <div class="text-sm text-slate-500">{{ __('এখনো ম্যানেজার নির্ধারিত হয়নি') }}</div>
        @endif
    </div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
    <x-stat :label="__('মোট অর্ডার')" icon="clipboard-list" color="blue">{{ $orderCount }}</x-stat>
    <x-stat :label="__('আপনার উপজেলা')" icon="map" color="teal">{{ $user->profile?->upazila?->label ?? '—' }}</x-stat>
    <x-stat :label="__('অ্যাকাউন্ট স্ট্যাটাস')" icon="badge-check" color="green"><x-status :value="$user->profile?->verification_status ?? 'pending'" class="text-sm!" /></x-stat>
</div>
@else
    <div class="card text-center py-14">
        <span class="icon-tile tile-amber w-14! h-14! mx-auto"><x-icon name="store" class="w-7! h-7!" /></span>
        <div class="mt-3 font-semibold">{{ __('শপ নির্ধারিত নেই') }}</div>
        <div class="text-sm text-slate-500">{{ __('অফিসে যোগাযোগ করুন।') }}</div>
    </div>
@endif
@endsection
