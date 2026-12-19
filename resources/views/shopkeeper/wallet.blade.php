{{-- ওয়ালেট: ব্যালেন্স, অনলাইনে টপআপ, তারিখ ফিল্টারসহ স্টেটমেন্ট --}}
@extends('layouts.shop')
@section('title', __('ওয়ালেট'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-5 gap-5">
    <div class="hero xl:col-span-3">
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-end justify-between gap-6">
            <div>
                <span class="chip"><x-icon name="wallet" class="w-3.5 h-3.5" /> {{ __('ওয়ালেট') }}</span>
                <div class="mt-5 text-sm text-white/80">{{ __('বর্তমান ব্যালেন্স') }}</div>
                <div class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight"><x-money :amount="$user->wallet_balance" /></div>
                <div class="mt-3 text-xs text-white/70">{{ $user->name }} · {{ $user->phone }}</div>
            </div>
            @feature('sk.statement')<a href="{{ route('statement') }}" class="btn-glass"><x-icon name="file-text" class="w-4 h-4" /> {{ __('পুরো স্টেটমেন্ট') }}</a>@endfeature
        </div>
    </div>
    @feature('sk.wallet_topup')
    <div class="card xl:col-span-2 space-y-4">
        <div class="flex items-center gap-3"><x-i3d name="money_bag" class="w-11 h-11" />
            <div><div class="card-title">{{ __('ওয়ালেটে টাকা যোগ করুন') }}</div><div class="card-sub">{{ __('অনলাইন, অথবা বিকাশ/নগদ/রকেট/ব্যাংকে পাঠিয়ে TrxID দিন') }}</div></div></div>
        @include('partials.pay-options', [
            'actions' => ['online' => route('wallet.topup'), 'manual' => route('wallet.topup')],
            'amount' => null, 'min' => $min, 'max' => $max, 'presets' => [500, 1000, 2000, 5000],
        ])
        @if ($requests->isNotEmpty())
            <div class="border-t border-slate-100 dark:border-white/5 pt-3 space-y-1.5">
                <div class="text-xs font-semibold text-slate-500">{{ __('আপনার জমা দেওয়া পেমেন্ট') }}</div>
                @foreach ($requests as $r)
                    <div class="flex items-center justify-between text-sm"><span><x-money :amount="$r->amount" /> · {{ $r->method?->name }} · <span class="font-mono text-xs">{{ $r->trx_id }}</span></span><x-status :value="$r->status" /></div>
                    @if ($r->reject_reason)<div class="text-xs text-rose-600">{{ $r->reject_reason }}</div>@endif
                @endforeach
            </div>
        @endif
    </div>
    @endfeature
</div>

@if ($earned['profit'] > 0 || $earned['cashback'] > 0 || $earned['cashback_pending'] > 0)
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <div class="card flex items-center gap-3"><x-i3d name="money_with_wings" class="w-10 h-10" /><div><div class="text-xs text-slate-500">{{ __('মোট প্রফিট পেয়েছেন') }}</div><div class="font-extrabold"><x-money :amount="$earned['profit']" /></div></div></div>
    <div class="card flex items-center gap-3"><x-i3d name="wrapped_gift" class="w-10 h-10" /><div><div class="text-xs text-slate-500">{{ __('মোট ক্যাশব্যাক পেয়েছেন') }}</div><div class="font-extrabold"><x-money :amount="$earned['cashback']" /></div></div></div>
    <div class="card flex items-center gap-3"><x-i3d name="hourglass_not_done" class="w-10 h-10" /><div><div class="text-xs text-slate-500">{{ __('ক্যাশব্যাক আসছে (ডেলিভারির পর)') }}</div><div class="font-extrabold"><x-money :amount="$earned['cashback_pending']" /></div></div></div>
</div>
@endif

<form class="card flex flex-wrap items-end gap-2">
    <div><label class="label">{{ __('শুরু') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
    <div><label class="label">{{ __('শেষ') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
    <div><label class="label">{{ __('ধরন') }}</label><select name="reason" class="input"><option value="">{{ __('সব') }}</option>@foreach (['topup', 'order', 'cashback', 'profit', 'reward', 'refund', 'admin_adjust'] as $r)<option value="{{ $r }}" @selected(request('reason') === $r)>{{ __('status.' . $r) }}</option>@endforeach</select></div>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
</form>

<div class="card overflow-x-auto">
    <h2 class="card-title mb-4">{{ __('স্টেটমেন্ট') }}</h2>
    <table class="tbl">
        <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('বিবরণ') }}</th><th>{{ __('জমা') }}</th><th>{{ __('খরচ') }}</th><th>{{ __('ব্যালেন্স') }}</th></tr></thead>
        <tbody>
        @forelse ($transactions as $t)
            <tr>
                <td>{{ $t->created_at->format('d/m/Y h:i A') }}</td>
                <td>{{ __('status.' . $t->reason) }}<div class="text-xs text-slate-500">{{ $t->note }}</div>@if ($t->txn_no)<div class="font-mono text-[11px] text-slate-400">{{ $t->txn_no }}</div>@endif</td>
                <td class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $t->type === 'credit' ? '+ ' . number_format($t->amount, 2) : '' }}</td>
                <td class="font-semibold text-rose-600 dark:text-rose-400">{{ $t->type === 'debit' ? '− ' . number_format($t->amount, 2) : '' }}</td>
                <td><x-money :amount="$t->balance_after" /></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-slate-500">{{ __('কোনো লেনদেন নেই।') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $transactions->links() }}</div>
</div>
@endsection
