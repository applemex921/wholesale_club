{{-- v5.0 ডেলিভারি ম্যানের প্যানেল: কোন সাপ্লায়ার থেকে মাল নেবেন, কোন দোকানে দেবেন, ডেলিভারি কোড মিলিয়ে সম্পন্ন --}}
@extends('layouts.admin')
@section('title', __('আমার ডেলিভারি'))
@section('content')
@include('partials.top-slider', ['role' => \App\Models\Banner::audienceFor(auth()->user())]) {{-- সুপার অ্যাডমিনের দেওয়া এই প্যানেলের ব্যানার --}}
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); $os = app(\App\Services\OrderService::class); @endphp
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('বাকি ডেলিভারি')" i3d="package" color="blue">{{ $stats['active'] }}</x-stat>
    <x-stat :label="__('পথে আছে')" i3d="delivery_truck" color="violet">{{ $stats['on_way'] }}</x-stat>
    <x-stat :label="__('আজ ডেলিভারি')" i3d="check_mark_button" color="green">{{ $stats['today'] }}</x-stat>
    <x-stat :label="__('এ মাসে')" i3d="trophy" color="amber">{{ $stats['month'] }}</x-stat>
</div>
<div class="grid lg:grid-cols-2 gap-4">
@forelse ($active as $o)
    @php $p = $o->shopkeeper?->profile; @endphp
    <div class="card space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div><b class="text-lg">{{ $o->order_no }}</b><div class="text-xs text-slate-500">{{ $o->assigned_at?->format('d/m h:i A') }}</div></div>
            <x-status :value="$o->status" />
        </div>
        <div class="rounded-2xl bg-slate-50 dark:bg-white/5 p-3 text-sm space-y-1">
            <div class="font-semibold flex items-center gap-1.5"><x-icon name="map-pin" class="w-4 h-4 text-rose-500" /> {{ __('যেখানে দেবেন') }}</div>
            <div>{{ $p?->business_name }} — {{ $o->shopkeeper?->name }}</div>
            <div class="text-slate-500">{{ $o->deliveryAddress() ?: trim($p?->address . ', ' . $p?->upazila?->label, ', ') }}</div>
            @if ($o->addressNote())<div class="text-xs text-amber-700 dark:text-amber-300">{{ __('ঠিকানার নোট:') }} {{ $o->addressNote() }}</div>@endif
            <a href="tel:{{ $o->shopkeeper?->phone }}" class="text-brand-600 font-semibold">{{ $o->shopkeeper?->phone }}</a>
        </div>
        @if ($o->supplyOrders->isNotEmpty())
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 p-3 text-sm space-y-2">
                <div class="font-semibold flex items-center gap-1.5"><x-icon name="store" class="w-4 h-4 text-emerald-600" /> {{ __('যেখান থেকে মাল নেবেন') }}</div>
                @foreach ($o->supplyOrders as $s)
                    <div><b>{{ $s->supplier?->business_name }}</b> <span class="text-xs">({{ $s->statusLabel() }})</span>
                        <div class="text-xs text-slate-500">{{ $s->supplier?->address }} {{ $s->supplier?->upazila?->label }}</div>
                        <div class="text-xs">{{ $s->items->map(fn ($i) => $i->product_name . ' × ' . $i->qty)->implode(', ') }}</div></div>
                @endforeach
            </div>
        @else
            <div class="text-xs text-slate-500"><x-icon name="store" class="w-3.5 h-3.5 inline" /> {{ __('মাল নেবেন') }}: {{ $o->shop?->name }}</div>
        @endif
        <ul class="text-sm">@foreach ($o->items as $it)<li class="flex justify-between"><span>{{ $it->product_name_snapshot }} × {{ $it->qty }}</span></li>@endforeach</ul>
        <div class="flex justify-between font-bold border-t border-slate-100 dark:border-white/5 pt-2"><span>{{ $o->payment_type === 'credit' ? __('ক্রেডিট অর্ডার (টাকা নেবেন না)') : __('অর্ডার মূল্য (আগেই পরিশোধিত)') }}</span><span>{{ $tk($o->total) }}</span></div>

        @if (in_array($o->status, ['confirmed', 'processing'], true))
            <form method="POST" action="{{ route('admin.delivery.pickup', $o) }}">@csrf<button class="btn-primary w-full"><x-icon name="package-check" class="w-4 h-4" /> {{ __('মাল নিয়েছি — রওনা দিচ্ছি') }}</button></form>
        @elseif ($o->status === 'pending')
            <div class="text-xs text-amber-600">{{ __('অর্ডার কনফার্ম হওয়ার অপেক্ষায়') }}</div>
        @elseif ($o->status === 'shipped')
            <form method="POST" action="{{ route('admin.delivery.deliver', $o) }}" class="space-y-2">@csrf
                @if ($os->needsDeliveryOtp($o))
                    <div class="flex gap-2"><input name="delivery_otp" class="input" placeholder="{{ __('দোকানদারের ৬ ডিজিট ডেলিভারি কোড') }}" inputmode="numeric" maxlength="6" required>
                        <button form="otp-{{ $o->id }}" class="btn whitespace-nowrap">{{ __('কোড পাঠান') }}</button></div>
                @endif
                <input name="delivery_note" class="input" placeholder="{{ __('নোট (ঐচ্ছিক)') }}" maxlength="300">
                <button class="btn-primary w-full bg-linear-to-r! from-emerald-600! to-teal-600!"><x-icon name="check" class="w-4 h-4" /> {{ __('ডেলিভারি সম্পন্ন') }}</button>
            </form>
            @if ($os->needsDeliveryOtp($o))<form id="otp-{{ $o->id }}" method="POST" action="{{ route('admin.delivery.otp', $o) }}">@csrf</form>@endif
        @endif
    </div>
@empty
    <div class="lg:col-span-2 card text-center py-14"><x-i3d name="delivery_truck" class="w-16 h-16 mx-auto" /><div class="mt-2 font-semibold">{{ __('এখন কোনো ডেলিভারি নেই') }}</div><div class="text-sm text-slate-500">{{ __('নতুন অর্ডার দিলে এখানে আসবে ও SMS পাবেন।') }}</div></div>
@endforelse
</div>
@if ($done->isNotEmpty())
<div class="card overflow-x-auto">
    <div class="card-title mb-3">{{ __('সম্পন্ন ডেলিভারি') }}</div>
    <table class="tbl"><thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('শপ') }}</th><th>{{ __('ডেলিভারি') }}</th></tr></thead><tbody>
    @foreach ($done as $o)<tr><td>{{ $o->order_no }}</td><td>{{ $o->shopkeeper?->name }}</td><td>{{ $o->shop?->name }}</td><td class="text-xs">{{ $o->delivered_at?->format('d/m/Y h:i A') }}</td></tr>@endforeach
    </tbody></table>
</div>
@endif
@endsection
