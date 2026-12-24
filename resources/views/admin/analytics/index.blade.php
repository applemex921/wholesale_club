{{--
| v6.1 ভিজিটর ও অর্ডার রিপোর্ট (কন্ট্রোলার: Admin/AnalyticsController)
|   উপরে সময় বাছাই → মূল সংখ্যা → কোন ঘণ্টায় ভিজিটর → প্রতিদিন → কোথা থেকে/ডিভাইস/পেজ → রিয়েল/ফেক অর্ডার → ১২ মাসের রিপোর্ট
| শপ ম্যানেজার: নিজের শপের কাস্টমারদের ভিজিট ও নিজের শপের অর্ডার।
--}}
@extends('layouts.admin')
@section('title', __('ভিজিটর ও অর্ডার রিপোর্ট'))
@section('subtitle', $shopScoped ? __('আপনার শপের কাস্টমারদের ভিজিট ও আপনার শপের অর্ডার') : __('ওয়েবসাইটে কতজন আসছে, কখন আসছে, কোথা থেকে আসছে — আর কতগুলো অর্ডার আসল, কতগুলো ফেক'))
@section('actions')<button type="button" class="btn" onclick="window.print()"><x-icon name="printer" class="w-4 h-4" /> {{ __('প্রিন্ট') }}</button>@endsection
@section('content')
@php
    $n = fn ($v) => number_format((int) $v);
    $maxH = max(1, max($byHour));
    $maxD = max(1, collect($byDay)->max('uv') ?: 1);
    $bars = function (array $rows) { $t = max(1, array_sum($rows)); return collect($rows)->map(fn ($c, $k) => ['k' => $k, 'c' => $c, 'p' => round($c / $t * 100)]); };
    $srcLabel = ['direct' => __('সরাসরি'), 'facebook' => 'Facebook', 'google' => 'Google', 'youtube' => 'YouTube', 'other' => __('অন্য সাইট'), 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'bing' => 'Bing'];
    $devLabel = ['mobile' => __('মোবাইল'), 'desktop' => __('কম্পিউটার'), 'tablet' => __('ট্যাবলেট')];
@endphp
<form class="card flex flex-wrap items-end gap-2 print:hidden" x-data="{ r: {{ Js::from($preset) }} }">
    <div class="flex flex-wrap gap-1.5">
        @foreach (['today' => 'আজ', 'yesterday' => 'গতকাল', '7' => '৭ দিন', '30' => '৩০ দিন', '90' => '৯০ দিন', 'month' => 'এই মাস', 'last_month' => 'গত মাস'] as $k => $l)
            <a href="{{ route('admin.analytics.index', ['range' => $k]) }}" class="btn btn-sm {{ $preset === (string) $k ? 'btn-primary' : '' }}">{{ __($l) }}</a>
        @endforeach
    </div>
    <input type="hidden" name="range" value="custom">
    <input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto">
    <input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto">
    <button class="btn">{{ __('দেখুন') }}</button>
</form>
<div class="text-sm text-slate-500">{{ $from->translatedFormat('j M Y') }} — {{ $to->translatedFormat('j M Y') }}</div>

<section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <x-stat :label="__('ভিজিটর (আলাদা মানুষ)')" i3d="busts_in_silhouette" color="blue">{{ $n($unique) }}<x-slot:hint>{{ __('ফিরে আসা') }} {{ $n($returning) }} · {{ __('লগইন করা') }} {{ $n($members) }}</x-slot:hint></x-stat>
    <x-stat :label="__('পেজ দেখা হয়েছে')" i3d="page_facing_up" color="violet">{{ $n($pageviews) }}<x-slot:hint>{{ __('জন প্রতি') }} {{ $unique ? round($pageviews / $unique, 1) : 0 }} · {{ __('অ্যাপ থেকে') }} {{ $n($appVisits) }}</x-slot:hint></x-stat>
    <x-stat :label="__('নতুন রেজিস্ট্রেশন')" i3d="person" color="emerald">{{ $n($registrations) }}<x-slot:hint>{{ __('ভিজিটর থেকে ক্রেতা হওয়ার হার') }} {{ $conversion }}%</x-slot:hint></x-stat>
    <x-stat :label="__('রিয়েল অর্ডারের বিক্রি')" i3d="money_bag" color="amber"><x-money :amount="$o['revenue']" :decimals="0" /><x-slot:hint>{{ $n($o['real']) }} {{ __('টি রিয়েল অর্ডার') }}</x-slot:hint></x-stat>
</section>

