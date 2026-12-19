{{-- v5.0 দোকানদারের রিওয়ার্ড: ব্যালেন্স, কোথা থেকে কত, কীভাবে আরও পাবেন, মেইন ব্যালেন্সে নেওয়া, ইতিহাস। কন্ট্রোলার: Shopkeeper/RewardController --}}
@extends('layouts.shop')
@section('title', __('রিওয়ার্ড'))
@section('content')
@php $src = \App\Models\RewardTransaction::SOURCES; $bal = (float) $user->reward_balance; @endphp
<div class="grid grid-cols-1 xl:grid-cols-5 gap-5">
    <div class="hero xl:col-span-3">
        <div class="relative z-10">
            <span class="chip"><x-icon name="gift" class="w-3.5 h-3.5" /> {{ __('রিওয়ার্ড') }}</span>
            <div class="mt-5 text-sm text-white/80">{{ __('রিওয়ার্ড ব্যালেন্স') }}</div>
            <div class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight"><x-money :amount="$user->reward_balance" /></div>
            <div class="mt-4 flex flex-wrap gap-2 text-xs">
                <span class="chip"><x-icon name="wallet" class="w-3.5 h-3.5" /> {{ __('মেইন ব্যালেন্স') }}: <x-money :amount="$user->wallet_balance" /></span>
            </div>
        </div>
    </div>
    <form method="POST" action="{{ route('rewards.convert') }}" class="card xl:col-span-2 space-y-3">@csrf
        <div class="flex items-center gap-3"><x-i3d name="money_bag" class="w-11 h-11" />
            <div><div class="card-title">{{ __('মেইন ব্যালেন্সে নিন') }}</div><div class="card-sub">{{ __('সর্বনিম্ন') }} <x-money :amount="$min" /></div></div></div>
        @if ($errors->any())<div class="alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
        <input type="number" step="0.01" name="amount" min="{{ max(1, (float) $min) }}" max="{{ $bal }}" value="{{ old('amount', $bal >= (float) $min && $bal > 0 ? number_format($bal, 2, '.', '') : '') }}" class="input text-lg font-bold" required>
        <button class="btn-primary w-full" @disabled($bal <= 0 || $bal < (float) $min)><x-icon name="arrow-right" class="w-4 h-4" /> {{ __('মেইন ব্যালেন্সে যোগ করুন') }}</button>
        @if ($bal < (float) $min)<div class="text-xs text-slate-500">{{ __('আরও :n জমলে নিতে পারবেন।', ['n' => '৳' . number_format((float) $min - $bal, 2)]) }}</div>@endif
    </form>
</div>

<div class="card">
    <div class="card-title mb-3">{{ __('কীভাবে রিওয়ার্ড পাবেন') }}</div>
    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-3">
        @php
            $ways = [
                ['bank', 'hold', $profitOn ? __('মেইন ব্যালেন্সে কমপক্ষে :h ঘণ্টা টাকা রাখলে নির্ধারিত হারে রিওয়ার্ড।', ['h' => $holdHours]) : __('এখন বন্ধ আছে')],
                ['package', 'purchase', $purchasePct > 0 ? __('প্রতিটি ডেলিভারি হওয়া কেনাকাটায় :p% রিওয়ার্ড।', ['p' => rtrim(rtrim(number_format($purchasePct, 2), '0'), '.')]) : __('এখন বন্ধ আছে')],
                ['check_mark_button', 'early_installment', $tenors ? collect($tenors)->map(fn ($t) => __(':d দিন', ['d' => $t['days']]) . ' → ' . $t['reward'] . '%')->implode(' · ') : __('মেয়াদের আগে কিস্তি শোধ করলে রিওয়ার্ড।')],
                ['gem_stone', 'cashback', $cashbackOn ? __('অফারের প্রোডাক্ট কিনলে ডেলিভারির পর ক্যাশব্যাক রিওয়ার্ডে যোগ হয়।') : __('ক্যাশব্যাক সরাসরি মেইন ব্যালেন্সে যায়।')],
            ];
        @endphp
        @foreach ($ways as [$ic, $k, $txt])
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 p-4">
                <div class="flex items-center gap-3"><x-i3d :name="$ic" class="w-10 h-10" /><div class="font-semibold text-sm">{{ __($src[$k]) }}</div></div>
                <div class="mt-2 text-xs text-slate-500">{{ $txt }}</div>
                <div class="mt-2 font-extrabold"><x-money :amount="$summary[$k] ?? 0" /></div>
            </div>
        @endforeach
    </div>
</div>

<div class="card overflow-x-auto">
    <div class="card-title mb-3">{{ __('রিওয়ার্ডের ইতিহাস') }}</div>
    <table class="tbl">
        <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('বিবরণ') }}</th><th class="text-right">{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('ব্যালেন্স') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="text-xs whitespace-nowrap">{{ $r->created_at?->format('d M Y, h:i A') }}</td>
                <td>{{ $r->sourceLabel() }}@if ($r->note)<div class="text-xs text-slate-500">{{ $r->note }}</div>@endif</td>
                <td class="text-right font-semibold {{ $r->type === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $r->type === 'credit' ? '+' : '−' }}<x-money :amount="$r->amount" /></td>
                <td class="text-right"><x-money :amount="$r->balance_after" /></td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center py-10"><x-i3d name="gem_stone" class="w-14 h-14 mx-auto" /><div class="mt-2 text-slate-500">{{ __('এখনো কোনো রিওয়ার্ড নেই') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
@endsection
