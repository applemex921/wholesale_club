{{-- অ্যাক্টিভিটি লগ (অডিট): ক্রেডিট লিমিট বদল, ওয়ালেট অ্যাডজাস্ট, অর্ডার ক্যানসেল ইত্যাদি --}}
@extends('layouts.admin')
@section('title', __('অ্যাক্টিভিটি লগ'))
@section('content')
<form class="card flex flex-wrap gap-2"><input name="action" value="{{ request('action') }}" class="input w-64" placeholder="{{ __('অ্যাকশন (যেমন credit_limit)') }}">
    <select name="role" class="input w-56"><option value="">{{ __('সব ইউজার') }}</option>@foreach (\App\Models\User::STAFF_ROLES as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ (new \App\Models\User(['role' => $r]))->roleLabel() }}</option>@endforeach</select>
    <button class="btn-primary"><x-icon name="search" class="w-4 h-4" /> {{ __('খুঁজুন') }}</button></form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('সময়') }}</th><th>{{ __('কে') }}</th><th>{{ __('অ্যাকশন') }}</th><th>{{ __('বিষয়') }}</th><th>{{ __('আগে') }}</th><th>{{ __('পরে') }}</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr>
                <td class="text-xs whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td><td>{{ $l->user?->name ?? __('সিস্টেম') }}@if ($l->user)<div class="text-[11px] text-slate-500">{{ $l->user->roleLabel() }}</div>@endif</td>
                <td class="font-medium">{{ \Illuminate\Support\Facades\Lang::has('activity.' . $l->action) ? __('activity.' . $l->action)[0] : $l->action }}<div class="text-[11px] font-mono text-slate-400">{{ $l->action }}</div></td><td class="text-xs">{{ class_basename($l->subject_type) }} #{{ $l->subject_id }}</td>
                <td class="text-xs break-all max-w-xs">{{ $l->old_values ? json_encode($l->old_values, JSON_UNESCAPED_UNICODE) : '' }}</td>
                <td class="text-xs break-all max-w-xs">{{ $l->new_values ? json_encode($l->new_values, JSON_UNESCAPED_UNICODE) : '' }}</td>
                <td class="text-xs">{{ $l->ip }}</td>
            </tr>
        @empty <tr><td colspan="7" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
