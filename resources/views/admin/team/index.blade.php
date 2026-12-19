{{-- v5.0 অ্যাডমিন: জোনাল ম্যানেজার (প্রতি জেলায়) ও ডেলিভারি ম্যান। কন্ট্রোলার: Admin/TeamController --}}
@extends('layouts.admin')
@section('title', __('জোনাল ও ডেলিভারি টিম'))
@section('subtitle', __('প্রতিটি জেলার প্যানেল চালাবেন একজন জোনাল ম্যানেজার; থানার ফিল্ড অফিসার ফিল্ড টিম পেজে'))
@section('content')
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    <x-stat :label="__('জোনাল ম্যানেজার আছে এমন জেলা')" i3d="globe_with_meridians" color="violet">{{ $covered }} / 64</x-stat>
    <x-stat :label="__('জোনাল ম্যানেজার')" i3d="office_worker" color="blue" :href="route('admin.team.index', ['role' => 'zonal_manager'])">{{ \App\Models\User::where('role', 'zonal_manager')->count() }}</x-stat>
    <x-stat :label="__('ডেলিভারি ম্যান')" i3d="delivery_truck" color="green" :href="route('admin.team.index', ['role' => 'delivery_man'])">{{ \App\Models\User::where('role', 'delivery_man')->count() }}</x-stat>
    <x-stat :label="__('জেলার প্যানেল')" i3d="convenience_store" color="amber" :href="route('admin.zone.dashboard')">{{ __('দেখুন') }}</x-stat>
</div>
<div class="flex flex-wrap gap-2">
    <a href="{{ route('admin.team.index', ['role' => 'zonal_manager']) }}" class="btn {{ $role === 'zonal_manager' ? 'btn-primary' : '' }}">{{ __('জোনাল ম্যানেজার') }}</a>
    <a href="{{ route('admin.team.index', ['role' => 'delivery_man']) }}" class="btn {{ $role === 'delivery_man' ? 'btn-primary' : '' }}">{{ __('ডেলিভারি ম্যান') }}</a>
    @if (Route::has('admin.field.team.index'))<a href="{{ route('admin.field.team.index') }}" class="btn">{{ __('ফিল্ড অফিসার') }}</a>@endif
