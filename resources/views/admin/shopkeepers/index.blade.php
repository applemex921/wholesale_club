{{-- দোকানদার তালিকা (ShopkeeperController@index)। ফিল্টার: স্ট্যাটাস, শপ, সার্চ --}}
@extends('layouts.admin')
@section('title', __('দোকানদার'))
@section('content')
<form class="card grid grid-cols-1 sm:grid-cols-5 gap-2">
    <input name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('নাম / মোবাইল / দোকানের নাম') }}">
    <select name="type" class="input">
        <option value="">{{ __('দোকানদার + সাধারণ কাস্টমার') }}</option>
        <option value="shop" @selected(request('type') === 'shop')>{{ __('শুধু দোকানদার') }}</option>
        <option value="customer" @selected(request('type') === 'customer')>{{ __('শুধু সাধারণ কাস্টমার') }}</option>
    </select>
    <select name="status" class="input">
        <option value="">{{ __('সব ভেরিফিকেশন') }}</option>
        @foreach (['pending', 'approved', 'rejected'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>
        @endforeach
    </select>
    @if (auth()->user()->isAdmin())
        <select name="shop_id" class="input">
            <option value="">{{ __('সব শপ') }}</option>
            @foreach ($shops as $s)<option value="{{ $s->id }}" @selected(request('shop_id') == $s->id)>{{ $s->name }}</option>@endforeach
        </select>
    @endif
    <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
</form>

<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('নাম / দোকান') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('এলাকা / শপ') }}</th><th>{{ __('ভেরিফিকেশন') }}</th><th>{{ __('ক্রেডিট (ব্যবহৃত/লিমিট)') }}</th><th>{{ __('ওয়ালেট') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($shopkeepers as $u)
            <tr>
                <td><div class="font-medium">{{ $u->name }} @if ($u->isCustomer())<span class="badge bg-sky-100 text-sky-700">{{ __('সাধারণ কাস্টমার') }}</span>@endif</div><div class="text-xs text-slate-500">{{ $u->isCustomer() ? '' : $u->profile->business_name }}</div>
                    @if ($u->profile->nid_verified_at)<div class="text-[11px] text-emerald-600"><x-icon name="badge-check" class="w-3 h-3 inline" /> {{ __('NID যাচাইকৃত') }}</div>@endif</td>
                <td>{{ $u->phone }}</td>
                <td><div>{{ $u->profile->upazila?->label }}</div><div class="text-xs text-slate-500">{{ $u->profile->shop?->name ?? __('— শপ নেই —') }}</div></td>
                <td>
                    <x-status :value="$u->profile->verification_status" />
                    @if ($u->profile->manager_recommended && $u->profile->verification_status === 'pending')<div class="text-xs text-blue-700">{{ __('ম্যানেজার সুপারিশ করেছে') }}</div>@endif
                    @if ($u->status === 'blocked')<x-status value="blocked" />@endif
                </td>
                <td>
                    @if ($u->creditAccount)
                        <x-money :amount="$u->creditAccount->credit_used" /> / <x-money :amount="$u->creditAccount->credit_limit" />
                        @if ($u->creditAccount->status === 'blocked') <x-status value="blocked" /> @endif
                    @else — @endif
                </td>
                <td><x-money :amount="$u->wallet_balance" /></td>
                <td><a href="{{ route('admin.shopkeepers.show', $u) }}" class="btn btn-sm">{{ __('বিস্তারিত') }}</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-slate-500">{{ __('কোনো দোকানদার নেই') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $shopkeepers->links() }}</div>
</div>
@endsection
