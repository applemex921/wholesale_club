{{-- ফিল্ড টিমের ড্যাশবোর্ড (অফিসার / ফিল্ড ম্যানেজার / অ্যাডমিন)। কন্ট্রোলার: Field/DashboardController --}}
@extends('layouts.admin')
@php $u = auth()->user(); @endphp
@section('title', $u->isFieldOfficer() ? __('আমার ফিল্ড কাজ') : __('ফিল্ড যাচাই ড্যাশবোর্ড'))
@section('subtitle', $u->isFieldOfficer() ? __('দোকানে গিয়ে যাচাই করুন, ছবি ও GPS সহ রিপোর্ট দিন') : __('দোকানদারের ক্রেডিট যাচাই: অ্যাসাইন, রিভিউ ও অনুমোদন'))
@section('actions')
    <a href="{{ route('admin.field.verifications.index', ['status' => 'open']) }}" class="btn"><x-icon name="list-checks" class="w-4 h-4" /> {{ __('সব যাচাই') }}</a>
    @if (! $u->isFieldOfficer())<a href="{{ route('admin.field.team.index') }}" class="btn-primary"><x-icon name="users" class="w-4 h-4" /> {{ __('ফিল্ড টিম') }}</a>@endif
@endsection
@section('content')
@include('partials.top-slider', ['role' => \App\Models\Banner::audienceFor(auth()->user())]) {{-- সুপার অ্যাডমিনের দেওয়া এই প্যানেলের ব্যানার --}}
<section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    @if ($u->isFieldOfficer())
        <x-stat :label="__('আমার বাকি ভিজিট')" i3d="delivery_truck" color="blue">{{ $stats['todo'] }}<x-slot:hint>{{ __('অ্যাসাইন করা দোকান') }}</x-slot:hint></x-stat>
        <x-stat :label="__('সময় পেরিয়ে গেছে')" i3d="alarm_clock" color="red">{{ $stats['overdue'] }}<x-slot:hint>@if ($stats['overdue'])<span class="text-rose-600 font-semibold">{{ __('আজই ভিজিট করুন') }}</span>@else<span class="pill-ok">{{ __('সব সময়মতো') }}</span>@endif</x-slot:hint></x-stat>
        <x-stat :label="__('আজকের ভিজিট')" i3d="check_mark_button" color="green">{{ $stats['visits_today'] }}<x-slot:hint>{{ __('আজ জমা দেওয়া রিপোর্ট') }}</x-slot:hint></x-stat>
        <x-stat :label="__('এ মাসে অনুমোদিত')" i3d="trophy" color="violet">{{ $stats['approved_month'] }}<x-slot:hint>{{ __('আপনার যাচাই করা দোকান') }}</x-slot:hint></x-stat>
    @else
        <x-stat :label="__('নতুন আবেদন (অ্যাসাইন বাকি)')" i3d="envelope" color="amber" :href="route('admin.field.verifications.index', ['status' => 'requested'])">{{ $stats['requested'] }}</x-stat>
        <x-stat :label="__('ফিল্ডে চলছে')" i3d="delivery_truck" color="blue" :href="route('admin.field.verifications.index', ['status' => 'assigned'])">{{ $stats['todo'] }}</x-stat>
        <x-stat :label="$u->isAdmin() ? __('অনুমোদন বাকি') : __('রিভিউ বাকি')" i3d="shield" color="violet" :href="route('admin.field.verifications.index', ['status' => $u->isAdmin() ? 'reviewed' : 'submitted'])">{{ $u->isAdmin() ? $stats['approval'] : $stats['review'] }}</x-stat>
        <x-stat :label="__('এ মাসে ক্রেডিট অনুমোদন')" i3d="money_bag" color="green"><x-money :amount="$stats['credit_month']" /><x-slot:hint>{{ __(':count টি দোকান', ['count' => $stats['approved_month']]) }} · {{ __(':count জন অফিসার', ['count' => $officerCount]) }}</x-slot:hint></x-stat>
    @endif
</section>

