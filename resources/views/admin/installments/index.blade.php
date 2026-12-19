{{-- কিস্তি / ডিউ লিস্ট: আজকের ডিউ, overdue, আগামী ৭ দিন --}}
@extends('layouts.admin')
@section('title', __('কিস্তি / ডিউ লিস্ট'))
@section('content')
<div class="flex flex-wrap gap-2">
    @foreach (['today' => __('আজকের ডিউ'), 'overdue' => 'Overdue', 'upcoming' => __('আগামী ৭ দিন')] as $k => $l)
        <a href="{{ route('admin.installments.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'btn-primary' : 'btn' }}">{{ $l }}</a>
    @endforeach
    @feature('mg.due_print')
        <a href="{{ route('admin.installments.print') }}" target="_blank" class="btn"><x-icon name="printer" class="w-4 h-4" /> {{ __('আজকের ডিউ লিস্ট') }}</a>
    @endfeature
    <form class="flex gap-2 ml-auto"><input type="hidden" name="tab" value="{{ $tab }}"><input name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('নাম / মোবাইল') }}"><button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button></form>
</div>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('ডিউ তারিখ') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('শপ') }}</th><th>{{ __('কিস্তি #') }}</th><th>{{ __('পরিমাণ') }}</th><th>{{ __('পরিশোধ') }}</th><th>{{ __('বাকি') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($installments as $i)
            <tr>
                <td>{{ $i->due_date->format('d/m/Y') }}</td>
                <td>{{ $i->plan->user->name }}<div class="text-xs text-slate-500">{{ $i->plan->user->phone }}</div></td>
                <td>{{ $i->plan->order->shop->name }}</td>
                <td>{{ $i->sequence }}/{{ $i->plan->total_installments }}</td>
                <td><x-money :amount="$i->amount" /></td><td><x-money :amount="$i->paid_amount" /></td>
                <td class="font-semibold"><x-money :amount="$i->due()" /></td><td><x-status :value="$i->status" /></td>
                <td><a href="{{ route('admin.plans.show', $i->plan_id) }}" class="btn btn-sm">{{ __('কালেকশন') }}</a></td>
            </tr>
        @empty <tr><td colspan="9" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $installments->links() }}</div>
</div>
@endsection
