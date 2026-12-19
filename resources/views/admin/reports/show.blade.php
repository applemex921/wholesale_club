{{-- সব রিপোর্টের জন্য একটাই ভিউ: ReportService থেকে title/columns/rows আসে --}}
@extends('layouts.admin')
@section('title', $data['title'])
@section('content')
<form class="card flex flex-wrap gap-2 items-end">
    @if (! in_array($report, ['overdue', 'credit-exposure']))
        <div><label class="label">{{ __('শুরু') }}</label><input type="date" name="from" value="{{ request('from', today()->startOfMonth()->toDateString()) }}" class="input"></div>
        <div><label class="label">{{ __('শেষ') }}</label><input type="date" name="to" value="{{ request('to', today()->toDateString()) }}" class="input"></div>
    @endif
    @if ($report === 'sales')
        <div><label class="label">{{ __('গ্রুপ') }}</label><select name="group" class="input">
            @foreach (['date' => __('তারিখ'), 'shop' => __('শপ'), 'product' => __('প্রোডাক্ট')] as $k => $l)<option value="{{ $k }}" @selected(request('group', 'date') === $k)>{{ $l }}</option>@endforeach</select></div>
    @endif
    @if ($report === 'wallet-statement')
        <div><label class="label">{{ __('দোকানদার') }}</label><select name="user_id" class="input" required><option value="">{{ __('— বাছাই —') }}</option>
            @foreach ($shopkeepers as $s)<option value="{{ $s->id }}" @selected(request('user_id') == $s->id)>{{ $s->name }} ({{ $s->phone }})</option>@endforeach</select></div>
    @endif
    @if (auth()->user()->isAdmin())
        <div><label class="label">{{ __('শপ') }}</label><select name="shop_id" class="input"><option value="">{{ __('সব শপ') }}</option>
            @foreach ($shops as $s)<option value="{{ $s->id }}" @selected(request('shop_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    @endif
    <button class="btn-primary">{{ __('দেখুন') }}</button>
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn">⬇️ CSV / Excel</a>
    <a href="{{ route('admin.reports.index') }}" class="btn ml-auto">{{ __('← সব রিপোর্ট') }}</a>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr>@foreach ($data['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($data['rows'] as $row)
            <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty <tr><td colspan="{{ max(1, count($data['columns'])) }}" class="text-center text-slate-500">{{ __('কোনো ডাটা নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
</div>
@endsection
