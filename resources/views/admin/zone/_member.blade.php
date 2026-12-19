{{-- জেলা টিমের একজন সদস্য + এডিট --}}
<div class="rounded-2xl border border-slate-200 dark:border-white/10 p-3" x-data="{ edit: false }">
    <div class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-full bg-brand-50 dark:bg-brand-500/15 text-brand-700 dark:text-brand-200 grid place-items-center font-bold">{{ mb_substr($m->name, 0, 1) }}</span>
        <div class="flex-1 min-w-0"><div class="font-bold truncate">{{ $m->name }}</div><div class="text-xs text-slate-500 truncate">{{ $m->phone }} · {{ $m->upazila?->label ?? __('থানা নেই') }}@isset($m->active_count) · {{ __(':n টি চলমান', ['n' => $m->active_count]) }}@endisset</div></div>
        <x-status :value="$m->status === 'active' ? 'active' : 'blocked'" />
        <button type="button" class="btn btn-sm px-2!" @click="edit = !edit"><x-icon name="pencil" class="w-3.5 h-3.5" /></button>
    </div>
    <form method="POST" action="{{ route('admin.zone.team.update', [$m] + $q) }}" class="grid grid-cols-2 gap-2 mt-3" x-show="edit" x-cloak>@csrf @method('PUT')
        <input name="name" value="{{ $m->name }}" class="input" required>
        <input name="phone" value="{{ $m->phone }}" class="input" required>
        <select name="upazila_id" class="input"><option value="">—</option>@foreach ($upazilas as $u)<option value="{{ $u->id }}" @selected($m->upazila_id === $u->id)>{{ $u->label }}</option>@endforeach</select>
        <input type="password" name="password" class="input" placeholder="{{ __('নতুন পাসওয়ার্ড (ঐচ্ছিক)') }}" autocomplete="new-password">
        <select name="status" class="input"><option value="active" @selected($m->status === 'active')>{{ __('সক্রিয়') }}</option><option value="blocked" @selected($m->status !== 'active')>{{ __('বন্ধ') }}</option></select>
        <button class="btn-primary">{{ __('সেভ') }}</button>
    </form>
</div>
