{{-- দোকানদার → সেটিংস: ভাষা, দেশ, থিম। কন্ট্রোলার: Shopkeeper/AccountController@settings / updateSettings --}}
@extends('layouts.shop')
@section('title', __('সেটিংস'))
@section('subtitle', __('ভাষা, দেশ আর দেখার ধরন'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-2 gap-5 max-w-5xl">
    <form method="POST" action="{{ route('settings.update') }}" class="card space-y-5">
        @csrf @method('PUT')
        <div class="flex items-center gap-3"><span class="icon-tile tile-indigo"><x-icon name="languages" /></span><div class="card-title">{{ __('ভাষা ও দেশ') }}</div></div>
        <div>
            <label class="label">{{ __('ভাষা') }}</label>
            <div class="grid grid-cols-3 gap-2">
                @foreach (['bn' => __('বাংলা'), 'en' => 'English', 'hi' => 'हिन्दी'] as $code => $label)
                    <label class="flex items-center justify-center rounded-xl border border-slate-200 dark:border-white/10 py-3 text-sm font-bold cursor-pointer has-checked:border-brand-500 has-checked:bg-brand-50 has-checked:text-brand-700 dark:has-checked:bg-brand-500/10 dark:has-checked:text-brand-200">
                        <input type="radio" name="locale" value="{{ $code }}" class="sr-only" @checked(app()->getLocale() === $code)> {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>
        <div>
            <label class="label">{{ __('দেশ') }}</label>
            <select name="country_id" class="input">
                @foreach ($countries as $c)<option value="{{ $c->id }}" @selected($countryId === $c->id)>{{ $c->flag }} {{ $c->name_local ?: $c->name }}</option>@endforeach
            </select>
        </div>
        <button class="btn-primary"><x-icon name="save" class="w-4 h-4" /> {{ __('সেভ করুন') }}</button>
    </form>

    <div class="card space-y-5" x-data="{ dark: document.documentElement.classList.contains('dark') }">
        <div class="flex items-center gap-3"><span class="icon-tile tile-violet"><x-icon name="moon" /></span><div class="card-title">{{ __('দেখার ধরন') }}</div></div>
        <div class="grid grid-cols-2 gap-3">
            <button type="button" @click="setTheme('light'); dark = false" :class="!dark && 'ring-2 ring-brand-500'" class="rounded-2xl border border-slate-200 dark:border-white/10 p-4 text-left">
                <div class="h-16 rounded-xl bg-slate-100 border border-slate-200 p-2 flex gap-1.5"><span class="w-4 rounded bg-navy-900"></span><span class="flex-1 rounded bg-white"></span></div>
                <div class="mt-3 font-semibold flex items-center gap-2"><x-icon name="sun" class="w-4 h-4" /> {{ __('লাইট মোড') }}</div>
            </button>
            <button type="button" @click="setTheme('dark'); dark = true" :class="dark && 'ring-2 ring-brand-500'" class="rounded-2xl border border-slate-200 dark:border-white/10 p-4 text-left">
                <div class="h-16 rounded-xl bg-slate-900 border border-slate-700 p-2 flex gap-1.5"><span class="w-4 rounded bg-navy-950"></span><span class="flex-1 rounded bg-slate-800"></span></div>
                <div class="mt-3 font-semibold flex items-center gap-2"><x-icon name="moon" class="w-4 h-4" /> {{ __('ডার্ক মোড') }}</div>
            </button>
        </div>
        <p class="text-xs text-slate-500">{{ __('এই ডিভাইসে মনে রাখা হবে।') }}</p>
    </div>
</div>
@endsection
