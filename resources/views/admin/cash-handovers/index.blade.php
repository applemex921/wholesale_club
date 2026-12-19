{{-- দিনশেষে ক্যাশ জমা: ম্যানেজার জমা দেন, সুপার অ্যাডমিন "বুঝে পেয়েছি" দেন --}}
@extends('layouts.admin')
@section('title', __('ক্যাশ জমা'))
@section('subtitle', __('শপে হাতে নেওয়া কিস্তির টাকা দিনশেষে অফিসে জমার হিসাব'))
@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp
<form method="POST" action="{{ route('admin.cash-handovers.store') }}" class="card grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
    @csrf
    <div class="lg:col-span-5 flex items-center gap-3"><x-i3d name="money_bag" class="w-9 h-9" /><div><h2 class="card-title">{{ __('আজকের ক্যাশ জমা দিন') }}</h2>
        @if ($expected !== null)<p class="card-sub">{{ __('সিস্টেম অনুযায়ী আজ হাতে নেওয়া ক্যাশ:') }} <b class="text-slate-800 dark:text-white"><x-money :amount="$expected" /></b></p>@endif</div></div>
    @if ($isAdmin)<div><label class="label">{{ __('শপ') }}</label><select name="shop_id" class="input" required>@foreach ($shops as $sh)<option value="{{ $sh->id }}">{{ $sh->name }}</option>@endforeach</select></div>@endif
    <div><label class="label">{{ __('তারিখ') }}</label><input type="date" name="handover_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="input" required></div>
    <div><label class="label">{{ __('জমা দেওয়া টাকা') }}</label><input type="number" step="0.01" name="submitted_amount" value="{{ $expected }}" class="input" required min="0"></div>
    <div class="lg:col-span-{{ $isAdmin ? 1 : 2 }}"><label class="label">{{ __('নোট') }}</label><input name="note" class="input" maxlength="255"></div>
    <button class="btn-primary">{{ __('জমা দিন') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('শপ') }}</th><th>{{ __('হওয়ার কথা') }}</th><th>{{ __('জমা') }}</th><th>{{ __('পার্থক্য') }}</th><th>{{ __('জমাদাতা') }}</th><th>{{ __('অবস্থা') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td>{{ $r->handover_date->format('d/m/Y') }}</td><td>{{ $r->shop?->name }}</td>
                <td><x-money :amount="$r->expected_amount" /></td><td><x-money :amount="$r->submitted_amount" /></td>
                <td class="{{ (float) $r->difference < 0 ? 'text-rose-600 font-bold' : ((float) $r->difference > 0 ? 'text-amber-600' : 'text-emerald-600') }}"><x-money :amount="$r->difference" /></td>
                <td>{{ $r->submitter?->name }}@if ($r->note)<div class="text-xs text-slate-500">{{ $r->note }}</div>@endif</td>
                <td><x-status :value="$r->status" />@if ($r->receiver)<div class="text-xs text-slate-500">{{ $r->receiver->name }}</div>@endif</td>
                <td>@if ($isAdmin && $r->status !== 'received')<form method="POST" action="{{ route('admin.cash-handovers.receive', $r) }}">@csrf<button class="btn-success btn-sm">{{ __('বুঝে পেয়েছি') }}</button></form>@endif</td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-slate-500 py-8">{{ __('কোনো জমা নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
@endsection
