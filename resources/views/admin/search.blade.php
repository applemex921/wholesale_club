{{-- হেডারের সার্চের ফলাফল। কন্ট্রোলার: Admin/SearchController --}}
@extends('layouts.admin')
@section('title', __('সার্চ'))
@section('subtitle', $q ? __('":q" এর ফলাফল', ['q' => $q]) : __('কমপক্ষে ২ অক্ষর লিখুন'))
@section('content')
<form class="card flex gap-2">
    <div class="relative flex-1">
        <x-icon name="search" class="w-[18px] h-[18px] absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
        <input name="q" value="{{ $q }}" class="input pl-11!" placeholder="{{ __('দোকানদার, অর্ডার নং বা প্রোডাক্ট খুঁজুন...') }}" autofocus>
    </div>
    <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
</form>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="card">
        <div class="flex items-center gap-2 card-title mb-3"><x-icon name="users" class="w-5 h-5 text-brand-500" /> {{ __('দোকানদার') }} <span class="count-badge bg-slate-100 dark:bg-white/10">{{ $results['shopkeepers']->count() }}</span></div>
        @forelse ($results['shopkeepers'] as $s)
            <a href="{{ route('admin.shopkeepers.show', $s) }}" class="flex items-center gap-3 py-2.5 border-b last:border-0 border-slate-100 dark:border-white/[.06]">
                <span class="w-9 h-9 rounded-full bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200 grid place-items-center font-bold text-sm">{{ mb_substr($s->name, 0, 1) }}</span>
                <span class="min-w-0"><span class="block font-semibold truncate">{{ $s->name }}</span><span class="block text-xs text-slate-500">{{ $s->phone }} · {{ $s->profile?->business_name }}</span></span>
            </a>
        @empty <div class="text-sm text-slate-500 py-4">{{ __('কিছু পাওয়া যায়নি') }}</div> @endforelse
    </div>
    <div class="card">
        <div class="flex items-center gap-2 card-title mb-3"><x-icon name="clipboard-list" class="w-5 h-5 text-blue-500" /> {{ __('অর্ডার') }} <span class="count-badge bg-slate-100 dark:bg-white/10">{{ $results['orders']->count() }}</span></div>
        @forelse ($results['orders'] as $o)
            <a href="{{ route('admin.orders.show', $o) }}" class="flex items-center justify-between gap-3 py-2.5 border-b last:border-0 border-slate-100 dark:border-white/[.06]">
                <span><span class="block font-semibold">{{ $o->order_no }}</span><span class="block text-xs text-slate-500">{{ $o->shopkeeper?->name }}</span></span>
                <x-status :value="$o->status" />
            </a>
        @empty <div class="text-sm text-slate-500 py-4">{{ __('কিছু পাওয়া যায়নি') }}</div> @endforelse
    </div>
    <div class="card">
        <div class="flex items-center gap-2 card-title mb-3"><x-icon name="shopping-bag" class="w-5 h-5 text-emerald-500" /> {{ __('প্রোডাক্ট') }} <span class="count-badge bg-slate-100 dark:bg-white/10">{{ $results['products']->count() }}</span></div>
        @forelse ($results['products'] as $p)
            <div class="flex items-center justify-between gap-3 py-2.5 border-b last:border-0 border-slate-100 dark:border-white/[.06]">
                <span><span class="block font-semibold">{{ $p->name }}</span><span class="block text-xs text-slate-500">{{ $p->sku }}</span></span>
                <x-money :amount="$p->price" />
            </div>
        @empty <div class="text-sm text-slate-500 py-4">{{ __('কিছু পাওয়া যায়নি') }}</div> @endforelse
    </div>
</div>
@endsection
