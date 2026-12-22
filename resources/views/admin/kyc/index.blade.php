{{-- v6.0: NID যাচাই তালিকা (Admin\KycController@index) — ক্রেডিট/কিস্তি চালুর আগে দোকানদার ও সাধারণ কাস্টমারের NID --}}
@extends('layouts.admin')
@section('title', __('NID যাচাই (ক্রেডিট/কিস্তি)'))
@section('content')
<div class="flex flex-wrap gap-2">
    @foreach (['pending' => __('অপেক্ষমাণ'), 'approved' => __('অনুমোদিত'), 'rejected' => __('বাতিল')] as $k => $lbl)
        <a href="{{ route('admin.kyc.index', ['status' => $k] + request()->only('type', 'q')) }}" class="{{ $status === $k ? 'btn-primary' : 'btn' }}">{{ $lbl }} <span class="badge {{ $status === $k ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">{{ (int) ($counts[$k] ?? 0) }}</span></a>
    @endforeach
</div>
<form class="card grid grid-cols-1 sm:grid-cols-4 gap-2">
    <input type="hidden" name="status" value="{{ $status }}">
    <input name="q" value="{{ request('q') }}" class="input sm:col-span-2" placeholder="{{ __('নাম / মোবাইল') }}">
    <select name="type" class="input">
        <option value="">{{ __('দোকানদার + সাধারণ কাস্টমার') }}</option>
        <option value="shop" @selected(request('type') === 'shop')>{{ __('শুধু দোকানদার') }}</option>
        <option value="customer" @selected(request('type') === 'customer')>{{ __('শুধু সাধারণ কাস্টমার') }}</option>
    </select>
    <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>#</th><th>{{ __('নাম') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('এলাকা') }}</th><th>{{ __('আবেদনকৃত লিমিট') }}</th><th>{{ __('জমার সময়') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($items as $k)
            <tr>
                <td class="font-mono text-xs">{{ $k->id }}</td>
                <td class="font-medium">{{ $k->user?->name }}</td>
                <td>@if ($k->user?->isCustomer())<span class="badge bg-sky-100 text-sky-700">{{ __('সাধারণ কাস্টমার') }}</span>@else<span class="badge bg-amber-100 text-amber-700">{{ __('দোকানদার') }}</span>@endif</td>
                <td>{{ $k->user?->phone }}</td>
                <td class="text-xs">{{ $k->user?->profile?->upazila?->label }}<div class="text-slate-500">{{ $k->user?->profile?->district?->label }}</div></td>
                <td>@if ($k->requested_limit)<x-money :amount="$k->requested_limit" />@else — @endif</td>
                <td class="text-xs">{{ $k->created_at->format('d/m/Y h:i A') }}</td>
                <td><x-status :value="$k->status" />@if ($k->approved_limit)<div class="text-xs"><x-money :amount="$k->approved_limit" /></div>@endif</td>
                <td><a href="{{ route('admin.kyc.show', $k) }}" class="btn btn-sm">{{ $k->isPending() ? __('যাচাই করুন') : __('দেখুন') }}</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-slate-500 py-8">{{ __('কোনো আবেদন নেই') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-4">{{ $items->links() }}</div>
</div>
@endsection
