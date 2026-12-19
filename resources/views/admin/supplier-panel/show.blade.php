{{-- v5.0 একটা সাপ্লাই অর্ডারের বিস্তারিত (সাপ্লায়ার প্যানেল) --}}
@extends('layouts.admin')
@section('title', __('সাপ্লাই অর্ডার') . ' ' . $row->supply_no)
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<div class="grid lg:grid-cols-[1fr_340px] gap-5 items-start">
    <div class="card overflow-x-auto">
        <div class="flex items-center justify-between mb-3"><div class="card-title">{{ __('পণ্য') }}</div>@include('admin.suppliers.partials.badge', ['row' => $row])</div>
        <table class="tbl"><thead><tr><th>{{ __('প্রোডাক্ট') }}</th><th class="text-right">{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('দাম') }}</th><th class="text-right">{{ __('মোট') }}</th></tr></thead><tbody>
        @foreach ($row->items as $i)<tr><td>{{ $i->product_name }}</td><td class="text-right">{{ $i->qty }}</td><td class="text-right">{{ $tk($i->unit_price) }}</td><td class="text-right">{{ $tk($i->line_total) }}</td></tr>@endforeach
        <tr><th colspan="3" class="text-right">{{ __('আপনার পাওনা') }}</th><th class="text-right">{{ $tk($row->amount) }}</th></tr>
        </tbody></table>
        <div class="flex gap-2 mt-4">
            @if ($row->status === 'new')<form method="POST" action="{{ route('admin.supplier.orders.accept', $row) }}">@csrf<button class="btn-primary"><x-icon name="check" class="w-4 h-4" /> {{ __('গ্রহণ করুন') }}</button></form>@endif
            @if (in_array($row->status, ['new', 'accepted'], true))<form method="POST" action="{{ route('admin.supplier.orders.ready', $row) }}">@csrf<button class="btn"><x-icon name="package-check" class="w-4 h-4" /> {{ __('মাল প্রস্তুত') }}</button></form>@endif
        </div>
    </div>
    <div class="card text-sm space-y-2">
        <div class="card-title">{{ __('ডেলিভারি') }}</div>
        <div class="flex justify-between"><span class="text-slate-500">{{ __('অর্ডার নং') }}</span><b>{{ $row->order?->order_no }}</b></div>
        <div class="flex justify-between"><span class="text-slate-500">{{ __('শপ') }}</span><span>{{ $row->order?->shop?->name }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">{{ __('ডেলিভারি ম্যান') }}</span><span>{{ $row->order?->deliveryMan?->name ?? '—' }}</span></div>
        @if ($row->order?->deliveryMan)<div class="flex justify-between"><span class="text-slate-500">{{ __('মোবাইল') }}</span><a href="tel:{{ $row->order->deliveryMan->phone }}" class="text-brand-600">{{ $row->order->deliveryMan->phone }}</a></div>@endif
        <div class="border-t border-slate-100 dark:border-white/5 pt-2 space-y-1 text-xs text-slate-500">
            <div>{{ __('গ্রহণ') }}: {{ $row->accepted_at?->format('d/m H:i') ?? '—' }}</div>
            <div>{{ __('প্রস্তুত') }}: {{ $row->ready_at?->format('d/m H:i') ?? '—' }}</div>
            <div>{{ __('ডেলিভারি ম্যানকে দেওয়া') }}: {{ $row->handed_at?->format('d/m H:i') ?? '—' }}</div>
            <div>{{ __('ডেলিভারি সম্পন্ন') }}: {{ $row->delivered_at?->format('d/m H:i') ?? '—' }}</div>
            <div>{{ __('পেমেন্ট') }}: {{ $row->payout ? $row->payout->payout_no . ' · ' . $row->payout->statusLabel() : ($row->status === 'delivered' ? __('হিসাবে আসছে') : '—') }}</div>
        </div>
    </div>
</div>
@endsection
