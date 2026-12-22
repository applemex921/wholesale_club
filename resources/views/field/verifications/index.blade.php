{{-- ফিল্ড যাচাইয়ের তালিকা (স্ট্যাটাস ট্যাব, খোঁজা, সরাসরি অ্যাসাইন)। কন্ট্রোলার: Field/VerificationController@index --}}
@extends('layouts.admin')
@php $u = auth()->user(); $canAssign = $u->isAdmin() || $u->isFieldManager(); @endphp
@section('title', __('ক্রেডিট যাচাই (ফিল্ড)'))
@section('subtitle', __('দোকানদারের ক্রেডিটের আগে ফিল্ড অফিসারের যাচাই ও অনুমোদন'))
@section('content')
@php
    $tabs = ['open' => __('চলমান'), 'requested' => __('নতুন আবেদন'), 'assigned' => __('ফিল্ডে'), 'returned' => __('আবার ভিজিট'), 'submitted' => __('রিপোর্ট জমা'), 'reviewed' => __('অনুমোদনের অপেক্ষায়'), 'approved' => __('অনুমোদিত'), 'rejected' => __('বাতিল'), '' => __('সব')];
    $open = collect(\App\Models\FieldVerification::OPEN)->sum(fn ($s) => $counts[$s] ?? 0);
@endphp
<div class="card space-y-4">
    <div class="flex flex-wrap gap-1.5">
        @foreach ($tabs as $k => $label)
            @php $n = $k === 'open' ? $open : ($k === '' ? $counts->sum() : ($counts[$k] ?? 0)); @endphp
            <a href="{{ route('admin.field.verifications.index', array_filter(['status' => $k, 'q' => request('q')])) }}"
               class="px-3 py-1.5 rounded-full text-xs font-bold border {{ (string) request('status') === (string) $k ? 'bg-brand-600 text-white border-brand-600' : 'border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300' }}">{{ $label }} <span class="opacity-70">{{ $n }}</span></a>
        @endforeach
    </div>
    <form class="flex flex-wrap gap-2"><input type="hidden" name="status" value="{{ request('status') }}">
        <input name="q" value="{{ request('q') }}" class="input sm:w-72" placeholder="{{ __('রেফ নং, দোকান, নাম বা মোবাইল') }}">
        <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button></form>
    <div class="overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('রেফ') }}</th><th>{{ __('দোকান / দোকানদার') }}</th><th>{{ __('এলাকা') }}</th><th>{{ __('অফিসার') }}</th><th>{{ __('তারিখ') }}</th><th>{{ __('লিমিট') }}</th><th>{{ __('অবস্থা') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($list as $fv)
            @php $p = $fv->shopkeeper->profile; @endphp
            <tr>
                <td class="font-mono text-xs">{{ $fv->ref_no }}<div class="text-[10px] text-slate-500">{{ $fv->source === 'kyc' ? __('NID জমা (ক্রেডিট ব্যালেন্স)') : ($fv->source === 'shopkeeper' ? __('দোকানদারের আবেদন') : ($fv->source === 'field_manager' ? __('ফিল্ড ম্যানেজার') : __('অ্যাডমিন'))) }}</div></td>
                <td><div class="font-semibold">{{ $p?->business_name }}</div><div class="text-xs text-slate-500">{{ $fv->shopkeeper->name }} · {{ $fv->shopkeeper->phone }}</div></td>
                <td class="text-xs">{{ $p?->upazila?->label }}</td>
                <td class="text-xs">
                    @if ($fv->officer){{ $fv->officer->name }}
                    @elseif ($canAssign && $officers->isNotEmpty())
                        <form method="POST" action="{{ route('admin.field.verifications.assign', $fv) }}" class="flex gap-1">@csrf
                            <select name="officer_id" class="input py-1! text-xs! w-36" required><option value="">{{ __('অফিসার বাছুন') }}</option>@foreach ($officers as $o)<option value="{{ $o->id }}">{{ $o->name }} ({{ $o->open_count }})</option>@endforeach</select>
                            <button class="btn btn-sm">{{ __('দিন') }}</button></form>
                    @else <span class="text-slate-400">—</span> @endif
                </td>
                <td class="text-xs whitespace-nowrap">@if ($fv->due_date){{ __('ভিজিট') }}: <b class="{{ $fv->due_date->lt(today()) && in_array($fv->status, ['assigned', 'returned'], true) ? 'text-rose-600' : '' }}">{{ $fv->due_date->format('d/m') }}</b><br>@endif<span class="text-slate-500">{{ $fv->created_at->format('d/m/Y') }}</span></td>
                <td class="text-xs whitespace-nowrap">
                    @if ($fv->approved_limit)<b class="text-emerald-600"><x-money :amount="$fv->approved_limit" /></b>
                    @elseif ($fv->recommended_limit !== null)<span title="{{ __('সুপারিশ') }}"><x-money :amount="$fv->recommended_limit" /></span>
                    @elseif ($fv->requested_limit)<span class="text-slate-500">{{ __('চাওয়া') }} <x-money :amount="$fv->requested_limit" /></span>@else — @endif
                </td>
                <td><x-status :value="$fv->status" /></td>
                <td class="whitespace-nowrap">
                    @if ($u->isFieldOfficer() && in_array($fv->status, ['assigned', 'returned'], true))<a href="{{ route('admin.field.verifications.visit', $fv) }}" class="btn-primary btn-sm">{{ __('রিপোর্ট') }}</a>@endif
                    <a href="{{ route('admin.field.verifications.show', $fv) }}" class="btn btn-sm">{{ __('দেখুন') }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center py-10 text-slate-500"><x-i3d name="shield" class="w-14 h-14 mx-auto mb-2" />{{ __('কোনো যাচাই নেই') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $list->links() }}
</div>
@endsection
