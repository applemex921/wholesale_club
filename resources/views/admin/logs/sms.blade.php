{{-- SMS লগ: সব পাঠানো/ব্যর্থ SMS --}}
@extends('layouts.admin')
@section('title', __('SMS লগ'))
@section('content')
<form class="card flex gap-2">
    <input name="q" value="{{ request('q') }}" class="input w-48" placeholder="{{ __('মোবাইল') }}">
    <select name="status" class="input w-40"><option value="">{{ __('সব') }}</option>@foreach (['queued', 'sent', 'failed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __('status.' . $s) }}</option>@endforeach</select>
    <button class="btn-primary"><x-icon name="funnel" class="w-4 h-4" /> {{ __('ফিল্টার') }}</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>{{ __('সময়') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('বার্তা') }}</th><th>{{ __('স্ট্যাটাস') }}</th><th>{{ __('রেসপন্স') }}</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr><td class="text-xs whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td><td>{{ $l->phone }}</td><td class="text-xs">{{ $l->type }}</td>
                <td class="text-sm">{{ $l->message }}</td><td><x-status :value="$l->status" /></td><td class="text-xs break-all max-w-xs">{{ \Illuminate\Support\Str::limit($l->provider_response, 80) }}</td></tr>
        @empty <tr><td colspan="6" class="text-center text-slate-500">{{ __('কিছু নেই') }}</td></tr> @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
