{{-- v5.0 সাপ্লায়ারের সাপ্লাই অর্ডার তালিকা — গ্রহণ / মাল প্রস্তুত --}}
@extends('layouts.admin')
@section('title', __('সাপ্লাই অর্ডার'))
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<div class="flex flex-wrap gap-2">
    <a href="{{ route('admin.supplier.orders') }}" class="btn btn-sm {{ ! request('status') ? 'btn-primary' : '' }}">{{ __('সব') }}</a>
    @foreach (\App\Models\SupplyOrder::STATUSES as $k => $v)<a href="{{ route('admin.supplier.orders', ['status' => $k]) }}" class="btn btn-sm {{ request('status') === $k ? 'btn-primary' : '' }}">{{ __($v) }}</a>@endforeach
</div>
<div class="grid md:grid-cols-2 2xl:grid-cols-3 gap-4">
@forelse ($rows as $r)
    <div class="card space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div><a href="{{ route('admin.supplier.orders.show', $r) }}" class="font-bold text-brand-600 dark:text-brand-300">{{ $r->supply_no }}</a><div class="text-xs text-slate-500">{{ $r->created_at->format('d/m/Y h:i A') }} · {{ __('অর্ডার') }} {{ $r->order?->order_no }}</div></div>
            @include('admin.suppliers.partials.badge', ['row' => $r])
        </div>
        <ul class="text-sm space-y-1">@foreach ($r->items as $i)<li class="flex justify-between"><span>{{ $i->product_name }} × {{ $i->qty }}</span><span>{{ $tk($i->line_total) }}</span></li>@endforeach</ul>
        <div class="flex justify-between font-bold border-t border-slate-100 dark:border-white/5 pt-2"><span>{{ __('আপনার পাওনা') }}</span><span>{{ $tk($r->amount) }}</span></div>
        <div class="text-xs text-slate-500"><x-icon name="store" class="w-3.5 h-3.5 inline" /> {{ $r->order?->shop?->name }} · <x-icon name="truck" class="w-3.5 h-3.5 inline" /> {{ $r->order?->deliveryMan ? $r->order->deliveryMan->name . ' (' . $r->order->deliveryMan->phone . ')' : __('ডেলিভারি ম্যান এখনো ঠিক হয়নি') }}</div>
        <div class="flex gap-2">
            @if ($r->status === 'new')<form method="POST" action="{{ route('admin.supplier.orders.accept', $r) }}" class="flex-1">@csrf<button class="btn-primary w-full"><x-icon name="check" class="w-4 h-4" /> {{ __('গ্রহণ করুন') }}</button></form>@endif
            @if (in_array($r->status, ['new', 'accepted'], true))<form method="POST" action="{{ route('admin.supplier.orders.ready', $r) }}" class="flex-1">@csrf<button class="btn w-full"><x-icon name="package-check" class="w-4 h-4" /> {{ __('মাল প্রস্তুত') }}</button></form>@endif
        </div>
    </div>
@empty
    <div class="col-span-full card text-center py-12"><x-i3d name="package" class="w-14 h-14 mx-auto" /><div class="mt-2 text-slate-500">{{ __('কোনো সাপ্লাই অর্ডার নেই') }}</div></div>
@endforelse
</div>
{{ $rows->links() }}
@endsection
