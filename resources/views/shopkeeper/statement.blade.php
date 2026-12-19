{{--
| দোকানদার → স্টেটমেন্ট: ওয়ালেট লেনদেন + কিস্তি পরিশোধ + ক্রেডিটে কেনা এক টেবিলে।
| কন্ট্রোলার: Shopkeeper/AccountController@statement  (?export=csv → Excel ফাইল)
--}}
@extends('layouts.shop')
@section('title', __('স্টেটমেন্ট'))
@section('subtitle', __('আপনার সব লেনদেনের হিসাব এক জায়গায়'))
@section('actions')
    <a href="{{ route('statement', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn"><x-icon name="file-spreadsheet" class="w-4 h-4" /> {{ __('CSV ডাউনলোড') }}</a>
    <button onclick="window.print()" class="btn"><x-icon name="printer" class="w-4 h-4" /> {{ __('প্রিন্ট') }}</button>
@endsection
@section('content')
<section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
    <x-stat :label="__('মোট জমা')" icon="arrow-down" color="green"><x-money :amount="$summary['in']" /></x-stat>
    <x-stat :label="__('মোট খরচ / পরিশোধ')" icon="arrow-up-right" color="red"><x-money :amount="$summary['out']" /></x-stat>
    <x-stat :label="__('ওয়ালেট ব্যালেন্স')" icon="wallet" color="violet"><x-money :amount="$user->wallet_balance" /></x-stat>
</section>

<form class="card flex flex-wrap items-end gap-3">
    <div><label class="label">{{ __('শুরু') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
    <div><label class="label">{{ __('শেষ') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
    <div>
        <label class="label">{{ __('ধরন') }}</label>
        <select name="type" class="input">
            <option value="">{{ __('সব') }}</option>
            <option value="wallet" @selected(request('type') === 'wallet')>{{ __('ওয়ালেট') }}</option>
            <option value="installment" @selected(request('type') === 'installment')>{{ __('কিস্তি পরিশোধ') }}</option>
            <option value="credit" @selected(request('type') === 'credit')>{{ __('ক্রেডিটে কেনা') }}</option>
        </select>
    </div>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
    @if (request()->hasAny(['from', 'to', 'type']))<a href="{{ route('statement') }}" class="btn">{{ __('রিসেট') }}</a>@endif
</form>

<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('বিবরণ') }}</th><th>{{ __('রেফারেন্স') }}</th><th class="text-right!">{{ __('জমা') }}</th><th class="text-right!">{{ __('খরচ') }}</th><th class="text-right!">{{ __('ব্যালেন্স') }}</th></tr></thead>
        <tbody>
        @php $kinds = ['wallet' => ['wallet', 'tile-violet'], 'installment' => ['hand-coins', 'tile-green'], 'credit' => ['credit-card', 'tile-blue']]; @endphp
        @forelse ($rows as $r)
            <tr>
                <td class="whitespace-nowrap text-slate-500">{{ $r['date']?->format('d/m/Y h:i A') }}</td>
                <td><div class="flex items-center gap-3"><span class="icon-tile {{ $kinds[$r['kind']][1] }} w-8! h-8! rounded-lg!"><x-icon :name="$kinds[$r['kind']][0]" class="w-4! h-4!" /></span><span class="font-medium">{{ $r['title'] }}</span></div></td>
                <td class="text-xs text-slate-500">{{ $r['ref'] }}</td>
                <td class="text-right font-semibold text-emerald-600 dark:text-emerald-400">@if ($r['in'])+<x-money :amount="$r['in']" />@endif</td>
                <td class="text-right font-semibold text-rose-600 dark:text-rose-400">@if ($r['out'])−<x-money :amount="$r['out']" />@endif</td>
                <td class="text-right">@if (! is_null($r['balance']))<x-money :amount="$r['balance']" />@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-slate-500 py-10">{{ __('কোনো লেনদেন নেই') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
@endsection
