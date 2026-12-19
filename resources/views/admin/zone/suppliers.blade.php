{{-- v5.0 জেলার সাপ্লায়ার --}}
@extends('layouts.admin')
@section('title', __(':d জেলার সাপ্লায়ার', ['d' => $district->label]))
@section('content')
@include('admin.zone._nav')
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
    @forelse ($rows as $s)
        <div class="card">
            <div class="flex items-center gap-3"><x-i3d name="convenience_store" class="w-11 h-11" /><div><div class="font-bold">{{ $s->business_name }}</div><div class="text-xs text-slate-500">{{ $s->user?->name }} · {{ $s->user?->phone }}</div></div></div>
            <div class="text-sm mt-3 space-y-1">
                <div class="flex justify-between"><span class="text-slate-500">{{ __('থানা') }}</span><span>{{ $s->upazila?->label ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('চলমান সাপ্লাই অর্ডার') }}</span><span>{{ $s->open_orders }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('হিসাবে আসছে') }}</span><x-money :amount="$s->unsettled()" /></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('ট্রান্সফার পেন্ডিং') }}</span><x-money :amount="$s->pendingPayout()" /></div>
            </div>
        </div>
    @empty
        <div class="col-span-full card text-center py-12 text-slate-500">{{ __('এই জেলায় কোনো সাপ্লায়ার নেই। অ্যাডমিন সাপ্লায়ার যোগ করতে পারেন।') }}</div>
    @endforelse
</div>
@endsection
