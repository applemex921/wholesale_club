{{-- v5.0 অ্যাডমিন: রিওয়ার্ড — উৎসভিত্তিক মোট, সবচেয়ে বেশি রিওয়ার্ড, সব লেনদেন, সুপার অ্যাডমিনের সমন্বয়। কন্ট্রোলার: Admin/RewardController --}}
@extends('layouts.admin')
@section('title', __('রিওয়ার্ড'))
@section('subtitle', __('মেইন ব্যালেন্সে টাকা রাখা, কেনাকাটা, আগাম কিস্তি ও ক্যাশব্যাক থেকে দোকানদারের রিওয়ার্ড'))
@if (auth()->user()->isSuperAdmin() && Route::has('admin.business.edit'))
@section('actions')<a href="{{ route('admin.business.edit') }}" class="btn"><x-icon name="settings" class="w-4 h-4" /> {{ __('রিওয়ার্ডের নিয়ম') }}</a>@endsection
@endif
@section('content')
@php $tk = fn ($v) => '৳' . number_format((float) $v, 2); $src = \App\Models\RewardTransaction::SOURCES; @endphp
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('দোকানদারদের কাছে থাকা রিওয়ার্ড')" i3d="gem_stone" color="violet">{{ $tk($outstanding) }}</x-stat>
    <x-stat :label="__('মেইন ব্যালেন্সে নেওয়া হয়েছে')" i3d="money_bag" color="green">{{ $tk($converted) }}</x-stat>
    <x-stat :label="__('মোট দেওয়া রিওয়ার্ড')" i3d="trophy" color="amber">{{ $tk($bySource->sum('total')) }}</x-stat>
    <x-stat :label="__('রিওয়ার্ড লেনদেন')" i3d="scroll" color="blue">{{ $bySource->sum('n') }}</x-stat>
</div>
<div class="grid xl:grid-cols-3 gap-5 items-start">
    <div class="card xl:col-span-2">
        <div class="card-title mb-3">{{ __('কোথা থেকে কত রিওয়ার্ড') }}</div>
        <div class="grid sm:grid-cols-2 gap-3">
        @foreach (['hold' => 'bank', 'purchase' => 'package', 'early_installment' => 'check_mark_button', 'cashback' => 'gem_stone', 'admin' => 'office_worker'] as $k => $ic)
            <a href="{{ route('admin.rewards.index', ['source' => $k]) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200 dark:border-white/10 p-3 hover:border-brand-400">
                <x-i3d :name="$ic" class="w-10 h-10" />
                <div class="flex-1"><div class="text-sm text-slate-500">{{ __($src[$k]) }}</div><div class="font-bold text-lg">{{ $tk($bySource[$k]->total ?? 0) }}</div></div>
                <span class="text-xs text-slate-400">{{ $bySource[$k]->n ?? 0 }}×</span>
            </a>
        @endforeach
        </div>
    </div>
    <div class="card">
        <div class="card-title mb-3">{{ __('সবচেয়ে বেশি রিওয়ার্ড') }}</div>
        @forelse ($top as $i => $u)
            <div class="flex items-center gap-3 py-2 border-b border-slate-100 dark:border-white/5 last:border-0" x-data="{ open: false }">
                <span class="w-7 h-7 rounded-full bg-violet-100 text-violet-700 grid place-items-center text-xs font-bold">{{ $i + 1 }}</span>
                <div class="flex-1 min-w-0"><div class="font-semibold truncate">{{ $u->name }}</div><div class="text-xs text-slate-500">{{ $u->phone }}</div></div>
                <div class="font-bold">{{ $tk($u->reward_balance) }}</div>
            </div>
        @empty <div class="text-sm text-slate-500">{{ __('এখনো কেউ রিওয়ার্ড পায়নি') }}</div> @endforelse
    </div>
</div>
@if (auth()->user()->isSuperAdmin() && Route::has('admin.rewards.adjust'))
<form method="POST" x-data="{ uid: '' }" :action="{{ Js::from(url('admin/rewards/adjust')) }} + '/' + uid" class="card grid sm:grid-cols-[1fr_140px_140px_1fr_auto] gap-2 items-end">@csrf
    <div><label class="label">{{ __('দোকানদার (মোবাইল দিয়ে খুঁজুন)') }}</label>
        <select x-model="uid" class="input" required><option value="">—</option>@foreach (\App\Models\User::where('role', 'shopkeeper')->orderBy('name')->limit(500)->get(['id', 'name', 'phone']) as $u)<option value="{{ $u->id }}">{{ $u->phone }} — {{ $u->name }}</option>@endforeach</select></div>
    <div><label class="label">{{ __('ধরন') }}</label><select name="type" class="input"><option value="credit">{{ __('যোগ') }}</option><option value="debit">{{ __('বিয়োগ') }}</option></select></div>
    <div><label class="label">{{ __('পরিমাণ') }}</label><input type="number" step="0.01" min="0.01" name="amount" class="input" required></div>
    <div><label class="label">{{ __('কারণ') }}</label><input name="note" class="input" required maxlength="200"></div>
    <button class="btn-primary" :disabled="!uid">{{ __('সমন্বয়') }}</button>
</form>
@endif
<div class="card overflow-x-auto">
    <form class="flex flex-wrap gap-2 mb-3">
        <input name="q" value="{{ request('q') }}" class="input w-56" placeholder="{{ __('নাম / মোবাইল') }}">
        <select name="source" class="input w-56"><option value="">{{ __('সব উৎস') }}</option>@foreach ($src as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ __($l) }}</option>@endforeach</select>
        <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
    </form>
    <table class="tbl">
        <thead><tr><th>{{ __('নং') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('উৎস') }}</th><th class="text-right">{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('ব্যালেন্স') }}</th><th>{{ __('নোট') }}</th><th>{{ __('তারিখ') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="font-mono text-xs">{{ $r->txn_no }}</td>
                <td>{{ $r->user?->name }}<div class="text-xs text-slate-500">{{ $r->user?->phone }}</div></td>
                <td class="text-sm">{{ $r->sourceLabel() }}</td>
                <td class="text-right font-semibold {{ $r->type === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $r->type === 'credit' ? '+' : '−' }}{{ $tk($r->amount) }}</td>
                <td class="text-right">{{ $tk($r->balance_after) }}</td>
                <td class="text-xs text-slate-500">{{ $r->note }}</td>
                <td class="text-xs whitespace-nowrap">{{ $r->created_at?->format('d M Y, h:i A') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center py-10"><x-i3d name="gem_stone" class="w-14 h-14 mx-auto" /><div class="mt-2 text-slate-500">{{ __('কোনো রিওয়ার্ড লেনদেন নেই') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
@endsection
