{{-- লগইন লগ (সফল/ব্যর্থ) — সুপার অ্যাডমিন --}}
@extends('layouts.admin')
@section('title', __('লগইন লগ'))
@section('content')
<div class="card space-y-4">
    <form class="flex flex-wrap gap-2"><input name="q" value="{{ request('q') }}" class="input sm:w-60" placeholder="{{ __('মোবাইল') }}">
        <select name="result" class="input sm:w-44"><option value="">{{ __('সব') }}</option><option value="failed" @selected(request('result') === 'failed')>{{ __('শুধু ব্যর্থ') }}</option></select>
        <button class="btn-primary">{{ __('খুঁজুন') }}</button></form>
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>{{ __('সময়') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('ইউজার') }}</th><th>{{ __('প্যানেল') }}</th><th>IP</th><th>{{ __('ডিভাইস') }}</th><th>{{ __('ফলাফল') }}</th></tr></thead>
        <tbody>@forelse ($logs as $l)
            <tr><td class="whitespace-nowrap">{{ $l->created_at->format('d/m/Y h:i A') }}</td><td class="font-mono">{{ $l->phone }}</td><td>{{ $l->user?->name ?? '—' }}</td><td>{{ $l->guard === 'admin' ? __('অ্যাডমিন') : __('দোকানদার') }}</td>
                <td class="font-mono text-xs">{{ $l->ip }}</td><td class="text-xs text-slate-500 max-w-64 truncate" title="{{ $l->user_agent }}">{{ \Illuminate\Support\Str::limit($l->user_agent, 50) }}</td>
                <td><x-status :value="$l->success ? 'success' : 'failed'" /></td></tr>
        @empty <tr><td colspan="7" class="text-center text-slate-500">{{ __('কোনো লগ নেই') }}</td></tr> @endforelse</tbody>
    </table></div>
    {{ $logs->links() }}
</div>
@endsection
