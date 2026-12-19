{{-- v5.0 সাপ্লায়ারের পেমেন্ট: দৈনিক পেন্ডিং ট্রান্সফার, উইথড্র অনুরোধ, কোন অ্যাকাউন্টে নেবেন --}}
@extends('layouts.admin')
@section('title', __('পেমেন্ট ও উইথড্র'))
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); @endphp
<div class="grid lg:grid-cols-[1fr_360px] gap-5 items-start">
    <div class="space-y-3 min-w-0">
        @forelse ($payouts as $p)
            <div class="card flex flex-wrap items-center gap-4">
                <x-i3d :name="$p->status === 'paid' ? 'check_mark_button' : ($p->status === 'pending' ? 'hourglass_not_done' : 'cross_mark')" class="w-11 h-11" />
                <div class="flex-1 min-w-[200px]">
                    <div class="flex items-center gap-2"><b>{{ $p->payout_no }}</b> @include('admin.suppliers.partials.badge', ['payout' => $p])</div>
                    <div class="text-xs text-slate-500">{{ $p->source === 'daily' ? __('দৈনিক হিসাব') . ' · ' . $p->period_date?->format('d/m/Y') : __('আপনার উইথড্র অনুরোধ') }} · {{ __(':n টি সাপ্লাই অর্ডার', ['n' => $p->supply_orders_count]) }}</div>
                    <div class="text-sm mt-1"><x-icon name="landmark" class="w-4 h-4 inline text-slate-400" /> {{ $p->accountText() }}</div>
                    @if ($p->trx_id)<div class="text-xs text-emerald-700 mt-1">TrxID: {{ $p->trx_id }} · {{ $p->processed_at?->format('d/m/Y H:i') }}</div>@endif
                    @if ($p->status === 'rejected' && $p->admin_note)<div class="text-xs text-rose-600 mt-1">{{ $p->admin_note }}</div>@endif
                </div>
                <div class="text-xl font-extrabold">{{ $tk($p->amount) }}</div>
                @if ($p->status === 'pending' && $supplier->accounts->count() > 1)
                    <form method="POST" action="{{ route('admin.supplier.payouts.account', $p) }}" class="flex gap-2 w-full sm:w-auto">@csrf
                        <select name="supplier_account_id" class="input py-1.5!">@foreach ($supplier->accounts as $a)<option value="{{ $a->id }}" @selected($p->supplier_account_id === $a->id)>{{ $a->label() }}</option>@endforeach</select>
                        <button class="btn btn-sm">{{ __('বদলান') }}</button></form>
                @endif
            </div>
        @empty
            <div class="card text-center py-12"><x-i3d name="money_bag" class="w-14 h-14 mx-auto" /><div class="mt-2 text-slate-500">{{ __('এখনো কোনো পেমেন্ট হয়নি') }}</div></div>
        @endforelse
        {{ $payouts->links() }}
    </div>
    <div class="space-y-4">
        <div class="card text-center">
            <div class="text-sm text-slate-500">{{ __('হিসাবে আসছে (উইথড্র করা যাবে)') }}</div>
            <div class="text-3xl font-extrabold mt-1">{{ $tk($unsettled) }}</div>
            <form method="POST" action="{{ route('admin.supplier.payouts.withdraw') }}" class="mt-4 space-y-2 text-left">@csrf
                <label class="label">{{ __('কোন অ্যাকাউন্টে নেবেন') }}</label>
                <select name="supplier_account_id" class="input">@foreach ($supplier->accounts as $a)<option value="{{ $a->id }}" @selected($a->is_default)>{{ $a->label() }}</option>@endforeach</select>
                <button class="btn-primary w-full" @disabled((float) $unsettled <= 0 || $supplier->accounts->isEmpty())><x-icon name="banknote" class="w-4 h-4" /> {{ __('এখনই উইথড্র চান') }}</button>
            </form>
            <p class="text-xs text-slate-500 mt-3">{{ __('উইথড্র না চাইলেও প্রতিদিন রাতে অটো হিসাব হয়ে "ট্রান্সফার পেন্ডিং" হবে। অ্যাডমিন টাকা পাঠিয়ে দিলে "কমপ্লিট" দেখাবে।') }} {{ __('সর্বনিম্ন উইথড্র') }}: {{ $tk($min) }}</p>
            @if ($supplier->accounts->isEmpty())<a href="{{ route('admin.supplier.accounts') }}" class="btn w-full mt-2">{{ __('আগে অ্যাকাউন্ট যোগ করুন') }}</a>@endif
        </div>
    </div>
</div>
@endsection
