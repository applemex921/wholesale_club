{{-- দোকানদারের অর্ডার তালিকা (স্ট্যাটাস ফিল্টারসহ) --}}
@extends('layouts.shop')
@section('title', __('আমার অর্ডার'))
@section('content')
<form class="card flex gap-2">
    <select name="status" class="input sm:w-56">
        <option value="">{{ __('সব স্ট্যাটাস') }}</option>
        @foreach (\App\Models\Order::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach
    </select>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('তারিখ') }}</th><th>{{ __('পেমেন্ট') }}</th><th>{{ __('মোট') }}</th><th>{{ __('স্ট্যাটাস') }}</th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td><a href="{{ route('orders.show', $o) }}" class="text-brand-600 dark:text-brand-300 font-medium hover:underline">{{ $o->order_no }}</a></td>
                <td>{{ $o->placed_at?->format('d/m/Y h:i A') }}</td>
                <td><x-status :value="$o->payment_type" /> @if ($o->payment_status !== $o->payment_type)<x-status :value="$o->payment_status" />@endif</td>
                <td><x-money :amount="$o->total" /></td>
                <td><x-status :value="$o->status" /></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-slate-500">{{ __('কোনো অর্ডার নেই।') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $orders->links() }}
@endsection
