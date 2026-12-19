{{-- সব ওয়ালেট লেনদেন (লেজার) --}}
@extends('layouts.admin')
@section('title', __('ওয়ালেট লেনদেন'))
@section('content')
<form class="card flex flex-wrap gap-2">
    <select name="reason" class="input w-44"><option value="">{{ __('সব কারণ') }}</option>@foreach (['topup', 'order', 'refund', 'admin_adjust'] as $s)<option value="{{ $s }}" @selected(request('reason') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input w-40"><input type="date" name="to" value="{{ request('to') }}" class="input w-40">
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('সময়') }}</th><th>{{ __('দোকানদার') }}</th><th>{{ __('কারণ') }}</th><th>{{ __('জমা') }}</th><th>{{ __('খরচ') }}</th><th>{{ __('ব্যালেন্স') }}</th><th>{{ __('নোট') }}</th><th>{{ __('কে') }}</th></tr></thead>
        <tbody>
        @forelse ($transactions as $t)
            <tr>
                <td class="text-xs">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                <td><a class="text-brand-600 dark:text-brand-300" href="{{ route('admin.shopkeepers.show', $t->user) }}">{{ $t->user->name }}</a></td>
                <td><x-status :value="$t->reason" /></td>
                <td class="text-brand-600 dark:text-brand-300">{{ $t->type === 'credit' ? $t->amount : '' }}</td><td class="text-red-700">{{ $t->type === 'debit' ? $t->amount : '' }}</td>
                <td>{{ $t->balance_after }}</td><td class="text-xs">{{ $t->note }}</td><td class="text-xs">{{ $t->creator?->name ?? __('সিস্টেম') }}</td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $transactions->links() }}</div>
</div>
@endsection
