{{-- একটা শপের রিপোর্ট (শপ ম্যানেজারের নিজের প্যানেল): চার্ট, বিক্রি, স্টক যোগ, আদায় ও সব রসিদ --}}
@extends('layouts.admin')
@section('title', __('শপ রিপোর্ট') . ': ' . $shop->name)
@section('content')
@include('admin.shop-reports._filter', ['printUrl' => route('admin.shop-reports.print', ['shop' => $shop] + request()->only('month', 'from', 'to'))])

@php
    $s = $summary;
    $max = max(1, collect($days)->max(fn ($d) => max($d['sales'], $d['collection'])));
@endphp
<div class="card flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3"><x-i3d name="convenience_store" class="w-12 h-12" />
        <div><div class="card-title">{{ $shop->name }}</div>
            <div class="card-sub">{{ $shop->upazila?->label }}, {{ $shop->upazila?->district?->label }} · {{ __('ম্যানেজার') }}: {{ $shop->manager?->name ?? '—' }}</div></div></div>
    <span class="badge bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200 text-sm font-semibold">{{ $label }}</span>
</div>

<section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-5">
    <x-stat :label="__('মোট বিক্রি')" i3d="money_bag" color="green"><x-money :amount="$s['sales']" /><x-slot:hint>{{ __(':n অর্ডার · :d ডেলিভারড', ['n' => $s['orders'], 'd' => $s['delivered']]) }}</x-slot:hint></x-stat>
    <x-stat :label="__('ক্যাশ / ক্রেডিট বিক্রি')" i3d="credit_card" color="violet"><x-money :amount="$s['cash_sales']" /><x-slot:hint>{{ __('ক্রেডিট') }}: ৳{{ number_format($s['credit_sales'], 2) }}</x-slot:hint></x-stat>
    <x-stat :label="__('স্টকে যোগ (প্রোডাক্ট)')" i3d="package" color="blue">{{ number_format($s['stock_in_qty']) }}<x-slot:hint>{{ __(':n ধরনের প্রোডাক্ট', ['n' => $s['stock_in_products']]) }}</x-slot:hint></x-stat>
    <x-stat :label="__('বিক্রি হওয়া পণ্য')" i3d="shopping_bags" color="orange">{{ number_format($s['items_sold']) }}<x-slot:hint>{{ __(':n ধরনের প্রোডাক্ট', ['n' => $s['products_sold']]) }}</x-slot:hint></x-stat>
    <x-stat :label="__('কিস্তি আদায়')" i3d="purse" color="amber"><x-money :amount="$s['collection']" /></x-stat>
    <x-stat :label="__('সার্ভিস + ডেলিভারি চার্জ')" i3d="coin" color="cyan"><x-money :amount="$s['service_charge'] + $s['delivery_charge']" /></x-stat>
    <x-stat :label="__('ওয়ালেট টপআপ')" i3d="money_with_wings" color="indigo"><x-money :amount="$s['topups']" /></x-stat>
    <x-stat :label="__('নতুন দোকানদার')" i3d="busts_in_silhouette" color="red">{{ $s['new_shopkeepers'] }}<x-slot:hint>{{ __('বাতিল অর্ডার') }}: {{ $s['cancelled'] }}</x-slot:hint></x-stat>
</section>

