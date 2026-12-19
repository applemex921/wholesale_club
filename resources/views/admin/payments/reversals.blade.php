{{-- ভুল ক্যাশ এন্ট্রির রিভার্সাল অনুরোধ — সুপার অ্যাডমিন অ্যাপ্রুভ করলে কিস্তি আগের অবস্থায় যায় --}}
@extends('layouts.admin')
@section('title', __('রিভার্সাল অনুরোধ'))
@section('subtitle', __('শপ ম্যানেজারের ভুল ক্যাশ এন্ট্রি বাতিলের অনুরোধ'))
@section('content')
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('রিসিপ্ট') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('টাকা') }}</th><th>{{ __('কারণ') }}</th><th>{{ __('অনুরোধকারী') }}</th><th>{{ __('অবস্থা') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr>
                <td><a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" class="font-mono link-more">{{ $p->receipt_no }}</a><div class="text-xs text-slate-500">{{ $p->paid_at?->format('d/m/Y') }} · {{ $p->shop?->name }}</div></td>
                <td>{{ $p->user?->name }}<div class="text-xs text-slate-500">{{ $p->plan?->order?->order_no }}</div></td>
                <td class="font-bold"><x-money :amount="$p->amount" /></td>
                <td class="text-sm max-w-xs">{{ $p->reverse_reason }}</td>
                <td>{{ $p->reversalRequester?->name }}</td>
                <td><x-status :value="$p->reversal_status === 'approved' ? 'reversed' : $p->reversal_status" /></td>
                <td class="whitespace-nowrap">@if ($p->reversal_status === 'requested')
                    <form method="POST" action="{{ route('admin.payments.reversal.decide', $p) }}" class="inline" onsubmit="return confirm({{ Js::from(__('নিশ্চিত?')) }})">@csrf<input type="hidden" name="decision" value="approve"><button class="btn-success btn-sm">{{ __('অ্যাপ্রুভ') }}</button></form>
                    <form method="POST" action="{{ route('admin.payments.reversal.decide', $p) }}" class="inline">@csrf<input type="hidden" name="decision" value="reject"><button class="btn btn-sm text-rose-600">{{ __('বাতিল') }}</button></form>
                @endif</td>
            </tr>
        @empty <tr><td colspan="7" class="text-center py-10 text-slate-500">{{ __('কোনো অনুরোধ নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $payments->links() }}</div>
</div>
@endsection
