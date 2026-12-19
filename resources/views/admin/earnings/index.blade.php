{{-- শপ ম্যানেজারের "আমার প্রফিট": ব্যালেন্স, এ মাসের বিক্রি ও প্রফিট, ধাপ, হিস্টরি, উইথড্র, PDF। কন্ট্রোলার: Admin/EarningController --}}
@extends('layouts.admin')
@section('title', __('আমার প্রফিট ও উইথড্র'))
@section('subtitle', __('যত বেশি বিক্রি, তত বেশি প্রফিট — অ্যাডমিন নির্ধারিত হারে'))
@section('content')
@php
    $tk = fn ($v) => '৳' . number_format((float) $v, 2);
    $max = max(1, $months->max('sales'));
    $st = ['pending' => ['bg-amber-100 text-amber-700', __('অপেক্ষমাণ')], 'paid' => ['bg-emerald-100 text-emerald-700', __('পরিশোধিত')], 'rejected' => ['bg-rose-100 text-rose-700', __('বাতিল')]];
@endphp
@unless ($shop)
    <div class="alert alert-warn"><x-icon name="circle-alert" class="w-5 h-5 mt-px" /><div class="flex-1">{{ __('আপনার কোনো শপ নেই। অ্যাডমিনকে শপ দিতে বলুন, তারপর বিক্রির উপর প্রফিট পাবেন।') }}</div></div>
@endunless
@unless ($enabled)
    <div class="alert alert-warn"><x-icon name="circle-alert" class="w-5 h-5 mt-px" /><div class="flex-1">{{ __('অ্যাডমিন এখন ম্যানেজারের প্রফিট বন্ধ রেখেছেন।') }}</div></div>
@endunless

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('উইথড্র করা যাবে')" i3d="money_bag" color="green">{{ $tk($summary['balance']) }}<x-slot:hint>{{ __('প্রফিট ব্যালেন্স') }}</x-slot:hint></x-stat>
    <x-stat :label="__('এ মাসে বিক্রি (এখন পর্যন্ত)')" i3d="chart_increasing" color="blue">{{ $tk($now['sales']) }}<x-slot:hint>{{ __(':n টি ডেলিভারড অর্ডার', ['n' => $now['orders']]) }}</x-slot:hint></x-stat>
    <x-stat :label="__('এ মাসের আনুমানিক প্রফিট')" i3d="coin" color="violet">{{ $tk($now['amount']) }}<x-slot:hint>{{ rtrim(rtrim(number_format($now['rate'], 3), '0'), '.') }}%@if ($now['bonus'] > 0) + {{ $tk($now['bonus']) }} {{ __('বোনাস') }}@endif · {{ __('মাস শেষে জমা হবে') }}</x-slot:hint></x-stat>
    <x-stat :label="__('মোট পেয়েছেন')" i3d="trophy" color="amber">{{ $tk($summary['earned']) }}<x-slot:hint>{{ __('উইথড্র হয়েছে') }} {{ $tk($summary['paid']) }} · {{ __('অপেক্ষমাণ') }} {{ $tk($summary['pending']) }}</x-slot:hint></x-stat>
</div>

@if ($now['next'])
    @php $need = max(0, $now['next']['min'] - (float) $now['sales']); $pct = $now['next']['min'] > 0 ? min(100, round((float) $now['sales'] / $now['next']['min'] * 100)) : 0; @endphp
    <div class="card">
        <div class="flex flex-wrap justify-between gap-2 text-sm"><span>{{ __('পরের ধাপে যেতে আরও :amount বিক্রি লাগবে', ['amount' => $tk($need)]) }}</span>
            <b class="text-violet-600">{{ __('পরের ধাপ') }}: {{ rtrim(rtrim(number_format($now['next']['rate'], 3), '0'), '.') }}%@if ($now['next']['bonus'] > 0) + {{ $tk($now['next']['bonus']) }}@endif</b></div>
        <div class="h-3 rounded-full bg-slate-100 dark:bg-white/10 mt-2 overflow-hidden"><div class="h-full rounded-full bg-linear-to-r from-brand-500 to-violet-500" style="width: {{ $pct }}%"></div></div>
    </div>
@endif

