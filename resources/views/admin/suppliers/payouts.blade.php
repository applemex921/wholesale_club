{{-- v5.0 সাপ্লায়ার পেমেন্ট: দৈনিক হিসাবের "ট্রান্সফার পেন্ডিং" → ম্যানুয়ালি টাকা পাঠিয়ে TrxID দিয়ে কমপ্লিট --}}
@extends('layouts.admin')
@section('title', __('সাপ্লায়ার পেমেন্ট'))
@section('subtitle', __('প্রতিদিন রাতে ডেলিভারি হওয়া টাকার হিসাব পেন্ডিং হয় — ব্যাংক/বিকাশ/নগদে পাঠিয়ে কমপ্লিট করুন'))
@section('actions')
    <a href="{{ route('admin.supplier-payouts.print') }}" target="_blank" class="btn"><x-icon name="printer" class="w-4 h-4" /> {{ __('পেন্ডিং তালিকা প্রিন্ট') }}</a>
    <form method="POST" action="{{ route('admin.supplier-payouts.settle') }}">@csrf<button class="btn-primary"><x-icon name="refresh-cw" class="w-4 h-4" /> {{ __('এখনই হিসাব করুন') }}</button></form>
@endsection
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<div class="grid sm:grid-cols-2 gap-4">
    <x-stat :label="__('ট্রান্সফার পেন্ডিং (মোট)')" i3d="bank" color="amber">{{ $tk($pendingTotal) }}</x-stat>
    <x-stat :label="__('হিসাবে আসছে (এখনো পেন্ডিং হয়নি)')" i3d="hourglass_not_done" color="violet">{{ $tk($unsettled) }}<x-slot:hint>{{ __('রাত ০১:৩০ এ অটো, বা উপরের বাটনে এখনই') }}</x-slot:hint></x-stat>
</div>
<div class="flex flex-wrap gap-2">
    @foreach (['pending' => __('ট্রান্সফার পেন্ডিং'), 'paid' => __('কমপ্লিট'), 'rejected' => __('বাতিল'), 'all' => __('সব')] as $k => $v)
        <a href="{{ route('admin.supplier-payouts.index', ['status' => $k]) }}" class="btn btn-sm {{ $status === $k ? 'btn-primary' : '' }}">{{ $v }}</a>
    @endforeach
</div>
<div class="space-y-3">
@forelse ($payouts as $p)
    <div class="card flex flex-col lg:flex-row lg:items-center gap-4" x-data="{ open: false }">
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2"><b>{{ $p->payout_no }}</b> @include('admin.suppliers.partials.badge', ['payout' => $p])
                <span class="text-xs text-slate-500">{{ $p->source === 'daily' ? __('দৈনিক হিসাব') . ' · ' . $p->period_date?->format('d/m/Y') : __('সাপ্লায়ারের উইথড্র অনুরোধ') }}</span></div>
            <div class="mt-1"><a href="{{ route('admin.suppliers.show', $p->supplier_id) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ $p->supplier?->business_name }}</a> <span class="text-xs text-slate-500">{{ $p->supplier?->user?->phone }}</span></div>
            <div class="text-sm mt-1"><x-icon name="landmark" class="w-4 h-4 inline text-slate-400" /> {{ $p->accountText() }}</div>
            @if ($p->trx_id)<div class="text-xs text-emerald-700 mt-1">TrxID: {{ $p->trx_id }} · {{ $p->processor?->name }} · {{ $p->processed_at?->format('d/m/Y H:i') }}</div>@endif
            @if ($p->admin_note)<div class="text-xs text-slate-500 mt-1">{{ $p->admin_note }}</div>@endif
        </div>
        <div class="text-2xl font-extrabold">{{ $tk($p->amount) }}</div>
        @if ($p->status === 'pending')
            <div class="flex flex-col gap-2 lg:w-80">
                <form method="POST" action="{{ route('admin.supplier-payouts.pay', $p) }}" class="flex gap-2">@csrf
                    <input name="trx_id" class="input" placeholder="{{ __('TrxID / রেফারেন্স') }}" required maxlength="80">
                    <button class="btn-primary whitespace-nowrap"><x-icon name="check" class="w-4 h-4" /> {{ __('পেইড') }}</button></form>
                <button type="button" class="text-xs text-rose-600 text-left" @click="open = !open">{{ __('বাতিল করুন') }}</button>
                <form method="POST" action="{{ route('admin.supplier-payouts.reject', $p) }}" class="flex gap-2" x-show="open" x-cloak>@csrf
                    <input name="admin_note" class="input" placeholder="{{ __('কারণ') }}" required maxlength="300"><button class="btn text-rose-600">{{ __('বাতিল') }}</button></form>
            </div>
        @endif
    </div>
@empty
    <div class="card text-center py-12"><x-i3d name="bank" class="w-14 h-14 mx-auto" /><div class="mt-2 text-slate-500">{{ __('এই তালিকায় কিছু নেই') }}</div></div>
@endforelse
</div>
{{ $payouts->links() }}
@endsection
