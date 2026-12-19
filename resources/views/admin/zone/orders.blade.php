{{-- v5.0 জেলার অর্ডার: কনফার্ম, ডেলিভারি ম্যান দেওয়া, সাপ্লায়ার ও ডেলিভারি স্ট্যাটাস --}}
@extends('layouts.admin')
@section('title', __(':d জেলার অর্ডার', ['d' => $district->label]))
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
@include('admin.zone._nav')
<form class="card flex flex-wrap gap-2">
    @if (auth()->user()->isAdmin())<input type="hidden" name="district_id" value="{{ $district->id }}">@endif
    <input name="q" value="{{ request('q') }}" class="input w-48" placeholder="{{ __('অর্ডার নং') }}">
    <select name="status" class="input w-44"><option value="">{{ __('সব স্ট্যাটাস') }}</option>@foreach (\App\Models\Order::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('দোকানদার') }}</th><th class="text-right">{{ __('মোট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>{{ __('সাপ্লায়ার') }}</th><th>{{ __('ডেলিভারি ম্যান') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td class="font-medium"><a href="{{ auth()->user()->isZonalManager() ? route('admin.zone.orders.show', $o) : route('admin.orders.show', $o) }}" class="text-brand-600 dark:text-brand-300">{{ $o->order_no }}</a><div class="text-xs text-slate-500">{{ $o->shop?->name }} · {{ $o->created_at->format('d/m H:i') }}</div></td>
                <td>{{ $o->shopkeeper?->name }}<div class="text-xs text-slate-500">{{ $o->shopkeeper?->phone }}</div></td>
                <td class="text-right">{{ $tk($o->total) }}<div class="text-xs text-slate-500">{{ $o->payment_type === 'credit' ? __('ক্রেডিট') : __('ক্যাশ') }}</div></td>
                <td><x-status :value="$o->status" /></td>
                <td class="text-xs">@foreach ($o->supplyOrders as $s)<div>{{ $s->supplier?->business_name }} · {{ $s->statusLabel() }}</div>@endforeach</td>
                <td>
                    @if (! in_array($o->status, ['delivered', 'cancelled'], true))
                        <form method="POST" action="{{ route('admin.orders.assign-delivery', $o) }}" class="flex gap-1.5">@csrf
                            <select name="delivery_man_id" class="input py-1.5! min-w-36"><option value="">—</option>@foreach ($men as $m)<option value="{{ $m->id }}" @selected($o->delivery_man_id === $m->id)>{{ $m->name }}</option>@endforeach</select>
                            <button class="btn btn-sm">{{ __('সেভ') }}</button></form>
                    @else {{ $o->deliveryMan?->name ?? '—' }} @endif
                </td>
                <td class="whitespace-nowrap">
                    @if ($o->status === 'pending')<form method="POST" action="{{ route('admin.zone.orders.status', $o) }}">@csrf<input type="hidden" name="status" value="confirmed"><button class="btn-primary btn-sm">{{ __('কনফার্ম') }}</button></form>@endif
                </td>
            </tr>
        @empty <tr><td colspan="7" class="text-center py-10 text-slate-500">{{ __('কোনো অর্ডার নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
