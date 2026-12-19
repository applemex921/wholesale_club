{{-- stock_movements লগ: প্রতিটি স্টক পরিবর্তন কে, কখন, কেন --}}
@extends('layouts.admin')
@section('title', __('স্টক মুভমেন্ট'))
@section('content')
@if (auth()->user()->isAdmin())
<form class="card flex gap-2">
    <select name="shop_id" class="input w-48"><option value="">{{ __('সব শপ') }}</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected($shopId == $s->id)>{{ $s->name }}</option>@endforeach</select>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
</form>
@endif
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('সময়') }}</th><th>{{ __('শপ') }}</th><th>{{ __('প্রোডাক্ট') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('পরিমাণ') }}</th><th>{{ __('পরে স্টক') }}</th><th>{{ __('নোট') }}</th><th>{{ __('কে') }}</th></tr></thead>
        <tbody>
        @forelse ($movements as $m)
            <tr>
                <td class="text-xs">{{ $m->created_at->format('d/m/Y H:i') }}</td><td>{{ $m->shopStock->shop->name }}</td><td>{{ $m->shopStock->product->name }}</td>
                <td><x-status :value="$m->type" /></td>
                <td class="{{ $m->qty > 0 ? 'text-brand-600 dark:text-brand-300' : 'text-red-700' }}">{{ $m->qty > 0 ? '+' : '' }}{{ $m->qty }}</td>
                <td>{{ $m->balance_after }}</td><td class="text-xs">{{ $m->note }}</td><td class="text-xs">{{ $m->creator?->name ?? __('সিস্টেম') }}</td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-slate-500">{{ __('কোনো রেকর্ড নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $movements->links() }}</div>
</div>
@endsection
