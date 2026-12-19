{{-- ফিল্ড অফিসার পারফরম্যান্স রিপোর্ট। কন্ট্রোলার: Field/TeamController@performance --}}
@extends('layouts.admin')
@section('title', __('ফিল্ড অফিসার পারফরম্যান্স'))
@section('subtitle', __('ভিজিট, অনুমোদন হার, গড় সময় ও দেওয়া ক্রেডিট'))
@section('content')
<div class="card space-y-4">
    <form class="flex flex-wrap items-end gap-2">
        <div><label class="label">{{ __('ভিজিট গণনা শুরু') }}</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="input"></div>
        <button class="btn-primary">{{ __('দেখুন') }}</button>
    </form>
    <div class="overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('অফিসার') }}</th><th>{{ __('ম্যানেজার') }}</th><th class="text-right">{{ __('মোট কাজ') }}</th><th class="text-right">{{ __('বাকি') }}</th><th class="text-right">{{ __('দেরি') }}</th><th class="text-right">{{ __('ভিজিট (সময়ে)') }}</th><th class="text-right">{{ __('রিপোর্ট') }}</th><th class="text-right">{{ __('অনুমোদিত') }}</th><th class="text-right">{{ __('বাতিল') }}</th><th class="text-right">{{ __('অনুমোদন হার') }}</th><th class="text-right">{{ __('গড় সময়') }}</th><th class="text-right">{{ __('দেওয়া ক্রেডিট') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><div class="font-semibold">{{ $r['officer']->name }}</div><div class="text-xs text-slate-500">{{ $r['officer']->phone }} @if ($r['officer']->field_area)· {{ $r['officer']->field_area }}@endif</div></td>
                <td class="text-xs">{{ $r['officer']->supervisor?->name ?? '—' }}</td>
                <td class="text-right">{{ $r['assigned'] }}</td>
                <td class="text-right">{{ $r['pending'] }}</td>
                <td class="text-right {{ $r['overdue'] ? 'text-rose-600 font-bold' : '' }}">{{ $r['overdue'] }}</td>
                <td class="text-right font-semibold">{{ $r['visits_period'] }}</td>
                <td class="text-right">{{ $r['submitted'] }}</td>
                <td class="text-right text-emerald-600">{{ $r['approved'] }}</td>
                <td class="text-right text-rose-600">{{ $r['rejected'] }}</td>
                <td class="text-right font-bold">{{ $r['approval_rate'] !== null ? $r['approval_rate'] . '%' : '—' }}</td>
                <td class="text-right text-xs">{{ $r['avg_hours'] !== null ? __(':h ঘণ্টা', ['h' => $r['avg_hours']]) : '—' }}</td>
                <td class="text-right"><x-money :amount="$r['credit_issued']" /></td>
            </tr>
        @empty <tr><td colspan="12" class="text-center py-10 text-slate-500">{{ __('এখনো কোনো ফিল্ড অফিসার নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
