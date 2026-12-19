{{-- মেইন ব্যালেন্স প্রফিট: সেটিং, প্রিভিউ, বিতরণ হিস্টরি, দোকানদারভিত্তিক রিপোর্ট। কন্ট্রোলার: Admin/ProfitController --}}
@extends('layouts.admin')
@php $owner = auth()->user()->isSuperAdmin(); $freq = ['daily' => __('দৈনিক'), 'weekly' => __('সাপ্তাহিক'), 'monthly' => __('মাসিক')];
    $perK = $s['profit_mode'] === 'per_thousand';
    $unit = fn ($v) => $perK ? __('৳:v / ১০০০', ['v' => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.')]) : rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.') . '%'; @endphp
@section('title', __('মেইন ব্যালেন্স প্রফিট'))
@section('subtitle', __('দোকানদারের ওয়ালেটে (মেইন ব্যালেন্স) জমা টাকার উপর অ্যাডমিন নির্ধারিত হারে প্রফিট'))
@section('content')
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('অবস্থা')" i3d="chart_increasing" color="{{ $s['profit_enabled'] === '1' ? 'green' : 'red' }}">{{ $s['profit_enabled'] === '1' ? __('চালু') : __('বন্ধ') }}<x-slot:hint>{{ $freq[$s['profit_frequency']] ?? '' }} · {{ $s['profit_mode'] === 'per_thousand' ? __('প্রতি ১,০০০ টাকায় ৳:v', ['v' => $s['profit_per_thousand']]) : $s['profit_rate'] . '%' }}</x-slot:hint></x-stat>
    <x-stat :label="__('পরের বিতরণ (আনুমানিক)')" i3d="coin" color="violet">৳{{ number_format($previewTotal, 2) }}<x-slot:hint>{{ __(':n জন দোকানদার', ['n' => $previewCount]) }} · {{ $period['key'] }}</x-slot:hint></x-stat>
    <x-stat :label="__('এ মাসে দেওয়া')" i3d="money_bag" color="amber"><x-money :amount="$totals['month']" /></x-stat>
    <x-stat :label="__('মোট দেওয়া প্রফিট')" i3d="trophy" color="blue"><x-money :amount="$totals['all']" /></x-stat>
</div>

<div class="grid xl:grid-cols-[420px_1fr] gap-5 items-start">
    <form method="POST" action="{{ $owner ? route('admin.profit.settings') : '#' }}" class="card space-y-3" x-data="{ mode: {{ Js::from($s['profit_mode']) }} }">@csrf @method('PUT')
        <div class="card-title">{{ __('প্রফিট সেটিং') }} @unless ($owner)<span class="text-xs font-normal text-slate-500">({{ __('শুধু সুপার অ্যাডমিন বদলাতে পারেন') }})</span>@endunless</div>
        <fieldset @disabled(! $owner) class="space-y-3">
        <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="profit_enabled" value="1" class="check" @checked($s['profit_enabled'] === '1')> {{ __('প্রফিট চালু') }}</label>
        <div class="grid grid-cols-2 gap-2">
            <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="mode === 'percent' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="profit_mode" value="percent" x-model="mode" class="hidden"> {{ __('ব্যালেন্সের %') }}</label>
            <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="mode === 'per_thousand' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="profit_mode" value="per_thousand" x-model="mode" class="hidden"> {{ __('প্রতি ১,০০০ টাকায়') }}</label>
        </div>
        <div x-show="mode === 'percent'"><label class="label">{{ __('প্রতি পিরিয়ডে প্রফিট %') }}</label><input type="number" step="0.0001" min="0" max="100" name="profit_rate" value="{{ $s['profit_rate'] }}" class="input"></div>
        <div x-show="mode === 'per_thousand'"><label class="label">{{ __('প্রতি ১,০০০ টাকায় কত টাকা (প্রতি পিরিয়ডে)') }}</label><input type="number" step="0.01" min="0" name="profit_per_thousand" value="{{ $s['profit_per_thousand'] }}" class="input"></div>
        <div><label class="label">{{ __('কত দিন পরপর হিসাব ও বিতরণ') }}</label><select name="profit_frequency" class="input">@foreach ($freq as $k => $l)<option value="{{ $k }}" @selected($s['profit_frequency'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('কোন ব্যালেন্সে হিসাব') }}</label><select name="profit_basis" class="input">
            <option value="min" @selected($s['profit_basis'] === 'min')>{{ __('পিরিয়ডের সর্বনিম্ন ব্যালেন্স (সুপারিশকৃত)') }}</option>
            <option value="current" @selected($s['profit_basis'] === 'current')>{{ __('বিতরণের সময়ের ব্যালেন্স') }}</option></select></div>
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">{{ __('সর্বনিম্ন ব্যালেন্স (৳)') }}</label><input type="number" step="0.01" min="0" name="profit_min_balance" value="{{ $s['profit_min_balance'] }}" class="input"></div>
            <div><label class="label">{{ __('জনপ্রতি সর্বোচ্চ (৳, 0 = সীমা নেই)') }}</label><input type="number" step="0.01" min="0" name="profit_max_per_user" value="{{ $s['profit_max_per_user'] }}" class="input"></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="profit_only_approved" value="1" class="check" @checked($s['profit_only_approved'] === '1')> {{ __('শুধু অনুমোদিত দোকানদার পাবে') }}</label>
        @if ($owner)<button class="btn-primary w-full">{{ __('সেভ') }}</button>@endif
        </fieldset>
        <p class="text-xs text-slate-500">{{ __('রাতে অটো বিতরণ হয় (php artisan schedule:work চালু থাকতে হবে)। একই পিরিয়ডে দুবার দেওয়া হয় না।') }}</p>
    </form>

    <div class="space-y-5">
        <div class="card space-y-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex-1"><div class="card-title">{{ __('পরের বিতরণের প্রিভিউ') }}</div><div class="card-sub">{{ __('পিরিয়ড') }}: {{ $period['start']->format('d M Y') }} – {{ $period['end']->format('d M Y') }} ({{ $period['key'] }})</div></div>
                @if ($owner)
                    @if ($period['done'])<span class="badge bg-emerald-100 text-emerald-700">{{ __('এই পিরিয়ডের প্রফিট দেওয়া হয়েছে') }}</span>
                    @else<form method="POST" action="{{ route('admin.profit.run') }}" onsubmit="return confirm({{ Js::from(__('এখনই প্রফিট ওয়ালেটে জমা হবে। নিশ্চিত?')) }})">@csrf<button class="btn-primary"><x-icon name="send" class="w-4 h-4" /> {{ __('এখনই বিতরণ করুন') }}</button></form>@endif
                @endif
            </div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('দোকানদার') }}</th><th class="text-right">{{ __('হিসাবের ব্যালেন্স') }}</th><th class="text-right">{{ __('রেট') }}</th><th class="text-right">{{ __('প্রফিট') }}</th></tr></thead>
                <tbody>
                @forelse ($preview as $r)
                    <tr><td>{{ $r['user']->profile?->business_name ?? $r['user']->name }}<div class="text-xs text-slate-500">{{ $r['user']->phone }}</div></td><td class="text-right"><x-money :amount="$r['basis']" /></td><td class="text-right text-xs">{{ $unit($r['rate']) }}@if ($r['custom'])<span class="badge bg-violet-100 text-violet-700 dark:bg-violet-500/10 ml-1">{{ __('আলাদা') }}</span>@endif</td><td class="text-right font-bold text-emerald-600"><x-money :amount="$r['amount']" /></td></tr>
                @empty <tr><td colspan="4" class="text-center py-6 text-slate-500">{{ $s['profit_enabled'] === '1' ? __('এই পিরিয়ডে কেউ প্রফিটের যোগ্য নয়') : __('প্রফিট বন্ধ আছে') }}</td></tr> @endforelse
                </tbody></table></div>
            @if ($previewCount > 15)<div class="text-xs text-slate-500">{{ __('আরও :n জন…', ['n' => $previewCount - 15]) }}</div>@endif
        </div>

        <div class="card">
            <div class="card-title mb-3">{{ __('বিতরণের হিস্টরি') }}</div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('পিরিয়ড') }}</th><th>{{ __('হার') }}</th><th class="text-right">{{ __('দোকানদার') }}</th><th class="text-right">{{ __('মোট') }}</th><th>{{ __('কে/কখন') }}</th></tr></thead>
                <tbody>
                @forelse ($runs as $run)
                    <tr><td class="font-mono text-xs">{{ $run->period_key }}<div class="text-[11px] text-slate-500">{{ $run->period_start->format('d/m') }}–{{ $run->period_end->format('d/m/Y') }}</div></td>
                        <td class="text-xs">{{ $run->mode === 'per_thousand' ? __('৳:v / ১০০০', ['v' => rtrim(rtrim((string) $run->rate, '0'), '.')]) : rtrim(rtrim((string) $run->rate, '0'), '.') . '%' }}</td>
                        <td class="text-right">{{ $run->users_count }}</td><td class="text-right font-bold"><x-money :amount="$run->total_amount" /></td>
                        <td class="text-xs">{{ $run->runner?->name ?? __('অটো') }}<div class="text-slate-500">{{ $run->created_at->format('d/m/Y h:i A') }}</div></td></tr>
                @empty <tr><td colspan="5" class="text-center py-6 text-slate-500">{{ __('এখনো কোনো প্রফিট দেওয়া হয়নি') }}</td></tr> @endforelse
                </tbody></table></div>
        </div>


        {{-- দোকানদারভিত্তিক আলাদা রেট: টপ সেলারকে বেশি, কাউকে 0 (বন্ধ)। ফাঁকা = সাধারণ রেট --}}
        <div class="card space-y-3" id="rates">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex-1"><div class="card-title">{{ __('দোকানদারভিত্তিক আলাদা প্রফিট রেট') }}</div>
                    <div class="card-sub">{{ __('সাধারণ রেট') }}: <b>{{ $unit($defaultRate) }}</b> · {{ __(':n জনের আলাদা রেট দেওয়া আছে', ['n' => $customCount]) }} · {{ __('ঘর ফাঁকা রাখলে সাধারণ রেট, 0 দিলে প্রফিট পাবে না') }}</div></div>
                <form class="flex gap-2" action="#rates"><input name="rq" value="{{ request('rq') }}" class="input w-44" placeholder="{{ __('মোবাইল, নাম বা দোকান') }}">
                    <select name="rate" class="input w-36"><option value="">{{ __('সবাই') }}</option><option value="custom" @selected(request('rate') === 'custom')>{{ __('শুধু আলাদা রেট') }}</option></select>
                    <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /></button></form>
            </div>
            @if ($owner)
            <form method="POST" action="{{ route('admin.profit.top-sellers') }}" class="flex flex-wrap items-end gap-2 rounded-xl bg-amber-50 dark:bg-amber-500/10 p-3 text-sm">@csrf
                <span class="font-semibold flex items-center gap-1"><x-icon name="trophy" class="w-4 h-4 text-amber-600" /> {{ __('টপ সেলার') }}:</span>
                <label>{{ __('শেষ') }} <input type="number" name="days" value="90" min="1" max="365" class="input w-20 inline"> {{ __('দিনের শীর্ষ') }}</label>
                <label><input type="number" name="top" value="10" min="1" max="1000" class="input w-20 inline"> {{ __('জন বিক্রেতাকে') }}</label>
                <label><input type="number" name="rate" step="0.0001" min="0" required class="input w-24 inline" placeholder="{{ $perK ? '৳' : '%' }}"> {{ $perK ? __('টাকা / ১০০০') : '%' }}</label>
                <button class="btn-primary" onclick="return confirm({{ Js::from(__('শীর্ষ বিক্রেতাদের রেট বদলে যাবে। নিশ্চিত?')) }})">{{ __('দিন') }}</button>
            </form>
            @endif
            <form method="POST" action="{{ $owner ? route('admin.profit.rates') : '#' }}">@csrf @method('PUT')
                <div class="overflow-x-auto"><table class="tbl">
                    <thead><tr><th>#</th><th>{{ __('দোকানদার') }}</th><th class="text-right">{{ __('শেষ ৯০ দিনের বিক্রি') }}</th><th class="text-right">{{ __('ওয়ালেট') }}</th><th class="w-44">{{ __('আলাদা রেট') }} ({{ $perK ? __('৳ / ১০০০') : '%' }})</th></tr></thead>
                    <tbody>
                    @forelse ($rates as $i => $u)
                        <tr><td class="text-xs text-slate-500">{{ $rates->firstItem() + $i }}</td>
                            <td>{{ $u->profile?->business_name ?? $u->name }}<div class="text-xs text-slate-500">{{ $u->phone }}</div></td>
                            <td class="text-right font-semibold"><x-money :amount="$u->sales_90" /></td>
                            <td class="text-right"><x-money :amount="$u->wallet_balance" /></td>
                            <td>@if ($u->profile)<input type="number" step="0.0001" min="0" max="1000" name="rates[{{ $u->id }}]" value="{{ $u->profile->profit_rate !== null ? rtrim(rtrim((string) $u->profile->profit_rate, '0'), '.') : '' }}" placeholder="{{ __('সাধারণ') }} ({{ $unit($defaultRate) }})" class="input" @disabled(! $owner)>@else<span class="text-xs text-slate-400">{{ __('প্রোফাইল নেই') }}</span>@endif</td></tr>
                    @empty <tr><td colspan="5" class="text-center py-6 text-slate-500">{{ __('কোনো দোকানদার নেই') }}</td></tr> @endforelse
                    </tbody></table></div>
                <div class="flex flex-wrap items-center gap-3 mt-3">@if ($owner && $rates->count())<button class="btn-primary">{{ __('রেট সেভ করুন') }}</button>@endif <div class="flex-1">{{ $rates->fragment('rates')->links() }}</div></div>
            </form>
        </div>

        <div class="card space-y-3">
            <div class="flex flex-wrap items-center gap-3"><div class="card-title flex-1">{{ __('দোকানদারভিত্তিক প্রফিট রিপোর্ট') }}</div>
                <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input w-48" placeholder="{{ __('মোবাইল বা নাম') }}"><button class="btn-primary"><x-icon name="search" class="w-4 h-4" /></button></form></div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('দোকানদার') }}</th><th class="text-right">{{ __('কতবার') }}</th><th class="text-right">{{ __('মোট প্রফিট') }}</th><th>{{ __('শেষ') }}</th></tr></thead>
                <tbody>
                @forelse ($report as $r)
                    <tr><td>{{ $r->user?->name }}<div class="text-xs text-slate-500">{{ $r->user?->phone }}</div></td><td class="text-right">{{ $r->times }}</td><td class="text-right font-bold text-emerald-600"><x-money :amount="$r->total" /></td><td class="text-xs">{{ \Illuminate\Support\Carbon::parse($r->last_at)->format('d/m/Y') }}</td></tr>
                @empty <tr><td colspan="4" class="text-center py-6 text-slate-500">{{ __('কোনো রেকর্ড নেই') }}</td></tr> @endforelse
                </tbody></table></div>
            {{ $report->links() }}
        </div>
    </div>
</div>
@endsection
