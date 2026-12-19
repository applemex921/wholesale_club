{{--
| পেমেন্ট যাচাই (সুপার অ্যাডমিন): দোকানদারের জমা দেওয়া TrxID + স্ক্রিনশট/PDF।
| নিজের বিকাশ/ব্যাংক স্টেটমেন্টে TrxID ও টাকা মিলিয়ে "অ্যাপ্রুভ" দিন। কম টাকা এলে টাকার ঘরে আসল পরিমাণ লিখে অ্যাপ্রুভ করুন।
--}}
@extends('layouts.admin')
@section('title', __('পেমেন্ট যাচাই'))
@section('subtitle', __('বিকাশ / নগদ / রকেট / ব্যাংকের TrxID ও প্রুফ মিলিয়ে অ্যাপ্রুভ করুন'))
@section('content')
@php
    $tabs = ['pending' => [__('যাচাই বাকি'), 'hourglass_not_done', 'amber'], 'approved' => [__('অ্যাপ্রুভড'), 'check_mark_button', 'green'], 'rejected' => [__('রিজেক্টেড'), 'cross_mark', 'red'], 'all' => [__('সব'), 'clipboard', 'indigo']];
    $purpose = ['order' => __('অর্ডার'), 'wallet_topup' => __('ওয়ালেট টপআপ'), 'installment' => __('কিস্তি')];
@endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ($tabs as $k => [$label, $icon, $glow])
        <a href="{{ route('admin.payment-requests.index', ['status' => $k]) }}" class="stat-card glow-{{ $glow }} flex items-center gap-3 {{ $status === $k ? 'ring-2 ring-brand-500' : '' }}">
            <x-i3d :name="$icon" class="w-11 h-11" />
            <div><div class="stat-label">{{ $label }}</div>
                <div class="text-xl font-extrabold">{{ $k === 'all' ? $counts->sum('c') : ($counts[$k]->c ?? 0) }}
                    @if ($k !== 'all' && isset($counts[$k]))<span class="text-xs font-semibold text-slate-500">· <x-money :amount="$counts[$k]->s" /></span>@endif</div></div>
        </a>
    @endforeach
</div>

