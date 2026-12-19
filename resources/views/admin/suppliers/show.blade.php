{{-- v5.0 একজন সাপ্লায়ারের বিস্তারিত: তথ্য, অ্যাকাউন্ট, প্রোডাক্ট, সাপ্লাই অর্ডার, পেমেন্ট --}}
@extends('layouts.admin')
@section('title', $supplier->business_name)
@section('subtitle', $supplier->areaName())
@section('actions')<a href="{{ route('admin.suppliers.edit', $supplier) }}" class="btn"><x-icon name="pencil" class="w-4 h-4" /> {{ __('এডিট') }}</a>@endsection
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('হিসাবে আসছে')" i3d="hourglass_not_done" color="violet">{{ $tk($supplier->unsettled()) }}<x-slot:hint>{{ __('ডেলিভারি হয়েছে, পরের দৈনিক হিসাবে পেন্ডিং হবে') }}</x-slot:hint></x-stat>
    <x-stat :label="__('ট্রান্সফার পেন্ডিং')" i3d="bank" color="amber">{{ $tk($supplier->pendingPayout()) }}</x-stat>
    <x-stat :label="__('মোট পেয়েছে')" i3d="money_bag" color="green">{{ $tk($supplier->paidTotal()) }}</x-stat>
    <x-stat :label="__('প্রোডাক্ট')" i3d="shopping_bags" color="blue">{{ $products->count() }}</x-stat>
</div>
<div class="grid xl:grid-cols-[1fr_360px] gap-5 items-start">
    <div class="space-y-5 min-w-0">
        <div class="card overflow-x-auto">
            <div class="card-title mb-3">{{ __('সাপ্লাই অর্ডার (শেষ ৩০)') }}</div>
            <table class="tbl"><thead><tr><th>{{ __('নং') }}</th><th>{{ __('অর্ডার') }}</th><th>{{ __('পণ্য') }}</th><th class="text-right">{{ __('টাকা') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>{{ __('পেমেন্ট') }}</th></tr></thead><tbody>
            @forelse ($orders as $o)
                <tr><td class="font-medium">{{ $o->supply_no }}<div class="text-xs text-slate-500">{{ $o->created_at->format('d/m/Y') }}</div></td>
                    <td><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.orders.show', $o->order_id) }}">{{ $o->order?->order_no }}</a><div class="text-xs text-slate-500">{{ $o->order?->shop?->name }}</div></td>
                    <td class="text-xs">{{ $o->items->map(fn ($i) => $i->product_name . ' × ' . $i->qty)->implode(', ') }}</td>
                    <td class="text-right">{{ $tk($o->amount) }}</td><td>@include('admin.suppliers.partials.badge', ['row' => $o])</td>
                    <td class="text-xs">{{ $o->payout_id ? '#' . $o->payout_id : ($o->status === 'delivered' ? __('হিসাবে আসছে') : '—') }}</td></tr>
            @empty <tr><td colspan="6" class="text-center text-slate-500">{{ __('এখনো কোনো সাপ্লাই অর্ডার নেই') }}</td></tr> @endforelse
            </tbody></table>
        </div>
        <div class="card overflow-x-auto">
            <div class="card-title mb-3">{{ __('পেমেন্ট') }}</div>
            <table class="tbl"><thead><tr><th>{{ __('নং') }}</th><th>{{ __('তারিখ') }}</th><th>{{ __('ধরন') }}</th><th class="text-right">{{ __('টাকা') }}</th><th>{{ __('অ্যাকাউন্ট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>TrxID</th></tr></thead><tbody>
            @forelse ($payouts as $p)
                <tr><td class="font-medium">{{ $p->payout_no }}</td><td class="text-xs">{{ $p->created_at->format('d/m/Y') }}</td><td class="text-xs">{{ $p->source === 'daily' ? __('দৈনিক হিসাব') : __('উইথড্র অনুরোধ') }}</td>
                    <td class="text-right">{{ $tk($p->amount) }}</td><td class="text-xs">{{ $p->accountText() }}</td><td>@include('admin.suppliers.partials.badge', ['payout' => $p])</td><td class="text-xs">{{ $p->trx_id }}</td></tr>
            @empty <tr><td colspan="7" class="text-center text-slate-500">{{ __('কোনো পেমেন্ট নেই') }}</td></tr> @endforelse
            </tbody></table>
        </div>
        <div class="card overflow-x-auto">
            <div class="card-title mb-3">{{ __('এই সাপ্লায়ারের প্রোডাক্ট') }}</div>
            <table class="tbl"><thead><tr><th>{{ __('নাম') }}</th><th>SKU</th><th class="text-right">{{ __('বিক্রির দাম') }}</th><th class="text-right">{{ __('সাপ্লায়ারের দাম') }}</th><th>{{ __('এলাকা') }}</th></tr></thead><tbody>
            @forelse ($products as $pr)
                <tr><td>{{ $pr->name }}</td><td class="text-xs">{{ $pr->sku }}</td><td class="text-right">{{ $tk($pr->salePrice()) }}</td><td class="text-right">{{ $tk($pr->supplierUnitPrice()) }}</td><td class="text-xs">{{ $pr->areaLabel(2) }}</td></tr>
            @empty <tr><td colspan="5" class="text-center text-slate-500">{{ __('প্রোডাক্ট ফর্মে এই সাপ্লায়ার বাছাই করুন।') }}</td></tr> @endforelse
            </tbody></table>
        </div>
    </div>
    <div class="space-y-5">
        <div class="card text-sm space-y-1.5">
            <div class="card-title mb-2">{{ __('তথ্য') }}</div>
            <div class="flex justify-between"><span class="text-slate-500">{{ __('যোগাযোগ') }}</span><span>{{ $supplier->user?->name }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">{{ __('মোবাইল') }}</span><span>{{ $supplier->user?->phone }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">{{ __('এলাকা') }}</span><span>{{ $supplier->areaName() ?: '—' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">{{ __('শপ') }}</span><span>{{ $supplier->shop?->name ?? '—' }}</span></div>
            <div><span class="text-slate-500">{{ __('ঠিকানা') }}:</span> {{ $supplier->address ?: '—' }}</div>
        </div>
        <div class="card text-sm">
            <div class="card-title mb-2">{{ __('টাকা নেওয়ার অ্যাকাউন্ট') }}</div>
            @forelse ($supplier->accounts as $a)
                <div class="py-1.5 border-b border-slate-100 dark:border-white/5"><b>{{ $a->typeLabel() }}</b> @if ($a->is_default)<span class="badge bg-emerald-100 text-emerald-700">{{ __('ডিফল্ট') }}</span>@endif
                    <div class="text-xs text-slate-500">{{ $a->account_name }} · {{ $a->account_no }} @if ($a->bank_name)· {{ $a->bank_name }} {{ $a->branch }} @if ($a->routing_no)({{ __('রাউটিং') }} {{ $a->routing_no }})@endif @endif</div></div>
            @empty <div class="text-slate-500">{{ __('সাপ্লায়ার এখনো অ্যাকাউন্ট যোগ করেনি।') }}</div> @endforelse
        </div>
    </div>
</div>
@endsection
