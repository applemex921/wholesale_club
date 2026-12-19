{{--
| সুপার অ্যাডমিন → ফিচার পারমিশন। প্রতিটা সুইচ = দোকানদার/শপ ম্যানেজারের একটা অপশন।
| কী-গুলোর তালিকা: app/Support/Features.php (DEFINITIONS)। কন্ট্রোলার: Admin/FeatureController
--}}
@extends('layouts.admin')
@section('title', __('ফিচার পারমিশন'))
@section('subtitle', __('দোকানদার ও শপ ম্যানেজার কোন কোন অপশন দেখবে তা এখান থেকে অন/অফ করুন। সুপার অ্যাডমিনের কিছু বন্ধ হয় না।'))
@section('content')
<form method="POST" action="{{ route('admin.features.update') }}" x-data class="space-y-5">
    @csrf @method('PUT')
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        @foreach ($groups as $group => $items)
            <div class="card" x-data="{ setAll(v) { $el.querySelectorAll('input[type=checkbox]').forEach(c => c.checked = v) } }">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <div class="flex items-center gap-3">
                        <span class="icon-tile {{ str_starts_with(array_key_first($items), 'sk.') ? 'tile-green' : 'tile-indigo' }}"><x-icon name="{{ str_starts_with(array_key_first($items), 'sk.') ? 'store' : 'user-cog' }}" /></span>
                        <div class="card-title">{{ __($group) }}</div>
                    </div>
                    <div class="flex gap-1">
                        <button type="button" class="btn btn-sm" @click="setAll(true)">{{ __('সব চালু') }}</button>
                        <button type="button" class="btn btn-sm" @click="setAll(false)">{{ __('সব বন্ধ') }}</button>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-white/[.06]">
                    @foreach ($items as $key => $label)
                        <label class="flex items-center justify-between gap-4 py-3 cursor-pointer">
                            <span>
                                <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __($label) }}</span>
                                <span class="block text-[11px] font-mono text-slate-400">{{ $key }}</span>
                            </span>
                            <span class="relative inline-flex shrink-0">
                                <input type="hidden" name="features[{{ $key }}]" value="0">
                                <input type="checkbox" name="features[{{ $key }}]" value="1" class="peer sr-only" @checked($state[$key])>
                                <span class="w-11 h-6 rounded-full bg-slate-200 dark:bg-white/15 peer-checked:bg-linear-to-r peer-checked:from-brand-600 peer-checked:to-violet-600 transition"></span>
                                <span class="absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    <div class="sticky bottom-4 z-10 flex justify-end">
        <button class="btn-primary px-6! shadow-xl"><x-icon name="save" class="w-4 h-4" /> {{ __('সেভ করুন') }}</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.sms-test') }}" class="card flex flex-wrap items-end gap-4">
    @csrf
    <span class="icon-tile tile-cyan"><x-icon name="message-square-text" /></span>
    <div class="flex-1 min-w-60">
        <div class="card-title">{{ __('টেস্ট SMS') }}</div>
        <div class="card-sub">{{ __('বর্তমান SMS প্রোভাইডার') }}: <b class="font-mono">{{ $smsDriver }}</b> · {{ __('OTP ফোনে যাচ্ছে কিনা এখান থেকে পরীক্ষা করুন') }}</div>
    </div>
    <input name="phone" class="input w-52" placeholder="01XXXXXXXXX" required>
    <button class="btn-primary"><x-icon name="send" class="w-4 h-4" /> {{ __('পাঠান') }}</button>
</form>
@endsection
