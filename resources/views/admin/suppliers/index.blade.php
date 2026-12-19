{{-- v5.0 সাপ্লায়ার তালিকা (অ্যাডমিন)। কন্ট্রোলার: Admin/SupplierController --}}
@extends('layouts.admin')
@section('title', __('সাপ্লায়ার'))
@section('subtitle', __('থানা/জেলা পর্যায়ের আমাদের নিজস্ব দোকান — প্রোডাক্টে সাপ্লায়ার বাছাই করলে অর্ডার তাদের কাছে যায়'))
@section('actions')<a href="{{ route('admin.suppliers.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4" /> {{ __('নতুন সাপ্লায়ার') }}</a>@endsection
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('চলমান সাপ্লাই অর্ডার')" i3d="package" color="blue" :href="route('admin.supply-orders.index')">{{ $totals['open'] }}</x-stat>
    <x-stat :label="__('হিসাবে আসছে (ডেলিভারি হয়েছে)')" i3d="hourglass_not_done" color="violet">{{ $tk($totals['unsettled']) }}<x-slot:hint>{{ __('রাতের হিসাবে পেন্ডিং হবে') }}</x-slot:hint></x-stat>
    <x-stat :label="__('ট্রান্সফার পেন্ডিং')" i3d="bank" color="amber" :href="route('admin.supplier-payouts.index')">{{ $tk($totals['pending']) }}</x-stat>
    <x-stat :label="__('মোট পরিশোধ করা')" i3d="money_bag" color="green">{{ $tk($totals['paid']) }}</x-stat>
</div>
<form class="card flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" class="input w-56" placeholder="{{ __('নাম / মোবাইল') }}">
    <select name="district_id" class="input w-44"><option value="">{{ __('সব জেলা') }}</option>@foreach (\App\Models\District::orderBy('name')->get() as $d)<option value="{{ $d->id }}" @selected(request('district_id') == $d->id)>{{ $d->label }}</option>@endforeach</select>
    <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('সাপ্লায়ার') }}</th><th>{{ __('এলাকা') }}</th><th>{{ __('প্রোডাক্ট') }}</th><th>{{ __('চলমান অর্ডার') }}</th><th class="text-right">{{ __('পেন্ডিং') }}</th><th class="text-right">{{ __('পরিশোধিত') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($suppliers as $s)
            <tr>
                <td><a href="{{ route('admin.suppliers.show', $s) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ $s->business_name }}</a><div class="text-xs text-slate-500">{{ $s->user?->name }} · {{ $s->user?->phone }}</div></td>
                <td class="text-sm">{{ $s->areaName() ?: '—' }}@if ($s->shop)<div class="text-xs text-violet-600">{{ $s->shop->name }}</div>@endif</td>
                <td>{{ $s->products_count }}</td>
                <td>@if ($s->open_orders)<span class="badge bg-sky-100 text-sky-700">{{ $s->open_orders }}</span>@else 0 @endif</td>
                <td class="text-right">{{ $tk($s->pending_sum) }}</td>
                <td class="text-right">{{ $tk($s->paid_sum) }}</td>
                <td><x-status :value="$s->status === 'active' ? 'active' : 'blocked'" /></td>
                <td class="whitespace-nowrap"><a href="{{ route('admin.suppliers.show', $s) }}" class="btn btn-sm">{{ __('দেখুন') }}</a> <a href="{{ route('admin.suppliers.edit', $s) }}" class="btn btn-sm">{{ __('এডিট') }}</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center py-10"><x-i3d name="convenience_store" class="w-14 h-14 mx-auto" /><div class="mt-2 text-slate-500">{{ __('এখনো কোনো সাপ্লায়ার নেই') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $suppliers->links() }}</div>
</div>
@endsection
