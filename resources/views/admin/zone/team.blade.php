{{-- v5.0 জেলার টিম: প্রতিটি থানার ফিল্ড অফিসার (ক্রেডিট যাচাই) ও ডেলিভারি ম্যান --}}
@extends('layouts.admin')
@section('title', __(':d জেলার টিম', ['d' => $district->label]))
@section('content')
@php $q = auth()->user()->isAdmin() ? ['district_id' => $district->id] : []; @endphp
@include('admin.zone._nav')
<div class="grid xl:grid-cols-[1fr_360px] gap-5 items-start">
    <div class="space-y-5 min-w-0">
        <div class="card">
            <div class="card-title mb-3">{{ __('ফিল্ড অফিসার (প্রতি থানায় একজন)') }}</div>
            <div class="grid md:grid-cols-2 gap-3">
            @forelse ($officers as $m)
                @include('admin.zone._member', ['m' => $m, 'q' => $q])
            @empty <div class="text-slate-500 text-sm">{{ __('এখনো কোনো ফিল্ড অফিসার নেই') }}</div> @endforelse
            </div>
            @php $missing = $upazilas->whereNotIn('id', $officers->pluck('upazila_id')); @endphp
            @if ($missing->isNotEmpty())<div class="text-xs text-rose-600 mt-3">{{ __('অফিসার নেই') }}: {{ $missing->pluck('label')->implode(', ') }}</div>@endif
        </div>
        <div class="card">
            <div class="card-title mb-3">{{ __('ডেলিভারি ম্যান') }}</div>
            <div class="grid md:grid-cols-2 gap-3">
            @forelse ($men as $m)
                @include('admin.zone._member', ['m' => $m, 'q' => $q])
            @empty <div class="text-slate-500 text-sm">{{ __('এখনো কোনো ডেলিভারি ম্যান নেই') }}</div> @endforelse
            </div>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.zone.team.store', $q) }}" class="card space-y-3 xl:sticky xl:top-24" x-data="{ role: {{ Js::from(old('role', 'field_officer')) }} }">@csrf
        <div class="card-title">{{ __('নতুন সদস্য') }}</div>
        @if ($errors->any())<div class="alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
        <div class="grid grid-cols-2 gap-2">
            <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="role === 'field_officer' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="role" value="field_officer" x-model="role" class="hidden"> {{ __('ফিল্ড অফিসার') }}</label>
            <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="role === 'delivery_man' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="role" value="delivery_man" x-model="role" class="hidden"> {{ __('ডেলিভারি ম্যান') }}</label>
        </div>
        <div><label class="label">{{ __('নাম') }}</label><input name="name" value="{{ old('name') }}" class="input" required maxlength="120"></div>
        <div><label class="label">{{ __('মোবাইল (লগইন)') }}</label><input name="phone" value="{{ old('phone') }}" class="input" required placeholder="01XXXXXXXXX" inputmode="numeric"></div>
        <div><label class="label">{{ __('পাসওয়ার্ড') }}</label><input type="password" name="password" class="input" required minlength="8" autocomplete="new-password"></div>
        <div><label class="label">{{ __('থানা / উপজেলা') }} <span x-show="role === 'field_officer'">*</span></label>
            <select name="upazila_id" class="input"><option value="">—</option>@foreach ($upazilas as $u)<option value="{{ $u->id }}" @selected(old('upazila_id') == $u->id)>{{ $u->label }}</option>@endforeach</select></div>
        <button class="btn-primary w-full">{{ __('তৈরি করুন') }}</button>
        <p class="text-xs text-slate-500">{{ __('ফিল্ড অফিসার ওই থানার দোকানদারের ক্রেডিট যাচাই অটো পাবে। সবাই /admin/login থেকে লগইন করবে।') }}</p>
    </form>
</div>
@endsection
