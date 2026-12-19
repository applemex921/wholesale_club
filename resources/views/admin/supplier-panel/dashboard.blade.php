{{-- v5.0 সাপ্লায়ারের ড্যাশবোর্ড: টাকার হিসাব, নতুন সাপ্লাই অর্ডার, মাসিক সাপ্লাই চার্ট --}}
@extends('layouts.admin')
@section('title', __('সাপ্লায়ার ড্যাশবোর্ড'))
@section('subtitle', $supplier->business_name . ($supplier->areaName() ? ' · ' . $supplier->areaName() : ''))
@section('content')
@include('partials.top-slider', ['role' => \App\Models\Banner::audienceFor(auth()->user())]) {{-- সুপার অ্যাডমিনের দেওয়া এই প্যানেলের ব্যানার --}}
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); $max = max(1, $months->max('amount')); @endphp
<div class="relative overflow-hidden rounded-3xl p-6 sm:p-8 text-white bg-linear-to-br from-emerald-600 via-teal-600 to-sky-700">
    <div class="absolute -right-10 -top-10 w-56 h-56 rounded-full bg-white/10"></div>
    <div class="relative flex flex-wrap items-center gap-6">
        <x-i3d name="convenience_store" class="w-20 h-20 drop-shadow-xl" />
        <div class="flex-1 min-w-[220px]">
            <div class="text-white/80 text-sm">{{ __('স্বাগতম') }}, {{ auth()->user()->name }}</div>
            <div class="text-2xl sm:text-3xl font-extrabold">{{ $supplier->business_name }}</div>
            <div class="text-white/80 text-sm mt-1">{{ __('অর্ডার আসলে গ্রহণ করুন → মাল প্রস্তুত করুন → ডেলিভারি ম্যানকে দিন। ডেলিভারি হলে টাকা আপনার হিসাবে আসে।') }}</div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.supplier.orders', ['status' => 'new']) }}" class="rounded-xl bg-white text-emerald-700 font-bold px-4 py-2.5">{{ __('নতুন অর্ডার') }} ({{ $stats['new'] }})</a>
            <a href="{{ route('admin.supplier.payouts') }}" class="rounded-xl bg-white/15 border border-white/30 font-bold px-4 py-2.5">{{ __('উইথড্র') }}</a>
        </div>
    </div>
</div>
@if ($supplier->accounts->isEmpty())
    <div class="alert alert-warn"><x-icon name="circle-alert" class="w-5 h-5 mt-px" /><div class="flex-1">{{ __('টাকা পেতে আগে একটা ব্যাংক / বিকাশ / নগদ অ্যাকাউন্ট যোগ করুন।') }} <a href="{{ route('admin.supplier.accounts') }}" class="font-bold underline">{{ __('অ্যাকাউন্ট যোগ করুন') }}</a></div></div>
@endif
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('হিসাবে আসছে')" i3d="hourglass_not_done" color="violet">{{ $tk($stats['unsettled']) }}<x-slot:hint>{{ __('ডেলিভারি হয়েছে · রাতের হিসাবে পেন্ডিং হবে') }}</x-slot:hint></x-stat>
    <x-stat :label="__('ট্রান্সফার পেন্ডিং')" i3d="bank" color="amber" :href="route('admin.supplier.payouts')">{{ $tk($stats['pending']) }}</x-stat>
    <x-stat :label="__('মোট পেয়েছেন')" i3d="money_bag" color="green">{{ $tk($stats['paid']) }}</x-stat>
    <x-stat :label="__('এ মাসে সাপ্লাই')" i3d="chart_increasing" color="blue">{{ $tk($stats['delivered_month']) }}<x-slot:hint>{{ __('চলমান অর্ডার') }}: {{ $stats['open'] }}</x-slot:hint></x-stat>
</div>
<div class="grid xl:grid-cols-[1fr_380px] gap-5 items-start">
    <div class="card overflow-x-auto">
        <div class="flex items-center justify-between mb-3"><div class="card-title">{{ __('সাম্প্রতিক সাপ্লাই অর্ডার') }}</div><a href="{{ route('admin.supplier.orders') }}" class="text-sm text-brand-600">{{ __('সব দেখুন →') }}</a></div>
        <table class="tbl"><thead><tr><th>{{ __('নং') }}</th><th>{{ __('শপ') }}</th><th>{{ __('ডেলিভারি ম্যান') }}</th><th class="text-right">{{ __('পাওনা') }}</th><th>{{ __('স্ট্যাটাস') }}</th></tr></thead><tbody>
        @forelse ($recent as $r)
            <tr><td><a href="{{ route('admin.supplier.orders.show', $r) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ $r->supply_no }}</a><div class="text-xs text-slate-500">{{ $r->created_at->format('d/m H:i') }}</div></td>
                <td class="text-sm">{{ $r->order?->shop?->name }}</td><td class="text-sm">{{ $r->order?->deliveryMan?->name ?? '—' }}</td>
                <td class="text-right">{{ $tk($r->amount) }}</td><td>@include('admin.suppliers.partials.badge', ['row' => $r])</td></tr>
        @empty <tr><td colspan="5" class="text-center text-slate-500 py-8">{{ __('এখনো কোনো সাপ্লাই অর্ডার আসেনি') }}</td></tr> @endforelse
        </tbody></table>
    </div>
    <div class="card">
        <div class="card-title mb-4">{{ __('শেষ ৬ মাসের সাপ্লাই') }}</div>
        <div class="flex items-end gap-3 h-44">
            @foreach ($months as $m)
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">{{ $m['amount'] > 0 ? '৳' . number_format($m['amount'] / 1000, 1) . 'k' : '' }}</div>
                    <div class="w-full max-w-12 rounded-t-lg bg-linear-to-t from-emerald-600 to-teal-400" style="height: {{ $m['amount'] > 0 ? max(3, round($m['amount'] / $max * 85)) : 0 }}%"></div>
                    <div class="text-[11px] text-slate-500 mt-1">{{ $m['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
