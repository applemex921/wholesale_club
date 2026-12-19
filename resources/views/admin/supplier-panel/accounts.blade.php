{{-- v5.0 সাপ্লায়ারের টাকা নেওয়ার অ্যাকাউন্ট: ব্যাংক / বিকাশ / নগদ / রকেট --}}
@extends('layouts.admin')
@section('title', __('ব্যাংক / বিকাশ / নগদ অ্যাকাউন্ট'))
@section('subtitle', __('অ্যাডমিন এই অ্যাকাউন্টে আপনার টাকা পাঠাবে'))
@section('content')
<div class="grid lg:grid-cols-[1fr_380px] gap-5 items-start">
    <div class="grid sm:grid-cols-2 gap-4">
        @forelse ($supplier->accounts as $a)
            <div class="card relative overflow-hidden">
                <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full {{ ['bank' => 'bg-sky-100', 'bkash' => 'bg-pink-100', 'nagad' => 'bg-orange-100', 'rocket' => 'bg-violet-100'][$a->type] ?? 'bg-slate-100' }} dark:opacity-20"></div>
                <div class="relative">
                    <div class="flex items-center gap-2"><x-i3d :name="$a->type === 'bank' ? 'bank' : 'mobile_phone'" class="w-9 h-9" /><b class="text-lg">{{ $a->typeLabel() }}</b>
                        @if ($a->is_default)<span class="badge bg-emerald-100 text-emerald-700">{{ __('ডিফল্ট') }}</span>@endif</div>
                    <div class="mt-2 font-mono text-lg">{{ $a->account_no }}</div>
                    <div class="text-sm text-slate-500">{{ $a->account_name }}@if ($a->bank_name) · {{ $a->bank_name }} {{ $a->branch }}@endif @if ($a->routing_no) · {{ __('রাউটিং') }} {{ $a->routing_no }}@endif</div>
                    <div class="flex gap-2 mt-3">
                        @unless ($a->is_default)<form method="POST" action="{{ route('admin.supplier.accounts.default', $a) }}">@csrf<button class="btn btn-sm">{{ __('ডিফল্ট করুন') }}</button></form>@endunless
                        <form method="POST" action="{{ route('admin.supplier.accounts.destroy', $a) }}">@csrf @method('DELETE')<button class="btn btn-sm text-rose-600" onclick="return confirm({{ Js::from(__('মুছে ফেলবেন?')) }})"><x-icon name="trash-2" class="w-3.5 h-3.5" /></button></form>
                    </div>
                </div>
            </div>
        @empty
            <div class="sm:col-span-2 card text-center py-12"><x-i3d name="bank" class="w-14 h-14 mx-auto" /><div class="mt-2 text-slate-500">{{ __('এখনো কোনো অ্যাকাউন্ট নেই') }}</div></div>
        @endforelse
    </div>
    <form method="POST" action="{{ route('admin.supplier.accounts.store') }}" class="card space-y-3" x-data="{ type: {{ Js::from(old('type', 'bkash')) }} }">@csrf
        <div class="card-title">{{ __('নতুন অ্যাকাউন্ট') }}</div>
        <div class="grid grid-cols-4 gap-1.5">
            @foreach (\App\Models\SupplierAccount::TYPES as $k => $v)
                <label class="rounded-xl border-2 py-2 text-center text-sm font-semibold cursor-pointer" :class="type === '{{ $k }}' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="type" value="{{ $k }}" x-model="type" class="hidden"> {{ __($v) }}</label>
            @endforeach
        </div>
        <div><label class="label">{{ __('অ্যাকাউন্টের নাম') }}</label><input name="account_name" value="{{ old('account_name', auth()->user()->name) }}" class="input" required maxlength="120"></div>
        <div><label class="label" x-text="type === 'bank' ? {{ Js::from(__('অ্যাকাউন্ট নম্বর')) }} : {{ Js::from(__('মোবাইল নম্বর (01XXXXXXXXX)')) }}"></label><input name="account_no" value="{{ old('account_no') }}" class="input" required maxlength="80">@error('account_no')<div class="err">{{ $message }}</div>@enderror</div>
        <template x-if="type === 'bank'"><div class="space-y-3">
            <div><label class="label">{{ __('ব্যাংকের নাম') }}</label><select name="bank_name" class="input">@foreach (\App\Support\BdBanks::BANKS as $b)<option value="{{ $b }}" @selected(old('bank_name') === $b)>{{ $b }}</option>@endforeach</select></div>
            <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('শাখা') }}</label><input name="branch" value="{{ old('branch') }}" class="input"></div><div><label class="label">{{ __('রাউটিং নং') }}</label><input name="routing_no" value="{{ old('routing_no') }}" class="input"></div></div>
        </div></template>
        <button class="btn-primary w-full"><x-icon name="plus" class="w-4 h-4" /> {{ __('যোগ করুন') }}</button>
    </form>
</div>
@endsection
