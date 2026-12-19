{{-- শপ ম্যানেজারের প্রফিট (অ্যাডমিন): ধাপ সেটিং, ম্যানেজারভিত্তিক হিসাব, মাসের প্রফিট জমা, উইথড্র অনুরোধ। কন্ট্রোলার: Admin/ManagerCommissionController --}}
@extends('layouts.admin')
@section('title', __('শপ ম্যানেজারের প্রফিট'))
@section('subtitle', __('কত টাকা বিক্রি করলে ম্যানেজার কত প্রফিট পাবে, উইথড্র অনুরোধ ও পরিশোধ'))
@section('content')
@php
    $owner = auth()->user()->isSuperAdmin();
    $tk = fn ($v) => '৳' . number_format((float) $v, 2);
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') . '%';
    $st = ['pending' => ['bg-amber-100 text-amber-700', __('অপেক্ষমাণ')], 'paid' => ['bg-emerald-100 text-emerald-700', __('পরিশোধিত')], 'rejected' => ['bg-rose-100 text-rose-700', __('বাতিল')]];
@endphp
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('অবস্থা')" i3d="chart_increasing" color="{{ $enabled ? 'green' : 'red' }}">{{ $enabled ? __('চালু') : __('বন্ধ') }}<x-slot:hint>{{ __(':n টি ধাপ', ['n' => count($tiers)]) }}</x-slot:hint></x-stat>
    <x-stat :label="__('মোট দেওয়া প্রফিট')" i3d="trophy" color="violet">{{ $tk($totals['earned']) }}</x-stat>
    <x-stat :label="__('উইথড্র পরিশোধিত')" i3d="money_with_wings" color="blue">{{ $tk($totals['paid']) }}</x-stat>
    <x-stat :label="__('উইথড্র অপেক্ষমাণ')" i3d="hourglass_not_done" color="amber">{{ $tk($totals['pending']) }}<x-slot:hint>{{ __(':n টি অনুরোধ', ['n' => $totals['pending_count']]) }}</x-slot:hint></x-stat>
</div>