<div class="card space-y-4">
    <form class="flex flex-wrap gap-2">
        <input type="hidden" name="status" value="{{ $status }}">
        <input name="q" value="{{ request('q') }}" class="input sm:w-72" placeholder="{{ __('TrxID, মোবাইল বা নাম') }}">
        <select name="method_id" class="input sm:w-56"><option value="">{{ __('সব অ্যাকাউন্ট') }}</option>@foreach ($methods as $m)<option value="{{ $m->id }}" @selected(request('method_id') == $m->id)>{{ $m->name }} ({{ $m->account_number }})</option>@endforeach</select>
        <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
    </form>

    <div class="space-y-3">
    @forelse ($requests as $r)
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 p-4 grid md:grid-cols-[1fr_auto] gap-4" x-data="{ rej: false }">
            <div class="flex gap-4 min-w-0">
                <span class="w-12 h-12 rounded-xl grid place-items-center shrink-0 overflow-hidden" style="background: {{ $r->method?->color() }}18">
                    @if ($r->method?->logoUrl())<img src="{{ $r->method->logoUrl() }}" alt="" class="w-9 h-9 object-contain">@else<x-i3d name="money_bag" class="w-8 h-8" />@endif
                </span>
                <div class="min-w-0 space-y-1 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xl font-extrabold text-slate-900 dark:text-white"><x-money :amount="$r->amount" /></span>
                        <span class="badge bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200">{{ $purpose[$r->purpose] ?? $r->purpose }}</span>
                        <x-status :value="$r->status" />
                    </div>
                    <div>TrxID: <b class="font-mono select-all">{{ $r->trx_id }}</b> · {{ $r->method?->name }} <span class="font-mono text-slate-500">({{ $r->method?->account_number }})</span></div>
                    @if ($r->sender_number)<div class="text-slate-500">{{ __('প্রেরক:') }} <span class="font-mono">{{ $r->sender_number }}</span></div>@endif
                    <div class="text-slate-500">
                        <a href="{{ route('admin.shopkeepers.show', $r->user_id) }}" class="font-semibold text-slate-700 dark:text-slate-200 hover:text-brand-600">{{ $r->user?->name }}</a> · {{ $r->user?->phone }} · {{ $r->user?->profile?->shop?->name }}
                        @if ($r->order) · <a href="{{ route('admin.orders.show', $r->order) }}" class="link-more">{{ $r->order->order_no }}</a>@endif
                        @if ($r->plan) · <a href="{{ route('admin.plans.show', $r->plan) }}" class="link-more">{{ __('কিস্তি প্ল্যান') }} #{{ $r->plan_id }}</a>@endif
                    </div>
                    <div class="text-xs text-slate-400">{{ $r->created_at->format('d/m/Y h:i A') }}@if ($r->reviewer) · {{ __('যাচাই:') }} {{ $r->reviewer->name }} ({{ $r->reviewed_at?->format('d/m h:i A') }})@endif</div>
                    @if ($r->reject_reason)<div class="text-xs text-rose-600">{{ __('কারণ:') }} {{ $r->reject_reason }}</div>@endif
                    @if ($r->payment?->receipt_no)<div class="text-xs text-emerald-600">{{ __('রিসিপ্ট:') }} {{ $r->payment->receipt_no }}</div>@endif
                </div>
            </div>
            <div class="flex md:flex-col items-stretch gap-2 md:w-60">
                @if ($r->proof_path)
                    @if (str_ends_with(strtolower($r->proof_path), '.pdf'))
                        <a href="{{ route('admin.payment-requests.proof', $r) }}" target="_blank" class="btn"><x-icon name="file-text" class="w-4 h-4" /> {{ __('PDF প্রুফ দেখুন') }}</a>
                    @else
                        <a href="{{ route('admin.payment-requests.proof', $r) }}" target="_blank" class="block"><img src="{{ route('admin.payment-requests.proof', $r) }}" alt="" class="h-24 md:h-28 w-full object-cover rounded-xl border" loading="lazy"></a>
                    @endif
                @else
                    <span class="text-xs text-slate-400 text-center py-2">{{ __('প্রুফ দেওয়া হয়নি') }}</span>
                @endif
                @if ($r->status === 'pending')
                    <form method="POST" action="{{ route('admin.payment-requests.approve', $r) }}" class="flex gap-1" onsubmit="return confirm({{ Js::from(__('স্টেটমেন্টে TrxID মিলিয়েছেন? অ্যাপ্রুভ করবেন?')) }})">
                        @csrf
                        <input type="number" step="0.01" name="amount" value="{{ $r->amount }}" class="input py-2! w-28" title="{{ __('আসলে যত টাকা এসেছে') }}">
                        <button class="btn-success flex-1 py-2!"><x-icon name="check" class="w-4 h-4" /> {{ __('অ্যাপ্রুভ') }}</button>
                    </form>
                    <button type="button" class="btn text-rose-600 py-2!" @click="rej = !rej"><x-icon name="x" class="w-4 h-4" /> {{ __('রিজেক্ট') }}</button>
                    <form method="POST" action="{{ route('admin.payment-requests.reject', $r) }}" x-show="rej" x-cloak class="flex gap-1">
                        @csrf
                        <input name="reason" class="input py-2!" required placeholder="{{ __('কারণ') }}" maxlength="255">
                        <button class="btn-danger py-2!">OK</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="text-center py-12 text-slate-500"><x-i3d name="check_mark_button" class="w-14 h-14 mx-auto mb-2" />{{ __('এই তালিকায় কিছু নেই') }}</div>
    @endforelse
    </div>
    {{ $requests->links() }}
</div>
@endsection
