{{-- গেটওয়ে-ভিত্তিক রিপোর্ট: অনলাইন গেটওয়ে + ম্যানুয়াল অ্যাকাউন্ট (TrxID) --}}
@extends('layouts.admin')
@section('title', __('গেটওয়ে রিপোর্ট'))
@section('content')
<form class="card flex flex-wrap items-end gap-2">
    <label class="text-sm">{{ __('শুরু') }}<input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="input"></label>
    <label class="text-sm">{{ __('শেষ') }}<input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="input"></label>
    <button class="btn-primary">{{ __('ফিল্টার') }}</button>
    <a href="{{ route('admin.payments.index') }}" class="btn-secondary ms-auto">{{ __('সব লেনদেন') }}</a>
</form>

<section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-5">
    <x-stat :label="__('মোট লেনদেন')" i3d="bar_chart" color="blue">{{ $totals['count'] }}</x-stat>
    <x-stat :label="__('সফল')" i3d="check_mark_button" color="green">{{ $totals['success'] }}<x-slot:hint>{{ __('ব্যর্থ/বাতিল') }}: {{ $totals['failed'] }}</x-slot:hint></x-stat>
    <x-stat :label="__('সফল লেনদেনের টাকা')" i3d="money_bag" color="violet"><x-money :amount="$totals['amount']" /></x-stat>
    <x-stat :label="__('গেটওয়ে চার্জ আদায়')" i3d="coin" color="amber"><x-money :amount="$totals['fees']" /></x-stat>
</section>

<div class="card overflow-x-auto">
    <h2 class="font-bold mb-3">{{ __('অনলাইন গেটওয়ে') }}</h2>
    <table class="tbl">
        <thead><tr><th>{{ __('গেটওয়ে') }}</th><th>{{ __('মোট') }}</th><th>{{ __('সফল') }}</th><th>{{ __('ব্যর্থ/বাতিল') }}</th><th>{{ __('অপেক্ষমাণ') }}</th><th>{{ __('সফলতার হার') }}</th><th>{{ __('সফল টাকা') }}</th><th>{{ __('চার্জ') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($report as $r)
            <tr>
                <td class="font-semibold">{{ $r['label'] }}</td>
                <td>{{ $r['count'] }}</td>
                <td class="text-emerald-600">{{ $r['success'] }}</td>
                <td class="text-rose-600">{{ $r['failed'] }}</td>
                <td>{{ $r['pending'] }}</td>
                <td>{{ $r['count'] ? round($r['success'] * 100 / $r['count']) : 0 }}%</td>
                <td><x-money :amount="$r['success_amount']" /></td>
                <td><x-money :amount="$r['fees']" /></td>
                <td><a class="text-xs text-brand-600 dark:text-brand-300 hover:underline" href="{{ route('admin.payments.index', ['gateway' => $r['gateway'], 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}">{{ __('লেনদেন দেখুন') }} →</a></td>
            </tr>
        @empty <tr><td colspan="9" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
</div>

<div class="card overflow-x-auto">
    <h2 class="font-bold mb-3">{{ __('ম্যানুয়াল অ্যাকাউন্ট (বিকাশ/নগদ/রকেট/উপায়/ব্যাংক — TrxID)') }}</h2>
    <table class="tbl">
        <thead><tr><th>{{ __('অ্যাকাউন্ট') }}</th><th>{{ __('মোট') }}</th><th>{{ __('অনুমোদিত') }}</th><th>{{ __('অপেক্ষমাণ') }}</th><th>{{ __('বাতিল') }}</th><th>{{ __('অনুমোদিত টাকা') }}</th></tr></thead>
        <tbody>
        @forelse ($manual as $m)
            <tr>
                <td class="font-semibold">{{ $m['name'] }} <span class="text-xs text-slate-500">({{ __(\App\Models\PaymentMethod::PROVIDERS[$m['provider']][0] ?? $m['provider']) }})</span></td>
                <td>{{ $m['count'] }}</td>
                <td class="text-emerald-600">{{ $m['approved'] }}</td>
                <td>{{ $m['pending'] }}</td>
                <td class="text-rose-600">{{ $m['rejected'] }}</td>
                <td><x-money :amount="$m['approved_amount']" /></td>
            </tr>
        @empty <tr><td colspan="6" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
</div>
@endsection
