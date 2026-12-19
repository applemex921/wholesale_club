{{-- একটা কিস্তি প্ল্যান: সারাংশ, অনলাইনে পরিশোধ, কিস্তির সূচি, পেমেন্ট ইতিহাস --}}
@extends('layouts.shop')
@section('title', __('কিস্তি — অর্ডার ') . $plan->order->order_no)
@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card"><div class="text-sm text-slate-500">{{ __('মোট পরিশোধ') }}</div><div class="text-lg font-bold"><x-money :amount="$plan->total_payable" /></div></div>
    <div class="card"><div class="text-sm text-slate-500">{{ __('পরিশোধিত') }}</div><div class="text-lg font-bold text-brand-600 dark:text-brand-300"><x-money :amount="$plan->paid_amount" /></div></div>
    <div class="card"><div class="text-sm text-slate-500">{{ __('বাকি') }}</div><div class="text-lg font-bold text-red-700"><x-money :amount="$plan->remaining()" /></div></div>
    <div class="card"><div class="text-sm text-slate-500">{{ __('স্ট্যাটাস') }}</div><div class="mt-1"><x-status :value="$plan->status" /></div></div>
</div>

@if (in_array($plan->status, ['active', 'defaulted'], true))
<div class="grid lg:grid-cols-2 gap-4">
    <div class="card space-y-3">
        <div class="flex items-center gap-3"><x-i3d name="coin" class="w-10 h-10" /><div><div class="card-title">{{ __('কিস্তি পরিশোধ করুন') }}</div>
            <div class="card-sub">{{ __('কমপক্ষে') }} <x-money :amount="$minPay" />{{ __('। বেশি দিলে পরের কিস্তিগুলোতে অ্যাডভান্স হিসেবে জমা হবে। শপে ক্যাশেও দিতে পারেন।') }}</div></div></div>
        @include('partials.pay-options', [
            'actions' => ['online' => route('installments.pay', $plan), 'manual' => route('installments.pay', $plan), 'wallet' => (float) auth()->user()->wallet_balance > 0 ? route('installments.pay', $plan) : null],
            'amount' => null, 'min' => $minPay, 'max' => $plan->remaining(), 'walletBalance' => auth()->user()->wallet_balance,
            'presets' => array_values(array_unique(array_filter([min((float) $plan->daily_amount, (float) $plan->remaining()), min((float) $plan->daily_amount * 7, (float) $plan->remaining())]))),
        ])
    </div>
    <div class="card space-y-3 bg-linear-to-br from-emerald-50 to-teal-50 dark:from-emerald-500/10 dark:to-teal-500/5">
        <div class="flex items-center gap-3"><x-i3d name="trophy" class="w-10 h-10" /><div><div class="card-title">{{ __('একসাথে পুরো শোধ করুন') }}</div><div class="card-sub">{{ __('বাকি সব কিস্তি আজই শেষ করুন — ক্রেডিট লিমিট সাথে সাথে খালি হবে') }}</div></div></div>
        <div class="text-3xl font-extrabold text-emerald-700 dark:text-emerald-300"><x-money :amount="$plan->remaining()" /></div>
        @include('partials.pay-options', [
            'actions' => ['online' => route('installments.pay', $plan), 'manual' => route('installments.pay', $plan), 'wallet' => (float) auth()->user()->wallet_balance >= (float) $plan->remaining() ? route('installments.pay', $plan) : null],
            'amount' => $plan->remaining(), 'walletBalance' => auth()->user()->wallet_balance, 'extra' => '<input type="hidden" name="full" value="1">',
        ])
    </div>
</div>
@if ($requests->isNotEmpty())
    <div class="card space-y-1.5">
        <div class="text-sm font-semibold">{{ __('আপনার জমা দেওয়া পেমেন্ট') }}</div>
        @foreach ($requests as $r)<div class="flex items-center justify-between text-sm"><span><x-money :amount="$r->amount" /> · {{ $r->method?->name }} · <span class="font-mono text-xs">{{ $r->trx_id }}</span></span><x-status :value="$r->status" /></div>@endforeach
    </div>
@endif
@endif

<div class="flex flex-wrap gap-2">
@if ($plan->order->currentAgreement)
    <a href="{{ route('vouchers.download', $plan->order->currentAgreement) }}" class="btn"><x-icon name="download" class="w-4 h-4" /> {{ __('ক্রেডিট এগ্রিমেন্ট') }}</a>
    <a href="{{ route('vouchers.download', [$plan->order->currentAgreement, 'inline' => 1]) }}" target="_blank" class="btn"><x-icon name="printer" class="w-4 h-4" /> {{ __('প্রিন্ট') }}</a>
@endif
@if ($plan->order->currentVoucher)
    <a href="{{ route('vouchers.download', $plan->order->currentVoucher) }}" class="btn"><x-icon name="download" class="w-4 h-4" /> {{ __('ইনভয়েস') }}</a>
@endif
</div>

<div class="grid lg:grid-cols-3 gap-4">
    <div class="card overflow-x-auto lg:col-span-2">
        <h2 class="card-title flex items-center gap-2 mb-3">{{ __('কিস্তির সূচি') }}</h2>
        <table class="tbl">
            <thead><tr><th>#</th><th>{{ __('তারিখ') }}</th><th>{{ __('কিস্তি') }}</th><th>{{ __('পরিশোধ') }}</th><th>{{ __('স্ট্যাটাস') }}</th></tr></thead>
            <tbody>
            @foreach ($plan->installments as $i)
                <tr class="{{ $i->status === 'overdue' ? 'bg-red-50' : ($i->due_date->isToday() && $i->status !== 'paid' ? 'bg-amber-50' : '') }}">
                    <td>{{ $i->sequence }}</td>
                    <td>{{ $i->due_date->format('d/m/Y') }}</td>
                    <td><x-money :amount="$i->amount" /></td>
                    <td><x-money :amount="$i->paid_amount" /></td>
                    <td><x-status :value="$i->status" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card overflow-x-auto">
        <h2 class="card-title flex items-center gap-2 mb-3">{{ __('পেমেন্ট ইতিহাস') }}</h2>
        <table class="tbl">
            <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('মাধ্যম') }}</th><th>{{ __('টাকা') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr><td>{{ $p->paid_at?->format('d/m/Y') }}</td><td><x-status :value="$p->status === 'reversed' ? 'reversed' : $p->gateway" /></td><td><x-money :amount="$p->amount" /></td>
                    <td>@if ($p->receipt_no)<a href="{{ route('receipts.show', $p) }}" target="_blank" class="link-more text-xs" title="{{ $p->receipt_no }}"><x-icon name="receipt" class="w-4 h-4" /></a>@endif</td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-slate-500">{{ __('এখনো পেমেন্ট নেই।') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
