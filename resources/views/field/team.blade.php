{{-- ফিল্ড টিম: ফিল্ড ম্যানেজার ও অফিসার তৈরি/এডিট। কন্ট্রোলার: Field/TeamController --}}
@extends('layouts.admin')
@php $u = auth()->user(); @endphp
@section('title', __('ফিল্ড টিম'))
@section('subtitle', $u->isAdmin() ? __('ফিল্ড ম্যানেজার তৈরি করুন, অফিসারদের ম্যানেজারের অধীনে দিন') : __('আপনার টিমের ফিল্ড অফিসার'))
@section('actions')<a href="{{ route('admin.field.performance') }}" class="btn"><x-icon name="chart-column" class="w-4 h-4" /> {{ __('পারফরম্যান্স') }}</a>@endsection
@section('content')
<div class="grid xl:grid-cols-[1fr_380px] gap-5 items-start">
<div class="space-y-5">
    @if ($u->isAdmin())
    <div class="card">
        <div class="card-title mb-3 flex items-center gap-2"><x-i3d name="office_worker" class="w-8 h-8" /> {{ __('ফিল্ড ম্যানেজার') }}</div>
        <div class="grid md:grid-cols-2 gap-3">
            @forelse ($managers as $m)
                @include('field.partials.member', ['m' => $m, 'sub' => __(':n জন অফিসার', ['n' => $m->officers_count])])
            @empty <div class="text-sm text-slate-500">{{ __('এখনো কোনো ফিল্ড ম্যানেজার নেই') }}</div> @endforelse
        </div>
    </div>
    @endif
    <div class="card">
        <div class="card-title mb-3 flex items-center gap-2"><x-i3d name="man_technologist" class="w-8 h-8" /> {{ __('ফিল্ড অফিসার') }}</div>
        <div class="grid md:grid-cols-2 gap-3">
            @forelse ($officers as $o)
                @include('field.partials.member', ['m' => $o, 'sub' => ($o->supervisor ? __('ম্যানেজার: :name', ['name' => $o->supervisor->name]) . ' · ' : '') . __(':n টি ভিজিট বাকি', ['n' => $o->open_count])])
            @empty <div class="text-sm text-slate-500">{{ __('এখনো কোনো ফিল্ড অফিসার নেই') }}</div> @endforelse
        </div>
    </div>
</div>

<form method="POST" action="{{ route('admin.field.team.store') }}" class="card space-y-3 xl:sticky xl:top-24" x-data="{ role: {{ Js::from(old('role', 'field_officer')) }} }">@csrf
    <div class="card-title">{{ __('নতুন সদস্য') }}</div>
    @if ($errors->any())<div class="alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
    @if ($u->isAdmin())
        <div class="grid grid-cols-2 gap-2">
            <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="role === 'field_manager' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="role" value="field_manager" x-model="role" class="hidden"> {{ __('ফিল্ড ম্যানেজার') }}</label>
            <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="role === 'field_officer' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="role" value="field_officer" x-model="role" class="hidden"> {{ __('ফিল্ড অফিসার') }}</label>
        </div>
    @endif
    <div><label class="label">{{ __('নাম') }}</label><input name="name" value="{{ old('name') }}" class="input" required maxlength="120"></div>
    <div><label class="label">{{ __('মোবাইল (লগইন)') }}</label><input name="phone" value="{{ old('phone') }}" class="input" required placeholder="01XXXXXXXXX" inputmode="numeric"></div>
    <div><label class="label">{{ __('পাসওয়ার্ড') }}</label><input type="password" name="password" class="input" required minlength="8" autocomplete="new-password"></div>
    <div><label class="label">{{ __('এলাকা') }}</label><input name="field_area" value="{{ old('field_area') }}" class="input" maxlength="150" placeholder="{{ __('যেমন: মিরপুর, ঢাকা') }}"></div>
    @include('partials.district-thana', ['district' => null, 'upazila' => null])
    <p class="text-xs text-slate-500">{{ __('থানা দিলে ওই থানার দোকানদারের ক্রেডিট যাচাই এই অফিসারের কাছে অটো যাবে (প্রতি থানায় একজন অফিসার)।') }}</p>
    @if ($u->isAdmin())
        <div x-show="role === 'field_officer'"><label class="label">{{ __('কোন ফিল্ড ম্যানেজারের অধীনে') }}</label>
            <select name="supervisor_id" class="input"><option value="">—</option>@foreach ($managers as $m)<option value="{{ $m->id }}" @selected(old('supervisor_id') == $m->id)>{{ $m->name }}</option>@endforeach</select></div>
    @endif
    <button class="btn-primary w-full">{{ __('তৈরি করুন') }}</button>
    <p class="text-xs text-slate-500">{{ __('তারা /admin/login থেকে মোবাইল ও পাসওয়ার্ড দিয়ে লগইন করবে।') }}</p>
</form>
</div>
@endsection
