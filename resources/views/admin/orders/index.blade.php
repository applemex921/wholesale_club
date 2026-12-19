{{-- অর্ডার তালিকা: স্ট্যাটাস/পেমেন্ট/তারিখ/শপ ফিল্টার --}}
@extends('layouts.admin')
@section('title', __('অর্ডার'))
@section('content')
<form class="card grid grid-cols-2 lg:grid-cols-7 gap-2">
    <input name="q" value="{{ request('q') }}" class="input lg:col-span-2" placeholder="{{ __('অর্ডার নং / নাম / মোবাইল') }}">
    <select name="status" class="input"><option value="">{{ __('সব স্ট্যাটাস') }}</option>
        @foreach (\App\Models\Order::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <select name="payment_type" class="input"><option value="">{{ __('সব পেমেন্ট') }}</option>
        @foreach (['wallet', 'gateway', 'credit'] as $s)<option value="{{ $s }}" @selected(request('payment_type') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input">
    <input type="date" name="to" value="{{ request('to') }}" class="input">
    @if (auth()->user()->isAdmin())
        <select name="shop_id" class="input"><option value="">{{ __('সব শপ') }}</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected(request('shop_id') == $s->id)>{{ $s->name }}</option>@endforeach</select>
    @endif
    <button class="btn-primary">{{ __('ফিল্টার') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('অর্ডার নং') }}</th><th>{{ __('তারিখ') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('শপ') }}</th><th>{{ __('পেমেন্ট') }}</th><th>{{ __('মোট') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td class="font-medium">{{ $o->order_no }}</td><td class="text-xs">{{ $o->placed_at?->format('d/m/Y H:i') }}</td>
                <td>{{ $o->shopkeeper->name }}<div class="text-xs text-slate-500">{{ $o->shopkeeper->phone }}</div></td>
                <td>{{ $o->shop->name }}</td>
                <td><x-status :value="$o->payment_type" /> <x-status :value="$o->payment_status" /></td>
                <td><x-money :amount="$o->total" /></td><td><x-status :value="$o->status" /></td>
                <td><a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm">{{ __('খুলুন') }}</a></td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-slate-500">{{ __('কোনো অর্ডার নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