<div class="grid xl:grid-cols-[1fr_380px] gap-5 items-start">
    <div class="space-y-5 min-w-0">
        <div class="card">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4"><h2 class="card-title">{{ __('শেষ ৬ মাসের বিক্রি') }}</h2><span class="text-xs text-slate-500">{{ __('ডেলিভারড অর্ডারের পণ্যমূল্য (চার্জ বাদে)') }}</span></div>
            <div class="flex items-end gap-3 h-48">
                @foreach ($months as $m)
                    <div class="flex-1 flex flex-col items-center justify-end h-full" title="{{ $m['label'] }}: {{ $tk($m['sales']) }}">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">{{ $m['sales'] > 0 ? '৳' . number_format($m['sales'] / 1000, 1) . 'k' : '' }}</div>
                        <div class="w-full max-w-14 rounded-t-lg bg-linear-to-t from-brand-600 to-violet-500" style="height: {{ $m['sales'] > 0 ? max(3, round($m['sales'] / $max * 85)) : 0 }}%"></div>
                        <div class="text-[11px] text-slate-500 mt-1">{{ $m['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <form method="GET" action="{{ route('admin.earnings.pdf') }}" class="card flex flex-wrap items-end gap-2">
            <div class="w-full card-title flex items-center gap-2"><x-icon name="download" class="w-5 h-5 text-rose-500" /> {{ __('PDF স্টেটমেন্ট ডাউনলোড') }} <span class="text-xs font-normal text-slate-500">({{ __('বিক্রি, প্রফিট, ক্রয়, উইথড্র সব') }})</span></div>
            <div><label class="label">{{ __('মাস') }}</label><input type="month" name="month" value="{{ now()->format('Y-m') }}" class="input"></div>
            <div class="text-xs text-slate-400 pb-3">{{ __('অথবা') }}</div>
            <div><label class="label">{{ __('শুরু') }}</label><input type="date" name="from" class="input"></div>
            <div><label class="label">{{ __('শেষ') }}</label><input type="date" name="to" class="input"></div>
            <button class="btn-primary"><x-icon name="download" class="w-4 h-4" /> {{ __('PDF ডাউনলোড') }}</button>
        </form>

        <div class="card">
            <div class="card-title mb-3">{{ __('মাসভিত্তিক প্রফিট (জমা হয়েছে)') }}</div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('মাস') }}</th><th class="text-right">{{ __('অর্ডার') }}</th><th class="text-right">{{ __('বিক্রি') }}</th><th class="text-right">{{ __('হার') }}</th><th class="text-right">{{ __('প্রফিট') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($commissions as $c)
                    <tr><td>{{ $c->period_start->translatedFormat('F Y') }}</td><td class="text-right">{{ $c->orders_count }}</td><td class="text-right">{{ $tk($c->sales_amount) }}</td>
                        <td class="text-right text-xs">{{ rtrim(rtrim((string) $c->rate, '0'), '.') }}%@if ((float) $c->bonus > 0) + {{ $tk($c->bonus) }}@endif</td>
                        <td class="text-right font-bold text-emerald-600">{{ $tk($c->amount) }}</td>
                        <td><a href="{{ route('admin.earnings.pdf', ['month' => $c->period_key]) }}" class="btn btn-sm"><x-icon name="download" class="w-3.5 h-3.5" /> PDF</a></td></tr>
                @empty <tr><td colspan="6" class="text-center py-6 text-slate-500">{{ __('এখনো কোনো মাসের প্রফিট জমা হয়নি। মাস শেষ হলে অটো জমা হবে।') }}</td></tr> @endforelse
                </tbody></table></div>
        </div>

        <div class="card">
            <div class="card-title mb-3">{{ __('উইথড্র হিস্টরি') }}</div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('নং / তারিখ') }}</th><th>{{ __('মাধ্যম') }}</th><th class="text-right">{{ __('টাকা') }}</th><th>{{ __('অবস্থা') }}</th><th>{{ __('অ্যাডমিনের নোট') }}</th></tr></thead>
                <tbody>
                @forelse ($withdrawals as $w)
                    <tr><td class="font-mono text-xs">{{ $w->withdrawal_no }}<div class="text-slate-500">{{ $w->created_at->format('d/m/Y h:i A') }}</div></td>
                        <td class="text-xs">{{ $w->methodLabel() }}<div class="text-slate-500">{{ $w->account_no }}</div></td>
                        <td class="text-right font-bold">{{ $tk($w->amount) }}</td>
                        <td><span class="badge {{ $st[$w->status][0] ?? '' }}">{{ $st[$w->status][1] ?? $w->status }}</span>@if ($w->trx_id)<div class="text-[11px] text-slate-500">TrxID: {{ $w->trx_id }}</div>@endif</td>
                        <td class="text-xs">{{ $w->admin_note ?? '—' }}</td></tr>
                @empty <tr><td colspan="5" class="text-center py-6 text-slate-500">{{ __('এখনো কোনো উইথড্র নেই') }}</td></tr> @endforelse
                </tbody></table></div>
            <div class="mt-3">{{ $withdrawals->links() }}</div>
        </div>
    </div>

    <div class="space-y-5 xl:sticky xl:top-24">
        <form method="POST" action="{{ route('admin.earnings.withdraw') }}" class="card space-y-3" x-data="{ method: {{ Js::from(old('method', 'bkash')) }} }">@csrf
            <div class="card-title flex items-center gap-2"><x-icon name="wallet" class="w-5 h-5 text-emerald-500" /> {{ __('উইথড্র অনুরোধ') }}</div>
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-3 text-sm">{{ __('উইথড্র করা যাবে') }}: <b class="text-emerald-700 dark:text-emerald-300">{{ $tk($summary['balance']) }}</b><div class="text-xs text-slate-500">{{ __('সর্বনিম্ন উইথড্র') }}: {{ $tk($minWithdraw) }}</div></div>
            <div><label class="label">{{ __('টাকা') }}</label><input type="number" name="amount" step="0.01" min="1" max="{{ $summary['balance'] }}" value="{{ old('amount') }}" class="input" required></div>
            <div><label class="label">{{ __('কোথায় নেবেন') }}</label><select name="method" x-model="method" class="input">@foreach (\App\Models\ManagerWithdrawal::METHODS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
            <div x-show="method !== 'cash'"><label class="label">{{ __('অ্যাকাউন্ট / মোবাইল নম্বর') }}</label><input name="account_no" value="{{ old('account_no', auth()->user()->phone) }}" class="input" maxlength="80"></div>
            <div x-show="method === 'bank'"><label class="label">{{ __('অ্যাকাউন্টের নাম, ব্যাংক ও শাখা') }}</label><input name="account_name" value="{{ old('account_name') }}" class="input" maxlength="120"></div>
            <div><label class="label">{{ __('নোট (ঐচ্ছিক)') }}</label><input name="note" value="{{ old('note') }}" class="input" maxlength="300"></div>
            <button class="btn-primary w-full" @disabled((float) $summary['balance'] < (float) $minWithdraw)>{{ __('অনুরোধ পাঠান') }}</button>
        </form>

        <div class="card">
            <div class="card-title mb-2">{{ __('প্রফিটের ধাপ (অ্যাডমিন নির্ধারিত)') }}</div>
            <table class="tbl">
                <thead><tr><th>{{ __('মাসে বিক্রি') }}</th><th class="text-right">{{ __('প্রফিট') }}</th></tr></thead>
                <tbody>
                @foreach ($tiers as $i => $t)
                    <tr class="{{ $now['tier'] === $i ? 'bg-brand-50 dark:bg-brand-500/10 font-semibold' : '' }}"><td>{{ $tk($t['min']) }}+ @if ($now['tier'] === $i)<span class="badge bg-brand-600 text-white ml-1">{{ __('আপনি এখানে') }}</span>@endif</td>
                        <td class="text-right">{{ rtrim(rtrim(number_format($t['rate'], 3), '0'), '.') }}%@if ($t['bonus'] > 0) + {{ $tk($t['bonus']) }}@endif</td></tr>
                @endforeach
                </tbody>
            </table>
            @if (auth()->user()->commission_rate !== null)<p class="text-xs text-violet-600 mt-2">{{ __('অ্যাডমিন আপনার জন্য আলাদা হার দিয়েছেন') }}: {{ rtrim(rtrim((string) auth()->user()->commission_rate, '0'), '.') }}%</p>@endif
            <p class="text-xs text-slate-500 mt-2">{{ __('যে ধাপে পৌঁছাবেন, পুরো মাসের বিক্রিতে সেই হার। শুধু ডেলিভারড অর্ডার গোনা হয় (চার্জ বাদে, ছাড় বাদ দিয়ে)।') }}</p>
        </div>
    </div>
</div>
@endsection