</div>
<div class="grid xl:grid-cols-[1fr_380px] gap-5 items-start">
    <div class="card overflow-x-auto min-w-0">
        <form class="flex flex-wrap gap-2 mb-3">
            <input type="hidden" name="role" value="{{ $role }}">
            <select name="district_id" class="input w-48"><option value="">{{ __('সব জেলা') }}</option>@foreach (\App\Models\District::orderBy('name')->get() as $d)<option value="{{ $d->id }}" @selected(request('district_id') == $d->id)>{{ $d->label }}</option>@endforeach</select>
            <button class="btn">{{ __('ফিল্টার') }}</button>
        </form>
        <table class="tbl">
            <thead><tr><th>{{ __('নাম') }}</th><th>{{ __('এলাকা') }}</th>@if ($role === 'delivery_man')<th>{{ __('চলমান ডেলিভারি') }}</th>@endif<th>{{ __('স্ট্যাটাস') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $m)
                <tr x-data="{ edit: false }">
                    <td><div class="font-semibold">{{ $m->name }}</div><div class="text-xs text-slate-500">{{ $m->phone }}</div></td>
                    <td class="text-sm">{{ $m->district?->label ?? '—' }}@if ($m->upazila)<div class="text-xs text-slate-500">{{ $m->upazila->label }}</div>@endif</td>
                    @if ($role === 'delivery_man')<td>{{ $m->active_count ?? 0 }}</td>@endif
                    <td><x-status :value="$m->status === 'active' ? 'active' : 'blocked'" /></td>
                    <td class="whitespace-nowrap">
                        @if ($role === 'zonal_manager' && $m->district_id)<a href="{{ route('admin.zone.dashboard', ['district_id' => $m->district_id]) }}" class="btn btn-sm">{{ __('প্যানেল') }}</a>@endif
                        <button type="button" class="btn btn-sm" @click="edit = !edit">{{ __('এডিট') }}</button>
                        <template x-teleport="body"><div x-show="edit" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4" @click.self="edit = false">
                            <form method="POST" action="{{ route('admin.team.update', $m) }}" class="card w-full max-w-lg space-y-3">@csrf @method('PUT')
                                <div class="card-title">{{ $m->name }} — {{ $m->roleLabel() }}</div>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <div><label class="label">{{ __('নাম') }}</label><input name="name" value="{{ $m->name }}" class="input" required></div>
                                    <div><label class="label">{{ __('মোবাইল') }}</label><input name="phone" value="{{ $m->phone }}" class="input" required></div>
                                </div>
                                @include('partials.district-thana', ['district' => $m->district_id, 'upazila' => $m->upazila_id, 'required' => false])
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <div><label class="label">{{ __('নতুন পাসওয়ার্ড (ঐচ্ছিক)') }}</label><input type="password" name="password" class="input" autocomplete="new-password"></div>
                                    <div><label class="label">{{ __('স্ট্যাটাস') }}</label><select name="status" class="input"><option value="active" @selected($m->status === 'active')>{{ __('সক্রিয়') }}</option><option value="blocked" @selected($m->status !== 'active')>{{ __('বন্ধ') }}</option></select></div>
                                </div>
                                <div class="flex gap-2 justify-end"><button type="button" class="btn" @click="edit = false">{{ __('বাতিল') }}</button><button class="btn-primary">{{ __('সেভ') }}</button></div>
                            </form>
                        </div></template>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center py-10"><x-i3d name="office_worker" class="w-14 h-14 mx-auto" /><div class="mt-2 text-slate-500">{{ __('এখনো কেউ নেই') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $rows->links() }}</div>
    </div>
    <form method="POST" action="{{ route('admin.team.store') }}" class="card space-y-3 xl:sticky xl:top-24" x-data="{ role: {{ Js::from(old('role', $role)) }} }">@csrf
        <div class="card-title">{{ __('নতুন সদস্য') }}</div>
        @if ($errors->any())<div class="alert alert-error"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
        <div class="grid grid-cols-2 gap-2">
            <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="role === 'zonal_manager' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="role" value="zonal_manager" x-model="role" class="hidden"> {{ __('জোনাল ম্যানেজার') }}</label>
            <label class="rounded-xl border-2 p-2.5 text-sm font-semibold text-center cursor-pointer" :class="role === 'delivery_man' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="role" value="delivery_man" x-model="role" class="hidden"> {{ __('ডেলিভারি ম্যান') }}</label>
        </div>
        <div><label class="label">{{ __('নাম') }}</label><input name="name" value="{{ old('name') }}" class="input" required maxlength="120"></div>
        <div><label class="label">{{ __('মোবাইল (লগইন)') }}</label><input name="phone" value="{{ old('phone') }}" class="input" required placeholder="01XXXXXXXXX" inputmode="numeric"></div>
        <div><label class="label">{{ __('পাসওয়ার্ড') }}</label><input type="password" name="password" class="input" required minlength="8" autocomplete="new-password"></div>
        @include('partials.district-thana', ['required' => false])
        <p class="text-xs text-slate-500" x-show="role === 'zonal_manager'">{{ __('জোনাল ম্যানেজারের জেলা বাধ্যতামূলক — সে শুধু ওই জেলার অর্ডার, দোকানদার, সাপ্লায়ার, প্রোডাক্ট ও টিম দেখবে।') }}</p>
        <p class="text-xs text-slate-500" x-show="role === 'delivery_man'">{{ __('ডেলিভারি ম্যান শুধু তাকে দেওয়া অর্ডার দেখবে, পিকআপ ও ডেলিভারি OTP দিয়ে কমপ্লিট করবে।') }}</p>
        <button class="btn-primary w-full">{{ __('তৈরি করুন') }}</button>
    </form>
</div>
@endsection
