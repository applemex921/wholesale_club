{{-- v5.0 জেলার দোকানদার --}}
@extends('layouts.admin')
@section('title', __(':d জেলার দোকানদার', ['d' => $district->label]))
@section('content')
@include('admin.zone._nav')
<form class="card flex gap-2">@if (auth()->user()->isAdmin())<input type="hidden" name="district_id" value="{{ $district->id }}">@endif<input name="q" value="{{ request('q') }}" class="input w-64" placeholder="{{ __('নাম / মোবাইল') }}"><button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button></form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('দোকানদার') }}</th><th>{{ __('দোকান') }}</th><th>{{ __('থানা') }}</th><th>{{ __('শপ') }}</th><th>{{ __('অনুমোদন') }}</th><th>{{ __('ক্রেডিট') }}</th><th class="text-right">{{ __('মেইন ব্যালেন্স') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $u)
            <tr>
                <td>@if (auth()->user()->isAdmin())<a href="{{ route('admin.shopkeepers.show', $u) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ $u->name }}</a>@else<b>{{ $u->name }}</b>@endif<div class="text-xs text-slate-500">{{ $u->phone }}</div></td>
                <td>{{ $u->profile?->business_name }}</td><td class="text-sm">{{ $u->profile?->upazila?->label }}</td><td class="text-sm">{{ $u->profile?->shop?->name }}</td>
                <td><x-status :value="$u->profile?->verification_status ?? 'pending'" />@if ($u->profile?->credit_verified_at)<div class="text-[11px] text-emerald-600">{{ __('ফিল্ড যাচাই হয়েছে') }}</div>@endif</td>
                <td class="text-sm">@if ($u->creditAccount)<x-money :amount="$u->creditAccount->available()" /> / <x-money :amount="$u->creditAccount->credit_limit" />@else — @endif</td>
                <td class="text-right"><x-money :amount="$u->wallet_balance" /></td>
            </tr>
        @empty <tr><td colspan="7" class="text-center py-10 text-slate-500">{{ __('এই জেলায় কোনো দোকানদার নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
@endsection
