{{-- ফিল্ড টিমের একজন সদস্যের কার্ড + এডিট ফর্ম (ভাঁজ করা) --}}
@php $me = auth()->user(); @endphp
<div class="rounded-2xl border border-slate-200 dark:border-white/10 p-3" x-data="{ edit: false }">
    <div class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-full bg-brand-50 dark:bg-brand-500/15 text-brand-700 dark:text-brand-200 grid place-items-center font-bold">{{ mb_substr($m->name, 0, 1) }}</span>
        <div class="flex-1 min-w-0"><div class="font-bold truncate">{{ $m->name }}</div><div class="text-xs text-slate-500 truncate">{{ $m->phone }}@if ($m->field_area) · {{ $m->field_area }}@endif @if ($m->upazila_id) · <x-icon name="map-pin" class="w-3 h-3 inline" /> {{ $m->upazila?->label }}@endif</div><div class="text-xs text-slate-500 truncate">{{ $sub }}</div></div>
        <x-status :value="$m->status === 'active' ? 'active' : 'blocked'" />
        @if ($me->isAdmin() || $m->supervisor_id === $me->id)<button type="button" class="btn btn-sm px-2!" @click="edit = !edit"><x-icon name="pencil" class="w-3.5 h-3.5" /></button>@endif
    </div>
    @if ($me->isAdmin() || $m->supervisor_id === $me->id)
    <form method="POST" action="{{ route('admin.field.team.update', $m) }}" class="grid grid-cols-2 gap-2 mt-3" x-show="edit" x-cloak>@csrf @method('PUT')
        <input name="name" value="{{ $m->name }}" class="input" required>
        <input name="phone" value="{{ $m->phone }}" class="input" required>
        <input name="field_area" value="{{ $m->field_area }}" class="input" placeholder="{{ __('এলাকা') }}">
        <input type="password" name="password" class="input" placeholder="{{ __('নতুন পাসওয়ার্ড (ঐচ্ছিক)') }}" autocomplete="new-password">
        @if ($me->isAdmin())
            <select name="role" class="input"><option value="field_officer" @selected($m->role === 'field_officer')>{{ __('ফিল্ড অফিসার') }}</option><option value="field_manager" @selected($m->role === 'field_manager')>{{ __('ফিল্ড ম্যানেজার') }}</option></select>
            <select name="supervisor_id" class="input"><option value="">{{ __('ম্যানেজার নেই') }}</option>@foreach (\App\Models\User::where('role', 'field_manager')->where('id', '!=', $m->id)->orderBy('name')->get(['id', 'name']) as $fm)<option value="{{ $fm->id }}" @selected($m->supervisor_id === $fm->id)>{{ $fm->name }}</option>@endforeach</select>
        @endif
        <div class="col-span-2">@include('partials.district-thana', ['district' => $m->district_id, 'upazila' => $m->upazila_id])</div>
        <select name="status" class="input"><option value="active" @selected($m->status === 'active')>{{ __('সক্রিয়') }}</option><option value="blocked" @selected($m->status !== 'active')>{{ __('বন্ধ') }}</option></select>
        <button class="btn-primary">{{ __('সেভ') }}</button>
    </form>
    @endif
</div>