<div class="grid xl:grid-cols-[1fr_380px] gap-5 items-start">
    <div class="card">
        <div class="flex items-center justify-between mb-3">
            <div class="card-title">{{ $u->isFieldOfficer() ? __('আমার ভিজিট তালিকা') : __('চলমান যাচাই') }}</div>
            <a href="{{ route('admin.field.verifications.index', ['status' => 'open']) }}" class="link-more text-xs!">{{ __('সব দেখুন') }} <x-icon name="arrow-right" class="w-3.5 h-3.5" /></a>
        </div>
        <div class="space-y-3">
            @forelse ($tasks as $t)
                @php $p = $t->shopkeeper->profile; $late = $t->due_date && $t->due_date->lt(today()) && in_array($t->status, ['assigned', 'returned'], true); @endphp
                <div class="rounded-2xl border {{ $late ? 'border-rose-200 dark:border-rose-500/30' : 'border-slate-200 dark:border-white/10' }} p-3.5 flex flex-wrap items-center gap-3">
                    <x-i3d name="convenience_store" class="w-11 h-11" />
                    <div class="flex-1 min-w-[200px]">
                        <div class="font-bold">{{ $p?->business_name ?? $t->shopkeeper->name }} <span class="text-xs font-normal text-slate-500">· {{ $t->ref_no }}</span></div>
                        <div class="text-xs text-slate-500">{{ $t->shopkeeper->name }} · {{ $t->shopkeeper->phone }} · {{ $p?->address }}, {{ $p?->upazila?->label }}</div>
                        <div class="text-xs mt-1 flex flex-wrap gap-2 items-center">
                            <x-status :value="$t->status" />
                            @if ($t->due_date)<span class="{{ $late ? 'text-rose-600 font-semibold' : 'text-slate-500' }}"><x-icon name="calendar" class="w-3.5 h-3.5 inline" /> {{ $t->due_date->format('d M') }}</span>@endif
                            @if ($t->officer && ! $u->isFieldOfficer())<span class="text-slate-500"><x-icon name="user" class="w-3.5 h-3.5 inline" /> {{ $t->officer->name }}</span>@endif
                            @if ($t->return_note)<span class="text-amber-700">↩ {{ $t->return_note }}</span>@endif
                        </div>
                    </div>
                    <div class="flex gap-2">
                        @if ($p?->shop_lat)<a href="https://www.google.com/maps/dir/?api=1&destination={{ $p->shop_lat }},{{ $p->shop_lng }}" target="_blank" rel="noopener" class="btn btn-sm"><x-icon name="map-pin" class="w-3.5 h-3.5" /> {{ __('ম্যাপ') }}</a>@endif
                        <a href="tel:{{ $t->shopkeeper->phone }}" class="btn btn-sm"><x-icon name="phone" class="w-3.5 h-3.5" /></a>
                        @if ($u->isFieldOfficer())
                            <a href="{{ route('admin.field.verifications.visit', $t) }}" class="btn-primary btn-sm"><x-icon name="clipboard-check" class="w-3.5 h-3.5" /> {{ __('ভিজিট রিপোর্ট') }}</a>
                        @else
                            <a href="{{ route('admin.field.verifications.show', $t) }}" class="btn-primary btn-sm">{{ __('খুলুন') }}</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-10 text-slate-500"><x-i3d name="party_popper" class="w-14 h-14 mx-auto mb-2" />{{ __('এখন কোনো বাকি কাজ নেই') }}</div>
            @endforelse
        </div>
    </div>

    <div class="space-y-5">
        @if ($u->isFieldOfficer())
            <div class="card">
                <div class="card-title mb-3">{{ __('সাম্প্রতিক ভিজিট') }}</div>
                @forelse ($recent as $v)
                    <a href="{{ route('admin.field.verifications.show', $v->verification) }}" class="flex items-center gap-3 py-2 border-b last:border-0 border-slate-100 dark:border-white/5">
                        <x-status :value="$v->result" :dot="false" />
                        <div class="flex-1 min-w-0 text-sm truncate">{{ $v->verification->shopkeeper->profile?->business_name }}</div>
                        <span class="text-xs text-slate-500">{{ $v->visited_at->diffForHumans() }}</span>
                    </a>
                @empty <div class="text-sm text-slate-500">{{ __('এখনো কোনো ভিজিট নেই') }}</div> @endforelse
            </div>
            <div class="card text-sm space-y-2">
                <div class="card-title">{{ __('ভিজিটের নিয়ম') }}</div>
                <ol class="list-decimal pl-5 space-y-1.5 text-slate-600 dark:text-slate-300">
                    <li>{{ __('দোকানে পৌঁছে “ভিজিট রিপোর্ট” খুলুন এবং লোকেশন নিন।') }}</li>
                    <li>{{ __('দোকান, মালিক ও মালামালের ছবি তুলুন।') }}</li>
                    <li>{{ __('NID মিলিয়ে দেখুন, ব্যবসার তথ্য লিখুন।') }}</li>
                    <li>{{ __('যতটুকু ঝুঁকি নেওয়া যায় সেই ক্রেডিট লিমিট সুপারিশ করুন।') }}</li>
                </ol>
            </div>
        @else
            <div class="card">
                <div class="flex items-center justify-between mb-3"><div class="card-title">{{ __('অফিসার পারফরম্যান্স (এ মাস)') }}</div><a href="{{ route('admin.field.performance') }}" class="link-more text-xs!">{{ __('রিপোর্ট') }}</a></div>
                @forelse ($team as $r)
                    <div class="flex items-center gap-3 py-2 border-b last:border-0 border-slate-100 dark:border-white/5">
                        <span class="w-9 h-9 rounded-full bg-brand-50 dark:bg-brand-500/15 text-brand-700 dark:text-brand-200 grid place-items-center font-bold">{{ mb_substr($r['officer']->name, 0, 1) }}</span>
                        <div class="flex-1 min-w-0"><div class="text-sm font-semibold truncate">{{ $r['officer']->name }}</div><div class="text-xs text-slate-500">{{ __('ভিজিট :v · বাকি :p', ['v' => $r['visits_period'], 'p' => $r['pending']]) }}</div></div>
                        <div class="text-right"><div class="text-sm font-bold">{{ $r['approval_rate'] !== null ? $r['approval_rate'] . '%' : '—' }}</div><div class="text-[11px] text-slate-500">{{ __('অনুমোদন হার') }}</div></div>
                    </div>
                @empty <div class="text-sm text-slate-500">{{ __('এখনো কোনো ফিল্ড অফিসার নেই') }}</div> @endforelse
            </div>
        @endif
    </div>
</div>
@endsection