<section class="card">
    <div class="card-title">{{ __('অর্ডার: রিয়েল না ফেক') }}</div>
    <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-center">
        @php $tone = ['slate' => 'bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-200', 'emerald' => 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
            'teal' => 'bg-teal-50 dark:bg-teal-500/10 text-teal-700 dark:text-teal-300', 'amber' => 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300',
            'rose' => 'bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300', 'fuchsia' => 'bg-fuchsia-50 dark:bg-fuchsia-500/10 text-fuchsia-700 dark:text-fuchsia-300']; @endphp
        @foreach ([['মোট অর্ডার', $o['total'], 'slate'], ['রিয়েল (কনফার্ম থেকে ডেলিভারি)', $o['real'], 'emerald'], ['ডেলিভারি হয়েছে', $o['delivered'], 'teal'], ['অপেক্ষায় / পেমেন্ট বাকি', $o['pending'], 'amber'], ['বাতিল', $o['cancelled'], 'rose'], ['ফেক (চিহ্নিত)', $o['fake'], 'fuchsia']] as [$l, $c, $col])
            <div class="rounded-2xl p-3 {{ $tone[$col] }}"><div class="text-2xl font-extrabold">{{ $n($c) }}</div><div class="text-[11px] opacity-80">{{ __($l) }}</div></div>
        @endforeach
    </div>
    @php $tot = max(1, $o['total']); @endphp
    <div class="mt-4 flex h-3 rounded-full overflow-hidden bg-slate-100 dark:bg-white/5" role="img" aria-label="{{ __('অর্ডারের ভাগ') }}">
        <span class="bg-emerald-500" style="width: {{ $o['real'] / $tot * 100 }}%"></span><span class="bg-amber-400" style="width: {{ $o['pending'] / $tot * 100 }}%"></span>
        <span class="bg-rose-500" style="width: {{ $o['cancelled'] / $tot * 100 }}%"></span><span class="bg-fuchsia-500" style="width: {{ $o['fake'] / $tot * 100 }}%"></span>
    </div>
    <p class="mt-3 text-xs text-slate-500">{{ __('কোনো অর্ডার ফেক মনে হলে অর্ডারের পেজে "ফেক হিসেবে চিহ্নিত করুন" চাপুন — তখন এখানে আলাদা গোনা হবে, বিক্রিতে যোগ হবে না।') }}</p>
</section>

<section class="grid lg:grid-cols-2 gap-5">
    <div class="card">
        <div class="card-title">{{ __('কোন সময়ে ভিজিটর আসে (ঘণ্টা ধরে)') }}</div>
        <div class="mt-5 flex items-end gap-1 h-44" role="img" aria-label="{{ __('ঘণ্টা ধরে ভিজিটর') }}">
            @foreach ($byHour as $h => $c)
                <div class="flex-1 flex flex-col items-center justify-end h-full group">
                    <span class="text-[9px] text-slate-500 opacity-0 group-hover:opacity-100">{{ $c }}</span>
                    <span class="w-full rounded-t bg-linear-to-t from-brand-500 to-violet-400 min-h-[2px]" style="height: {{ max(1, $c / $maxH * 100) }}%" title="{{ sprintf('%02d:00', $h) }} — {{ $c }}"></span>
                    <span class="mt-1 text-[9px] text-slate-400">{{ $h % 3 === 0 ? $h : '' }}</span>
                </div>
            @endforeach
        </div>
        @php $peak = array_search(max($byHour), $byHour); @endphp
        <p class="mt-2 text-xs text-slate-500">{{ __('সবচেয়ে বেশি ভিজিটর আসে') }} <b>{{ sprintf('%02d:00–%02d:00', $peak, ($peak + 1) % 24) }}</b> {{ __('এর মধ্যে') }}</p>
    </div>
    <div class="card">
        <div class="card-title">{{ __('প্রতিদিন') }}</div>
        <div class="mt-5 flex items-end gap-[2px] h-44 overflow-hidden" role="img" aria-label="{{ __('প্রতিদিনের ভিজিটর') }}">
            @foreach ($byDay as $d => $r)
                <span class="flex-1 rounded-t bg-linear-to-t from-emerald-500 to-teal-300 min-h-[2px]" style="height: {{ max(1, $r['uv'] / $maxD * 100) }}%" title="{{ $d }}: {{ $r['uv'] }} {{ __('ভিজিটর') }}, {{ $r['pv'] }} {{ __('পেজ') }}, {{ $r['orders'] }} {{ __('অর্ডার') }}"></span>
            @endforeach
        </div>
        <div class="mt-1 flex justify-between text-[10px] text-slate-400"><span>{{ array_key_first($byDay) }}</span><span>{{ array_key_last($byDay) }}</span></div>
    </div>
</section>

