{{-- দোকানদারের সব কিস্তি প্ল্যান --}}
@extends('layouts.shop')
@section('title', __('আমার কিস্তি'))
@section('content')
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('মোট পরিশোধ') }}</th><th>{{ __('দৈনিক') }}</th><th>{{ __('পরিশোধিত') }}</th><th>{{ __('বাকি') }}</th><th>{{ __('সময়') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($plans as $p)
            <tr>
                <td class="font-semibold text-brand-600 dark:text-brand-300">{{ $p->order->order_no }}</td>
                <td><x-money :amount="$p->total_payable" /></td>
                <td><x-money :amount="$p->daily_amount" /></td>
                <td><x-money :amount="$p->paid_amount" /></td>
                <td class="font-semibold"><x-money :amount="$p->remaining()" />
                    @php $pp = $p->total_payable > 0 ? (int) round($p->paid_amount / $p->total_payable * 100) : 0; @endphp
                    <div class="bar h-1.5! mt-1.5 w-24"><span class="bg-linear-to-r from-emerald-400 to-teal-500" style="width: {{ $pp }}%"></span></div></td>
                <td class="text-xs">{{ $p->start_date?->format('d/m/Y') }} – {{ $p->end_date?->format('d/m/Y') }}</td>
                <td><x-status :value="$p->status" /></td>
                <td><a href="{{ route('installments.show', $p) }}" class="btn btn-sm">{{ $p->status === 'active' ? __('পেমেন্ট') : __('দেখুন') }}</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-slate-500">{{ __('কোনো কিস্তি প্ল্যান নেই।') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $plans->links() }}</div>
</div>
@endsection
