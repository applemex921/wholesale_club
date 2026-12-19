{{-- v5.0 সব সাপ্লাই অর্ডার — কোন কাস্টমার অর্ডারের মাল কোন সাপ্লায়ার দিচ্ছে, ডেলিভারি ম্যান কে --}}
@extends('layouts.admin')
@section('title', __('সাপ্লাই অর্ডার'))
@section('subtitle', __('কাস্টমার অর্ডার করলে প্রোডাক্টের সাপ্লায়ারের কাছে অটো যায়'))
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<form class="card flex flex-wrap gap-2">
    <select name="status" class="input w-52"><option value="">{{ __('সব স্ট্যাটাস') }}</option>@foreach (\App\Models\SupplyOrder::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __($v) }}</option>@endforeach</select>
    <select name="supplier_id" class="input w-56"><option value="">{{ __('সব সাপ্লায়ার') }}</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->business_name }}</option>@endforeach</select>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('সাপ্লাই নং') }}</th><th>{{ __('সাপ্লায়ার') }}</th><th>{{ __('কাস্টমার অর্ডার') }}</th><th>{{ __('পণ্য') }}</th><th class="text-right">{{ __('সাপ্লায়ারের পাওনা') }}</th><th>{{ __('ডেলিভারি ম্যান') }}</th><th>{{ __('স্ট্যাটাস') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="font-medium">{{ $r->supply_no }}<div class="text-xs text-slate-500">{{ $r->created_at->format('d/m/Y H:i') }}</div></td>
                <td><a href="{{ route('admin.suppliers.show', $r->supplier_id) }}" class="text-brand-600 dark:text-brand-300">{{ $r->supplier?->business_name }}</a></td>
                <td><a href="{{ route('admin.orders.show', $r->order_id) }}" class="text-brand-600 dark:text-brand-300">{{ $r->order?->order_no }}</a><div class="text-xs text-slate-500">{{ $r->order?->shop?->name }} · <x-status :value="$r->order?->status" /></div></td>
                <td class="text-xs max-w-xs">{{ $r->items->map(fn ($i) => $i->product_name . ' × ' . $i->qty)->implode(', ') }}</td>
                <td class="text-right">{{ $tk($r->amount) }}</td>
                <td class="text-sm">{{ $r->order?->deliveryMan?->name ?? '—' }}</td>
                <td>@include('admin.suppliers.partials.badge', ['row' => $r])</td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-slate-500 py-8">{{ __('কোনো সাপ্লাই অর্ডার নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
@endsection