<section class="grid md:grid-cols-2 xl:grid-cols-4 gap-5">
    @foreach ([[__('কোথা থেকে এসেছে'), $sources, $srcLabel], [__('ডিভাইস'), $devices, $devLabel], [__('ব্রাউজার'), $browsers, []], [__('অপারেটিং সিস্টেম'), $oses, []]] as [$t, $rows, $lbl])
        <div class="card">
            <div class="card-title">{{ $t }}</div>
            <div class="mt-3 space-y-2">
                @forelse ($bars($rows) as $r)
                    <div><div class="flex justify-between text-sm"><span>{{ $lbl[$r['k']] ?? $r['k'] }}</span><b>{{ $n($r['c']) }}</b></div><div class="bar h-1.5!"><span class="bg-brand-500" style="width: {{ $r['p'] }}%"></span></div></div>
                @empty<div class="text-sm text-slate-500">{{ __('এখনো কোনো ভিজিট নেই') }}</div>@endforelse
            </div>
        </div>
    @endforeach
</section>

<section class="grid lg:grid-cols-2 gap-5">
    <div class="card">
        <div class="card-title">{{ __('সবচেয়ে বেশি দেখা পেজ') }}</div>
        <table class="tbl mt-3"><tbody>@forelse ($pages as $p => $c)<tr><td class="font-mono text-xs">{{ $p }}</td><td class="text-right font-bold">{{ $n($c) }}</td></tr>@empty<tr><td class="text-slate-500">—</td></tr>@endforelse</tbody></table>
    </div>
    <div class="card">
        <div class="card-title">{{ __('কোন সাইট থেকে লিংকে এসেছে') }}</div>
        <table class="tbl mt-3"><tbody>@forelse ($referrers as $p => $c)<tr><td>{{ $p }}</td><td class="text-right font-bold">{{ $n($c) }}</td></tr>@empty<tr><td class="text-slate-500">—</td></tr>@endforelse</tbody></table>
    </div>
</section>

<section class="card">
    <div class="card-title">{{ __('প্রতি মাসের রিপোর্ট') }}</div>
    <div class="overflow-x-auto mt-3">
        <table class="tbl">
            <thead><tr><th>{{ __('মাস') }}</th><th class="text-right">{{ __('ভিজিটর') }}</th><th class="text-right">{{ __('পেজ দেখা') }}</th><th class="text-right">{{ __('রেজিস্ট্রেশন') }}</th><th class="text-right">{{ __('মোট অর্ডার') }}</th><th class="text-right">{{ __('রিয়েল') }}</th><th class="text-right">{{ __('বাতিল') }}</th><th class="text-right">{{ __('ফেক') }}</th><th class="text-right">{{ __('বিক্রি') }}</th></tr></thead>
            <tbody>
                @foreach ($monthly as $m)
                    <tr><td class="font-semibold">{{ $m['month']->translatedFormat('F Y') }}</td><td class="text-right">{{ $n($m['uv']) }}</td><td class="text-right">{{ $n($m['pv']) }}</td><td class="text-right">{{ $n($m['reg']) }}</td>
                        <td class="text-right">{{ $n($m['orders']) }}</td><td class="text-right text-emerald-600 font-bold">{{ $n($m['real']) }}</td><td class="text-right text-rose-600">{{ $n($m['cancelled']) }}</td><td class="text-right text-fuchsia-600">{{ $n($m['fake']) }}</td><td class="text-right font-bold"><x-money :amount="$m['revenue']" :decimals="0" /></td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="grid lg:grid-cols-2 gap-5">
    <div class="card">
        <div class="card-title">{{ __('ফেক হিসেবে চিহ্নিত অর্ডার') }}</div>
        <table class="tbl mt-3"><tbody>
            @forelse ($fakeOrders as $fo)
                <tr><td><a href="{{ route('admin.orders.show', $fo) }}" class="link-more">{{ $fo->order_no }}</a></td><td>{{ $fo->shopkeeper?->name }} <span class="text-xs text-slate-500">{{ $fo->shopkeeper?->phone }}</span></td><td class="text-xs text-slate-500">{{ $fo->fake_reason }}</td></tr>
            @empty<tr><td class="text-slate-500">{{ __('কোনো ফেক অর্ডার নেই') }}</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="card">
        <div class="card-title">{{ __('সন্দেহজনক ক্রেতা (৯০ দিনে ৩+ বাতিল অর্ডার)') }}</div>
        <table class="tbl mt-3"><tbody>
            @forelse ($suspects as $sp)
                <tr><td>{{ $sp->shopkeeper?->name }}</td><td class="text-xs">{{ $sp->shopkeeper?->phone }}</td><td class="text-right font-bold text-rose-600">{{ $sp->c }} {{ __('বাতিল') }}</td>
                    <td class="text-right">@if ($sp->shopkeeper)<a href="{{ route('admin.shopkeepers.show', $sp->shopkeeper_id) }}" class="link-more text-xs">{{ __('দেখুন') }}</a>@endif</td></tr>
            @empty<tr><td class="text-slate-500">{{ __('কেউ নেই') }}</td></tr>@endforelse
        </tbody></table>
    </div>
</section>
@endsection