{{-- প্রতিদিনের চার্ট --}}
<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <h2 class="card-title">{{ __('প্রতিদিনের বিক্রি ও আদায়') }}</h2>
        <div class="flex gap-4 text-xs"><span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-brand-500"></span>{{ __('বিক্রি') }}</span><span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-500"></span>{{ __('আদায়') }}</span></div>
    </div>
    <div class="flex items-end gap-1 h-48 overflow-x-auto pb-1">
        @foreach ($days as $d)
            <div class="flex-1 min-w-4 flex flex-col items-center justify-end h-full group" title="{{ $d['label'] }}: ৳{{ number_format($d['sales']) }} / ৳{{ number_format($d['collection']) }}">
                <div class="w-full flex items-end justify-center gap-px h-full">
                    <div class="w-1/2 rounded-t bg-brand-500 group-hover:bg-brand-600" style="height: {{ $d['sales'] > 0 ? max(2, round($d['sales'] / $max * 100)) : 0 }}%"></div>
                    <div class="w-1/2 rounded-t bg-emerald-500 group-hover:bg-emerald-600" style="height: {{ $d['collection'] > 0 ? max(2, round($d['collection'] / $max * 100)) : 0 }}%"></div>
                </div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $d['label'] }}</div>
            </div>
        @endforeach
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    <div class="card overflow-x-auto">
        <h2 class="card-title mb-3">{{ __('কোন প্রোডাক্ট কত বিক্রি') }}</h2>
        <table class="tbl">
            <thead><tr><th>{{ __('প্রোডাক্ট') }}</th><th>{{ __('অর্ডার') }}</th><th>{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('টাকা') }}</th></tr></thead>
            <tbody>
            @forelse ($items as $it)
                <tr><td>{{ $it->product_name_snapshot }}</td><td>{{ $it->orders }}</td><td>{{ $it->qty }}</td><td class="text-right"><x-money :amount="$it->amount" /></td></tr>
            @empty <tr><td colspan="4" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
            </tbody>
        </table>
    </div>
    <div class="card overflow-x-auto">
        <h2 class="card-title mb-3">{{ __('স্টকে যোগ করা প্রোডাক্ট') }}</h2>
        <table class="tbl">
            <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('প্রোডাক্ট') }}</th><th>{{ __('পরিমাণ') }}</th><th>{{ __('কে') }}</th></tr></thead>
            <tbody>
            @forelse ($stockIn as $m)
                <tr><td class="text-xs">{{ $m->created_at->format('d/m/Y') }}</td><td>{{ $m->shopStock?->product?->name }}<div class="text-xs text-slate-500">{{ $m->note }}</div></td>
                    <td class="{{ $m->qty < 0 ? 'text-rose-600' : 'text-emerald-600' }} font-semibold">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}@if ($m->type === 'adjust')<span class="text-[10px] text-slate-400"> {{ __('অ্যাডজাস্ট') }}</span>@endif</td><td class="text-xs">{{ $m->creator?->name }}</td></tr>
            @empty <tr><td colspan="4" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card overflow-x-auto">
    <h2 class="card-title mb-3">{{ __('বিক্রির রসিদ (অর্ডার)') }}</h2>
    <table class="tbl">
        <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('অর্ডার নং') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('পেমেন্ট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th class="text-right">{{ __('টাকা') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td class="text-xs">{{ $o->placed_at?->format('d/m/Y h:i A') }}</td>
                <td><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td>
                <td>{{ $o->shopkeeper?->profile?->business_name ?? $o->shopkeeper?->name }}<div class="text-xs text-slate-500">{{ $o->shopkeeper?->phone }}</div></td>
                <td><x-status :value="$o->payment_type" /></td><td><x-status :value="$o->status" /></td>
                <td class="text-right"><x-money :amount="$o->total" /></td>
                <td><a href="{{ route('admin.orders.invoice', $o) }}" target="_blank" class="btn btn-sm"><x-icon name="printer" class="w-3.5 h-3.5" /></a></td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
</div>

<div class="card overflow-x-auto">
    <h2 class="card-title mb-3">{{ __('আদায়ের রসিদ (পেমেন্ট)') }}</h2>
    <table class="tbl">
        <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('রসিদ / tran_id') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('উদ্দেশ্য') }}</th><th>{{ __('মাধ্যম') }}</th><th>{{ __('কালেক্টর') }}</th><th class="text-right">{{ __('টাকা') }}</th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr>
                <td class="text-xs">{{ $p->paid_at?->format('d/m/Y h:i A') }}</td>
                <td class="font-mono text-xs">{{ $p->receipt_no ?: $p->tran_id }}</td>
                <td>{{ $p->user?->name }}<div class="text-xs text-slate-500">{{ $p->user?->phone }}</div></td>
                <td><x-status :value="$p->purpose" /> <span class="text-xs">{{ $p->plan?->order?->order_no }}</span></td>
                <td class="text-xs">{{ \App\Support\GatewayCatalog::label($p->gateway, $p->card_gateway_id) }}</td>
                <td class="text-xs">{{ $p->collector?->name }}</td>
                <td class="text-right"><x-money :amount="$p->amount" /></td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
</div>
@endsection