<div class="grid xl:grid-cols-[420px_1fr] gap-5 items-start">
    <div class="space-y-5">
        <form method="POST" action="{{ $owner ? route('admin.manager-commissions.settings') : '#' }}" class="card space-y-3"
              x-data="{ tiers: {{ Js::from($tiers) }} }">@csrf @method('PUT')
            <div class="card-title">{{ __('প্রফিটের ধাপ') }} @unless ($owner)<span class="text-xs font-normal text-slate-500">({{ __('শুধু সুপার অ্যাডমিন বদলাতে পারেন') }})</span>@endunless</div>
            <fieldset @disabled(! $owner) class="space-y-3">
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="mgr_comm_enabled" value="1" class="check" @checked($enabled)> {{ __('ম্যানেজারের প্রফিট চালু') }}</label>
            <div class="grid grid-cols-[1fr_80px_90px_32px] gap-2 text-xs font-semibold text-slate-500"><span>{{ __('মাসে কমপক্ষে বিক্রি (৳)') }}</span><span>{{ __('প্রফিট %') }}</span><span>{{ __('বোনাস ৳') }}</span><span></span></div>
            <template x-for="(t, i) in tiers" :key="i">
                <div class="grid grid-cols-[1fr_80px_90px_32px] gap-2">
                    <input type="number" step="0.01" min="0" :name="'tiers[' + i + '][min]'" x-model="t.min" class="input" required>
                    <input type="number" step="0.001" min="0" max="100" :name="'tiers[' + i + '][rate]'" x-model="t.rate" class="input" required>
                    <input type="number" step="0.01" min="0" :name="'tiers[' + i + '][bonus]'" x-model="t.bonus" class="input">
                    <button type="button" class="btn btn-sm text-rose-600" @click="tiers.splice(i, 1)" x-show="tiers.length > 1">✕</button>
                </div>
            </template>
            <button type="button" class="btn btn-sm" @click="tiers.push({ min: '', rate: '', bonus: 0 })">{{ __('+ ধাপ যোগ') }}</button>
            <div><label class="label">{{ __('সর্বনিম্ন উইথড্র (৳)') }}</label><input type="number" step="0.01" min="0" name="mgr_comm_min_withdraw" value="{{ $minWithdraw }}" class="input"></div>
            @if ($owner)<button class="btn-primary w-full">{{ __('সেভ') }}</button>@endif
            </fieldset>
            <p class="text-xs text-slate-500">{{ __('উদাহরণ: ০+ = ১%, ১,০০,০০০+ = ১.৫%, ৫,০০,০০০+ = ২% + ১,০০০ বোনাস। যে ধাপে পৌঁছায়, পুরো মাসের বিক্রিতে সেই হার। শুধু ডেলিভারড অর্ডারের পণ্যমূল্য (ছাড় বাদে, চার্জ ছাড়া) গোনা হয়। প্রতি মাসের ১ তারিখ রাতে আগের মাসের প্রফিট অটো জমা হয়।') }}</p>
        </form>

        @if ($owner)
        <form method="POST" action="{{ route('admin.manager-commissions.run') }}" class="card space-y-2" onsubmit="return confirm({{ Js::from(__('এই মাসের প্রফিট ম্যানেজারদের ব্যালেন্সে জমা হবে। নিশ্চিত?')) }})">@csrf
            <div class="card-title">{{ __('মাসের প্রফিট জমা করুন') }}</div>
            <div class="card-sub">{{ __('গত মাস') }} ({{ $lastKey }}): {{ $lastDone ? __(':n জনের জমা হয়েছে', ['n' => $lastDone]) : __('এখনো জমা হয়নি') }}</div>
            <div class="flex gap-2"><input type="month" name="month" value="{{ $lastKey }}" max="{{ $lastKey }}" class="input"><button class="btn-primary">{{ __('জমা করুন') }}</button></div>
            <p class="text-xs text-slate-500">{{ __('একই মাস দুবার জমা হয় না।') }}</p>
        </form>
        @endif
    </div>

    <div class="space-y-5 min-w-0">
        <div class="card">
            <div class="card-title mb-3">{{ __('ম্যানেজারভিত্তিক হিসাব (এ মাসে এখন পর্যন্ত)') }}</div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('ম্যানেজার / শপ') }}</th><th class="text-right">{{ __('বিক্রি') }}</th><th class="text-right">{{ __('আনুমানিক প্রফিট') }}</th><th class="text-right">{{ __('ব্যালেন্স') }}</th><th>{{ __('আলাদা হার %') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($managers as $r)
                    @php $m = $r['user']; @endphp
                    <tr><td>{{ $m->name }}<div class="text-xs text-slate-500">{{ $m->phone }} · {{ $m->managedShop?->name ?? __('শপ নেই') }}</div></td>
                        <td class="text-right">{{ $tk($r['now']['sales']) }}<div class="text-[11px] text-slate-500">{{ __(':n অর্ডার', ['n' => $r['now']['orders']]) }}</div></td>
                        <td class="text-right font-semibold text-violet-600">{{ $tk($r['now']['amount']) }}<div class="text-[11px] text-slate-500">{{ $pct($r['now']['rate']) }}</div></td>
                        <td class="text-right font-bold text-emerald-600">{{ $tk($r['summary']['balance']) }}</td>
                        <td>@if ($owner)<form method="POST" action="{{ route('admin.manager-commissions.rate', $m) }}" class="flex gap-1">@csrf<input type="number" step="0.001" min="0" max="100" name="commission_rate" value="{{ $m->commission_rate !== null ? rtrim(rtrim((string) $m->commission_rate, '0'), '.') : '' }}" placeholder="—" class="input w-20"><button class="btn btn-sm">✓</button></form>
                            @else{{ $m->commission_rate !== null ? $pct($m->commission_rate) : __('ধাপ অনুযায়ী') }}@endif</td>
                        <td><a href="{{ route('admin.earnings.pdf', ['user_id' => $m->id, 'month' => now()->format('Y-m')]) }}" class="btn btn-sm"><x-icon name="download" class="w-3.5 h-3.5" /> PDF</a></td></tr>
                @empty <tr><td colspan="6" class="text-center py-6 text-slate-500">{{ __('কোনো শপ ম্যানেজার নেই') }}</td></tr> @endforelse
                </tbody></table></div>
        </div>

        <div class="card" id="withdrawals">
            <div class="flex flex-wrap items-center gap-3 mb-3"><div class="card-title flex-1">{{ __('উইথড্র অনুরোধ') }}</div>
                <form class="flex gap-2" action="#withdrawals"><select name="wstatus" class="input w-40" onchange="this.form.submit()"><option value="">{{ __('সব') }}</option>@foreach ($st as $k => $v)<option value="{{ $k }}" @selected(request('wstatus') === $k)>{{ $v[1] }}</option>@endforeach</select></form></div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('নং / ম্যানেজার') }}</th><th>{{ __('কোথায়') }}</th><th class="text-right">{{ __('টাকা') }}</th><th>{{ __('অবস্থা') }}</th><th class="w-72">{{ __('কাজ') }}</th></tr></thead>
                <tbody>
                @forelse ($withdrawals as $w)
                    <tr><td class="text-xs"><span class="font-mono">{{ $w->withdrawal_no }}</span><div>{{ $w->user?->name }} · {{ $w->user?->phone }}</div><div class="text-slate-500">{{ $w->created_at->format('d/m/Y h:i A') }}</div></td>
                        <td class="text-xs">{{ $w->methodLabel() }}<div class="font-mono">{{ $w->account_no }}</div>@if ($w->account_name)<div class="text-slate-500">{{ $w->account_name }}</div>@endif @if ($w->note)<div class="text-slate-500">{{ $w->note }}</div>@endif</td>
                        <td class="text-right font-bold">{{ $tk($w->amount) }}</td>
                        <td><span class="badge {{ $st[$w->status][0] ?? '' }}">{{ $st[$w->status][1] ?? $w->status }}</span>@if ($w->processor)<div class="text-[11px] text-slate-500">{{ $w->processor->name }} · {{ $w->processed_at?->format('d/m/Y') }}</div>@endif</td>
                        <td>@if ($w->status === 'pending' && $owner)
                                <form method="POST" action="{{ route('admin.manager-withdrawals.pay', $w) }}" class="flex gap-1 mb-1">@csrf<input name="trx_id" class="input" placeholder="TrxID"><button class="btn-primary btn-sm" onclick="return confirm({{ Js::from(__('টাকা পাঠিয়েছেন? পরিশোধিত করা হবে।')) }})">{{ __('পরিশোধিত') }}</button></form>
                                <form method="POST" action="{{ route('admin.manager-withdrawals.reject', $w) }}" class="flex gap-1">@csrf<input name="admin_note" class="input" placeholder="{{ __('বাতিলের কারণ') }}" required><button class="btn btn-sm text-rose-600">{{ __('বাতিল') }}</button></form>
                            @else<span class="text-xs">{{ $w->trx_id ? 'TrxID: ' . $w->trx_id : '' }} {{ $w->admin_note }}</span>@endif</td></tr>
                @empty <tr><td colspan="5" class="text-center py-6 text-slate-500">{{ __('কোনো উইথড্র অনুরোধ নেই') }}</td></tr> @endforelse
                </tbody></table></div>
            <div class="mt-3">{{ $withdrawals->fragment('withdrawals')->links() }}</div>
        </div>

        <div class="card">
            <div class="card-title mb-3">{{ __('জমা হওয়া প্রফিটের হিস্টরি') }}</div>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>{{ __('মাস') }}</th><th>{{ __('ম্যানেজার / শপ') }}</th><th class="text-right">{{ __('বিক্রি') }}</th><th class="text-right">{{ __('হার') }}</th><th class="text-right">{{ __('প্রফিট') }}</th><th>{{ __('কে') }}</th></tr></thead>
                <tbody>
                @forelse ($commissions as $c)
                    <tr><td class="font-mono text-xs">{{ $c->period_key }}</td><td>{{ $c->user?->name }}<div class="text-xs text-slate-500">{{ $c->shop?->name }}</div></td><td class="text-right">{{ $tk($c->sales_amount) }}</td>
                        <td class="text-right text-xs">{{ $pct($c->rate) }}@if ((float) $c->bonus > 0) + {{ $tk($c->bonus) }}@endif</td><td class="text-right font-bold text-emerald-600">{{ $tk($c->amount) }}</td>
                        <td class="text-xs">{{ $c->created_by ? __('অ্যাডমিন') : __('অটো') }}<div class="text-slate-500">{{ $c->created_at->format('d/m/Y') }}</div></td></tr>
                @empty <tr><td colspan="6" class="text-center py-6 text-slate-500">{{ __('এখনো কোনো প্রফিট জমা হয়নি') }}</td></tr> @endforelse
                </tbody></table></div>
            <div class="mt-3">{{ $commissions->links() }}</div>
        </div>
    </div>
</div>
@endsection
