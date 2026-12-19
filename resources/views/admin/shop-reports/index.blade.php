{{-- সব শপ (৬৪ জেলা) এর তুলনা: বিক্রি, আদায়, স্টক যোগ, র‍্যাংকিং — শুধু অ্যাডমিন --}}
@extends('layouts.admin')
@section('title', __('শপ ম্যানেজার রিপোর্ট'))
@section('content')
@include('admin.shop-reports._filter')

@php
    $totSales = $rows->sum('sales');
    $maxSales = max(1, $rows->max('sales'));
    $noManager = $rows->filter(fn ($r) => ! $r['shop']->manager)->count();
@endphp
<section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-5">
    <x-stat :label="__('জেলা কভারেজ')" i3d="chart_increasing" color="blue">{{ $covered }}/{{ $districts }}<x-slot:hint>{{ __('শপ আছে এমন জেলা') }}</x-slot:hint></x-stat>
    <x-stat :label="__('মোট শপ')" i3d="convenience_store" color="violet">{{ $rows->count() }}<x-slot:hint>{{ __(':n টিতে ম্যানেজার নেই', ['n' => $noManager]) }}</x-slot:hint></x-stat>
    <x-stat :label="__('মোট বিক্রি')" i3d="money_bag" color="green"><x-money :amount="$totSales" /><x-slot:hint>{{ $label }}</x-slot:hint></x-stat>
    <x-stat :label="__('মোট আদায়')" i3d="purse" color="amber"><x-money :amount="$rows->sum('collection')" /><x-slot:hint>{{ __(':n অর্ডার', ['n' => $rows->sum('orders')]) }}</x-slot:hint></x-stat>
</section>

<div class="card overflow-x-auto">
    <div class="flex items-center justify-between mb-3">
        <h2 class="card-title">{{ __('শপ অনুযায়ী পারফরম্যান্স') }} · {{ $label }}</h2>
        <a href="{{ route('admin.shops.index') }}" class="link-more text-sm">{{ __('শপ ও ম্যানেজার') }} →</a>
    </div>
    <table class="tbl">
        <thead><tr><th>#</th><th>{{ __('শপ') }}</th><th>{{ __('জেলা') }}</th><th>{{ __('ম্যানেজার') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('স্টক যোগ') }}</th><th>{{ __('অর্ডার') }}</th><th class="min-w-48">{{ __('বিক্রি') }}</th><th>{{ __('আদায়') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td class="font-semibold">{{ $r['shop']->name }}</td>
                <td class="text-xs">{{ $r['shop']->upazila?->district?->label }}</td>
                <td>{{ $r['shop']->manager?->name ?? '—' }}@if ($r['shop']->manager)<div class="text-xs text-slate-500">{{ $r['shop']->manager->phone }}</div>@endif</td>
                <td>{{ $r['shop']->shopkeepers_count }}</td>
                <td>{{ number_format($r['stock_in']) }}</td>
                <td>{{ $r['orders'] }}</td>
                <td>
                    <div class="flex items-center gap-2"><div class="h-2 rounded-full bg-linear-to-r from-brand-500 to-violet-500" style="width: {{ max(2, round($r['sales'] / $maxSales * 100)) }}%"></div></div>
                    <div class="text-xs font-semibold mt-1"><x-money :amount="$r['sales']" /></div>
                </td>
                <td><x-money :amount="$r['collection']" /></td>
                <td class="whitespace-nowrap"><a class="btn btn-sm" href="{{ route('admin.shop-reports.show', ['shop' => $r['shop']] + request()->only('month', 'from', 'to')) }}">{{ __('রিপোর্ট') }}</a>
                    <a class="btn btn-sm" target="_blank" href="{{ route('admin.shop-reports.print', ['shop' => $r['shop']] + request()->only('month', 'from', 'to')) }}"><x-icon name="printer" class="w-3.5 h-3.5" /></a></td>
            </tr>
        @empty <tr><td colspan="10" class="text-center text-slate-500">{{ __('কোনো শপ নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
</div>
@endsection
