{{-- v5.0 জোনাল ম্যানেজারের জেলা ড্যাশবোর্ড। কন্ট্রোলার: Admin/ZoneController@dashboard --}}
@extends('layouts.admin')
@section('title', __(':d জেলা প্যানেল', ['d' => $district->label]))
@section('content')
@include('partials.top-slider', ['role' => \App\Models\Banner::audienceFor(auth()->user())]) {{-- সুপার অ্যাডমিনের দেওয়া এই প্যানেলের ব্যানার --}}
@php $tk = fn ($v) => '৳' . number_format((float) $v, 0); $max = max(1, $months->max('sales')); $q = auth()->user()->isAdmin() ? ['district_id' => $district->id] : []; @endphp
<div class="relative overflow-hidden rounded-3xl p-6 sm:p-8 text-white bg-linear-to-br from-indigo-600 via-violet-600 to-fuchsia-600">
    <div class="absolute -right-12 -bottom-16 w-64 h-64 rounded-full bg-white/10"></div>
    <div class="relative flex flex-wrap items-center gap-6">
        <x-i3d name="globe_with_meridians" class="w-20 h-20 drop-shadow-xl" />
        <div class="flex-1 min-w-[220px]">
            <div class="text-white/80 text-sm">{{ __('জোনাল প্যানেল') }} · {{ $district->division?->label }}</div>
            <div class="text-3xl font-extrabold">{{ $district->label }}</div>
            <div class="text-white/80 text-sm mt-1">{{ __(':s টি শপ · :u টি থানা', ['s' => $shops->count(), 'u' => $upazilas->count()]) }}</div>
        </div>
        <div class="grid grid-cols-2 gap-2 text-center">
            <div class="rounded-2xl bg-white/15 px-4 py-2"><div class="text-2xl font-extrabold">{{ $tk($stats['sales_month']) }}</div><div class="text-xs text-white/80">{{ __('এ মাসের বিক্রি') }}</div></div>
            <div class="rounded-2xl bg-white/15 px-4 py-2"><div class="text-2xl font-extrabold">{{ $stats['orders_today'] }}</div><div class="text-xs text-white/80">{{ __('আজকের অর্ডার') }}</div></div>
        </div>
    </div>
</div>
@include('admin.zone._nav')
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('কনফার্ম বাকি')" i3d="clipboard" color="blue" :href="route('admin.zone.orders', $q + ['status' => 'pending'])">{{ $stats['pending'] }}</x-stat>
    <x-stat :label="__('ডেলিভারি ম্যান দেওয়া বাকি')" i3d="delivery_truck" color="amber" :href="route('admin.deliveries.index', $q)">{{ $stats['unassigned'] }}<x-slot:hint>{{ __('পথে আছে') }}: {{ $stats['on_way'] }}</x-slot:hint></x-stat>
    <x-stat :label="__('দোকানদার')" i3d="busts_in_silhouette" color="violet" :href="route('admin.zone.shopkeepers', $q)">{{ $stats['shopkeepers'] }}</x-stat>
    <x-stat :label="__('বকেয়া কিস্তি')" i3d="warning" color="red">{{ $stats['overdue'] }}<x-slot:hint>{{ __('সাপ্লায়ার') }} {{ $stats['suppliers'] }} · {{ __('ডেলিভারি ম্যান') }} {{ $stats['delivery_men'] }}</x-slot:hint></x-stat>
</div>
<div class="grid xl:grid-cols-[1fr_400px] gap-5 items-start">
    <div class="space-y-5 min-w-0">
        <div class="card">
            <div class="card-title mb-4">{{ __('শেষ ৬ মাসের বিক্রি (ডেলিভারড)') }}</div>
            <div class="flex items-end gap-3 h-48">
                @foreach ($months as $m)
                    <div class="flex-1 flex flex-col items-center justify-end h-full">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">{{ $m['sales'] > 0 ? '৳' . number_format($m['sales'] / 1000, 1) . 'k' : '' }}</div>
                        <div class="w-full max-w-14 rounded-t-lg bg-linear-to-t from-indigo-600 to-fuchsia-500" style="height: {{ $m['sales'] > 0 ? max(3, round($m['sales'] / $max * 85)) : 0 }}%"></div>
                        <div class="text-[11px] text-slate-500 mt-1">{{ $m['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card overflow-x-auto">
            <div class="card-title mb-3">{{ __('শপভিত্তিক (এ মাস)') }}</div>
            <table class="tbl"><thead><tr><th>{{ __('শপ') }}</th><th>{{ __('ম্যানেজার') }}</th><th class="text-right">{{ __('বিক্রি') }}</th><th class="text-right">{{ __('অর্ডার') }}</th><th class="text-right">{{ __('কনফার্ম বাকি') }}</th></tr></thead><tbody>
            @forelse ($shops as $r)<tr><td class="font-medium">{{ $r['shop']->name }}</td><td class="text-sm">{{ $r['shop']->manager?->name ?? '—' }}</td><td class="text-right">{{ $tk($r['sales']) }}</td><td class="text-right">{{ $r['orders'] }}</td><td class="text-right">{{ $r['pending'] }}</td></tr>
            @empty <tr><td colspan="5" class="text-center text-slate-500">{{ __('এই জেলায় এখনো কোনো শপ নেই') }}</td></tr> @endforelse
            </tbody></table>
        </div>
        <div class="card overflow-x-auto">
            <div class="card-title mb-3">{{ __('সাম্প্রতিক অর্ডার') }}</div>
            <table class="tbl"><thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('শপ') }}</th><th class="text-right">{{ __('মোট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>{{ __('ডেলিভারি') }}</th></tr></thead><tbody>
            @forelse ($recent as $o)<tr><td>{{ $o->order_no }}</td><td>{{ $o->shopkeeper?->name }}</td><td class="text-sm">{{ $o->shop?->name }}</td><td class="text-right">{{ $tk($o->total) }}</td><td><x-status :value="$o->status" /></td><td class="text-sm">{{ $o->deliveryMan?->name ?? '—' }}</td></tr>
            @empty <tr><td colspan="6" class="text-center text-slate-500">{{ __('কোনো অর্ডার নেই') }}</td></tr> @endforelse
            </tbody></table>
        </div>
    </div>
    <div class="card">
        <div class="flex items-center justify-between mb-3"><div class="card-title">{{ __('থানাভিত্তিক ফিল্ড অফিসার') }}</div><a href="{{ route('admin.zone.team', $q) }}" class="text-sm text-brand-600">{{ __('টিম →') }}</a></div>
        <div class="space-y-1.5 max-h-[520px] overflow-y-auto scroll-thin">
            @foreach ($upazilas as $u)
                <div class="flex items-center justify-between text-sm py-1 border-b border-slate-100 dark:border-white/5">
                    <span>{{ $u->label }}</span>
                    @if (isset($officers[$u->id]))<span class="badge bg-emerald-100 text-emerald-700">{{ $officers[$u->id]->pluck('name')->implode(', ') }}</span>
                    @else<span class="badge bg-rose-50 text-rose-600">{{ __('অফিসার নেই') }}</span>@endif
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
