{{-- v6.0: দোকানদার/কাস্টমারের সব ভাউচার (Shopkeeper\VoucherController@index) — PDF ডাউনলোড ও প্রিন্ট --}}
@extends('layouts.shop')
@section('title', __('আমার ভাউচার'))
@section('subtitle', __('প্রতিটি অর্ডারের ইনভয়েস ও ক্রেডিট এগ্রিমেন্ট'))
@section('content')
<div class="space-y-3">
    @forelse ($vouchers as $v)
        <div class="card flex flex-wrap items-center justify-between gap-3 p-4!">
            <div class="flex items-center gap-3 min-w-0">
                <span class="icon-tile {{ $v->isAgreement() ? 'tile-violet' : 'tile-teal' }}"><x-icon name="{{ $v->isAgreement() ? 'file-text' : 'receipt' }}" /></span>
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 dark:text-white">{{ $v->voucher_no }} <span class="badge {{ $v->isAgreement() ? 'bg-violet-100 text-violet-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $v->kindLabel() }}</span></div>
                    <div class="text-xs text-slate-500">{{ __('অর্ডার') }} <a href="{{ route('orders.show', $v->order_id) }}" class="text-brand-600 font-semibold">{{ $v->order?->order_no }}</a> · {{ $v->generated_at?->format('d/m/Y') }} · <x-money :amount="$v->order?->total" /></div>
                </div>
            </div>
            <div class="flex gap-1.5">
                <a href="{{ route('vouchers.download', $v) }}" class="btn btn-sm"><x-icon name="download" class="w-4 h-4" /> PDF</a>
                <a href="{{ route('vouchers.download', [$v, 'inline' => 1]) }}" target="_blank" class="btn btn-sm"><x-icon name="printer" class="w-4 h-4" /> {{ __('প্রিন্ট') }}</a>
            </div>
        </div>
    @empty
        <div class="card text-center py-10 text-slate-500"><x-icon name="ticket" class="w-10 h-10 mx-auto text-slate-300" /><div class="mt-2">{{ __('এখনো কোনো ভাউচার নেই। অর্ডার করলে এখানে দেখাবে।') }}</div></div>
    @endforelse
    {{ $vouchers->links() }}
</div>
@endsection
