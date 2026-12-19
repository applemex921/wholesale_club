{{-- v5.0 ডেলিভারি স্ট্যাটাস: কোন অর্ডারে ডেলিভারি ম্যান নেই / দেওয়া হয়েছে / পথে / ডেলিভারড। কন্ট্রোলার: Admin/DeliveryController --}}
@extends('layouts.admin')
@section('title', __('ডেলিভারি'))
@section('subtitle', __('অর্ডারে ডেলিভারি ম্যান দিন — সে সাপ্লায়ার থেকে মাল নিয়ে দোকানদারকে পৌঁছে দেবে'))
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<div class="flex flex-wrap gap-2">
    @foreach (['unassigned' => __('ডেলিভারি ম্যান নেই'), 'assigned' => __('দেওয়া হয়েছে (মাল নেয়নি)'), 'on_way' => __('পথে আছে'), 'all' => __('সব চলমান'), 'delivered' => __('ডেলিভারড')] as $k => $v)
        <a href="{{ route('admin.deliveries.index', ['tab' => $k]) }}" class="btn btn-sm {{ $tab === $k ? 'btn-primary' : '' }}">{{ $v }}</a>
    @endforeach
</div>
@if ($men->isEmpty())
    <div class="alert alert-warn"><x-icon name="circle-alert" class="w-5 h-5 mt-px" /><div class="flex-1">{{ __('এখনো কোনো ডেলিভারি ম্যান নেই।') }} @if (auth()->user()->isAdmin())<a href="{{ route('admin.team.index', ['role' => 'delivery_man']) }}" class="underline font-bold">{{ __('ডেলিভারি ম্যান যোগ করুন') }}</a>@elseif (auth()->user()->isZonalManager())<a href="{{ route('admin.zone.team') }}" class="underline font-bold">{{ __('ডেলিভারি ম্যান যোগ করুন') }}</a>@endif</div></div>
@endif
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('সাপ্লায়ার') }}</th><th class="text-right">{{ __('মোট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>{{ __('ডেলিভারি ম্যান') }}</th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td>@if (auth()->user()->isAdmin() || auth()->user()->isShopManager() || auth()->user()->isZonalManager())<a href="{{ auth()->user()->isZonalManager() ? route('admin.zone.orders.show', $o) : route('admin.orders.show', $o) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ $o->order_no }}</a>@else<b>{{ $o->order_no }}</b>@endif
                    <div class="text-xs text-slate-500">{{ $o->shop?->name }} · {{ $o->created_at->format('d/m H:i') }}</div></td>
                <td>{{ $o->shopkeeper?->name }}<div class="text-xs text-slate-500">{{ $o->shopkeeper?->phone }}</div></td>
                <td class="text-xs">{{ $o->supplyOrders->map(fn ($s) => $s->supplier?->business_name)->filter()->unique()->implode(', ') ?: '—' }}</td>
                <td class="text-right">{{ $tk($o->total) }}<div class="text-xs text-slate-500">{{ $o->payment_type === 'credit' ? __('ক্রেডিট') : __('পরিশোধিত') }}</div></td>
                <td><x-status :value="$o->status" />@if ($o->picked_up_at)<div class="text-[11px] text-slate-500">{{ __('মাল নিয়েছে') }} {{ $o->picked_up_at->format('d/m H:i') }}</div>@endif</td>
                <td>
                    @if (in_array($o->status, ['delivered', 'cancelled'], true))
                        {{ $o->deliveryMan?->name ?? '—' }}
                    @else
                        <form method="POST" action="{{ route('admin.orders.assign-delivery', $o) }}" class="flex gap-1.5">@csrf
                            <select name="delivery_man_id" class="input py-1.5! min-w-40"><option value="">{{ __('— বাছাই করুন —') }}</option>
                                @foreach ($men as $m)<option value="{{ $m->id }}" @selected($o->delivery_man_id === $m->id)>{{ $m->name }}{{ $m->upazila ? ' · ' . $m->upazila->label : '' }}</option>@endforeach</select>
                            <button class="btn btn-sm">{{ __('সেভ') }}</button></form>
                    @endif
                </td>
            </tr>
        @empty <tr><td colspan="6" class="text-center py-10 text-slate-500">{{ __('এই তালিকায় কোনো অর্ডার নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
