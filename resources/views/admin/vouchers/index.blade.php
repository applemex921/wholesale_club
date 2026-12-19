{{-- ভাউচার তালিকা: ডাউনলোড, পাবলিক ভেরিফাই লিংক, (অ্যাডমিন) নতুন ভার্সন --}}
@extends('layouts.admin')
@section('title', __('ভাউচার'))
@section('content')
<form class="card flex gap-2"><input name="q" value="{{ request('q') }}" class="input w-64" placeholder="{{ __('ভাউচার নং') }}">
    <select name="kind" class="input w-48"><option value="">{{ __('সব ভাউচার') }}</option><option value="invoice" @selected(request('kind') === 'invoice')>{{ __('ইনভয়েস') }}</option><option value="agreement" @selected(request('kind') === 'agreement')>{{ __('ক্রেডিট এগ্রিমেন্ট') }}</option></select><button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button></form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('ভাউচার নং') }}</th><th>{{ __('তারিখ') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('অর্ডার') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('মোট পরিশোধযোগ্য') }}</th><th>{{ __('ভার্সন') }}</th><th>SHA-256</th><th></th></tr></thead>
        <tbody>
        @forelse ($vouchers as $v)
            <tr class="{{ $v->is_current ? '' : 'opacity-60' }}">
                <td class="font-medium">{{ $v->voucher_no }}</td><td class="text-xs">{{ $v->generated_at->format('d/m/Y H:i') }}</td>
                <td>{{ $v->order->shopkeeper->name }}</td><td><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.orders.show', $v->order) }}">{{ $v->order->order_no }}</a></td>
                <td><span class="badge {{ $v->isAgreement() ? 'bg-violet-100 text-violet-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $v->kindLabel() }}</span> <span class="text-xs text-slate-500">{{ $v->order->payment_type === 'credit' ? __('ক্রেডিট') : __('ক্যাশ') }}</span></td>
                <td><x-money :amount="$v->order->payable()" /></td>
                <td>v{{ $v->version }} @if (! $v->is_current)<span class="text-xs">{{ __('(পুরনো)') }}</span>@endif</td>
                <td class="text-[10px] text-slate-500 break-all max-w-[140px]">{{ $v->hash }}</td>
                <td class="whitespace-nowrap">
                    <a href="{{ route('admin.vouchers.download', $v) }}" class="btn btn-sm">PDF</a>
                    <a href="{{ route('admin.vouchers.download', [$v, 'inline' => 1]) }}" target="_blank" class="btn btn-sm"><x-icon name="printer" class="w-4 h-4" /> {{ __('প্রিন্ট') }}</a>
                    <a href="{{ route('voucher.verify', $v->voucher_no) }}" target="_blank" class="btn btn-sm">{{ __('ভেরিফাই') }}</a>
                    @if (auth()->user()->isAdmin() && $v->is_current)
                        <form method="POST" action="{{ route('admin.vouchers.regenerate', $v) }}" class="inline">@csrf
                            <button class="btn btn-sm" onclick="return confirm({{ Js::from(__('নতুন ভার্সন তৈরি হবে, পুরনোটা রেকর্ডে থাকবে। নিশ্চিত?')) }})">{{ __('নতুন ভার্সন') }}</button></form>
                    @endif
                </td>
            </tr>
        @empty <tr><td colspan="9" class="text-center text-slate-500">{{ __('কোনো ভাউচার নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $vouchers->links() }}</div>
</div>
@endsection
