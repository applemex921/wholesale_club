{{-- পেমেন্ট তালিকা (SSLCommerz + ম্যানুয়াল ক্যাশ) --}}
@extends('layouts.admin')
@section('title', __('পেমেন্ট'))
@section('content')
<form class="card grid grid-cols-2 lg:grid-cols-7 gap-2">
    <input name="q" value="{{ request('q') }}" class="input lg:col-span-2" placeholder="{{ __('tran_id / নাম / মোবাইল') }}">
    <select name="status" class="input"><option value="">{{ __('সব স্ট্যাটাস') }}</option>@foreach (['initiated', 'success', 'failed', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <select name="gateway" class="input"><option value="">{{ __('সব গেটওয়ে') }}</option>@foreach (['bkash', 'nagad', 'sslcommerz', 'aamarpay', 'shurjopay', 'paystation', 'eps', 'card', 'stripe', 'wallet', 'manual'] as $s)<option value="{{ $s }}" @selected(request('gateway') === $s)>{{ \App\Support\GatewayCatalog::label($s) }}</option>@endforeach</select>
    <select name="purpose" class="input"><option value="">{{ __('সব উদ্দেশ্য') }}</option>@foreach (['wallet_topup', 'installment', 'order'] as $s)<option value="{{ $s }}" @selected(request('purpose') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input"><input type="date" name="to" value="{{ request('to') }}" class="input">
    <button class="btn-primary">{{ __('ফিল্টার') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('সময়') }}</th><th>tran_id</th><th>{{ __('দোকানদার') }}</th><th>{{ __('উদ্দেশ্য') }}</th><th>{{ __('টাকা') }}</th><th>{{ __('গেটওয়ে') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>{{ __('কালেক্টর / রিসিপ্ট') }}</th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr>
                <td class="text-xs">{{ $p->created_at->format('d/m/Y H:i') }}</td><td class="text-xs">{{ $p->tran_id }}</td>
                <td>{{ $p->user->name }}<div class="text-xs text-slate-500">{{ $p->user->phone }}</div></td>
                <td><x-status :value="$p->purpose" /> @if ($p->plan)<a class="text-xs text-brand-600 dark:text-brand-300" href="{{ route('admin.plans.show', $p->plan) }}">{{ $p->plan->order->order_no }}</a>@endif</td>
                <td><x-money :amount="$p->amount" />@if ($p->gateway_fee > 0)<div class="text-xs text-slate-500">{{ __('চার্জ') }} <x-money :amount="$p->gateway_fee" /></div>@endif</td><td class="text-xs font-semibold">{{ \App\Support\GatewayCatalog::label($p->gateway, $p->card_gateway_id) }}</td><td><x-status :value="$p->status" /></td>
                <td class="text-xs">{{ $p->collector?->name }} {{ $p->receipt_no }}</td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $payments->links() }}</div>
</div>
@endsection
