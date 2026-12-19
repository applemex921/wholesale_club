{{-- সব কিস্তি প্ল্যান --}}
@extends('layouts.admin')
@section('title', __('কিস্তি প্ল্যান'))
@section('content')
<form class="card flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" class="input w-56" placeholder="{{ __('নাম / মোবাইল') }}">
    <select name="status" class="input w-44"><option value="">{{ __('সব স্ট্যাটাস') }}</option>
        @foreach (['active', 'completed', 'defaulted', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('দোকানদার') }}</th><th>{{ __('অর্ডার') }}</th><th>{{ __('শপ') }}</th><th>{{ __('মোট দেনা') }}</th><th>{{ __('দৈনিক') }}</th><th>{{ __('পরিশোধ') }}</th><th>{{ __('বাকি') }}</th><th>{{ __('সময়কাল') }}</th><th>{{ __('স্ট্যাটাস') }}</th></tr></thead>
        <tbody>
        @forelse ($plans as $p)
            <tr>
                <td><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.plans.show', $p) }}">{{ $p->user->name }}</a><div class="text-xs text-slate-500">{{ $p->user->phone }}</div></td>
                <td>{{ $p->order->order_no }}</td><td>{{ $p->order->shop->name }}</td>
                <td><x-money :amount="$p->total_payable" /></td><td><x-money :amount="$p->daily_amount" /></td>
                <td><x-money :amount="$p->paid_amount" /></td><td class="font-semibold"><x-money :amount="$p->remaining()" /></td>
                <td class="text-xs">{{ $p->start_date->format('d/m/Y') }} – {{ $p->end_date->format('d/m/Y') }}</td><td><x-status :value="$p->status" /></td>
            </tr>
        @empty <tr><td colspan="9" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $plans->links() }}</div>
</div>
@endsection
